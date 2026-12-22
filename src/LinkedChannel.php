<?php

namespace PierreMiniggio\TiktokReposter;

final class LinkedChannel
{
    public function __construct(public int $id, public int $tiktokId, public string $accountName)
    {
    }
}
