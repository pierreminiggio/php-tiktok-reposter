<?php

namespace PierreMiniggio\TiktokReposter\Video;

use PierreMiniggio\MultiSourcesTiktokDownloader\MultiSourcesTiktokDownloader;
use PierreMiniggio\MultiSourcesTiktokDownloader\Repository;
use PierreMiniggio\VideoRenderForTiktokVideoChecker\VideoRenderForTiktokVideoChecker;

class VideoUrlResolverFactory
{
    /** @param array<string, mixed> $config the cache_url, spinner_api and snap_tik_api_action keys of config.php */
    public function makeFromConfig(array $config, string $cacheDir): VideoUrlResolver
    {
        $snapTik = $config['snap_tik_api_action'] ?? null;
        $downloader = MultiSourcesTiktokDownloader::buildSelf(
            ! empty($snapTik['token']) ? new Repository(...$snapTik) : null
        );
        $spinner = $config['spinner_api'] ?? null;

        return new VideoUrlResolver(
            static fn (string $url): ?string => empty($spinner['url']) || empty($spinner['token'])
                ? null
                : (new VideoRenderForTiktokVideoChecker($spinner['url'], $spinner['token']))->getRenderedVideoUrl($url),
            static fn (string $url): string => $downloader->download($url),
            $cacheDir,
            $config['cache_url']
        );
    }
}
