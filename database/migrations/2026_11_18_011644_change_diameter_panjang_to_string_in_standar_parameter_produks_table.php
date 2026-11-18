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
        Schema::table('standar_parameter_produks', function (Blueprint $table) {
            $table->string('diameter', 191)->nullable()->change();
            $table->string('panjang', 191)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('standar_parameter_produks', function (Blueprint $table) {
            $table->decimal('diameter', 8, 2)->nullable()->change();
            $table->decimal('panjang', 8, 2)->nullable()->change();
        });
    }
};
