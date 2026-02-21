<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'admission_session_id')) {
                    $table->foreignId('admission_session_id')
                        ->nullable()
                        ->after('admin_id')
                        ->constrained('admission_sessions')
                        ->nullOnDelete();

                    $table->index(['admin_id', 'admission_session_id'], 'users_admin_admission_session_index');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'admission_session_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex('users_admin_admission_session_index');
                $table->dropConstrainedForeignId('admission_session_id');
            });
        }
    }
};
