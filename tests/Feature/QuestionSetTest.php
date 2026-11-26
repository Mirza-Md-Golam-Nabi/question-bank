<?php

use App\Enums\ExamDeliveryMode;
use App\Enums\QuestionStatus;
use App\Filament\Support\SaveToQuestionSetFields;
use App\Filament\Teacher\Pages\SelectQuestions;
use App\Filament\Teacher\Resources\Exams\Pages\ListExams;
use App\Filament\Teacher\Resources\QuestionSets\Pages\ListQuestionSets;
use App\Filament\Teacher\Resources\QuestionSets\Pages\ViewQuestionSet;
use App\Models\BoardQuestionPaper;
use App\Models\Chapter;
use App\Models\ClassSubject;
use App\Models\Question;
use App\Models\QuestionSet;
use App\Models\User;
use App\Services\PastPaperExamService;
use App\Services\QuestionSetService;
use App\Services\TeacherExamBuilder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->teacher = User::factory()->teacher()->create();
    subscribeToEverything($this->teacher);
    $this->actingAs($this->teacher);
    Filament::setCurrentPanel(Filament::getPanel('teacher'));

    $this->sets = app(QuestionSetService::class);
    $this->classSubject = ClassSubject::factory()->create();
    $this->chapter = Chapter::factory()->create(['class_subject_id' => $this->classSubject->id]);
    $this->approved = fn (array $attributes = []) => Question::factory()->approved()->for($this->chapter)->create($attributes);
});

afterEach(function () {
    Livewire::withQueryParams([]);
});

it('keeps only the questions the teacher may use, of the set\'s class and subject, by their first version', function () {
    $approved = ($this->approved)();
    $ownPending = Question::factory()->for($this->chapter)->create(['created_by' => $this->teacher->id]);
    $othersPending = Question::factory()->for($this->chapter)->create();
    $rejected = Question::factory()->rejected()->for($this->chapter)->create();
    $otherSubject = Question::factory()->approved()->create();

    $set = $this->sets->save($this->teacher, $this->classSubject, [$approved->id, $ownPending->id, $othersPending->id, $rejected->id, $otherSubject->id], name: 'Weekly test');

    expect($set->name)->toBe('Weekly test')
        ->and($set->user_id)->toBe($this->teacher->id)
        ->and($set->firstVersions()->pluck('questions.id')->sort()->values()->all())->toBe([$approved->id, $ownPending->id]);
});

it('adds to an existing set, keeping each question once', function () {
    [$first, $second] = [($this->approved)(), ($this->approved)()];
    $set = $this->sets->save($this->teacher, $this->classSubject, [$first->id], name: 'Set');

    $this->sets->save($this->teacher, $this->classSubject, [$first->id, $second->id], into: $set);

    expect($set->firstVersions()->count())->toBe(2)
        ->and(QuestionSet::count())->toBe(1);
});

it('refuses a set of another teacher, of another subject, without a name, or with nothing usable', function () {
    $question = ($this->approved)();
    $othersSet = QuestionSet::factory()->create(['class_subject_id' => $this->classSubject->id]);
    $otherSubjectSet = QuestionSet::factory()->create(['user_id' => $this->teacher->id]);

    expect(fn () => $this->sets->save($this->teacher, $this->classSubject, [$question->id], into: $othersSet))->toThrow(ValidationException::class)
        ->and(fn () => $this->sets->save($this->teacher, $this->classSubject, [$question->id], into: $otherSubjectSet))->toThrow(ValidationException::class)
        ->and(fn () => $this->sets->save($this->teacher, $this->classSubject, [$question->id], name: '  '))->toThrow(ValidationException::class)
        ->and(fn () => $this->sets->save($this->teacher, $this->classSubject, [999999], name: 'Empty'))->toThrow(ValidationException::class)
        ->and($othersSet->firstVersions()->count())->toBe(0);
});

it('is for teachers only, not a school', function () {
    $school = User::factory()->school()->create();
    $question = ($this->approved)();

    expect(fn () => $this->sets->save($school, $this->classSubject, [$question->id], name: 'School set'))->toThrow(ValidationException::class);
});

it('follows a question through its versions, never showing another teacher\'s unapproved edit', function () {
    $original = ($this->approved)();
    $set = $this->sets->save($this->teacher, $this->classSubject, [$original->id], name: 'Set');

    // Someone else edits it: a new pending version, the old one no longer current.
    $original->update(['is_latest' => false]);
    $edit = Question::factory()->for($this->chapter)->create(['parent_id' => $original->id, 'version' => 2]);

    expect($this->sets->usableQuestions($set, $this->teacher))->toBeEmpty();

    $edit->update(['status' => QuestionStatus::Approved]);

    expect($this->sets->usableQuestions($set, $this->teacher)->modelKeys())->toBe([$edit->id]);
});

it('takes a question out of the set, given any of its versions', function () {
    $original = ($this->approved)(['is_latest' => false]);
    $current = ($this->approved)(['parent_id' => $original->id, 'version' => 2]);
    $set = $this->sets->save($this->teacher, $this->classSubject, [$current->id], name: 'Set');

    expect($set->firstVersions()->pluck('questions.id')->all())->toBe([$original->id]);

    $this->sets->remove($set, $this->teacher, $current->id);

    expect($set->firstVersions()->count())->toBe(0);
});

