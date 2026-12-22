<?php

namespace PierreMiniggio\TiktokReposter\Repository;

use PierreMiniggio\DatabaseFetcher\DatabaseFetcher;
use PierreMiniggio\TiktokReposter\LinkedChannel;
use PierreMiniggio\TiktokReposter\RepostSchema;

class LinkedChannelRepository
{
    public function __construct(private DatabaseFetcher $fetcher, private RepostSchema $schema)
    {
    }

    /** @return LinkedChannel[] */
    public function findAll(): array
    {
        $rows = $this->fetcher->query(
            $this->fetcher
                ->createQuery($this->schema->linkTable . ' as l')
                ->join($this->schema->channelTable . ' as c', 'c.id = l.' . $this->schema->linkChannelColumn)
                ->select(
                    'l.' . $this->schema->linkTiktokColumn . ' as tiktok_id',
                    'c.id as channel_id',
                    'c.' . $this->schema->accountColumn . ' as account_name'
                )
        );

        return array_map(static fn (array $row): LinkedChannel => new LinkedChannel(
            (int) $row['channel_id'],
            (int) $row['tiktok_id'],
            (string) $row['account_name']
        ), $rows);
    }
}
