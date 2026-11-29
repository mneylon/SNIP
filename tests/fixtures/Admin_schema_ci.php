<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Copied into the controller directory only in disposable CI.
class Admin_schema_ci extends CI_Controller
{
    public function index()
    {
        if (!$this->input->is_cli_request() || getenv('SNIP_SCHEMA_CI') !== '1' || ENVIRONMENT !== 'testing') {
            show_404();
            return;
        }
        try {
            $this->db->db_debug = FALSE;
            $this->check($this->db->database === 'snip' && $this->db->dbprefix === 'ci_', 'Unexpected test database');
            $this->load->dbforge();
            $this->dbforge->add_field(array('id' => array('type'=>'INT'), 'raw'=>array('type'=>'TEXT')));
            $this->dbforge->add_key('id', TRUE);
            $this->check($this->dbforge->create_table('pastes', TRUE), 'Fixture table creation failed');
            $this->check($this->db->insert('pastes', array('id'=>1,'raw'=>'synthetic historical paste')), 'Fixture insert failed');
            $this->config->set_item('migration_enabled', TRUE);
            $this->load->library('migration');
            $this->check($this->migration->version(20261129000001) !== FALSE, 'Migration failed');
            $this->check($this->migration->version(20261129000001) !== FALSE, 'Repeat migration failed');
            foreach (array('admin_users','admin_credentials','admin_audit_log') as $table) {
                $this->check($this->db->table_exists('ci_'.$table), 'Missing prefixed table '.$table);
                $this->check(!$this->db->table_exists($table), 'Unexpected unprefixed table');
                $this->check($this->db->count_all($table) === 0, 'Unexpected initial rows');
            }
            $this->check($this->db->get_where('pastes', array('id'=>1))->row()->raw === 'synthetic historical paste', 'Historical fixture changed');
            $id = str_repeat('a',64);
            $this->check($this->db->insert('admin_users', array('id'=>$id,'username'=>'synthetic','created_at'=>1)), 'User insert failed');
            $this->check((int)$this->db->get_where('admin_users',array('id'=>$id))->row()->enabled === 0, 'Account not disabled');
            foreach (array('b','c') as $key) {
                $this->check($this->db->insert('admin_credentials', array('credential_hash'=>str_repeat($key,64),'user_id'=>$id,'credential_json'=>'{}','created_at'=>1)), 'Credential fixture insert failed');
            }
            $this->check($this->db->where('user_id',$id)->count_all_results('admin_credentials') === 2, 'Multiple credentials failed');
            $duplicate = $this->db->insert('admin_credentials',array('credential_hash'=>str_repeat('b',64),'user_id'=>$id,'credential_json'=>'{}','created_at'=>1));
            $this->check($duplicate === FALSE && (int)$this->db->error()['code'] === 1062, 'Duplicate credential not rejected');
            $this->check($this->db->where('credential_hash',str_repeat('b',64))->update('admin_credentials',array('revoked_at'=>2)), 'Revocation update failed');
            $this->check((int)$this->db->get_where('admin_credentials',array('credential_hash'=>str_repeat('b',64)))->row()->revoked_at === 2, 'Revocation not persisted');
            echo "PASS: MariaDB schema integration\n";
            exit(0);
        } catch (Throwable $e) {
            fwrite(STDERR, "FAIL: ".$e->getMessage()."\n");
            exit(1);
        }
    }
    private function check($condition, $message)
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }
}
