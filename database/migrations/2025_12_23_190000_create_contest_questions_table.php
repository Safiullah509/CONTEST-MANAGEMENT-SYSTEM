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
        Schema::create('contest_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contest_id')->constrained()->cascadeOnDelete();
            $table->string('question');
            $table->enum('type', ['single', 'multi', 'boolean']);
            $table->unsignedInteger('points')->default(1);
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index(['contest_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contest_questions');
    }
};
