<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Additive administration schema. Explicit migration only.
 * No accounts, credentials or access grants are created here.
 */
class Migration_Admin_credentials extends CI_Migration
{
    public function up()
    {
        $this->load->dbforge();
        $this->dbforge->add_field(array(
            'id' => array('type' => 'CHAR', 'constraint' => 64),
            'username' => array('type' => 'VARCHAR', 'constraint' => 128),
            'enabled' => array('type' => 'INT', 'default' => 0),
            'created_at' => array('type' => 'BIGINT'),
        ));
        $this->dbforge->add_key('id', TRUE);
        if (!$this->dbforge->create_table('admin_users', TRUE)) {
            throw new RuntimeException('Cannot create admin_users');
        }

        $this->dbforge->add_field(array(
            'credential_hash' => array('type' => 'CHAR', 'constraint' => 64),
            'user_id' => array('type' => 'CHAR', 'constraint' => 64),
            'credential_json' => array('type' => 'TEXT'),
            'created_at' => array('type' => 'BIGINT'),
            'last_used_at' => array('type' => 'BIGINT', 'null' => TRUE),
            'revoked_at' => array('type' => 'BIGINT', 'null' => TRUE),
        ));
        $this->dbforge->add_key('credential_hash', TRUE);
        $this->dbforge->add_key('user_id');
        if (!$this->dbforge->create_table('admin_credentials', TRUE)) {
            throw new RuntimeException('Cannot create admin_credentials');
        }

        $this->dbforge->add_field(array(
            'id' => array('type' => 'CHAR', 'constraint' => 64),
            'user_id' => array('type' => 'CHAR', 'constraint' => 64, 'null' => TRUE),
            'event' => array('type' => 'VARCHAR', 'constraint' => 64),
            'occurred_at' => array('type' => 'BIGINT'),
        ));
        $this->dbforge->add_key('id', TRUE);
        $this->dbforge->add_key('occurred_at');
        if (!$this->dbforge->create_table('admin_audit_log', TRUE)) {
            throw new RuntimeException('Cannot create admin_audit_log');
        }
    }

    public function down()
    {
        // Never silently erase administrator credentials or audit history.
        throw new RuntimeException('Automatic destructive rollback is disabled; use an approved recovery procedure.');
    }
}
