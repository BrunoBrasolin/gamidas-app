<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The order the household dragged its decisions into. Signed, because a
     * new decision takes the place before the first one.
     */
    public function up(): void
    {
        Schema::table('decisions', function (Blueprint $table) {
            $table->integer('sort_order')->default(0)->after('title');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('decisions', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
