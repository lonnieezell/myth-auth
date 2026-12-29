<?php

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Forge;
use CodeIgniter\Database\MigrationRunner;
use CodeIgniter\Exceptions\RuntimeException;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Config\Migrations;
use Myth\Auth\Database\Migrations\CreateAuthTables;

/**
 * The migration must not touch a `users` table that is not its own.
 *
 * @internal
 */
final class MigrationTest extends CIUnitTestCase
{
    private BaseConnection $connection;
    private Forge $forge;

    protected function setUp(): void
    {
        parent::setUp();

        // A database of its own, so that the other tests are not affected
        $this->connection = Database::connect([
            'DBDriver'    => 'SQLite3',
            'database'    => ':memory:',
            'DBPrefix'    => 'db_',
            'DBDebug'     => true,
            'foreignKeys' => true,
        ], false);
        $this->forge = Database::forge($this->connection);

        require_once __DIR__ . '/../../src/Database/Migrations/2017-11-20-223112_create_auth_tables.php';
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->connection->close();
    }

    public function testCreatesTablesInEmptyDatabase()
    {
        $this->migration()->up();

        $this->assertTrue($this->connection->tableExists('db_users', false));
        $this->assertTrue($this->connection->tableExists('db_auth_users_permissions', false));
    }

    public function testStopsWhenUsersTableLacksFields()
    {
        $this->createOtherUsersTable();

        try {
            $this->migration()->up();
            $this->fail('The migration did not stop.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('"users" table already exists', $e->getMessage());
            $this->assertStringContainsString('email, username, password_hash', $e->getMessage());
        }

        // Nothing was created
        $this->assertFalse($this->connection->tableExists('db_auth_logins', false));
    }

    /**
     * `auth:publish` copies the migration into the application. With
     * `migrate --all` both run, and the copy may have more fields.
     */
    public function testAcceptsUsersTableWithMoreFields()
    {
        $this->migration()->up();
        $this->forge->addColumn('users', ['phone' => ['type' => 'varchar', 'constraint' => 20, 'null' => true]]);

        $this->migration()->up();

        $this->assertContains('phone', $this->connection->getFieldNames('users'));
    }

    /**
     * A migration that ran is undone by a rollback, which drops `users`.
     */
    public function testRollbackKeepsOtherUsersTable()
    {
        $this->createOtherUsersTable();
        $this->connection->table('users')->insert(['name' => 'Jane']);

        $config          = new Migrations();
        $config->enabled = true;
        $runner          = new MigrationRunner($config, $this->connection);
        $runner->setSilent(false)->setNamespace('Myth\Auth');

        try {
            $runner->latest();
        } catch (RuntimeException) {
            // The message is checked above
        }
        $runner->regress(0);

        $this->assertTrue($this->connection->tableExists('db_users', false));
        $this->assertSame(1, $this->connection->table('users')->countAllResults());
    }

    private function migration(): CreateAuthTables
    {
        return new CreateAuthTables($this->forge);
    }

    private function createOtherUsersTable(): void
    {
        $this->forge->addField([
            'id'   => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name' => ['type' => 'varchar', 'constraint' => 50],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('users');
    }
}
