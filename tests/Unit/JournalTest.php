<?php

declare(strict_types=1);

namespace hkyss\Tune\Tests\Unit;

use hkyss\Tune\Apply\Statistics;
use hkyss\Tune\Record\Journal;
use hkyss\Tune\Tests\Unit\Fake\ConnectionFake;
use hkyss\Tune\Tests\Unit\Fake\SchemaFake;
use PHPUnit\Framework\TestCase;

class JournalTest extends TestCase
{
    public function testARecordedStatementNamesTheTableTheDatabaseHas(): void
    {
        $connection = new ConnectionFake();
        $connection->rows = [[
            'id' => 1,
            'rule_id' => 'content.wide',
            'table_name' => 'site_content',
            'applied_sql' => 'ALTER',
            'undo_sql' => '[{"sql":"ALTER","online":true,"guard":null}]',
            'applied_at' => 0,
        ]];

        $changes = (new Journal($connection, new SchemaFake([])))->entries(['site_content']);

        $this->assertSame(['evo_site_content'], Statistics::tablesOf($changes[0]->undo));
        $this->assertSame('site_content', $changes[0]->table);
    }
}
