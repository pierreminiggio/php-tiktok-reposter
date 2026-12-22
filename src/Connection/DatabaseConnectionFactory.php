<?php

namespace PierreMiniggio\TiktokReposter\Connection;

use PierreMiniggio\DatabaseConnection\DatabaseConnection;

class DatabaseConnectionFactory
{
    /** @param array<string, string> $config host, database, username, password */
    public function makeFromConfig(array $config): DatabaseConnection
    {
        return new DatabaseConnection(
            $config['host'],
            $config['database'],
            $config['username'],
            $config['password'],
            DatabaseConnection::UTF8_MB4
        );
    }
}
