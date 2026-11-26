<?php

namespace App\Services;

use App\Models\ClassSubject;
use App\Models\Exam;
use App\Models\Question;
use App\Models\QuestionSet;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * A Teacher's question sets (CLAUDE.md rule 10.13): questions of one class
 * + subject kept under a name, to build exams from again without picking
 * them chapter by chapter each time. The only place their rules live.
 *
 * A set keeps references, never copies: each question by its first
 * version's id. What can be used from it is worked out when it is used —
 * the current version of each, if the teacher may still put it on an exam
 * (TeacherExamBuilder::selectableQuestions()). A question being edited and
 * not approved again, rejected, or held by the duplicate check is left out
 * meanwhile, and comes back once usable again; someone else's pending
 * version is never shown.
 */
class QuestionSetService
{
    /**
     * A technical guard against an oversized set — as many as one exam can
     * hold, since a set is used to build one.
     */
    public const MAX_QUESTIONS = TeacherExamBuilder::MAX_QUESTIONS;

    public function __construct(
        private readonly TeacherExamBuilder $builder,
        private readonly ExamRepeater $repeater,
    ) {}

    /**
     * Saves the questions among `$questionIds` the teacher may use, of the
     * given class + subject, into `$into` — or into a new set named `$name`.
     * A question already in the set is kept once.
     *
     * @param  array<int, mixed>  $questionIds
     *
     * @throws ValidationException
     */
    public function save(User $teacher, ClassSubject $classSubject, array $questionIds, ?QuestionSet $into = null, ?string $name = null): QuestionSet
    {
        if (! $teacher->role->keepsQuestionSets()) {
            $this->fail(__('Only a teacher can keep question sets.'));
        }

        if ($into) {
            $this->ensureOwns($into, $teacher);

            if ($into->class_subject_id !== $classSubject->id) {
                $this->fail(__('A question set holds the questions of one class and subject only.'));
            }
        }

        $name = trim((string) $name);

        if (! $into && $name === '') {
            $this->fail(__('Give the question set a name.'));
        }

        $firstVersionIds = $this->builder->selectableQuestions($teacher, $classSubject, $questionIds)
            ->map(fn (Question $question): int => $question->firstVersionId())
            ->unique()
            ->values();

        if ($firstVersionIds->isEmpty()) {
            $this->fail(__('None of these questions can be saved to a question set.'));
        }

        $alreadyIn = $into ? $into->firstVersions()->pluck('questions.id') : collect();

        if ($alreadyIn->merge($firstVersionIds)->unique()->count() > self::MAX_QUESTIONS) {
            $this->fail(__('A question set can have at most :max questions.', ['max' => self::MAX_QUESTIONS]));
        }

        $set = DB::transaction(function () use ($teacher, $classSubject, $into, $name, $firstVersionIds): QuestionSet {
            $set = $into ?? QuestionSet::create([
                'user_id' => $teacher->id,
                'class_subject_id' => $classSubject->id,
                'name' => mb_substr($name, 0, 255),
            ]);

            $set->firstVersions()->syncWithoutDetaching($firstVersionIds->all());
            $set->touch();

            return $set;
        });

        Log::info('Questions saved to a question set', ['question_set_id' => $set->id, 'questions' => $firstVersionIds->count(), 'by' => $teacher->id]);

        return $set;
    }

    /**
     * Saves the questions of one of the teacher's exams to a set — each as
     * its current version, if still usable (as "Take again" would put it
     * on a new exam). Not a past paper's exam: its questions are the
     * paper's (CLAUDE.md rule 5.4).
     *
     * @throws ValidationException
     */
    public function saveFromExam(Exam $exam, User $teacher, ?QuestionSet $into = null, ?string $name = null): QuestionSet
    {
        if (! $this->canSaveFromExam($exam, $teacher)) {
            $this->fail(__("This exam's questions cannot be saved to a question set."));
        }

        return $this->save($teacher, $exam->classSubject, $this->repeater->preview($exam, $teacher)['questionIds'], $into, $name);
    }

    public function canSaveFromExam(Exam $exam, User $teacher): bool
    {
        return $teacher->role->keepsQuestionSets()
            && ! $exam->isPastPaper()
            && $this->repeater->canRepeat($exam, $teacher);
    }

    /**
     * What the teacher can put on an exam from the set now: the current
     * version of each of its questions, if still usable — in paper order.
     *
     * @return Collection<int, Question>
     */
    public function usableQuestions(QuestionSet $set, User $teacher): Collection
    {
        $this->ensureOwns($set, $teacher);

        return $this->builder->selectableQuestions(
            $teacher,
            $set->classSubject,
            Question::currentVersionIdsOf($set->firstVersions()->pluck('questions.id')),
        );
    }

    /**
     * Takes a question out of the set — given as any of its versions.
     */
    public function remove(QuestionSet $set, User $teacher, int $questionId): void
    {
        $this->ensureOwns($set, $teacher);

        $question = Question::query()->find($questionId, ['id', 'parent_id']);

        $set->firstVersions()->detach($question?->firstVersionId() ?? $questionId);
        $set->touch();
    }

    /**
     * @throws ValidationException
     */
    public function rename(QuestionSet $set, User $teacher, string $name): QuestionSet
    {
        $this->ensureOwns($set, $teacher);

        $name = trim($name);

        if ($name === '') {
            $this->fail(__('Give the question set a name.'));
        }

        $set->update(['name' => mb_substr($name, 0, 255)]);

        return $set;
    }

    private function ensureOwns(QuestionSet $set, User $teacher): void
    {
        if ($set->user_id !== $teacher->id) {
            $this->fail(__('This question set is not yours.'));
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['question_set' => $message]);
    }
}
