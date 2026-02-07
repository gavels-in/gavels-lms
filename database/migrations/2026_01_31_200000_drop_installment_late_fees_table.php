<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('installment_late_fees');
    }

    public function down(): void
    {
        // Late fee table permanently removed; no restore.
    }
};
