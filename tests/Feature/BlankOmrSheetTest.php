<?php

use App\Enums\ExamType;
use App\Enums\OmrIdentity;
use App\Filament\Teacher\Resources\Exams\Pages\ListExams;
use App\Filament\Teacher\Resources\OmrChecks\Pages\ListOmrChecks;
use App\Filament\Teacher\Resources\OmrSheets\Pages\ListOmrSheets;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Services\OmrCheckService;
use App\Support\OmrSheet;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Validation\ValidationException;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    // No plan at all: a blank OMR sheet is free.
    $this->teacher = User::factory()->teacher()->create();
    $this->actingAs($this->teacher);

    /** A blank sheet of 10 questions with four options. */
    $this->makeSheet = fn (array $data = [], ?User $user = null): Exam => app(OmrCheckService::class)->saveBlankSheet($user ?? $this->teacher, [
        'title' => 'Half-yearly examination 2027',
        'questions' => 10,
        'options' => 4,
        ...$data,
    ]);

    /** An OMR check of five questions (right: A, C, B, D, A), on a plan with the OMR check. */
    $this->makeCheck = function (array $data = []): Exam {
        subscribeToEverything($this->teacher);

        return app(OmrCheckService::class)->save($this->teacher, [
            'title' => 'Weekly test',
            'questions' => 5,
            'options' => 4,
            'marks' => 1,
            'negative_marks' => null,
            'omr_identity' => OmrIdentity::Roll->value,
            'answers' => [0, 2, 1, 3, 0],
            ...$data,
        ]);
    };

    /** The scanner's pages of `$check` that are a page of `$sheet`. */
    $this->pagesOf = fn (Exam $check, Exam $sheet): array => collect(OmrSheet::for($check)->scannerLayout()['pages'])
        ->where('sheet', 'blank-'.$sheet->id)
        ->values()
        ->all();
});

describe('making a blank OMR sheet', function () {
    it('keeps only its heading and how many questions and options — no answer key, no plan needed', function () {
        $sheet = ($this->makeSheet)();

        expect($sheet->exam_type)->toBe(ExamType::BlankOmrSheet)
            ->and($sheet->title)->toBe('Half-yearly examination 2027')
            ->and($sheet->answerKey())->toMatchArray(['options' => 4, 'questions' => 10, 'answers' => []])
            ->and($sheet->answerKeyQuestions())->toHaveCount(10)
            ->and($sheet->answerKeyQuestions()->every(fn ($question): bool => ! $question->hasCorrectAnswer()))->toBeTrue()
            ->and($sheet->subscription_id)->toBeNull()
            ->and($sheet->takesOmrSheets())->toBeFalse()
            ->and(Exam::createdThisMonthBy($this->teacher, ExamType::TeacherExam)->count())->toBe(0);
    });

    it('starts with four options and opens its printed sheet once saved', function () {
        Filament::setCurrentPanel('teacher');

        livewire(ListOmrSheets::class)
            ->mountAction('create')
            ->assertSchemaStateSet(['options' => 4])
            ->setActionData(['title' => 'Class test', 'questions' => 30, 'options' => 5])
            ->callMountedAction()
            ->assertNotified()
            ->assertRedirect(route('filament.teacher.exams.print', ['exam' => Exam::sole(), 'answers' => 'omr']));

        expect(Exam::sole()->answerKey())->toMatchArray(['options' => 5, 'questions' => 30]);
    });

    it('wants a heading, and questions and options within bounds', function (array $data) {
        expect(fn () => ($this->makeSheet)($data))->toThrow(ValidationException::class);

        expect(Exam::count())->toBe(0);
    })->with([
        'no heading' => [['title' => '']],
        'no questions' => [['questions' => 0]],
        'too many questions' => [['questions' => OmrSheet::MAX_QUESTIONS + 1]],
        'one option' => [['options' => 1]],
        'seven options' => [['options' => 7]],
    ]);

    it('is not for a student', function () {
        expect(fn () => ($this->makeSheet)([], User::factory()->student()->create()))->toThrow(ValidationException::class);
    });

    it('is listed only among the user\'s own blank sheets — not with the exams or the OMR checks', function () {
        Filament::setCurrentPanel('teacher');
        $mine = ($this->makeSheet)();
        $theirs = ($this->makeSheet)([], User::factory()->teacher()->create());
        $check = ($this->makeCheck)();

        livewire(ListOmrSheets::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$theirs, $check]);
        livewire(ListOmrChecks::class)->assertCanSeeTableRecords([$check])->assertCanNotSeeTableRecords([$mine]);
        livewire(ListExams::class)->assertCanNotSeeTableRecords([$mine, $check]);
    });

    it('changes its heading without changing the sheet, but not its numbers', function () {
        $sheet = ($this->makeSheet)();
        $code = OmrSheet::for($sheet)->pageCode(0);

        $renamed = app(OmrCheckService::class)->saveBlankSheet($this->teacher, ['title' => 'Test exam', 'questions' => 10, 'options' => 4], $sheet);

        expect($renamed->title)->toBe('Test exam')
            ->and(OmrSheet::for($renamed)->pageCode(0))->toBe($code);

        $longer = app(OmrCheckService::class)->saveBlankSheet($this->teacher, ['title' => 'Test exam', 'questions' => 20, 'options' => 4], $sheet);

        expect(OmrSheet::for($longer)->pageCode(0))->not->toBe($code);
    });

    it('is changed only by its owner', function () {
        $sheet = ($this->makeSheet)();

        expect(fn () => app(OmrCheckService::class)->saveBlankSheet(User::factory()->teacher()->create(), ['title' => 'x', 'questions' => 5, 'options' => 4], $sheet))
            ->toThrow(ValidationException::class);

        Filament::setCurrentPanel('teacher');
        livewire(ListOmrSheets::class)
            ->callAction(TestAction::make('edit')->table($sheet), ['title' => 'Renamed', 'questions' => 10, 'options' => 4])
            ->assertNotified();

        expect($sheet->fresh()->title)->toBe('Renamed');
    });
});

