<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timed_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('discipline_id')->constrained('disciplines')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->dateTime('scheduled_at')->nullable();
            $table->unsignedInteger('raw_time_seconds')->nullable();
            $table->unsignedInteger('penalty_seconds')->default(0);
            $table->unsignedInteger('official_time_seconds')->nullable();
            $table->unsignedSmallInteger('rank_position')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_confirmed')->default(false);
            $table->timestamps();

            $table->unique(['discipline_id', 'team_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timed_records');
    }
};
