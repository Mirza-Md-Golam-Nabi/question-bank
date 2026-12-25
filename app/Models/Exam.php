<?php

namespace App\Models;

use App\Enums\ExamDeliveryMode;
use App\Enums\ExamStatus;
use App\Enums\ExamType;
use App\Enums\GenerationMode;
use App\Enums\Locale;
use App\Enums\NoAnswerMarking;
use App\Enums\OmrIdentity;
use App\Enums\QuestionType;
use App\Enums\UserRole;
use App\Models\Concerns\FiltersByMonth;
use App\Services\QuestionDifficultyTracker;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'title', 'created_by', 'subscription_id', 'exam_type', 'generation_mode', 'delivery_mode', 'subject_id', 'class_subject_id', 'board_question_paper_id',
    'duration_minutes', 'start_time', 'end_time', 'total_marks', 'mcq_marks', 'negative_marks', 'no_answer_marking', 'max_participants', 'status',
    'share_token', 'link_expires_at', 'is_link_active', 'answers_released_at', 'answers_release_at',
    'answer_key', 'omr_identity',
])]
class Exam extends Model
{
    use FiltersByMonth;
    use HasFactory;

    /**
     * What an attempt is scored out of, in SQL over `exams` — scoredMarks().
     */
    public const SCORED_MARKS_SQL = 'coalesce(exams.mcq_marks, exams.total_marks)';

    /**
     * Mirrors the column defaults, so a freshly created (not yet reloaded)
     * exam already knows its delivery mode and that its link is on.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'delivery_mode' => ExamDeliveryMode::Online->value,
        'is_link_active' => true,
        'no_answer_marking' => NoAnswerMarking::Excluded->value,
        'omr_identity' => OmrIdentity::Roll->value,
    ];

    protected function casts(): array
    {
        return [
            'exam_type' => ExamType::class,
            'generation_mode' => GenerationMode::class,
            'delivery_mode' => ExamDeliveryMode::class,
            'status' => ExamStatus::class,
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'link_expires_at' => 'datetime',
            'is_link_active' => 'boolean',
            'answers_released_at' => 'datetime',
            'answers_release_at' => 'datetime',
            'negative_marks' => 'float',
            'no_answer_marking' => NoAnswerMarking::class,
            'max_participants' => 'integer',
            'omr_questions' => 'integer',
            'answer_key' => 'array',
            'omr_identity' => OmrIdentity::class,
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Whether a School set this exam for its own students — whose share
     * link then takes the School's entry form (class, section, roll, name)
     * instead of a login or a guest's name (CLAUDE.md rule 12).
     */
    public function isSchoolExam(): bool
    {
        return $this->creator?->role === UserRole::School;
    }

    /**
     * The subscription this exam was counted against; none when the free
     * plan allowed it.
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'exam_questions')
            // Every view of an exam shows a shared stimulus above its MCQs.
            ->with('stimulus')
            ->withPivot('marks_override', 'order_index')
            ->orderByPivot('order_index');
    }

    /**
     * The questions a student actually sees on the share-link. An
     * "Online + Offline" exam keeps its CQ questions for the printed paper
     * only (CLAUDE.md rule 10), so they are left out here.
     *
     * Depends on this exam's own delivery_mode, so it can't be eager-loaded
     * — read it off a loaded Exam (`$exam->onlineQuestions`).
     */
    public function onlineQuestions(): BelongsToMany
    {
        return $this->questions()->when(
            $this->delivery_mode === ExamDeliveryMode::Both,
            fn (Builder $query) => $query->where('questions.question_type', QuestionType::Mcq),
        );
    }

    /**
     * The past paper MCQs on a practice exam of the student's mistakes,
     * which can hold them beside the question bank's (CLAUDE.md rule 5.4) —
     * each knowing its paper, for its "where it came from" label. No other
     * exam has any.
     */
    public function boardMcqQuestions(): BelongsToMany
    {
        return $this->belongsToMany(BoardMcqQuestion::class, 'exam_board_mcq_questions')
            ->with(['stimulus', 'boardQuestionPaper.board'])
            ->withPivot('order_index')
            ->withTimestamps()
            ->orderByPivot('order_index');
    }

