<?php

use App\Enums\ExamStatus;
use App\Filament\Teacher\Resources\Exams\Pages\ListExams;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Validation\ValidationException;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->teacher = User::factory()->teacher()->create();
    subscribeToEverything($this->teacher);
    $this->freezeTime();
});

it('publishes with a start time ahead: the link exists but takes no attempts until then', function () {
    $exam = Exam::factory()->create(['created_by' => $this->teacher->id]);

    $exam->publish(now()->addHour());

    expect($exam->status)->toBe(ExamStatus::Published)
        ->and($exam->share_token)->not->toBeNull()
        ->and($exam->isScheduled())->toBeTrue()
        ->and($exam->isAcceptingAttempts())->toBeFalse();

    $this->travel(1)->hours();

    expect($exam->isScheduled())->toBeFalse()
        ->and($exam->isAcceptingAttempts())->toBeTrue();
});

it('opens at once when published without a start time, or with one already past', function (?string $opensAt) {
    $exam = Exam::factory()->create(['created_by' => $this->teacher->id]);

    $exam->publish($opensAt ? now()->modify($opensAt) : null);

    expect($exam->start_time)->toBeNull()
        ->and($exam->isAcceptingAttempts())->toBeTrue();
})->with([null, '-1 minute']);

it('refuses a start time that is not before the exam ends, and an end before a scheduled start', function () {
    $exam = Exam::factory()->create(['created_by' => $this->teacher->id, 'link_expires_at' => now()->addHour()]);

    expect(fn () => $exam->publish(now()->addHours(2)))->toThrow(ValidationException::class);
    expect($exam->refresh()->status)->toBe(ExamStatus::Draft);

    $exam->publish(now()->addMinutes(30));

    expect(fn () => $exam->closeLinkAt(now()->addMinutes(10)))->toThrow(ValidationException::class);
    expect($exam->refresh()->link_expires_at->toDateTimeString())->toBe(now()->addHour()->toDateTimeString());
});

it('shows when a scheduled exam starts on its link and lets nobody in before then', function () {
    $exam = Exam::factory()->create(['created_by' => $this->teacher->id]);
    $exam->publish(now()->addDay());

    $this->get("/exam/{$exam->share_token}")
        ->assertOk()
        ->assertSee($exam->scheduledStartMessage())
        ->assertDontSee('no longer active');

    $this->post("/exam/{$exam->share_token}/start", ['guest_name' => 'Early Guest', 'guest_contact' => '01700000001']);

    expect(ExamAttempt::count())->toBe(0);

    $this->travel(1)->days();

    $this->get("/exam/{$exam->share_token}")->assertOk()->assertSee($exam->title)->assertDontSee('starts on');
});

it('lets the teacher schedule an exam from the list, move its start and open it now', function () {
    $this->actingAs($this->teacher);
    Filament::setCurrentPanel(Filament::getPanel('teacher'));
    $exam = Exam::factory()->create(['created_by' => $this->teacher->id]);

    livewire(ListExams::class)
        ->callTableAction('publish', $exam, ['start_time' => now()->addDay()->format('Y-m-d H:i')])
        ->assertHasNoTableActionErrors()
        ->assertNotified();

    expect($exam->refresh()->isScheduled())->toBeTrue()
        ->and($exam->start_time->equalTo(now()->addDay()->startOfMinute()))->toBeTrue();

    // Still offered, now to change the time — and empty opens it at once.
    livewire(ListExams::class)
        ->assertTableActionVisible('publish', $exam)
        ->callTableAction('publish', $exam, ['start_time' => null])
        ->assertHasNoTableActionErrors();

    expect($exam->refresh()->isAcceptingAttempts())->toBeTrue();

    livewire(ListExams::class)->assertTableActionHidden('publish', $exam);
});

it('keeps the publish window open with the reason when the start is not before the end', function () {
    $this->actingAs($this->teacher);
    Filament::setCurrentPanel(Filament::getPanel('teacher'));
    $exam = Exam::factory()->create(['created_by' => $this->teacher->id, 'link_expires_at' => now()->addHour()]);

    livewire(ListExams::class)
        ->callTableAction('publish', $exam, ['start_time' => now()->addHours(2)->format('Y-m-d H:i')])
        ->assertNotified(__('The exam must start before it ends.'));

    expect($exam->refresh()->status)->toBe(ExamStatus::Draft);
});
