<?php

declare(strict_types=1);

namespace hkyss\Tune\Apply;

use hkyss\Tune\Analysis\Finding;
use Illuminate\Database\Connection;

class Applier
{
    private const LOCK_WAIT_SECONDS = 30;

    public function __construct(private readonly Connection $connection)
    {
    }

    /** @return list<string> */
    public function apply(Finding $finding, bool $allowRebuild): array
    {
        return $this->run($finding->statements, $allowRebuild);
    }

    /**
     * @param  list<Statement> $statements
     * @return list<string>
     */
    public function run(array $statements, bool $allowRebuild): array
    {
        $this->admit($statements, $allowRebuild);

        $previous = $this->lockWaitTimeout();
        $executed = [];
        $this->limitLockWait(self::LOCK_WAIT_SECONDS);

        try {
            foreach ($statements as $statement) {
                $this->connection->statement($statement->sql);
                $executed[] = $statement->sql;
            }
        } finally {
            $this->limitLockWait($previous);
        }

        return $executed;
    }

    /** @param list<Statement> $statements */
    public function admit(array $statements, bool $allowRebuild): void
    {
        foreach ($statements as $statement) {
            if (!$statement->online && !$allowRebuild) {
                throw new RebuildRefused($statement);
            }
        }
    }

    private function lockWaitTimeout(): int
    {
        $row = $this->connection->selectOne('SELECT @@SESSION.lock_wait_timeout AS `seconds`');

        return (int) ($row->seconds ?? 0);
    }

    private function limitLockWait(int $seconds): void
    {
        $this->connection->statement(sprintf('SET SESSION lock_wait_timeout = %d', $seconds));
    }
}
