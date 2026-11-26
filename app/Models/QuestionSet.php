<?php

namespace App\Models;

use Database\Factories\QuestionSetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A Teacher's named question set of one class + subject (CLAUDE.md rule
 * 10.13), to build exams from again. It holds each question by its first
 * version (`firstVersions()`), never a copy — what is usable from it now
 * is worked out by QuestionSetService::usableQuestions().
 */
#[Fillable(['user_id', 'class_subject_id', 'name'])]
class QuestionSet extends Model
{
    /** @use HasFactory<QuestionSetFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    /**
     * The first version of each question kept in the set.
     */
    public function firstVersions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'question_set_items')->withTimestamps();
    }

    /**
     * The teacher's own sets of one class + subject, for a select — by name.
     *
     * @return array<int, string>
     */
    public static function optionsFor(User $teacher, int|string|null $classSubjectId): array
    {
        if (blank($classSubjectId)) {
            return [];
        }

        return self::query()
            ->where('user_id', $teacher->id)
            ->where('class_subject_id', $classSubjectId)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
