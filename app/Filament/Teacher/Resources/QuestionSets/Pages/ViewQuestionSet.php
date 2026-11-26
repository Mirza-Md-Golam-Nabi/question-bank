<?php

namespace App\Filament\Teacher\Resources\QuestionSets\Pages;

use App\Filament\Teacher\Resources\QuestionSets\QuestionSetResource;
use App\Models\Question;
use App\Models\QuestionSet;
use App\Services\QuestionSetService;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * One question set, chapter by chapter and topic by topic: what is usable
 * from it now (QuestionSetService::usableQuestions()), with the answers,
 * to read through and take questions out of — one chapter on screen at a
 * time. Only ever opens for the teacher whose set it is.
 *
 * @property-read QuestionSet $record
 */
class ViewQuestionSet extends Page
{
    use InteractsWithRecord;

    protected static string $resource = QuestionSetResource::class;

    protected string $view = 'filament.teacher.resources.question-sets.view-question-set';

    public ?int $chapterId = null;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string|Htmlable
    {
        return $this->getRecord()->name;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->getRecord()->classSubject->label();
    }

    protected function getHeaderActions(): array
    {
        return [
            QuestionSetResource::buildExamAction()->record($this->getRecord()),
            QuestionSetResource::renameAction()->record($this->getRecord())->iconButton(false),
            DeleteAction::make()
                ->record($this->getRecord())
                ->successRedirectUrl(QuestionSetResource::getUrl('index')),
        ];
    }

    /**
     * What is usable from the set now, in paper order.
     *
     * @return Collection<int, Question>
     */
    #[Computed]
    public function questions(): Collection
    {
        return app(QuestionSetService::class)->usableQuestions($this->getRecord(), Auth::user());
    }

    /**
     * How many of the set's questions can't be used now — edited and not
     * approved again, rejected, or held by the duplicate check.
     */
    #[Computed]
    public function unavailableCount(): int
    {
        return max($this->getRecord()->firstVersions()->count() - $this->questions->count(), 0);
    }

    /**
     * The set's chapters, in paper order, each with its questions.
     *
     * @return SupportCollection<int, Collection<int, Question>>
     */
    #[Computed]
    public function chapters(): SupportCollection
    {
        return $this->questions->groupBy('chapter_id');
    }

    /**
     * The questions of the chapter on screen (the first one, until the
     * teacher picks another), topic by topic.
     *
     * @return SupportCollection<string, Collection<int, Question>>
     */
    #[Computed]
    public function shownTopics(): SupportCollection
    {
        $chapterId = $this->chapters->has($this->chapterId) ? $this->chapterId : $this->chapters->keys()->first();

        return ($this->chapters->get($chapterId) ?? new Collection)
            ->groupBy(fn (Question $question): string => $question->topic?->name ?? '');
    }

    public function shownChapterId(): ?int
    {
        return $this->chapters->has($this->chapterId) ? $this->chapterId : $this->chapters->keys()->first();
    }

    public function showChapter(int $chapterId): void
    {
        $this->chapterId = $chapterId;
    }

    public function removeQuestion(int $questionId): void
    {
        app(QuestionSetService::class)->remove($this->getRecord(), Auth::user(), $questionId);

        unset($this->questions, $this->chapters, $this->shownTopics, $this->unavailableCount);

        Notification::make()->title(__('Removed from the question set'))->success()->send();
    }
}
