<?php

namespace App\Filament\Teacher\Resources\Exams\Tables;

use App\Enums\ExamStatus;
use App\Enums\ExamType;
use App\Enums\Locale;
use App\Enums\QuestionType;
use App\Filament\School\Pages\SendToSchoolResults;
use App\Filament\Support\Concerns\NotifiesValidationFailures;
use App\Filament\Support\CurrentPanel;
use App\Filament\Support\FutureDateTimePicker;
use App\Filament\Support\NegativeMarkingFields;
use App\Filament\Support\SaveToQuestionSetFields;
use App\Filament\Support\SubjectColumn;
use App\Filament\Support\TableActions;
use App\Filament\Teacher\Pages\SelectQuestions;
use App\Filament\Teacher\Resources\Exams\Pages\ExamResults;
use App\Filament\Teacher\Resources\Exams\Pages\ListExams;
use App\Models\Exam;
use App\Models\QuestionSet;
use App\Services\ExamRepeater;
use App\Services\QuestionSetService;
use App\Services\TeacherExamBuilder;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Js;

class ExamsTable
{
    use NotifiesValidationFailures;

    /**
     * Whether there are answers still to unlock: the exam is being taken
     * online and students can't see its answers yet.
     */
    private static function canReleaseAnswers(Exam $exam): bool
    {
        return $exam->status !== ExamStatus::Draft
            && $exam->delivery_mode->includesOnline()
            && ! $exam->showsAnswersToStudents();
    }

    /**
     * Whether any student has started the exam — which freezes its paper
     * (TeacherExamBuilder::canBeEdited()). Read off the table's own query
     * when it is there.
     */
    private static function hasAttempts(Exam $exam): bool
    {
        return (bool) ($exam->attempts_exists ?? (isset($exam->attempts_count) ? $exam->attempts_count > 0 : $exam->attempts()->exists()));
    }

    /**
     * Whether the printed paper has any MCQ — only those have an answer key.
     * Read from the counts the table loads with its rows.
     */
    private static function hasMcqQuestions(Exam $exam): bool
    {
        if ($exam->isPastPaper()) {
            return $exam->boardQuestionPaper->mcq_questions_count > 0;
        }

        return (bool) ($exam->has_mcq_questions ?? $exam->questions()->where('question_type', QuestionType::Mcq)->exists());
    }

    /**
     * The trophy button to an exam's results: who sat it and how they
     * ranked. There is something to show as soon as the exam is out for
     * students to take online. Shared with the dashboard's "Recent exams".
     */
    public static function resultsAction(): Action
    {
        return Action::make('results')
            ->label(__('Results'))
            ->tooltip(__('Results'))
            ->icon('heroicon-o-trophy')
            ->iconButton()
            ->color('warning')
            ->visible(fn (Exam $record) => self::hasResults($record))
            ->url(fn (Exam $record): string => ExamResults::getUrl(['record' => $record]));
    }

    /**
     * Whether the exam has results to look at: it is out online, or papers
     * came in some other way (scanned OMR sheets).
     */
    private static function hasResults(Exam $exam): bool
    {
        return ($exam->status !== ExamStatus::Draft && $exam->delivery_mode->includesOnline()) || self::hasAttempts($exam);
    }

    /**
     * The eye button: the exam's questions to read, with their answers and
     * explanations — whatever kind of exam it is (online exams have no
     * printed paper to look at). Shared with the dashboard's "Recent exams".
     */
    public static function viewQuestionsAction(): Action
    {
        return Action::make('viewQuestions')
            ->label(__('View questions'))
            ->tooltip(__('View questions'))
            ->icon('heroicon-o-eye')
            ->iconButton()
            ->color('gray')
            ->modalHeading(fn (Exam $record): string => $record->title)
            ->modalDescription(fn (Exam $record): ?string => $record->heading() !== $record->title ? $record->heading() : null)
            ->modalWidth(Width::FiveExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('Close'))
            ->modalContent(function (Exam $record): View {
                $questions = $record->printedItems();

                return view('filament.support.questions.question-list', [
                    'mcqQuestions' => $questions->filter(fn (Model $question): bool => $question->question_type === QuestionType::Mcq)->values(),
                    'cqQuestions' => $questions->filter(fn (Model $question): bool => $question->question_type === QuestionType::Cq)->values(),
                ]);
            });
    }

