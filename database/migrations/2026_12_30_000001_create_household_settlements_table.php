<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The settlement of a month ("Acerto do mês"): what each member owes the
     * other on the household expenses of a month is netted into one payment,
     * and the expenses it covers point at it.
     */
    public function up(): void
    {
        Schema::create('household_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->date('month');
            $table->foreignId('payer_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receiver_user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->timestamps();

            $table->index(['household_id', 'month']);
        });

        Schema::table('expense_occurrences', function (Blueprint $table) {
            $table->foreignId('household_settlement_id')
                ->nullable()
                ->after('paid_by_user_id')
                ->constrained()
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expense_occurrences', function (Blueprint $table) {
            $table->dropConstrainedForeignId('household_settlement_id');
        });

        Schema::dropIfExists('household_settlements');
    }
};
