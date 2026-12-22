<?php

namespace PierreMiniggio\TiktokReposter;

/** What each project writes itself: putting a video on its network. */
interface Publisher
{
    /**
     * @param string $videoUrl public URL of the video file
     *
     * @return string[] the IDs of what was published
     */
    public function publish(LinkedChannel $channel, Video $video, string $videoUrl): array;
}
