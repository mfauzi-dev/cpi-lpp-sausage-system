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
        Schema::table('monitoring_line_basos', function (Blueprint $table) {
            $table->string('parameter_pemasakan_suhu_air', 191)->nullable()->change();
            $table->string('parameter_pemasakan_suhu_produk', 191)->nullable()->change();
            $table->string('suhu_produk_matang', 191)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('monitoring_line_basos', function (Blueprint $table) {
            $table->decimal('parameter_pemasakan_suhu_air', 8, 2)->nullable()->change();
            $table->decimal('parameter_pemasakan_suhu_produk', 8, 2)->nullable()->change();
            $table->decimal('suhu_produk_matang', 8, 2)->nullable()->change();
        });
    }
};
