<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_report_id')->constrained('match_reports')->cascadeOnDelete();
            $table->foreignId('disputed_by_team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('disputed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('comment');
            $table->text('resolution_comment')->nullable();
            $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();

            $table->unique('match_report_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disputes');
    }
};