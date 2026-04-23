<?php

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    private const TOTAL     = 100_000;
    private const BATCH     = 1_000;

    // password_hash('password', PASSWORD_BCRYPT, ['cost' => 4]) — coût minimal pour les fixtures
    private const HASHED_PW = '$2y$04$8vFEzEA0jRbmMBQFGmLl4.EGpbqfOGN6m0zUGEiELTvSYkPtl5vLi';

    public function __construct(private readonly Connection $connection) {}

    public function load(ObjectManager $manager): void
    {
        $this->connection->executeStatement('TRUNCATE TABLE "user" RESTART IDENTITY CASCADE');

        $roles = json_encode(['ROLE_USER']);
        $batch = [];

        for ($i = 1; $i <= self::TOTAL; $i++) {
            $batch[] = sprintf(
                "('user%d@example.com', '%s', '%s')",
                $i,
                $roles,
                self::HASHED_PW,
            );

            if ($i % self::BATCH === 0) {
                $this->insertBatch($batch);
                $batch = [];
            }
        }

        if ($batch !== []) {
            $this->insertBatch($batch);
        }
    }

    /** @param string[] $rows */
    private function insertBatch(array $rows): void
    {
        $this->connection->executeStatement(
            'INSERT INTO "user" (email, roles, password) VALUES ' . implode(',', $rows),
        );
    }
}
