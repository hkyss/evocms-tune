<?php

declare(strict_types=1);

namespace hkyss\Tune\Tests\Unit;

use hkyss\Tune\Apply\Applier;
use hkyss\Tune\Apply\Statement;
use hkyss\Tune\Tests\Unit\Fake\ConnectionFake;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ApplierTest extends TestCase
{
    public function testStatementsWaitForTheirLocksALimitedTimeAndTheSessionGetsItsOwnBack(): void
    {
        $connection = new ConnectionFake();

        (new Applier($connection))->run($this->statements(), false);

        $this->assertSame(
            [
                'SET SESSION lock_wait_timeout = 30',
                'ALTER one',
                'ALTER two',
                'SET SESSION lock_wait_timeout = 31536000',
            ],
            $connection->executed
        );
    }

    public function testTheSessionGetsItsTimeoutBackWhenAStatementFails(): void
    {
        $connection = new ConnectionFake();
        $connection->failsOn = 'ALTER one';

        try {
            (new Applier($connection))->run($this->statements(), false);
            $this->fail('the failure was swallowed');
        } catch (RuntimeException) {
        }

        $this->assertSame(
            ['SET SESSION lock_wait_timeout = 30', 'ALTER one', 'SET SESSION lock_wait_timeout = 31536000'],
            $connection->executed
        );
    }

    /** @return list<Statement> */
    private function statements(): array
    {
        return [new Statement('ALTER one', true, 'evo_a'), new Statement('ALTER two', true, 'evo_a')];
    }
}
