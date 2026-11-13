<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_progressions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('anggota_id')->nullable()->index();
            $table->unsignedBigInteger('newcomer_id')->nullable()->index();
            $table->string('nama');
            $table->string('from_status', 30);
            $table->string('to_status', 30);
            $table->unsignedInteger('present_sessions');
            $table->unsignedInteger('window_days');
            $table->string('reason');
            $table->timestamp('promoted_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_progressions');
    }
};
