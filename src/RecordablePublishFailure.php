<?php

namespace PierreMiniggio\TiktokReposter;

use Throwable;

/**
 * A failure after which the video must not be tried again (it may be live, or the network refuses the file): the ID is
 * recorded like a post ID.
 */
interface RecordablePublishFailure extends Throwable
{
    public function recordableId(): string;
}
