<?php

namespace PierreMiniggio\TiktokReposter\Testing;

use PDO;
use PierreMiniggio\DatabaseConnection\DatabaseConnection;
use PierreMiniggio\DatabaseFetcher\DatabaseFetcher;

/** For tests: runs the queries of a DatabaseFetcher in an in memory SQLite database (needs ext-pdo_sqlite). */
class SqliteDatabaseFetcher extends DatabaseFetcher
{
    private PDO $pdo;

    public function __construct()
    {
        parent::__construct(new DatabaseConnection('', '', '', ''));
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function rawQuery(string $query, array $parameters = []): array
    {
        $statement = $this->pdo->prepare($query);
        $statement->execute($parameters);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function rawExec(string $query, array $parameters = []): void
    {
        $this->pdo->prepare($query)->execute($parameters);
    }
}