    /**
     * One click copies the exam's share link — an icon instead of a column
     * spelling out the whole URL. Only there once the exam is published and
     * so actually has a link. Shared with the dashboard's "Recent exams".
     */
    public static function copyShareLinkAction(): Action
    {
        return Action::make('copyShareLink')
            ->label(__('Copy share link'))
            ->tooltip(__('Copy share link'))
            ->icon('heroicon-o-link')
            ->iconButton()
            ->color('primary')
            ->visible(fn (Exam $record) => filled($record->share_token))
            // Copied in the browser itself; nothing to ask the server.
            ->alpineClickHandler(fn (Exam $record): string => sprintf(
                'window.navigator.clipboard.writeText(%s); $tooltip(%s, { theme: $store.theme, timeout: 2000 })',
                Js::from($record->shareUrl()),
                Js::from(__('Link copied')),
            ));
    }

    /**
     * The same paper as a new exam for another group of students — its own
     * link and results, counted against the plan again (ExamRepeater).
     */
    public static function takeAgainAction(): Action
    {
        return Action::make('takeAgain')
            ->label(__('Take again'))
            ->tooltip(__('Take this exam again with other students'))
            ->icon('heroicon-o-document-duplicate')
            ->iconButton()
            ->color('gray')
            ->visible(fn (Exam $record): bool => app(ExamRepeater::class)->canRepeat($record, Auth::user()))
            ->modalHeading(__('Take this exam again'))
            ->modalDescription(function (Exam $record): string {
                $leftOut = app(ExamRepeater::class)->preview($record, Auth::user())['leftOut'];

                return __('A new exam with the same questions and its own link. This exam, its link and its results stay as they are. It counts as a new exam on your plan.')
                    .($leftOut > 0 ? ' '.trans_choice(':count question is left out: it has been rejected, or edited and not approved again.|:count questions are left out: they have been rejected, or edited and not approved again.', $leftOut) : '');
            })
            ->fillForm(fn (Exam $record): array => [
                'title' => $record->title.' ('.Locale::current()->writeDigits('2').')',
                'duration_minutes' => $record->duration_minutes,
            ])
            ->schema(fn (Exam $record): array => [
                TextInput::make('title')->label(__('Exam title'))->required()->maxLength(255),
                TextInput::make('duration_minutes')->label(__('Duration (minutes)'))->integer()->minValue(1)->maxValue(600)->required(),
                FutureDateTimePicker::make('link_expires_at')
                    ->label(__('Exam ends at'))
                    ->visible($record->delivery_mode->includesOnline()),
            ])
            ->modalSubmitActionLabel(__('Create the new exam'))
            ->authorize('update')
            ->action(fn (Exam $record, array $data, ListExams $livewire, Action $action) => $livewire->takeAgain($record, $data, $action));
    }

    /**
     * Keeps the exam's questions in a question set (CLAUDE.md rule 10.13),
     * to build other exams from — each as its current version, if still
     * usable. A Teacher's only; not a past paper's exam.
     */
    public static function saveToQuestionSetAction(): Action
    {
        return Action::make('saveToQuestionSet')
            ->label(__('Save as a question set'))
            ->icon('heroicon-o-bookmark')
            ->color('gray')
            ->visible(fn (Exam $record): bool => app(QuestionSetService::class)->canSaveFromExam($record, Auth::user()))
            ->modalHeading(__('Save as a question set'))
            ->modalDescription(__("Keep this exam's questions to build other exams from. A question since rejected, or edited and not approved again, is left out."))
            ->fillForm(fn (Exam $record): array => ['name' => $record->title])
            ->schema(SaveToQuestionSetFields::make(fn (Exam $record): ?int => $record->class_subject_id))
            ->modalSubmitActionLabel(__('Save'))
            ->authorize('update')
            ->action(function (Exam $record, array $data, Action $action): void {
                $set = self::rescueStaticallyWithNotification(fn (): QuestionSet => app(QuestionSetService::class)->saveFromExam(
                    $record,
                    Auth::user(),
                    SaveToQuestionSetFields::setFrom($data),
                    SaveToQuestionSetFields::nameFrom($data),
                ), $action);

                if ($set) {
                    Notification::make()
                        ->title(__('Saved to the question set ":name"', ['name' => $set->name]))
                        ->success()
                        ->send();
                }
            });
    }

