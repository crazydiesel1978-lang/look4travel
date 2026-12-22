<?php

namespace App\Services\Tours;

use GdImage;
use Illuminate\Support\Facades\Storage;

class PhotoStore
{
    private const MAX_WIDTH = 1200;

    public function __construct(private TourPageFetcher $fetcher) {}

    /**
     * @param  array<string, list<string>>  $photoUrls  page url => photo urls
     * @return array<string, list<string>> page url => stored paths
     */
    public function storeMany(array $photoUrls): array
    {
        $all = array_values(array_unique(array_merge([], ...array_values($photoUrls))));
        if ($all === []) {
            return [];
        }

        $stored = [];
        foreach ($all as $url) {
            $path = $this->pathFor($url);
            if (Storage::disk('public')->exists($path)) {
                $stored[$url] = $path;
            }
        }

        $missing = array_values(array_diff($all, array_keys($stored)));
        foreach ($missing as $url) {
            $path = $this->storeRemote($url, 'attractions');
            if ($path !== null) {
                $stored[$url] = $path;
            }
        }

        $result = [];
        foreach ($photoUrls as $pageUrl => $urls) {
            $result[$pageUrl] = array_values(array_filter(array_map(fn ($url) => $stored[$url] ?? null, $urls)));
        }

        return $result;
    }

    public function pathFor(string $url, string $folder = 'attractions'): string
    {
        $folder = trim($folder, '/');

        return ($folder !== '' ? $folder : 'attractions').'/'.substr(sha1($url), 0, 20).'.webp';
    }

    /**
     * @param  list<string>  $urls
     * @return list<string>
     */
    public function storeList(array $urls, string $folder = 'tours'): array
    {
        $urls = array_values(array_unique(array_filter($urls)));
        if ($urls === []) {
            return [];
        }

        $stored = [];
        foreach ($urls as $url) {
            $path = $this->pathFor($url, $folder);
            if (Storage::disk('public')->exists($path)) {
                $stored[$url] = $path;
            }
        }

        $missing = array_values(array_diff($urls, array_keys($stored)));
        foreach ($missing as $url) {
            $path = $this->storeRemote($url, $folder);
            if ($path !== null) {
                $stored[$url] = $path;
            }
        }

        return array_values(array_filter(array_map(fn (string $url) => $stored[$url] ?? null, $urls)));
    }

    public function storeRemote(string $url, string $folder = 'attractions', int $minWidth = 320, int $minHeight = 200): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        $path = $this->pathFor($url, $folder);
        if (Storage::disk('public')->exists($path)) {
            return $path;
        }

        $binary = $this->fetcher->getImage($url);
        if ($binary === null) {
            return null;
        }

        $saved = $this->save($url, $binary, $folder, $minWidth, $minHeight);
        unset($binary);

        return $saved;
    }

    public function publicUrl(string $path): string
    {
        return Storage::disk('public')->url($path);
    }

    private function save(string $url, string $binary, string $folder = 'attractions', int $minWidth = 320, int $minHeight = 200): ?string
    {
        $info = @getimagesizefromstring($binary);
        if ($info === false || $info[0] < $minWidth || $info[1] < $minHeight) {
            return null;
        }

        $source = @imagecreatefromstring($binary);
        unset($binary);
        if (! $source instanceof GdImage) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $targetWidth = min(self::MAX_WIDTH, $width);
        $targetHeight = (int) round($height * $targetWidth / max(1, $width));

        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        unset($source);

        ob_start();
        imagewebp($target, null, 78);
        $webp = (string) ob_get_clean();
        unset($target);

        if ($webp === '') {
            return null;
        }

        $path = $this->pathFor($url, $folder);
        Storage::disk('public')->put($path, $webp);

        return $path;
    }
}
