<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('children_id')->constrained('childrens')->cascadeOnDelete();
            $table->foreignId('level_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('in_progress');
            $table->unsignedInteger('elapsed_seconds')->default(0);
            $table->timestamp('active_since')->nullable();
            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('correct_answers')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['children_id', 'level_id', 'status']);
        });

        Schema::create('learning_attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('answer_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_correct')->nullable();
            $table->unsignedTinyInteger('hints_used')->default(0);
            $table->timestamps();
            $table->unique(['learning_attempt_id', 'question_id']);
        });

        Schema::create('learning_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('children_id')->constrained('childrens')->cascadeOnDelete();
            $table->foreignId('level_id')->constrained()->cascadeOnDelete();
            $table->foreignId('best_attempt_id')->nullable()->constrained('learning_attempts')->nullOnDelete();
            $table->unsignedSmallInteger('best_score')->default(0);
            $table->unsignedInteger('diamonds_awarded')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['children_id', 'level_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_progress');
        Schema::dropIfExists('learning_attempt_answers');
        Schema::dropIfExists('learning_attempts');
    }
};
