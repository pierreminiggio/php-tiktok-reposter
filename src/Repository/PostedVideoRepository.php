<?php

namespace PierreMiniggio\TiktokReposter\Repository;

use PierreMiniggio\DatabaseFetcher\DatabaseFetcher;
use PierreMiniggio\TiktokReposter\RepostSchema;

class PostedVideoRepository
{
    public function __construct(private DatabaseFetcher $fetcher, private RepostSchema $schema)
    {
    }

    public function insertIfNeeded(string $externalId, int $channelId, int $tiktokVideoId): void
    {
        $column = $this->schema->postExternalIdColumn;
        $post = ['channel_id' => $channelId, 'external_id' => $externalId];
        $findPost = [
            $this->fetcher
                ->createQuery($this->schema->postTable)
                ->select('id')
                ->where('channel_id = :channel_id AND ' . $column . ' = :external_id'),
            $post,
        ];
        $found = $this->fetcher->query(...$findPost);

        if (! $found) {
            $this->fetcher->exec(
                $this->fetcher
                    ->createQuery($this->schema->postTable)
                    ->insertInto('channel_id, ' . $column, ':channel_id, :external_id'),
                $post
            );
            $found = $this->fetcher->query(...$findPost);
        }

        $pivotColumn = $this->schema->pivotPostColumn;
        $pivot = ['post_id' => (int) $found[0]['id'], 'tiktok_id' => $tiktokVideoId];
        $foundPivot = $this->fetcher->query(
            $this->fetcher
                ->createQuery($this->schema->pivotTable)
                ->select('id')
                ->where($pivotColumn . ' = :post_id AND tiktok_id = :tiktok_id'),
            $pivot
        );

        if (! $foundPivot) {
            $this->fetcher->exec(
                $this->fetcher
                    ->createQuery($this->schema->pivotTable)
                    ->insertInto($pivotColumn . ', tiktok_id', ':post_id, :tiktok_id'),
                $pivot
            );
        }
    }
}
