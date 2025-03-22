<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Schema::create('jurnal_oikos', function (Blueprint $table) {
        //     $table->id();
        //     $table->foreignId('id_oikos');
        //     $table->date('tgl_jurnal');
        //     $table->boolean('a')->default(0);
        //     $table->boolean('b')->default(0);
        //     $table->string('c')->nullable();
        //     $table->string('d')->nullable();
        //     $table->string('e')->nullable();
        //     $table->enum('f', ['a', 'b', 'c', 'd', 'e', 'f'])->default('a');
        //     $table->boolean('kegiatan')->default(0);
        //     $table->string('alasan')->nullable();
        //     $table->timestamps();
        // });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jurnal_oikos');
    }
};
