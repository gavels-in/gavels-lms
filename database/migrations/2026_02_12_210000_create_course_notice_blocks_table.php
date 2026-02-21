<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_notice_blocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->index();
            $table->unsignedBigInteger('course_id')->index();
            $table->unsignedTinyInteger('block_position');
            $table->string('title', 60);
            $table->string('short_description', 200);
            $table->string('bg_color', 20)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->unsignedTinyInteger('is_deleted')->default(0)->index();
            $table->timestamps();

            $table->unique(['admin_id', 'course_id', 'block_position', 'is_deleted'], 'cnb_unique_pos_not_deleted');

            $table->index(['admin_id', 'course_id', 'status', 'is_deleted'], 'cnb_lookup_admin_course_status');

            $table->foreign('admin_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('course_id')->references('id')->on('courses')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_notice_blocks');
    }
};
