<?php

namespace PierreMiniggio\TiktokReposter\Video;

use Exception;

/** The rendered video of the spinner API when there is one, else the TikTok video downloaded into the served cache. */
class VideoUrlResolver
{
    /** @var callable(string): ?string */
    private $renderedUrl;

    /** @var callable(string): string */
    private $download;

    /**
     * @param callable(string): ?string $renderedUrl TikTok URL to rendered video URL, or null
     * @param callable(string): string $download TikTok URL to a downloaded temporary file
     * @param string $cacheDir folder served at $cacheUrl
     */
    public function __construct(callable $renderedUrl, callable $download, private string $cacheDir, private string $cacheUrl)
    {
        $this->renderedUrl = $renderedUrl;
        $this->download = $download;
    }

    /** @throws Exception when the video cannot be downloaded */
    public function resolve(int $videoId, string $tikTokUrl): ResolvedVideo
    {
        $url = ($this->renderedUrl)($tikTokUrl);

        if ($url !== null) {
            return new ResolvedVideo($url);
        }

        if (! is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0777, true);
        }

        $fileName = $videoId . '.mp4';
        $file = $this->cacheDir . DIRECTORY_SEPARATOR . $fileName;

        if (! file_exists($file)) {
            rename(($this->download)($tikTokUrl), $file);

            if (! file_exists($file)) {
                throw new Exception('Missing video file');
            }
        }

        return new ResolvedVideo(rtrim($this->cacheUrl, '/') . '/' . $fileName, $file);
    }
}
