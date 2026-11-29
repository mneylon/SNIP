<?php
// Isolated migration contract test: no live database or credentials.
define('BASEPATH', __DIR__);
class CI_Migration
{
    public $load;
    public $dbforge;
}
class TestForge
{
    public array $tables = [];
    private array $fields = [];
    private array $keys = [];
    public function add_field(array $fields): void { $this->fields = $fields; }
    public function add_key(string $field, bool $primary = false): void { $this->keys[$field] = $primary; }
    public function create_table(string $name, bool $ifNotExists): bool
    {
        if (!isset($this->tables[$name])) {
            $this->tables[$name] = ['fields' => $this->fields, 'keys' => $this->keys];
        }
        $this->fields = [];
        $this->keys = [];
        return true;
    }
}
class TestLoader
{
    public function dbforge(): void {}
}
require __DIR__.'/../htdocs/application/migrations/20261129000001_admin_credentials.php';
$migration = new Migration_Admin_credentials();
$migration->load = new TestLoader();
$migration->dbforge = new TestForge();
$migration->up();
$tables = $migration->dbforge->tables;
function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
check(array_keys($tables) === ['admin_users', 'admin_credentials', 'admin_audit_log'], 'Unexpected schema scope');
check($tables['admin_users']['fields']['enabled']['default'] === 0, 'Accounts must default disabled');
check($tables['admin_credentials']['keys']['credential_hash'] === true, 'Credential hash must be unique');
check(isset($tables['admin_credentials']['fields']['revoked_at']), 'Missing revocation field');
$migration->up();
check($tables === $migration->dbforge->tables, 'Repeat migration changed schema definition');
$blocked = false;
try { $migration->down(); } catch (RuntimeException $exception) { $blocked = true; }
check($blocked, 'Destructive rollback was not blocked');
echo "PASS: additive schema contract (mock DBForge; real database not exercised)\n";
