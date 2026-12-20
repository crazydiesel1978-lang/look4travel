<?php

namespace App\Services\Max;

use App\Models\BlogPost;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MaxBlogSync
{
    public function __construct(
        private readonly MaxClient $max,
        private readonly MaxMediaOptimizer $mediaOptimizer,
    ) {}

    /**
     * @return array{imported: int, skipped: int}
     */
    public function syncFromApi(int $pages = 3, int $perPage = 50): array
    {
        if (! $this->max->configured()) {
            throw new MaxException('Задайте токен и chat_id MAX в админке.');
        }

        $imported = 0;
        $skipped = 0;
        $from = null;

        for ($page = 0; $page < max(1, $pages); $page++) {
            $messages = $this->max->messages(count: $perPage, from: $from);
            if ($messages === []) {
                break;
            }

            foreach ($messages as $message) {
                if ($this->storeMessage($message)) {
                    $imported++;
                } else {
                    $skipped++;
                }
            }

            $timestamps = array_values(array_filter(array_map(
                fn (array $message): ?int => isset($message['timestamp']) ? (int) $message['timestamp'] : null,
                $messages,
            )));

            if ($timestamps === []) {
                break;
            }

            $oldest = min($timestamps);
            if ($from !== null && $oldest >= $from) {
                break;
            }
            $from = $oldest - 1;
        }

        return compact('imported', 'skipped');
    }

    /**
     * @param  array<string, mixed>  $update
     */
    public function handleUpdate(array $update): bool
    {
        $type = (string) ($update['update_type'] ?? '');
        if (! in_array($type, ['message_created', 'message_edited'], true)) {
            return false;
        }

        $message = $update['message'] ?? null;
        if (! is_array($message)) {
            return false;
        }

        $chatId = data_get($message, 'recipient.chat_id');
        try {
            $configured = $this->max->chatId();
        } catch (MaxException) {
            return false;
        }
        if ($configured !== null && (string) $chatId !== (string) $configured) {
            return false;
        }

        $chatType = (string) data_get($message, 'recipient.chat_type', '');
        if ($chatType !== '' && $chatType !== 'channel') {
            return false;
        }

        return $this->storeMessage($message);
    }

    /**
     * @param  array<string, mixed>  $message
     */
    public function storeMessage(array $message): bool
    {
        $body = is_array($message['body'] ?? null) ? $message['body'] : [];
        $mid = (string) ($body['mid'] ?? $message['mid'] ?? '');
        if ($mid === '') {
            return false;
        }

        $rawText = (string) ($body['text'] ?? $message['text'] ?? '');
        $markup = is_array($body['markup'] ?? null) ? array_values($body['markup']) : [];
        $text = $markup === []
            ? BlogPost::sanitizeText($rawText)
            : str_replace("\xc2\xa0", ' ', html_entity_decode(strip_tags($rawText), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $attachments = is_array($body['attachments'] ?? null) ? $body['attachments'] : [];
        [$photos, $videoUrl, $videoPoster] = $this->extractMedia($attachments);

        if ($text === '' && $photos === [] && blank($videoUrl)) {
            return false;
        }

        $postedAt = null;
        if (isset($message['timestamp'])) {
            $postedAt = Carbon::createFromTimestampMs((int) $message['timestamp']);
        }

        $url = filled($message['url'] ?? null)
            ? (string) $message['url']
            : $this->max->channelUrl();

        BlogPost::query()->updateOrCreate(
            ['max_message_id' => $mid],
            [
                'max_url' => $url,
                'text' => $text !== '' ? $text : null,
                'markup' => $markup !== [] ? $markup : null,
                'photos' => $photos !== [] ? $photos : null,
                'video_url' => filled($videoUrl) ? $videoUrl : null,
                'video_poster' => filled($videoPoster) ? $videoPoster : null,
                'posted_at' => $postedAt ?? now(),
                'is_published' => true,
            ],
        );

        return true;
    }

    /**
     * @param  list<mixed>  $attachments
     * @return array{0: list<string>, 1: ?string, 2: ?string}
     */
    private function extractMedia(array $attachments): array
    {
        $photos = [];
        $videoUrl = null;
        $videoPoster = null;
        $videoCount = 0;

        foreach ($attachments as $attachment) {
            if (! is_array($attachment)) {
                continue;
            }

            $type = (string) ($attachment['type'] ?? '');
            $payload = is_array($attachment['payload'] ?? null) ? $attachment['payload'] : [];

            if ($type === 'image') {
                $url = $this->persistRemoteMedia((string) ($payload['url'] ?? ''), 'jpg');
                if ($url !== null) {
                    $photos[] = $url;
                }
            }

            if ($type === 'video') {
                $videoCount++;
                if ($videoCount > 1) {
                    continue;
                }
                $videoUrl = $this->persistRemoteMedia((string) ($payload['url'] ?? ''), 'mp4');
                $videoPoster = $this->persistRemoteMedia((string) ($payload['thumbnail']['url'] ?? $payload['thumbnailUrl'] ?? ''), 'jpg');
            }
        }

        if ($videoCount > 1) {
            return [[], null, null];
        }

        return [array_values(array_unique($photos)), $videoUrl, $videoPoster];
    }

    private function persistRemoteMedia(string $url, string $fallbackExt): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        $extension = strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION) ?: $fallbackExt);
        $hash = sha1($url);
        $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
            || in_array(strtolower($fallbackExt), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
        $isVideo = in_array($extension, ['mp4', 'mov', 'webm', 'm4v'], true)
            || strtolower($fallbackExt) === 'mp4';

        if ($isVideo) {
            if (! $this->mediaOptimizer->storeVideos()) {
                return $url;
            }

            return $this->persistLightVideo($url, $hash) ?? $url;
        }

        if (! $isImage) {
            return $url;
        }

        $local = 'blog/max/'.$hash.'.webp';
        if (Storage::disk('public')->exists($local)) {
            return $this->mediaOptimizer->publicUrl($local);
        }

        $tmpPath = null;

        try {
            $tmpPath = $this->downloadToTemp($url, $hash.'.img');
            if ($tmpPath === null) {
                return $url;
            }

            $binary = file_get_contents($tmpPath);
            @unlink($tmpPath);
            $tmpPath = null;

            if ($binary === false || $binary === '') {
                return $url;
            }

            $webp = $this->mediaOptimizer->compressImageToWebp($binary);
            unset($binary);

            if ($webp === null) {
                return $url;
            }

            $stored = $this->mediaOptimizer->storeOptimizedImage($webp, $hash);
            if ($stored === null) {
                Log::info('max.media.image_too_large_or_failed', [
                    'url' => $url,
                    'webp_bytes' => strlen($webp),
                    'limit_bytes' => $this->mediaOptimizer->imageMaxBytes(),
                ]);

                return $url;
            }

            return $this->mediaOptimizer->publicUrl($stored);
        } catch (\Throwable $exception) {
            Log::warning('max.media.download_failed', [
                'url' => $url,
                'message' => $exception->getMessage(),
            ]);

            return $url;
        } finally {
            if ($tmpPath !== null && is_file($tmpPath)) {
                @unlink($tmpPath);
            }
        }
    }

    private function persistLightVideo(string $url, string $hash): ?string
    {
        $local = 'blog/max/'.$hash.'.mp4';
        if (Storage::disk('public')->exists($local)) {
            return $this->mediaOptimizer->publicUrl($local);
        }

        $srcPath = null;
        $lightPath = null;

        try {
            $srcPath = $this->downloadToTemp($url, $hash.'.src', timeout: 90);
            if ($srcPath === null) {
                return null;
            }

            $lightPath = $this->mediaOptimizer->tempDirectory().'/'.$hash.'.light.mp4';
            if (! $this->mediaOptimizer->compressVideoFile($srcPath, $lightPath)) {
                return null;
            }

            // Drop the heavy source as soon as a light copy exists.
            @unlink($srcPath);
            $srcPath = null;

            $stored = $this->mediaOptimizer->storeOptimizedVideo($lightPath, $hash);
            @unlink($lightPath);
            $lightPath = null;

            if ($stored === null) {
                Log::info('max.media.video_too_large_or_failed', [
                    'url' => $url,
                    'limit_bytes' => $this->mediaOptimizer->videoMaxBytes(),
                ]);

                return null;
            }

            return $this->mediaOptimizer->publicUrl($stored);
        } catch (\Throwable $exception) {
            Log::warning('max.media.video_failed', [
                'url' => $url,
                'message' => $exception->getMessage(),
            ]);

            return null;
        } finally {
            if ($srcPath !== null && is_file($srcPath)) {
                @unlink($srcPath);
            }
            if ($lightPath !== null && is_file($lightPath)) {
                @unlink($lightPath);
            }
        }
    }

    private function downloadToTemp(string $url, string $suffix, int $timeout = 45): ?string
    {
        $tmpPath = $this->mediaOptimizer->tempDirectory().'/'.sha1($url.'|'.$suffix).'.'.$suffix;

        $request = Http::timeout($timeout);
        $caBundle = config('services.max.ca_bundle');
        if (config('services.max.verify_ssl', true) && filled($caBundle) && is_file((string) $caBundle)) {
            $request = $request->withOptions(['verify' => $caBundle]);
        } elseif (! config('services.max.verify_ssl', true)) {
            $request = $request->withoutVerifying();
        }

        $response = $request->sink($tmpPath)->get($url);
        if (! $response->successful() || ! is_file($tmpPath) || filesize($tmpPath) < 1) {
            @unlink($tmpPath);

            return null;
        }

        return $tmpPath;
    }

    /**
     * Re-fetch channel messages and localize videos for the latest N video posts.
     *
     * @return array{targeted: int, localized: int, skipped: int, missing: int}
     */
    public function localizeRecentVideos(int $limit = 6, int $pages = 5): array
    {
        if (! $this->max->configured()) {
            throw new MaxException('Задайте токен и chat_id MAX в админке.');
        }

        config(['services.max.media_store_videos' => true]);

        $targets = BlogPost::query()
            ->published()
            ->whereNotNull('video_url')
            ->orderByDesc('posted_at')
            ->orderByDesc('id')
            ->limit(max(1, $limit))
            ->get(['id', 'max_message_id', 'video_url']);

        $wanted = [];
        foreach ($targets as $post) {
            if ($post->hasLocalVideo()) {
                continue;
            }
            $wanted[(string) $post->max_message_id] = (int) $post->id;
        }

        $targeted = $targets->count();
        $localized = $targeted - count($wanted);
        $skipped = 0;

        if ($wanted === []) {
            return [
                'targeted' => $targeted,
                'localized' => $localized,
                'skipped' => 0,
                'missing' => 0,
            ];
        }

        $from = null;
        for ($page = 0; $page < max(1, $pages) && $wanted !== []; $page++) {
            $messages = $this->max->messages(count: 50, from: $from);
            if ($messages === []) {
                break;
            }

            foreach ($messages as $message) {
                $body = is_array($message['body'] ?? null) ? $message['body'] : [];
                $mid = (string) ($body['mid'] ?? $message['mid'] ?? '');
                if ($mid === '' || ! isset($wanted[$mid])) {
                    continue;
                }

                if ($this->storeMessage($message)) {
                    $post = BlogPost::query()->where('max_message_id', $mid)->first();
                    if ($post?->hasLocalVideo()) {
                        $localized++;
                        unset($wanted[$mid]);
                    } else {
                        $skipped++;
                    }
                } else {
                    $skipped++;
                }
            }

            $timestamps = array_values(array_filter(array_map(
                fn (array $message): ?int => isset($message['timestamp']) ? (int) $message['timestamp'] : null,
                $messages,
            )));
            if ($timestamps === []) {
                break;
            }

            $oldest = min($timestamps);
            if ($from !== null && $oldest >= $from) {
                break;
            }
            $from = $oldest - 1;
        }

        return [
            'targeted' => $targeted,
            'localized' => $localized,
            'skipped' => $skipped,
            'missing' => count($wanted),
        ];
    }
}