describe('printing it', function () {
    it('prints only as the OMR sheet, with its heading and a row per question — free, by its owner only', function () {
        $sheet = ($this->makeSheet)(['questions' => 70]);

        $this->get(route('filament.teacher.exams.print', ['exam' => $sheet, 'answers' => 'omr']))
            ->assertOk()
            ->assertSee('Half-yearly examination 2027')
            ->assertSee('data-omr-sheet', escape: false)
            ->assertDontSee(route('filament.teacher.exams.omr-scan', $sheet), escape: false);

        expect(OmrSheet::for($sheet)->pages())->toHaveCount(2);

        $this->get(route('filament.teacher.exams.print', ['exam' => $sheet, 'answers' => 'key']))->assertNotFound();
        $this->get(route('filament.teacher.exams.print', $sheet))->assertNotFound();
        $this->get(route('filament.teacher.exams.omr-scan', $sheet))->assertNotFound();

        $this->actingAs(User::factory()->teacher()->create());
        $this->get(route('filament.teacher.exams.print', ['exam' => $sheet, 'answers' => 'omr']))->assertForbidden();
    });
});

describe('scanning it on an OMR check', function () {
    it('reads the owner\'s blank sheet as the check\'s: row N is question N, as many circles as the check has options', function () {
        $sheet = ($this->makeSheet)(['options' => 5]);
        $check = ($this->makeCheck)();
        $page = ($this->pagesOf)($check, $sheet)[0];
        $printed = OmrSheet::for($sheet)->pages()[0];

        expect($page['code'])->toBe($printed['code'])
            ->and($page['blocked'])->toBeNull()
            ->and(array_column($page['questions'], 'key'))->toBe(['k1', 'k2', 'k3', 'k4', 'k5'])
            ->and($page['questions'][0]['options'])->toBe(array_slice($printed['questions'][0]['options'], 0, 4))
            ->and(collect(OmrSheet::for($check)->scannerLayout()['pages'])->pluck('index')->all())->toBe([0, 1]);

        $this->get(route('filament.teacher.exams.omr-scan', $check))
            ->assertOk()
            ->assertSee($printed['code'])
            ->assertSee(route('filament.teacher.resources.omr-sheets.index'), escape: false);
    });

    it('marks it like the check\'s own sheet', function () {
        ($this->makeSheet)();
        $check = ($this->makeCheck)();

        $this->postJson(route('filament.teacher.exams.omr-scan.store', $check), [
            'roll' => '12',
            'answers' => ['k1' => 0, 'k2' => 2, 'k3' => 0],
        ])->assertOk()->assertJson(['score' => 2, 'out_of' => 5]);

        expect(ExamAttempt::sole()->is_omr)->toBeTrue();
    });

    it('recognises a sheet with fewer questions or options only to say it cannot be scanned here', function (array $data) {
        $sheet = ($this->makeSheet)($data);
        $pages = ($this->pagesOf)(($this->makeCheck)(), $sheet);

        expect($pages)->toHaveCount(1)
            ->and($pages[0]['questions'])->toBe([])
            ->and($pages[0]['blocked'])->toContain('Half-yearly examination 2027');
    })->with([
        'fewer questions' => [['questions' => 4]],
        'fewer options' => [['options' => 3]],
    ]);

    it('leaves out the pages with none of the check\'s questions', function () {
        $sheet = ($this->makeSheet)(['questions' => 120]);

        expect(($this->pagesOf)(($this->makeCheck)(), $sheet))->toHaveCount(1);
    });

    it('never reads another teacher\'s blank sheet', function () {
        $theirs = ($this->makeSheet)([], User::factory()->teacher()->create());

        expect(($this->pagesOf)(($this->makeCheck)(), $theirs))->toBe([]);
    });

    it('is only for OMR checks, not a printed exam\'s OMR page', function () {
        ($this->makeSheet)();
        subscribeToEverything($this->teacher);
        $exam = Exam::factory()->create(['created_by' => $this->teacher->id]);

        expect(collect(OmrSheet::for($exam)->scannerLayout()['pages'])->where('sheet', '!=', 'exam'))->toBeEmpty();
    });
});
