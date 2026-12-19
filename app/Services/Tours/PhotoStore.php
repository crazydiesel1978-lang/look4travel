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
        foreach ($this->fetcher->getImages($missing) as $url => $binary) {
            $path = $this->save($url, $binary);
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
        foreach ($this->fetcher->getImages($missing) as $url => $binary) {
            $path = $this->save($url, $binary, $folder);
            if ($path !== null) {
                $stored[$url] = $path;
            }
        }

        return array_values(array_filter(array_map(fn (string $url) => $stored[$url] ?? null, $urls)));
    }

    private function save(string $url, string $binary, string $folder = 'attractions'): ?string
    {
        $info = @getimagesizefromstring($binary);
        if ($info === false || $info[0] < 320 || $info[1] < 200) {
            return null;
        }

        $source = @imagecreatefromstring($binary);
        if (! $source instanceof GdImage) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $targetWidth = min(self::MAX_WIDTH, $width);
        $targetHeight = (int) round($height * $targetWidth / $width);

        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        imagewebp($target, null, 78);
        $webp = (string) ob_get_clean();

        if ($webp === '') {
            return null;
        }

        $path = $this->pathFor($url, $folder);
        Storage::disk('public')->put($path, $webp);

        return $path;
    }
}
