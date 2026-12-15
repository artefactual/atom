<?php

use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @covers \QubitMigrate
 */
class QubitMigrateTest extends TestCase
{
    protected $connection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection = Propel::getConnection();
        $this->connection->exec(
            'CREATE TEMPORARY TABLE qubit_migrate_test (
                id INT,
                indexed INT,
                plain INT,
                KEY qubit_migrate_test_indexed (indexed)
            ) ENGINE=InnoDB'
        );
    }

    protected function tearDown(): void
    {
        $this->connection->exec('DROP TEMPORARY TABLE IF EXISTS qubit_migrate_test');

        parent::tearDown();
    }

    public function testDropColumnWithoutIndex()
    {
        QubitMigrate::dropColumn('qubit_migrate_test', 'plain');

        $this->assertSame(['id', 'indexed'], $this->getColumns());
    }

    public function testDropColumnWithIndex()
    {
        QubitMigrate::dropColumn('qubit_migrate_test', 'indexed');

        $this->assertSame(['id', 'plain'], $this->getColumns());
        $this->assertSame([], $this->connection->query('SHOW INDEX FROM qubit_migrate_test')->fetchAll());
    }

    protected function getColumns()
    {
        return $this->connection->query('SHOW COLUMNS FROM qubit_migrate_test')->fetchAll(PDO::FETCH_COLUMN);
    }
}
