<?php

namespace PierreMiniggio\TiktokReposter;

use InvalidArgumentException;

/**
 * Names of the tables and columns of a project. The TikTok videos are always read from tiktok_video, and the post table
 * always has an "id" and a "channel_id". The optional unpostable table has an "id" and a "tiktok_id" (the video's ID in
 * tiktok_video): the videos listed there are never picked.
 */
final class RepostSchema
{
    public function __construct(
        public string $channelTable,
        public string $linkTable,
        public string $linkChannelColumn,
        public string $linkTiktokColumn,
        public string $accountColumn,
        public string $postTable,
        public string $postExternalIdColumn,
        public string $pivotTable,
        public string $pivotPostColumn,
        public ?string $unpostableTable = null
    ) {
        // These end up in SQL.
        foreach (array_filter(get_object_vars($this), 'is_string') as $name) {
            if (preg_match('~^[a-z0-9_]+$~i', $name) !== 1) {
                throw new InvalidArgumentException('Invalid table or column name: ' . $name);
            }
        }
    }
}