it('saves the current questions of an exam, but not a past paper\'s', function () {
    $questions = Question::factory()->approved()->count(2)->for($this->chapter)->create();
    $exam = app(TeacherExamBuilder::class)->build($this->teacher, $this->classSubject, ExamDeliveryMode::Online, $questions->modelKeys(), 'Class test', 20);

    $set = $this->sets->saveFromExam($exam, $this->teacher, name: 'From exam');

    expect($set->firstVersions()->count())->toBe(2)
        ->and($set->class_subject_id)->toBe($this->classSubject->id);

    $paper = BoardQuestionPaper::factory()->approved()->create();
    $pastPaperExam = app(PastPaperExamService::class)->createTeacherExam($this->teacher, $paper, ExamDeliveryMode::Offline, 30);

    expect($this->sets->canSaveFromExam($pastPaperExam, $this->teacher))->toBeFalse()
        ->and($this->sets->canSaveFromExam($exam, User::factory()->teacher()->create()))->toBeFalse();
});

it('saves the final view of the question picker as a new set', function () {
    $questions = Question::factory()->approved()->count(2)->for($this->chapter)->create();

    livewire(SelectQuestions::class)
        ->set('data.class_subject_id', $this->classSubject->id)
        ->callAction('saveToQuestionSet', data: ['target' => SaveToQuestionSetFields::NEW_SET, 'name' => 'Chapter 1'], arguments: ['ids' => $questions->modelKeys()])
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(QuestionSet::query()->where('name', 'Chapter 1')->sole()->firstVersions()->count())->toBe(2);
});

it('opens a set in the question picker, on the final view with its usable questions', function () {
    $mcq = ($this->approved)();
    $cq = Question::factory()->cq()->approved()->for($this->chapter)->create();
    $set = $this->sets->save($this->teacher, $this->classSubject, [$mcq->id, $cq->id], name: 'Set');

    Livewire::withQueryParams(['set' => $set->id]);
    $page = livewire(SelectQuestions::class);

    expect($page->get('step'))->toBe(SelectQuestions::STEP_REVIEW)
        ->and($page->get('fromSetId'))->toBe($set->id)
        ->and($page->get('data.exam_mode'))->toBe(ExamDeliveryMode::Both->value)
        ->and(collect($page->get('reviewIds'))->sort()->values()->all())->toBe([$mcq->id, $cq->id])
        ->and(array_keys($page->instance()->initialSelection()['items']))->toEqualCanonicalizing([$mcq->id, $cq->id]);
});

it('does not open another teacher\'s set', function () {
    $set = QuestionSet::factory()->create(['class_subject_id' => $this->classSubject->id]);

    Livewire::withQueryParams(['set' => $set->id]);

    livewire(SelectQuestions::class);
})->throws(ModelNotFoundException::class);

it('narrows the picker\'s list to a set\'s questions', function () {
    $inSet = ($this->approved)();
    ($this->approved)();
    $set = $this->sets->save($this->teacher, $this->classSubject, [$inSet->id], name: 'Set');

    $page = livewire(SelectQuestions::class)->set('data', [
        'exam_mode' => ExamDeliveryMode::Online->value,
        'academic_class_id' => $this->classSubject->academic_class_id,
        'class_subject_id' => $this->classSubject->id,
        'chapter_id' => $this->chapter->id,
        'question_type' => SelectQuestions::TYPE_MCQ,
        'question_set_id' => $set->id,
    ]);

    expect($page->instance()->questions->pluck('id')->all())->toBe([$inSet->id]);
});

it('saves an exam\'s questions to a set from the exams list', function () {
    $questions = Question::factory()->approved()->count(3)->for($this->chapter)->create();
    $exam = app(TeacherExamBuilder::class)->build($this->teacher, $this->classSubject, ExamDeliveryMode::Online, $questions->modelKeys(), 'Class test', 20);

    livewire(ListExams::class)
        ->callAction(TestAction::make('saveToQuestionSet')->table($exam), ['target' => SaveToQuestionSetFields::NEW_SET, 'name' => 'Class test set'])
        ->assertHasNoActionErrors()
        ->assertNotified();

    expect(QuestionSet::query()->where('name', 'Class test set')->sole()->firstVersions()->count())->toBe(3);
});

it('lists and shows only the teacher\'s own sets', function () {
    $question = ($this->approved)(['question_text' => '<p>What is energy?</p>']);
    $own = $this->sets->save($this->teacher, $this->classSubject, [$question->id], name: 'My set');
    $others = QuestionSet::factory()->create(['name' => 'Someone else\'s set']);

    livewire(ListQuestionSets::class)
        ->assertCanSeeTableRecords([$own])
        ->assertCanNotSeeTableRecords([$others]);

    livewire(ViewQuestionSet::class, ['record' => $own->id])
        ->assertSee('What is energy?')
        ->call('removeQuestion', $question->id)
        ->assertNotified();

    expect($own->firstVersions()->count())->toBe(0);

    $this->get(ViewQuestionSet::getUrl(['record' => $others]))->assertNotFound();
});
