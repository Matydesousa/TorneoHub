<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rosters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('discipline_id')->constrained('disciplines')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('participants')->cascadeOnDelete();
            $table->boolean('is_starter')->default(true);
            $table->unsignedSmallInteger('jersey_number')->nullable();
            $table->string('role_position', 80)->nullable();
            $table->timestamps();

            $table->unique(['discipline_id', 'participant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rosters');
    }
};
