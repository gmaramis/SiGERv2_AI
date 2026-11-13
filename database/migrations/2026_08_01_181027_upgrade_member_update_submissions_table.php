<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_update_submissions', function (Blueprint $table) {

            // ===========================
            // IDENTITAS
            // ===========================

            $table->string('nama')->nullable()->after('member_number');

            $table->enum('jk', [
                'Pria',
                'Wanita',
            ])->nullable()->after('nama');

            $table->string('tempat_lahir')->nullable()->after('jk');

            $table->text('alamat')->nullable()->after('birth_date');

            $table->string('email')->nullable()->after('phone');

            // ===========================
            // PEKERJAAN
            // ===========================

            $table->string('pekerjaan')->nullable()->after('email');

            $table->enum('pend_akhir', [
                'SD',
                'SMP',
                'SMA/SMK',
                'S-1',
                'S-2',
                'S-3',
            ])->nullable()->after('pekerjaan');

            // ===========================
            // TIME
            // ===========================

            $table->enum('is_time', [
                'Ya',
                'Belum',
            ])->default('Belum')->after('pend_akhir');

            $table->unsignedBigInteger('id_time')
                ->nullable()
                ->after('is_time');

            // ===========================
            // STATUS JEMAAT
            // ===========================

            $table->enum('stat_anggota', [
                'Jemaat Tetap',
                'Simpatisan',
            ])->nullable()->after('id_time');

            // ===========================
            // BAPTISAN
            // ===========================

            $table->enum('status_baptisan', [
                'Sudah',
                'Belum',
            ])->default('Belum')->after('stat_anggota');

            $table->date('tgl_baptisan')
                ->nullable()
                ->after('status_baptisan');

            // ===========================
            // PERNIKAHAN
            // ===========================

            $table->date('tgl_nikah')
                ->nullable()
                ->after('marriage_date');

            $table->string('nm_pasangan')
                ->nullable()
                ->after('tgl_nikah');
        });
    }

    public function down(): void
    {
        Schema::table('member_update_submissions', function (Blueprint $table) {

            $table->dropColumn([
                'nama',
                'jk',
                'tempat_lahir',
                'alamat',
                'email',
                'pekerjaan',
                'pend_akhir',
                'is_time',
                'id_time',
                'stat_anggota',
                'status_baptisan',
                'tgl_baptisan',
                'tgl_nikah',
                'nm_pasangan',
            ]);

        });
    }
};