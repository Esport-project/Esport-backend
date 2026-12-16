<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('competitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->restrictOnDelete();
            $table->foreignId('organizer_id')->constrained('users')->restrictOnDelete();
            $table->string('name');
            $table->string('format');
            $table->string('status')->default('draft');
            $table->unsignedSmallInteger('min_teams');
            $table->unsignedSmallInteger('max_teams');
            $table->dateTime('registration_ends_at');
            $table->dateTime('starts_at');
            $table->json('rules')->nullable();
            $table->timestamps();
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('competitions');
    }
};
