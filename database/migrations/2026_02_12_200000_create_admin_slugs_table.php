<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admin_slugs')) {
            Schema::create('admin_slugs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admin_id')->unique()->constrained('users')->onDelete('cascade');
                $table->string('slug', 150)->unique();
                $table->timestamps();
            });
        }

        // Backfill existing admins
        $admins = DB::table('users')
            ->select(['id', 'name'])
            ->where('role', 'admin')
            ->orderBy('id')
            ->get();

        foreach ($admins as $admin) {
            $adminId = (int) ($admin->id ?? 0);
            if ($adminId <= 0) {
                continue;
            }

            $exists = DB::table('admin_slugs')->where('admin_id', $adminId)->exists();
            if ($exists) {
                continue;
            }

            $base = Str::slug((string) ($admin->name ?? ''), '-');
            $base = $base !== '' ? $base : 'admin-' . $adminId;
            $slug = $base;
            $i = 2;

            while (DB::table('admin_slugs')->where('slug', $slug)->exists()) {
                $slug = $base . '-' . $i;
                $i++;
            }

            DB::table('admin_slugs')->insert([
                'admin_id' => $adminId,
                'slug' => $slug,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_slugs');
    }
};
