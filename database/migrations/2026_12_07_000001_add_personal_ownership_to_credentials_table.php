<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection();
        if (in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            $grammar = $connection->getQueryGrammar();
            $credentials = $grammar->wrapTable('credentials');
            $users = $grammar->wrapTable('users');

            // MySQL commits DDL independently, so install the ownership controls in one statement.
            $connection->statement("ALTER TABLE {$credentials}
                ADD COLUMN is_personal TINYINT(1) NOT NULL DEFAULT 0,
                ADD COLUMN owner_id BIGINT UNSIGNED NULL,
                ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1,
                ADD CONSTRAINT credentials_owner_id_foreign
                    FOREIGN KEY (owner_id) REFERENCES {$users} (id) ON DELETE SET NULL");

            return;
        }

        Schema::table('credentials', function (Blueprint $table) {
            $table->boolean('is_personal')->default(false);
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        if (DB::table('credentials')->where('is_personal', true)->exists()) {
            throw new \RuntimeException('Remove personal credentials before rolling back their ownership controls.');
        }

        $connection = DB::connection();
        if (in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            $credentials = $connection->getQueryGrammar()->wrapTable('credentials');
            $connection->statement("ALTER TABLE {$credentials}
                DROP FOREIGN KEY credentials_owner_id_foreign,
                DROP COLUMN owner_id, DROP COLUMN is_personal, DROP COLUMN is_active");

            return;
        }

        Schema::table('credentials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
            $table->dropColumn(['is_personal', 'is_active']);
        });
    }
};
