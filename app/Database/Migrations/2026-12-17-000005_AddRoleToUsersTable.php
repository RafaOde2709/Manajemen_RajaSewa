<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRoleToUsersTable extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('role', 'users')) {
            $this->forge->addColumn('users', [
                'role' => [
                    'type'       => 'ENUM',
                    'constraint' => ['owner', 'admin'],
                    'default'    => 'admin',
                    'null'       => false,
                    'after'      => 'username',
                ],
            ]);
        }

        // Preserve existing accounts: promote primary owner account idempotently
        $this->db->table('users')
            ->where('username', 'ahyar')
            ->update(['role' => 'owner']);
    }

    public function down()
    {
        if ($this->db->fieldExists('role', 'users')) {
            $this->forge->dropColumn('users', 'role');
        }
    }
}
