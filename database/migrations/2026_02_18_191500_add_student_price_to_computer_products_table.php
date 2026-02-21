<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('computer_products', function (Blueprint $table) {
            $table->decimal('student_price', 10, 2)->nullable()->after('price');
        });

        DB::table('computer_products')
            ->whereNull('student_price')
            ->update([
                'student_price' => DB::raw('price'),
            ]);
    }

    public function down(): void
    {
        Schema::table('computer_products', function (Blueprint $table) {
            $table->dropColumn('student_price');
        });
    }
};
