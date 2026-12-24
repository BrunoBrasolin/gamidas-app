<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The order the pros and the cons of a decision were dragged into. It
     * only compares items of the same side; ties follow the id, so existing
     * items stay in the order they were added.
     */
    public function up(): void
    {
        Schema::table('decision_items', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('comment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('decision_items', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
