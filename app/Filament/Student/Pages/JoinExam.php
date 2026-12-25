<?php

namespace App\Filament\Student\Pages;

use App\Filament\Support\Concerns\NotifiesValidationFailures;
use App\Filament\Support\Concerns\TranslatesPageLabels;
use App\Filament\Support\NavigationGroup;
use App\Models\Exam;
use App\Models\ExamAttempt;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class JoinExam extends Page implements HasSchemas
{
    use InteractsWithSchemas;
    use NotifiesValidationFailures;
    use TranslatesPageLabels;

    protected string $view = 'filament.student.pages.join-exam';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Exams;

    protected static ?int $navigationSort = 1;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('share_token')
                    ->label(__('Share link or code'))
                    ->required(),
            ])
            ->statePath('data');
    }

    public function join(): void
    {
        $data = $this->form->getState();
        $shareToken = trim(str($data['share_token'])->afterLast('/'));

        $exam = Exam::findPublishedByShareToken($shareToken);

        if (! $exam?->isAcceptingAttempts()) {
            Notification::make()->title($exam?->scheduledStartMessage() ?? __('This exam link is not active.'))->danger()->send();

            return;
        }

        // Into the exam — or, for a student who has already sat it, to
        // their result: nobody gets a second go.
        // A full exam takes no one new.
        if ($attempt = $this->rescueWithNotification(fn () => ExamAttempt::startFor($exam, Auth::user()))) {
            $this->redirect(TakeExamPage::urlFor($attempt));
        }
    }
}
