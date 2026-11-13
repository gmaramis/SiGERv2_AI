<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_update_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('submission_code', 32)->unique();
            $table->string('member_number', 50)->nullable()->index();
            $table->string('full_name');
            $table->string('church_area', 100)->nullable()->index();
            $table->string('phone', 20);
            $table->date('birth_date');
            $table->string('marital_status', 20);
            $table->date('marriage_date')->nullable();
            $table->string('spouse_name')->nullable();
            $table->boolean('has_children')->default(false);
            $table->json('children')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('privacy_consent')->default(false);
            $table->string('status', 20)->default('pending')->index();
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_update_submissions');
    }
};