    /**
     * Whether this exam may hold past paper MCQs one by one — only a
     * practice exam of mistakes does.
     */
    public function holdsPaperQuestions(): bool
    {
        return $this->generation_mode === GenerationMode::Mistakes;
    }

    /**
     * The past paper this exam is, whole — its questions are the paper's,
     * never the question pool's (CLAUDE.md rule 5).
     */
    public function boardQuestionPaper(): BelongsTo
    {
        return $this->belongsTo(BoardQuestionPaper::class);
    }

    public function isPastPaper(): bool
    {
        return $this->board_question_paper_id !== null;
    }

    /**
     * What an exam paper is headed with: its subject, or — for an admission
     * paper, which has none — where the paper is from.
     */
    public function heading(): string
    {
        return $this->subject?->display_name
            ?? $this->boardQuestionPaper?->board?->display_name
            ?? $this->title;
    }

    /**
     * Where an attempt's answer says which question it answers: a past
     * paper's MCQ or a question-bank question.
     */
    public function answerColumn(): string
    {
        return $this->isPastPaper() ? 'board_mcq_question_id' : 'question_id';
    }

    /**
     * What is sat online, whichever kind of exam this is: a past paper's
     * MCQs (each knowing its paper, for its "where it came from" label) or
     * the exam's online questions. The one list the exam page, the answers
     * kept and the grading all go by. A practice exam of mistakes has both
     * kinds, in the order they were drawn.
     *
     * @return EloquentCollection<int, Question|BoardMcqQuestion>
     */
    public function onlineItems(): EloquentCollection
    {
        if ($this->isQuestionless()) {
            return $this->answerKeyQuestions();
        }

        if ($this->holdsPaperQuestions()) {
            return $this->ownRelation('onlineQuestions')
                ->concat($this->ownRelation('boardMcqQuestions'))
                ->sortBy(fn (Model $question): int => (int) $question->pivot->order_index)
                ->values();
        }

        if (! $this->isPastPaper()) {
            return $this->ownRelation('onlineQuestions');
        }

        $paper = $this->boardQuestionPaper;

        return $paper->mcqQuestions->each->setRelation('boardQuestionPaper', $paper);
    }

    /**
     * A relation of this one exam, loaded once and kept. onlineQuestions()
     * depends on this exam's delivery mode, so it can't be eager loaded
     * for a list of exams; reading it here, on purpose, is not the lazy
     * loading Model::preventLazyLoading() guards against.
     */
    private function ownRelation(string $relation): EloquentCollection
    {
        if (! $this->relationLoaded($relation)) {
            $this->setRelation($relation, $this->{$relation}()->get());
        }

        return $this->getRelation($relation);
    }

    /**
     * Everything on the printed paper: the MCQs and then the CQs.
     *
     * @return EloquentCollection<int, Question|BoardMcqQuestion|BoardCqQuestion>
     */
    public function printedItems(): EloquentCollection
    {
        if ($this->isQuestionless()) {
            return $this->answerKeyQuestions();
        }

        if (! $this->isPastPaper()) {
            return $this->questions->loadMissing('cqParts');
        }

        // Under the name the shared question views read the parts by.
        $paper = $this->boardQuestionPaper->loadMissing('cqQuestions.cqParts');

        return $this->onlineItems()->concat(
            $paper->cqQuestions->each->setRelation('boardQuestionPaper', $paper),
        );
    }

    /**
     * Whether this is an OMR check (CLAUDE.md rule 10.12): no questions,
     * only an answer key the teacher typed in, to check students' OMR
     * sheets of a paper made outside the system.
     */
    public function isOmrCheck(): bool
    {
        return $this->exam_type === ExamType::OmrCheck;
    }

