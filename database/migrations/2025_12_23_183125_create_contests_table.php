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
        Schema::create('contests', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('access_level', ['normal', 'vip']);
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->string('prize')->nullable();
            $table->enum('status', ['draft', 'active', 'ended'])->default('draft');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['access_level', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contests');
    }
};
