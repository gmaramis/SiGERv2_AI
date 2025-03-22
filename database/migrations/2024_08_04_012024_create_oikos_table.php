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
        // Schema::create('oikos', function (Blueprint $table) {
        //     $table->id();
        //     $table->foreignId('id_user');
        //     $table->string('nama');
        //     $table->enum('pergumulan', ['a', 'b', 'c', 'd', 'e'])->default('a');
        //     $table->string('dll')->nullable();
        //     $table->timestamps();
        // });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('oikos');
    }
};