    /**
     * Whether this is a blank OMR sheet (CLAUDE.md rule 10.12): only rows to
     * print, no answer key — printed in bulk and scanned on any of its
     * owner's OMR checks (OmrSheet::scannerLayout()), never on its own.
     */
    public function isBlankOmrSheet(): bool
    {
        return $this->exam_type === ExamType::BlankOmrSheet;
    }

    /**
     * Whether this has no questions of its own, only OMR sheet rows made
     * from `answer_key` (answerKeyQuestions()) — an OMR check or a blank
     * OMR sheet.
     */
    public function isQuestionless(): bool
    {
        return in_array($this->exam_type, ExamType::questionless(), true);
    }

    /**
     * Everything but OMR checks and blank OMR sheets: the exams with
     * questions, which the exams list and dashboards show.
     */
    public function scopeExceptQuestionless(Builder $query): Builder
    {
        return $query->whereNotIn('exam_type', ExamType::questionless());
    }

    /**
     * An OMR check's answer key: how many options each question has, the
     * marks of a right answer, how many questions there are, and each
     * question's right option (0 = the first), question 1 first. A blank
     * OMR sheet keeps only how many questions and options — no answers.
     *
     * @return array{options: int, marks: float, questions: int, answers: list<int>}
     */
    public function answerKey(): array
    {
        $key = (array) $this->answer_key;
        $answers = array_map('intval', array_values((array) ($key['answers'] ?? [])));

        return [
            'options' => (int) ($key['options'] ?? 4),
            'marks' => (float) ($key['marks'] ?? 1),
            'questions' => $answers !== [] ? count($answers) : (int) ($key['questions'] ?? 0),
            'answers' => $answers,
        ];
    }

    /**
     * An OMR check's questions, made from its answer key — what its sheet,
     * the answers kept and the grading go by, as any exam's MCQ. A blank
     * OMR sheet's have no right option.
     *
     * @return EloquentCollection<int, AnswerKeyQuestion>
     */
    public function answerKeyQuestions(): EloquentCollection
    {
        $key = $this->answerKey();

        return new EloquentCollection(array_map(
            fn (int $number): AnswerKeyQuestion => AnswerKeyQuestion::numbered($number, $key['options'], $key['answers'][$number - 1] ?? null, $key['marks']),
            $key['questions'] > 0 ? range(1, $key['questions']) : [],
        ));
    }

    /**
     * Whether this is a past paper's MCQ the paper itself says has no
     * correct answer — such a question is never judged right or wrong
     * (CLAUDE.md rule 5.7). A question-bank MCQ always has its answer.
     */
    public function isWithoutCorrectAnswer(Model $question): bool
    {
        return $question instanceof BoardMcqQuestion && ! $question->hasCorrectAnswer();
    }

