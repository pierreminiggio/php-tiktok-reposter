<?php

namespace PierreMiniggio\TiktokReposter\Repository;

use PierreMiniggio\DatabaseFetcher\DatabaseFetcher;
use PierreMiniggio\TiktokReposter\LinkedChannel;
use PierreMiniggio\TiktokReposter\RepostSchema;
use PierreMiniggio\TiktokReposter\Video;

class NonPostedVideoRepository
{
    public function __construct(private DatabaseFetcher $fetcher, private RepostSchema $schema)
    {
    }

    /** @return Video[] the next video of the TikTok account that the channel has no post for (one at most) */
    public function findNext(LinkedChannel $channel): array
    {
        $posted = $this->fetcher->query(
            $this->fetcher
                ->createQuery($this->schema->pivotTable . ' as v')
                ->join($this->schema->postTable . ' as p', 'p.id = v.' . $this->schema->pivotPostColumn)
                ->select('p.id')
                ->where('p.channel_id = :channel_id'),
            ['channel_id' => $channel->id]
        );
        $postedIds = array_map(static fn (array $row): int => (int) $row['id'], $posted);

        $conditions = ['t.account_id = :account_id'];
        $query = $this->fetcher
            ->createQuery('tiktok_video as t')
            ->select('t.id, t.legend, t.tiktok_url as url')
            ->limit(1);

        if ($postedIds) {
            $query->join(
                $this->schema->pivotTable . ' as v',
                't.id = v.tiktok_id AND v.' . $this->schema->pivotPostColumn . ' IN (' . implode(', ', $postedIds) . ')'
            );
            $conditions[] = 'v.id IS NULL';
        }

        if ($this->schema->unpostableTable !== null) {
            $query->join($this->schema->unpostableTable . ' as u', 't.id = u.tiktok_id');
            $conditions[] = 'u.id IS NULL';
        }

        $query->where(implode(' AND ', $conditions));

        return array_map(static fn (array $row): Video => new Video(
            (int) $row['id'],
            (string) $row['legend'],
            (string) $row['url']
        ), $this->fetcher->query($query, ['account_id' => $channel->tiktokId]));
    }
}
