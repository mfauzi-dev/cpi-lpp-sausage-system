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
            $table->dropColumn('sampling_ke');
            $table->unique('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('standar_parameter_produks', function (Blueprint $table) {
            $table->dropUnique(['standar_parameter_produks_product_id_unique']);
            $table->unsignedTinyInteger('sampling_ke')->after('product_id');
        });
    }
};
