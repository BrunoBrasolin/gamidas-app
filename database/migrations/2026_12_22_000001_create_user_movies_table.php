<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The movies each user marked as watched, wherever they watched them, by
     * their TMDB id. A movie may be in a tier (S to F) of the user's tier
     * list, in the order they arranged; without one it waits to be ranked.
     * What the lists show of a movie is kept here, so they never need TMDB.
     */
    public function up(): void
    {
        Schema::create('user_movies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('tmdb_id');
            $table->string('title', 255);
            $table->string('original_title', 255)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('poster_path', 255)->nullable();
            $table->char('tier', 1)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'tmdb_id']);
            $table->index(['user_id', 'tier', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_movies');
    }
};
