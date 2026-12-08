<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retention_policies', function (Blueprint $table) {
            $table->id();
            $table->string('category_key', 64)->unique();
            $table->string('category_name', 140);
            $table->string('legal_basis', 120);
            $table->string('statutory_reference', 160)->nullable();
            $table->unsignedInteger('retention_days')->default(0); // 0 = immediate erasure on request/withdrawal
            $table->boolean('applies_post_exit')->default(false);
            $table->boolean('blocks_erasure_during_period')->default(false);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('data_subject_requests', function (Blueprint $table) {
            $table->string('record_category', 64)->default('all_records')->after('request_type');
        });
    }

    public function down(): void
    {
        Schema::table('data_subject_requests', function (Blueprint $table) {
            $table->dropColumn('record_category');
        });
        Schema::dropIfExists('retention_policies');
    }
};
