<?php

declare(strict_types=1);

namespace hkyss\Tune\Tests\Unit\Fake;

use Illuminate\Database\Connection;
use PDO;
use RuntimeException;

final class ConnectionFake extends Connection
{
    /** @var list<string> */
    public array $executed = [];

    public ?string $failsOn = null;

    /** @var list<array<string, mixed>> */
    public array $rows = [];

    public function __construct()
    {
        parent::__construct(
            static fn (): PDO => throw new RuntimeException('there is no database here'),
            'evolution',
            'evo_'
        );
    }

    /** @param array<mixed> $bindings */
    public function statement($query, $bindings = [])
    {
        $this->executed[] = $query;

        if ($query === $this->failsOn) {
            throw new RuntimeException('Lock wait timeout exceeded');
        }

        return true;
    }

    /** @param array<mixed> $bindings */
    public function selectOne($query, $bindings = [], $useReadPdo = true)
    {
        return (object) ['seconds' => 31536000, 'present' => 1];
    }

    /**
     * @param  array<mixed> $bindings
     * @return list<object>
     */
    public function select($query, $bindings = [], $useReadPdo = true)
    {
        return array_map(static fn (array $row): object => (object) $row, $this->rows);
    }
}
