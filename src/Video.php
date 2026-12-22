<?php

namespace PierreMiniggio\TiktokReposter;

final class Video
{
    public function __construct(public int $id, public string $legend, public string $url)
    {
    }
}
