<?php

namespace PierreMiniggio\TiktokReposter\Video;

/** A video that can be downloaded at a public URL, and the local file to delete once it has been published. */
final class ResolvedVideo
{
    public function __construct(public string $url, public ?string $localFile = null)
    {
    }

    public function release(): void
    {
        if ($this->localFile !== null && file_exists($this->localFile)) {
            unlink($this->localFile);
        }
    }
}
