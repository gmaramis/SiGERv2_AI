<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('newcommers', function (Blueprint $table): void {
            $table->string('jk', 10)->nullable();
            $table->string('tempat_lahir', 50)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('status_nikah', 50)->nullable();
            $table->string('pend_akhir', 50)->nullable();
            $table->string('is_time', 10)->default('Belum');
            $table->unsignedBigInteger('id_time')->nullable();
            $table->foreignId('converted_anggota_id')->nullable()->constrained('anggota')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('newcommers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('converted_anggota_id');
            $table->dropColumn([
                'jk', 'tempat_lahir', 'email', 'status_nikah', 'pend_akhir', 'is_time', 'id_time',
            ]);
        });
    }
};
