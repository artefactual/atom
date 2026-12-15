<?php

use PHPUnit\Framework\TestCase;

/**
 * DDL statements (e.g. ALTER TABLE) make MySQL commit the current transaction
 * implicitly. Since PHP 8, PDO::commit() and PDO::rollBack() throw "There is
 * no active transaction" afterwards, which stopped upgrade-sql migrations.
 *
 * @internal
 *
 * @covers \PropelPDO
 */
class PropelPDOTest extends TestCase
{
    protected $connection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection = Propel::getConnection();

        // Creating or dropping a temporary table doesn't commit implicitly,
        // altering it does
        $this->connection->exec('CREATE TEMPORARY TABLE propel_pdo_test (id INT) ENGINE=InnoDB');
    }

    protected function tearDown(): void
    {
        $this->connection->exec('DROP TEMPORARY TABLE IF EXISTS propel_pdo_test');

        parent::tearDown();
    }

    public function testCommitAfterImplicitCommit()
    {
        $this->connection->beginTransaction();
        $this->connection->exec('ALTER TABLE propel_pdo_test ADD COLUMN name VARCHAR(10)');

        $this->assertFalse($this->connection->inTransaction());
        $this->assertTrue($this->connection->commit());
        $this->assertSame(0, $this->connection->getNestedTransactionCount());
    }

    public function testRollBackAfterImplicitCommit()
    {
        $this->connection->beginTransaction();
        $this->connection->exec('ALTER TABLE propel_pdo_test ADD COLUMN name VARCHAR(10)');

        $this->assertFalse($this->connection->inTransaction());
        $this->assertTrue($this->connection->rollBack());
        $this->assertSame(0, $this->connection->getNestedTransactionCount());
    }

    public function testForceRollBackAfterImplicitCommit()
    {
        $this->connection->beginTransaction();
        $this->connection->beginTransaction();
        $this->connection->exec('ALTER TABLE propel_pdo_test ADD COLUMN name VARCHAR(10)');

        $this->assertTrue($this->connection->forceRollBack());
        $this->assertSame(0, $this->connection->getNestedTransactionCount());
    }

    public function testCommitStillCommits()
    {
        $this->connection->beginTransaction();
        $this->connection->exec('INSERT INTO propel_pdo_test (id) VALUES (1)');

        $this->assertTrue($this->connection->commit());
        $this->assertFalse($this->connection->inTransaction());
        $this->assertEquals(1, $this->connection->query('SELECT COUNT(*) FROM propel_pdo_test')->fetchColumn());
    }

    public function testRollBackStillRollsBack()
    {
        $this->connection->beginTransaction();
        $this->connection->exec('INSERT INTO propel_pdo_test (id) VALUES (1)');

        $this->assertTrue($this->connection->rollBack());
        $this->assertEquals(0, $this->connection->query('SELECT COUNT(*) FROM propel_pdo_test')->fetchColumn());
    }
}