    /**
     * The one way to an exam's OMR page (OmrScanController — the sheet to
     * print, scanning, the results): a printed paper with MCQ, or an OMR
     * check. Shared with the OMR checks' list.
     */
    public static function omrAction(): Action
    {
        return Action::make('omr')
            ->label(__('OMR sheet'))
            ->tooltip(__('Print the OMR sheet, scan the filled-in sheets'))
            ->icon('heroicon-o-table-cells')
            ->iconButton()
            ->color('primary')
            ->visible(fn (Exam $record): bool => $record->isOmrCheck() || ($record->delivery_mode->includesOffline() && self::hasMcqQuestions($record)))
            ->url(fn (Exam $record): string => CurrentPanel::route('exams.omr-scan', $record));
    }

    /**
     * The way back to an editable paper (or an OMR check's answer key) once
     * students have started: call the exam off, which deletes everything
     * they did on it (Exam::cancel()). Shared with the OMR checks' list.
     */
    public static function cancelExamAction(): Action
    {
        return Action::make('cancelExam')
            ->label(__('Cancel exam'))
            ->icon('heroicon-o-x-circle')
            ->iconButton()
            ->color('danger')
            ->visible(fn (Exam $record) => self::hasAttempts($record))
            ->requiresConfirmation()
            ->modalHeading(__('Cancel this exam?'))
            ->modalDescription(fn (Exam $record): string => $record->isOmrCheck()
                ? trans_choice(
                    'This permanently deletes the :count saved OMR sheet of this check — its marks and position. It cannot be undone. You can then change the answer key and scan the sheets again.|This permanently deletes all :count saved OMR sheets of this check — their marks and positions. It cannot be undone. You can then change the answer key and scan the sheets again.',
                    $record->attempts()->count(),
                )
                : trans_choice(
                    'This permanently deletes the result of :count student who started this exam — marks, answers, positions and the question analysis. It cannot be undone. The exam goes back to a draft so you can edit its questions and publish it again with the same link.|This permanently deletes the results of all :count students who started this exam — marks, answers, positions and the question analysis. It cannot be undone. The exam goes back to a draft so you can edit its questions and publish it again with the same link.',
                    $record->attempts()->count(),
                ))
            ->modalSubmitActionLabel(__('Yes, cancel and delete results'))
            ->authorize('update')
            ->action(function (Exam $record) {
                $deleted = $record->cancel();

                Notification::make()
                    ->title(__('Exam cancelled'))
                    ->body(trans_choice(':count result was deleted. You can now edit the exam.|:count results were deleted. You can now edit the exam.', $deleted))
                    ->success()
                    ->send();
            });
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            // One query for the whole page tells every row whether students
            // have started it, instead of each row asking separately.
            ->modifyQueryUsing(fn (Builder $query) => $query
                // OMR checks and blank OMR sheets have their own lists.
                ->exceptQuestionless()
                ->withExists('attempts')
                // Whether there is an answer key to print (only MCQ has one).
                ->withExists(['questions as has_mcq_questions' => fn (Builder $question) => $question->where('question_type', QuestionType::Mcq)])
                // A past paper's questions are counted on the paper.
                ->with(['boardQuestionPaper' => fn ($paper) => $paper->withCount(['mcqQuestions', 'cqQuestions'])]))
            ->columns([
                // Only exams built with the question picker know their class.
                TextColumn::make('classSubject.academicClass.name')
                    ->label(__('Class'))
                    ->alignCenter()
                    ->placeholder('—'),
                SubjectColumn::make()->alignCenter(),
                TextColumn::make('title')->searchable(),
                TextColumn::make('delivery_mode')->label(__('Exam mode'))->badge()->color('gray')->alignCenter(),
                // A scheduled exam is published but not open yet.
                TextColumn::make('status')
                    ->badge()
                    ->alignCenter()
                    ->formatStateUsing(fn (ExamStatus $state, Exam $record): ?string => $record->isScheduled() ? __('Scheduled') : $state->getLabel())
                    ->color(fn (Exam $record): ?string => $record->isScheduled() ? 'info' : null)
                    ->icon(fn (Exam $record): ?string => $record->isScheduled() ? 'heroicon-m-clock' : null)
                    ->tooltip(fn (Exam $record): ?string => $record->scheduledStartMessage()),
                TextColumn::make('total_marks')->alignCenter(),
                TextColumn::make('questions_count')
                    ->label(__('Questions'))
                    ->counts('questions')
                    ->state(fn (Exam $record): int => $record->isPastPaper()
                        ? $record->boardQuestionPaper->mcq_questions_count + ($record->delivery_mode->includesOffline() ? $record->boardQuestionPaper->cq_questions_count : 0)
                        : (int) $record->questions_count)
                    ->alignCenter(),
                // Until when the exam can be started; red once that has passed.
                TextColumn::make('link_expires_at')
                    ->label(__('Ends at'))
                    ->alignCenter()
                    ->badge()
                    ->state(fn (Exam $record): ?string => $record->link_expires_at?->translatedFormat('j M, g:i A'))
                    ->color(fn (Exam $record): string => $record->link_expires_at?->isPast() ? 'danger' : 'gray')
                    ->tooltip(fn (Exam $record): ?string => $record->link_expires_at?->isPast() ? __('This exam has ended') : null)
                    ->placeholder('—'),
                // Where the answers stand for students: locked, unlocking at
                // a set time, or already visible.
                TextColumn::make('answers_release_at')
                    ->label(__('Answers'))
                    ->alignCenter()
                    ->badge()
                    ->state(fn (Exam $record): ?string => match (true) {
                        ! $record->delivery_mode->includesOnline() => null,
                        $record->showsAnswersToStudents() => __('Released'),
                        $record->hasPendingAnswerRelease() => $record->answers_release_at->translatedFormat('j M, g:i A'),
                        default => __('Hidden'),
                    })
                    ->color(fn (Exam $record): string => match (true) {
                        $record->showsAnswersToStudents() => 'success',
                        $record->hasPendingAnswerRelease() => 'info',
                        default => 'gray',
                    })
                    ->icon(fn (Exam $record): ?string => $record->hasPendingAnswerRelease() ? 'heroicon-m-clock' : null)
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->options(ExamStatus::class),
            ])
            // Only the two buttons used all the time stay on the row; the
            // rest sit in one "more" menu so the row doesn't overflow.
            ->recordActions([
                self::resultsAction(),
                self::copyShareLinkAction(),
                ActionGroup::make([
                    // Publish now, or at a set time (the link is made now and
                    // opens by itself then); on a scheduled exam the same
                    // button moves that time or opens it at once.
                    Action::make('publish')
                        ->label(fn (Exam $record) => $record->isScheduled() ? __('Change start time') : __('Publish'))
                        ->color('success')
                        ->icon(fn (Exam $record) => $record->isScheduled() ? 'heroicon-o-clock' : 'heroicon-o-globe-alt')
                        ->visible(fn (Exam $record) => ($record->status === ExamStatus::Draft || $record->isScheduled()) && $record->delivery_mode->includesOnline())
                        ->modalHeading(fn (Exam $record) => $record->isScheduled() ? __('Change start time') : __('Publish exam'))
                        ->modalDescription(__('Leave the start time empty to open the exam right away. With a time, the link is ready to share now but students can start only from then.'))
                        ->modalSubmitActionLabel(fn (Exam $record) => $record->isScheduled() ? __('Save') : __('Publish'))
                        ->fillForm(fn (Exam $record): array => ['start_time' => $record->scheduledStart()])
                        ->schema([
                            FutureDateTimePicker::make('start_time')->label(__('Exam starts at')),
                        ])
                        ->authorize('publish')
                        ->action(function (Exam $record, array $data, Action $action) {
                            $published = self::rescueStaticallyWithNotification(function () use ($record, $data): bool {
                                $record->recalculateTotalMarks();
                                $record->publish(FutureDateTimePicker::parse($data['start_time'] ?? null));

                                return true;
                            }, $action);

                            if ($published) {
                                Notification::make()->title($record->scheduledStartMessage() ?? __('Exam published'))->success()->send();
                            }
                        }),
                    // A School's exam: its MCQ marks — online or from scanned
                    // OMR sheets — into the school management software's
                    // results (CLAUDE.md rule 12).
                    Action::make('sendToSchoolResults')
                        ->label(__('Send to school results'))
                        ->icon('heroicon-o-paper-airplane')
                        ->color('success')
                        ->visible(fn (Exam $record): bool => CurrentPanel::id() === 'school' && self::hasResults($record))
                        ->url(fn (Exam $record): string => SendToSchoolResults::getUrl(['exam' => $record->id])),
                    // The last moment a student can start the exam; after it the
                    // share link stops taking new attempts on its own.
                    Action::make('setEndTime')
                        ->label(fn (Exam $record) => $record->link_expires_at ? __('Change end time') : __('Set end time'))
                        ->color('gray')
                        ->icon('heroicon-o-calendar-days')
                        ->visible(fn (Exam $record) => $record->delivery_mode->includesOnline())
                        ->modalHeading(__('Exam end time'))
                        ->modalDescription(__('After this time the exam link stops working for anyone who has not started yet. Students already taking the exam can finish it. Leave it empty for no end time.'))
                        ->modalSubmitActionLabel(__('Save'))
                        ->fillForm(fn (Exam $record): array => ['link_expires_at' => $record->link_expires_at])
                        ->schema([
                            FutureDateTimePicker::make('link_expires_at')->label(__('Exam ends at')),
                        ])
                        ->authorize('update')
                        ->action(function (Exam $record, array $data, Action $action) {
                            $endsAt = FutureDateTimePicker::parse($data['link_expires_at'] ?? null);

                            // Not before a scheduled start.
                            $saved = self::rescueStaticallyWithNotification(function () use ($record, $endsAt): bool {
                                $record->closeLinkAt($endsAt);

                                return true;
                            }, $action);

                            if (! $saved) {
                                return;
                            }

                            Notification::make()
                                ->title($endsAt
                                    ? __('The exam will close on :time', ['time' => $endsAt->translatedFormat('j M Y, g:i A')])
                                    : __('Exam end time removed'))
                                ->success()
                                ->send();
                        }),
                    // Negative marking can be switched on or off, or its amount
                    // changed, until a student starts — papers already marked
                    // must not be marked differently from the ones still to come.
                    Action::make('negativeMarking')
                        ->label(fn (Exam $record): string => $record->marksLostPerWrongAnswer() > 0
                            ? __('Negative marking: :marks', ['marks' => Locale::current()->writeDigits((string) $record->marksLostPerWrongAnswer())])
                            : __('Negative marking: off'))
                        ->color('gray')
                        ->icon('heroicon-o-minus-circle')
                        ->visible(fn (Exam $record): bool => $record->canChangeNegativeMarking())
                        ->modalHeading(__('Negative marking'))
                        ->modalSubmitActionLabel(__('Save'))
                        ->fillForm(fn (Exam $record): array => NegativeMarkingFields::fill($record))
                        ->schema(NegativeMarkingFields::make())
                        ->authorize('update')
                        ->action(function (Exam $record, array $data, Action $action) {
                            $negativeMarks = NegativeMarkingFields::valueFrom($data);

                            $changed = self::rescueStaticallyWithNotification(function () use ($record, $negativeMarks): bool {
                                $record->changeNegativeMarking($negativeMarks);

                                return true;
                            }, $action);

                            if ($changed) {
                                Notification::make()
                                    ->title($record->marksLostPerWrongAnswer() > 0
                                        ? __('Negative marking set to :marks per wrong answer', ['marks' => Locale::current()->writeDigits((string) $record->marksLostPerWrongAnswer())])
                                        : __('Negative marking turned off'))
                                    ->success()
                                    ->send();
                            }
                        }),
                    // Students only see their score until this is pressed —
                    // otherwise a blank paper would reveal the answer key to
                    // anyone who has yet to sit the exam.
                    Action::make('releaseAnswers')
                        ->label(__('Release answers'))
                        ->color('info')
                        ->icon('heroicon-o-lock-open')
                        ->visible(fn (Exam $record) => self::canReleaseAnswers($record))
                        ->requiresConfirmation()
                        ->modalDescription(__('Students will be able to see every question, the correct answers and their own answers. Do this only after everyone has finished the exam.'))
                        ->authorize('update')
                        ->action(function (Exam $record) {
                            $record->releaseAnswers();

                            Notification::make()->title(__('Answers released to students'))->success()->send();
                        }),
                    // The same unlock, but left to happen on its own at a time
                    // the teacher picks — e.g. when the exam window closes.
                    Action::make('scheduleAnswers')
                        ->label(fn (Exam $record) => $record->hasPendingAnswerRelease() ? __('Change release time') : __('Schedule answers'))
                        ->color('info')
                        ->icon('heroicon-o-clock')
                        ->visible(fn (Exam $record) => self::canReleaseAnswers($record))
                        ->modalHeading(__('Release answers automatically'))
                        ->modalDescription(__('At this time students will be able to see every question, the correct answers and their own answers — without you doing anything. Leave it empty to cancel the schedule.'))
                        ->modalSubmitActionLabel(__('Save'))
                        ->fillForm(fn (Exam $record): array => ['answers_release_at' => $record->answers_release_at])
                        ->schema([
                            FutureDateTimePicker::make('answers_release_at')->label(__('Release answers at')),
                        ])
                        ->authorize('update')
                        ->action(function (Exam $record, array $data) {
                            $releaseAt = FutureDateTimePicker::parse($data['answers_release_at'] ?? null);

                            $record->scheduleAnswerRelease($releaseAt);

                            Notification::make()
                                ->title($releaseAt
                                    ? __('Answers will be released on :time', ['time' => $releaseAt->translatedFormat('j M Y, g:i A')])
                                    : __('Answer release schedule cancelled'))
                                ->success()
                                ->send();
                        }),
                    Action::make('hideAnswers')
                        ->label(__('Hide answers'))
                        ->color('gray')
                        ->icon('heroicon-o-lock-closed')
                        // Released by hand or by the schedule having come due.
                        ->visible(fn (Exam $record) => $record->exam_type === ExamType::TeacherExam && $record->showsAnswersToStudents())
                        ->requiresConfirmation()
                        ->authorize('update')
                        ->action(function (Exam $record) {
                            $record->hideAnswers();

                            Notification::make()->title(__('Answers hidden from students'))->success()->send();
                        }),
                    // Shared with the dashboard as icon buttons; a labelled
                    // menu item here.
                    self::viewQuestionsAction()->grouped(),
                    Action::make('print')
                        ->label(__('Print / PDF'))
                        ->color('gray')
                        ->icon('heroicon-o-printer')
                        ->visible(fn (Exam $record) => $record->delivery_mode->includesOffline())
                        ->url(fn (Exam $record): string => CurrentPanel::route('exams.print', $record))
                        ->openUrlInNewTab(),
                    // Just the answer key (MCQ number → right option's
                    // letter); CQ has no answers, so not for a CQ-only paper.
                    Action::make('printAnswerKey')
                        ->label(__('Print answer key only'))
                        ->color('gray')
                        ->icon('heroicon-o-key')
                        ->visible(fn (Exam $record) => $record->delivery_mode->includesOffline() && self::hasMcqQuestions($record))
                        ->url(fn (Exam $record): string => CurrentPanel::route('exams.print', ['exam' => $record, 'answers' => 'key']))
                        ->openUrlInNewTab(),
                    // The exam's OMR page: its sheet to print, the students'
                    // filled-in sheets to scan and mark (CLAUDE.md rule 10.11).
                    self::omrAction()->grouped(),
                    // Editing works like creating: the exam opens in the question
                    // picker with its questions already selected. Gone once a
                    // student has started it — the paper they sat must not change
                    // — and for a past paper, whose questions are the paper's.
                    Action::make('editQuestions')
                        ->label(__('Edit'))
                        ->icon('heroicon-o-pencil-square')
                        ->visible(fn (Exam $record) => ! self::hasAttempts($record) && ! $record->isPastPaper())
                        ->authorize('update')
                        ->url(fn (Exam $record): string => SelectQuestions::getUrl(['exam' => $record->id])),
                    self::takeAgainAction()->grouped(),
                    self::saveToQuestionSetAction(),
                    self::cancelExamAction()->grouped(),
                    DeleteAction::make(),
                ])
                    ->label(__('More actions'))
                    ->tooltip(__('More actions'))
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->color('gray'),
            ])
            ->toolbarActions(TableActions::bulkDelete());
    }
}
