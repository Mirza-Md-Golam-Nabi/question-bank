<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A Teacher's question sets (QuestionSetService): named collections of
 * questions of one class + subject, kept to build exams from again. Each
 * question is kept by its first version's id, so the set follows the
 * question through its edits — what goes on an exam is always its current
 * version, worked out when used.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_subject_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->index(['user_id', 'class_subject_id']);
        });

        Schema::create('question_set_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_set_id')->constrained()->cascadeOnDelete();
            // The question's first version (questions.parent_id ?? questions.id).
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['question_set_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_set_items');
        Schema::dropIfExists('question_sets');
    }
};
