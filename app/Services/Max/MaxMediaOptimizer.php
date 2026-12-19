<?php

namespace App\Services\Max;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class MaxMediaOptimizer
{
    public function __construct(
        private readonly int $imageMaxEdge = 1600,
        private readonly int $imageQuality = 78,
        private readonly int $videoMaxWidth = 1280,
        private readonly int $videoCrf = 28,
        private readonly int $videoAudioBitrateK = 96,
        private readonly int $videoTimeoutSeconds = 300,
    ) {}

    public function imageMaxEdge(): int
    {
        return (int) config('services.max.media_image_max_edge', $this->imageMaxEdge);
    }

    public function imageQuality(): int
    {
        return (int) config('services.max.media_image_quality', $this->imageQuality);
    }

    public function imageMaxBytes(): int
    {
        return max(1, (int) config('services.max.media_image_max_kb', 1536)) * 1024;
    }

    public function storeVideos(): bool
    {
        return (bool) config('services.max.media_store_videos', true);
    }

    public function videoMaxWidth(): int
    {
        return max(320, (int) config('services.max.media_video_max_width', $this->videoMaxWidth));
    }

    public function videoCrf(): int
    {
        return max(18, min(40, (int) config('services.max.media_video_crf', $this->videoCrf)));
    }

    public function videoAudioBitrateK(): int
    {
        return max(48, (int) config('services.max.media_video_audio_bitrate_k', $this->videoAudioBitrateK));
    }

    public function videoMaxBytes(): int
    {
        return max(1, (int) config('services.max.media_video_max_mb', 12)) * 1024 * 1024;
    }

    public function videoTimeoutSeconds(): int
    {
        return max(30, (int) config('services.max.media_video_timeout', $this->videoTimeoutSeconds));
    }

    public function tempDirectory(): string
    {
        $dir = storage_path('app/tmp/max-media');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return $dir;
    }

    /**
     * Compress raw image bytes to WebP. Returns binary or null on failure.
     */
    public function compressImageToWebp(string $binary): ?string
    {
        if ($binary === '') {
            return null;
        }

        $image = @imagecreatefromstring($binary);
        if ($image === false) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        if ($width < 1 || $height < 1) {
            imagedestroy($image);

            return null;
        }

        $maxEdge = $this->imageMaxEdge();
        $scale = min(1.0, $maxEdge / max($width, $height));
        $targetW = max(1, (int) round($width * $scale));
        $targetH = max(1, (int) round($height * $scale));

        if ($scale < 1.0) {
            $resized = imagecreatetruecolor($targetW, $targetH);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $targetW, $targetH, $width, $height);
            imagedestroy($image);
            $image = $resized;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'maximg');
        if ($tmp === false) {
            imagedestroy($image);

            return null;
        }

        $tmpWebp = $tmp.'.webp';
        @unlink($tmp);

        if (! function_exists('imagewebp') || ! @imagewebp($image, $tmpWebp, $this->imageQuality())) {
            imagedestroy($image);
            @unlink($tmpWebp);

            return null;
        }
        imagedestroy($image);

        $webp = @file_get_contents($tmpWebp);
        @unlink($tmpWebp);

        if ($webp === false || $webp === '') {
            return null;
        }

