<?php

namespace PierreMiniggio\TiktokReposter;

use InvalidArgumentException;

/**
 * Names of the tables and columns of a project. The TikTok videos are always read from tiktok_video, and the post table
 * always has an "id" and a "channel_id".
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
        public string $pivotPostColumn
    ) {
        // These end up in SQL.
        foreach (get_object_vars($this) as $name) {
            if (preg_match('~^[a-z0-9_]+$~i', $name) !== 1) {
                throw new InvalidArgumentException('Invalid table or column name: ' . $name);
            }
        }
    }
}
