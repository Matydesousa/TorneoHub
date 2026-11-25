<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('document_number', 40)->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->date('birth_date')->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('category', 80)->nullable();
            $table->string('photo_path')->nullable();
            $table->string('document_path')->nullable();
            $table->string('document_status')->default('pending');
            $table->text('document_notes')->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'document_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