        return $webp;
    }

    /**
     * Store a WebP under blog/max/{hash}.webp when under the size limit.
     * Returns relative path or null when too large / write failed.
     */
    public function storeOptimizedImage(string $webpBinary, string $hash): ?string
    {
        if ($webpBinary === '' || strlen($webpBinary) > $this->imageMaxBytes()) {
            return null;
        }

        $relativePath = 'blog/max/'.$hash.'.webp';
        Storage::disk('public')->put($relativePath, $webpBinary);

        if (! Storage::disk('public')->exists($relativePath)) {
            return null;
        }

        return $relativePath;
    }

    /**
     * Optimize a stored public-disk file. Returns the (possibly new) relative path.
     */
    public function optimize(string $relativePath): ?string
    {
        $relativePath = ltrim($relativePath, '/');
        if (str_starts_with($relativePath, 'storage/')) {
            $relativePath = substr($relativePath, strlen('storage/'));
        }

        if (! Storage::disk('public')->exists($relativePath)) {
            return null;
        }

        $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));

        return match ($extension) {
            'jpg', 'jpeg', 'png', 'webp', 'gif' => $this->optimizeImage($relativePath),
            'mp4', 'mov', 'webm', 'm4v' => $this->optimizeVideo($relativePath),
            default => $relativePath,
        };
    }

    /**
     * @return array{processed: int, saved_bytes: int, errors: int}
     */
    public function optimizeDirectory(string $directory = 'blog/max'): array
    {
        $processed = 0;
        $savedBytes = 0;
        $errors = 0;

        foreach (Storage::disk('public')->files($directory) as $path) {
            $before = Storage::disk('public')->size($path) ?: 0;

            try {
                $result = $this->optimize($path);
                if ($result === null) {
                    continue;
                }

                $afterPath = $result;
                $after = Storage::disk('public')->exists($afterPath)
                    ? (Storage::disk('public')->size($afterPath) ?: 0)
                    : 0;

                $processed++;
                if ($after < $before) {
                    $savedBytes += ($before - $after);
                }
            } catch (\Throwable $exception) {
                $errors++;
                Log::warning('max.media.optimize_failed', [
                    'path' => $path,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        return compact('processed', 'savedBytes', 'errors');
    }

    private function optimizeImage(string $relativePath): string
    {
        $absolute = Storage::disk('public')->path($relativePath);
        $binary = Storage::disk('public')->get($relativePath);
        if ($binary === null || $binary === '') {
            return $relativePath;
        }

        $webp = $this->compressImageToWebp($binary);
        if ($webp === null) {
            return $relativePath;
        }

        $optimizedSize = strlen($webp);
        $originalSize = filesize($absolute) ?: 0;

        if ($optimizedSize < 1 || ($originalSize > 0 && $optimizedSize >= $originalSize)) {
            return $relativePath;
        }

        if ($optimizedSize > $this->imageMaxBytes()) {
            return $relativePath;
        }

        $targetRelative = preg_replace('/\.[^.]+$/', '.webp', $relativePath) ?: ($relativePath.'.webp');
        Storage::disk('public')->put($targetRelative, $webp);

        if ($targetRelative !== $relativePath && Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }

        return $targetRelative;
    }

    /**
     * Compress a local source video into a light mp4 at $outputPath.
     */
    public function compressVideoFile(string $inputPath, string $outputPath): bool
    {
        if (! $this->ffmpegAvailable() || ! is_file($inputPath) || filesize($inputPath) < 1) {
            return false;
        }

        $outDir = dirname($outputPath);
        if (! is_dir($outDir)) {
            @mkdir($outDir, 0775, true);
        }

        $vf = "scale='min(".$this->videoMaxWidth().",iw)':-2";
        $result = Process::timeout($this->videoTimeoutSeconds())->run([
            'ffmpeg',
            '-y',
            '-i', $inputPath,
            '-vf', $vf,
            '-c:v', 'libx264',
            '-preset', 'veryfast',
            '-crf', (string) $this->videoCrf(),
            '-c:a', 'aac',
            '-b:a', $this->videoAudioBitrateK().'k',
            '-ac', '2',
            '-movflags', '+faststart',
            '-pix_fmt', 'yuv420p',
            $outputPath,
        ]);

        if (! $result->successful() || ! is_file($outputPath) || filesize($outputPath) < 1) {
            Log::warning('max.media.ffmpeg_failed', [
                'input' => $inputPath,
                'error' => $result->errorOutput(),
            ]);
            @unlink($outputPath);

            return false;
        }

        return true;
    }

    /**
     * Store a compressed mp4 under blog/max/{hash}.mp4 when under the size limit.
     * Returns relative path or null when too large / write failed.
     */
    public function storeOptimizedVideo(string $mp4Path, string $hash): ?string
    {
        if (! is_file($mp4Path)) {
            return null;
        }

        $size = filesize($mp4Path) ?: 0;
        if ($size < 1 || $size > $this->videoMaxBytes()) {
            return null;
        }

        $relativePath = 'blog/max/'.$hash.'.mp4';
        $binary = file_get_contents($mp4Path);
        if ($binary === false || $binary === '') {
            return null;
        }

        Storage::disk('public')->put($relativePath, $binary);
        unset($binary);

        if (! Storage::disk('public')->exists($relativePath)) {
            return null;
        }

        return $relativePath;
    }

    private function optimizeVideo(string $relativePath): string
    {
        $absolute = Storage::disk('public')->path($relativePath);
        $tmpMp4 = $this->tempDirectory().'/'.sha1($relativePath).'.opt.mp4';

        if (! $this->compressVideoFile($absolute, $tmpMp4)) {
            return $relativePath;
        }

        $optimizedSize = filesize($tmpMp4) ?: 0;
        $originalSize = filesize($absolute) ?: 0;

        if ($optimizedSize < 1 || ($originalSize > 0 && $optimizedSize >= (int) ($originalSize * 0.95))) {
            @unlink($tmpMp4);

            return $relativePath;
        }

        if ($optimizedSize > $this->videoMaxBytes()) {
            @unlink($tmpMp4);

            return $relativePath;
        }

        $targetRelative = preg_replace('/\.[^.]+$/', '.mp4', $relativePath) ?: $relativePath;
        Storage::disk('public')->put($targetRelative, file_get_contents($tmpMp4) ?: '');
        @unlink($tmpMp4);

        if ($targetRelative !== $relativePath && Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }

        return $targetRelative;
    }

    public function ffmpegAvailable(): bool
    {
        static $available = null;
        if ($available !== null) {
            return $available;
        }

        // 1-CPU hosts can take >5s under load; a false negative leaves remote CDN URLs
        // in posts and blank black video cards until a later localize pass.
        $result = Process::timeout(30)->run(['ffmpeg', '-version']);
        $available = $result->successful();

        return $available;
    }

    public function publicUrl(string $relativePath): string
    {
        return '/storage/'.ltrim($relativePath, '/');
    }
}