    /**
     * What these questions are worth on this exam — the one sum behind the
     * exam's total and the printed paper's. A question without a correct
     * answer counts only when its marks go to everyone.
     *
     * @param  Collection<int, Model>  $questions
     */
    public function marksOf(Collection $questions): float
    {
        return (float) $questions
            ->reject(fn (Model $question): bool => $this->no_answer_marking === NoAnswerMarking::Excluded && $this->isWithoutCorrectAnswer($question))
            ->sum(fn (Model $question) => $question->pivot?->marks_override ?? $question->marks);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /**
     * Exams created by a given user this calendar month, scoped to one
     * exam_type — the single query CLAUDE.md rule 7's monthly free-limit
     * check is built on (Teacher exams and Student self-practice exams
     * count separately, but Auto-Generate/Manual self-practice count together
     * since neither filters on generation_mode).
     */
    public function scopeCreatedThisMonthBy(Builder $query, User $user, ExamType $examType): Builder
    {
        return $query->createdInMonthBy($user, $examType, now());
    }

    /**
     * One creator's exams of a type made in the calendar month `$month`
     * falls in — what the monthly limit counts.
     */
    public function scopeCreatedInMonthBy(Builder $query, User $user, ExamType $examType, CarbonInterface $month): Builder
    {
        return $query->where('created_by', $user->id)
            ->where('exam_type', $examType)
            ->inMonth($month);
    }

    /**
     * The published exam behind a share link, whether or not the link still
     * takes new attempts — a closed link keeps showing results.
     */
    public static function findPublishedByShareToken(string $shareToken): ?self
    {
        return self::query()
            ->where('share_token', $shareToken)
            ->where('status', ExamStatus::Published)
            ->first();
    }

    /**
     * The link students open to sit this exam — null until it is published,
     * since only then does it get a share token.
     */
    public function shareUrl(): ?string
    {
        return $this->share_token ? route('guest-exam.show', $this->share_token) : null;
    }

    /**
     * Set (or, with null, remove) the exam's end time — the moment after
     * which the share link stops taking new attempts by itself.
     */
    public function closeLinkAt(?CarbonInterface $endsAt): void
    {
        self::ensureOpensBeforeItCloses($this->scheduledStart(), $endsAt);

        $this->forceFill(['link_expires_at' => $endsAt])->save();
    }

    /**
     * Whether as many people have started the exam as the teacher's plan
     * lets sit it — no one new may start then; those already in still can
     * come back to it.
     */
    public function isFull(): bool
    {
        return $this->max_participants !== null && $this->attempts()->count() >= $this->max_participants;
    }

    /**
     * Whether the share link can be used to start an attempt right now:
     * published, its scheduled start reached, not switched off by the
     * teacher and not past its end. Every way into an exam asks this.
     */
    public function isAcceptingAttempts(): bool
    {
        return $this->status === ExamStatus::Published
            && ! $this->isScheduled()
            && $this->is_link_active
            && ! ($this->link_expires_at && $this->link_expires_at->isPast());
    }

    /**
     * Published with a start time still ahead: the link already exists and
     * can be shared, but takes no one until then. Like the answer release,
     * checked whenever the link is opened rather than flipped by a job.
     */
    public function isScheduled(): bool
    {
        return $this->status === ExamStatus::Published
            && $this->start_time !== null
            && $this->start_time->isFuture();
    }

    /**
     * The start time still ahead, or null when the exam opens on publishing
     * (or that time has come).
     */
    public function scheduledStart(): ?CarbonInterface
    {
        return $this->start_time?->isFuture() ? $this->start_time : null;
    }

    /**
     * "This exam starts on …" for a scheduled exam, in the viewer's
     * language and digits — shown on the share link and to the teacher.
     */
    public function scheduledStartMessage(): ?string
    {
        if (! $this->isScheduled()) {
            return null;
        }

        return __('This exam starts on :time', [
            'time' => Locale::current()->writeDigits($this->start_time->translatedFormat('j M Y, g:i A')),
        ]);
    }

    /**
     * @throws ValidationException when the exam would end before it starts — its link would never open
     */
    private static function ensureOpensBeforeItCloses(?CarbonInterface $opensAt, ?CarbonInterface $closesAt): void
    {
        if ($opensAt && $closesAt && $closesAt->lessThanOrEqualTo($opensAt)) {
            throw ValidationException::withMessages(['start_time' => __('The exam must start before it ends.')]);
        }
    }

    /**
     * Whether a student may see the questions, the correct answers and
     * their own answers on the result — rather than only their score.
     *
     * A teacher's exam keeps them hidden until the teacher releases them:
     * otherwise anyone could hand in a blank paper, read off the answer
     * key, and sit the same exam again (a guest only needs another name).
     * A self-practice exam belongs to the one student who generated it, so
     * there is nobody to leak the answers to.
     */
    /**
     * The marks taken off for each wrong MCQ answer; 0 when the exam has no
     * negative marking. A blank answer never loses marks.
     */
    public function marksLostPerWrongAnswer(): float
    {
        return $this->negative_marks !== null && $this->negative_marks > 0 ? $this->negative_marks : 0.0;
    }

    /**
     * How a chosen amount off per wrong answer is stored: rounded to two
     * places, or null for no negative marking.
     */
    public static function storedNegativeMarks(?float $negativeMarks): ?float
    {
        return $negativeMarks !== null && $negativeMarks > 0 ? round($negativeMarks, 2) : null;
    }

    /**
     * Whether the teacher may still turn negative marking on or off, or
     * change the amount: only on a teacher's exam taken online (a printed
     * paper is marked by hand), and only until a student has started it —
     * otherwise papers already marked would be marked differently.
     */
    public function canChangeNegativeMarking(): bool
    {
        return $this->exam_type === ExamType::TeacherExam
            && $this->delivery_mode->includesOnline()
            && ! ($this->attempts_exists ?? $this->attempts()->exists());
    }

    /**
     * Sets the marks taken off per wrong answer; null (or 0) turns negative
     * marking off.
     *
     * @throws ValidationException
     */
    public function changeNegativeMarking(?float $negativeMarks): void
    {
        if (! $this->canChangeNegativeMarking()) {
            throw ValidationException::withMessages([
                'negative_marks' => __('Students have already started this exam, so its negative marking can no longer be changed.'),
            ]);
        }

        $this->forceFill(['negative_marks' => self::storedNegativeMarks($negativeMarks)])->save();
    }

    public function showsAnswersToStudents(): bool
    {
        return $this->exam_type === ExamType::SelfPractice
            || $this->answers_released_at !== null
            || $this->isAnswerReleaseDue();
    }

    /**
     * showsAnswersToStudents() in SQL, as a constraint on a query of the
     * `exams` table — for what is worked out from many exams' answers at
     * once (a student's mistakes list, their performance analytics), which
     * must not reveal a teacher's exam before its answers are out.
     *
     * @template TQuery of Builder|QueryBuilder
     *
     * @param  TQuery  $exams
     * @return TQuery
     */
    public static function whereShowsAnswersToStudents(Builder|QueryBuilder $exams): Builder|QueryBuilder
    {
        return $exams->where(fn (Builder|QueryBuilder $shown) => $shown
            ->where('exams.exam_type', ExamType::SelfPractice->value)
            ->orWhereNotNull('exams.answers_released_at')
            ->orWhere('exams.answers_release_at', '<=', now()));
    }

    /**
     * Whether the time the teacher scheduled for the answers has arrived.
     *
     * Checked whenever a result is shown rather than flipped by a scheduled
     * job — so the answers unlock at exactly that moment with nothing to
     * run in the background (and nothing that can fail to run).
     */
    public function isAnswerReleaseDue(): bool
    {
        return $this->answers_release_at !== null && $this->answers_release_at->isPast();
    }

    /**
     * A release time still ahead — the answers are locked but will unlock
     * on their own.
     */
    public function hasPendingAnswerRelease(): bool
    {
        return $this->answers_released_at === null
            && $this->answers_release_at !== null
            && $this->answers_release_at->isFuture();
    }

    /**
     * Unlock the answers right now, whatever was scheduled.
     */
    public function releaseAnswers(): void
    {
        $this->forceFill(['answers_released_at' => now(), 'answers_release_at' => null])->save();
    }

    /**
     * Have the answers unlock by themselves at `$releaseAt`; null cancels a
     * schedule. Leaves a manual release untouched.
     */
    public function scheduleAnswerRelease(?CarbonInterface $releaseAt): void
    {
        $this->forceFill(['answers_release_at' => $releaseAt])->save();
    }

    /**
     * Lock the answers again — including dropping the schedule, or a time
     * that has already passed would simply unlock them straight away.
     */
    public function hideAnswers(): void
    {
        $this->forceFill(['answers_released_at' => null, 'answers_release_at' => null])->save();
    }

    /**
     * Calls the exam off so it can be corrected and held again: every
     * attempt on it — with its answers, marks and so its results, positions
     * and question analysis — is deleted for good, and the exam goes back
     * to a draft with its answers locked.
     *
     * Going back to draft is what makes the correction possible: the share
     * link stops taking attempts, so no student can start (and freeze the
     * paper again) while the teacher is editing. Publishing afterwards
     * reuses the same link.
     *
     * @return int How many attempts were deleted.
     */
    public function cancel(): int
    {
        return DB::transaction(function (): int {
            $attemptIds = $this->attempts()->pluck('id');

            // These papers are being thrown away, so they stop counting
            // towards the questions' difficulty — while they can still be read.
            // A past paper's questions have no difficulty to correct.
            if (! $this->isPastPaper()) {
                app(QuestionDifficultyTracker::class)->forgetAttemptsOf($this);
            }

            AttemptAnswer::whereIn('attempt_id', $attemptIds)->delete();
            $this->attempts()->delete();

            $this->forceFill([
                'status' => ExamStatus::Draft,
                'answers_released_at' => null,
                'answers_release_at' => null,
            ])->save();

            // There is no getting this back, so leave a trace of who did it.
            Log::info('Exam cancelled: all attempts deleted.', [
                'exam_id' => $this->id,
                'cancelled_by' => auth()->id(),
                'attempts_deleted' => $attemptIds->count(),
            ]);

            return $attemptIds->count();
        });
    }

    /**
     * Publishes the exam — at once, or (with `$opensAt` ahead) scheduled:
     * the share link is made now so it can be passed on, but takes attempts
     * only from `$opensAt`. Calling it again on a scheduled exam moves its
     * start, or with null opens it now.
     *
     * @throws ValidationException when the exam would end before it starts
     */
    public function publish(?CarbonInterface $opensAt = null): void
    {
        $opensAt = $opensAt?->isFuture() ? $opensAt : null;

        self::ensureOpensBeforeItCloses($opensAt, $this->link_expires_at);

        $this->forceFill([
            'status' => ExamStatus::Published,
            'start_time' => $opensAt,
            'share_token' => $this->share_token ?? ($this->exam_type === ExamType::TeacherExam ? Str::random(32) : null),
        ])->save();
    }

    /**
     * total_marks is what an online attempt is scored out of, so an exam
     * that is also taken online only counts the questions shown there; a
     * print-only exam counts everything on the paper — and keeps its MCQ
     * marks apart (mcq_marks), what its scanned OMR sheets are scored out of.
     */
    public function recalculateTotalMarks(): void
    {
        $isPrintOnly = $this->delivery_mode === ExamDeliveryMode::Offline;
        $questions = $isPrintOnly ? $this->printedItems() : $this->onlineItems();

        $marks = [
            'total_marks' => $this->marksOf($questions),
            'mcq_marks' => $isPrintOnly ? $this->marksOf($questions->where('question_type', QuestionType::Mcq)) : null,
        ];

        $this->newQuery()->whereKey($this->id)->update($marks);
        $this->forceFill($marks)->syncOriginalAttributes(array_keys($marks));
    }

    /**
     * What an attempt is scored out of: only ever MCQ is marked here, so a
     * print-only paper's MCQ marks (its OMR sheets'), otherwise the exam's
     * total — which is then the MCQ shown online. SCORED_MARKS_SQL in SQL.
     */
    public function scoredMarks(): float
    {
        return (float) ($this->mcq_marks ?? $this->total_marks);
    }

    /**
     * Whether the teacher can scan students' filled-in OMR sheets for this
     * exam: a printed paper with MCQ on it (CLAUDE.md rule 10.11).
     */
    public function takesOmrSheets(): bool
    {
        // A blank sheet is scanned on an OMR check, never on its own.
        return ! $this->isBlankOmrSheet()
            && $this->delivery_mode->includesOffline()
            && $this->printedItems()->contains(fn (Model $question): bool => $question->question_type === QuestionType::Mcq);
    }
}
