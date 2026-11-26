@php
    /**
     * One question set (ViewQuestionSet): its chapters on one side, the
     * questions of the chapter on screen on the other, topic by topic.
     */
    use App\Enums\QuestionType;

    $chapters = $this->chapters;
    $shownChapterId = $this->shownChapterId();
@endphp

<x-filament-panels::page>
    @if ($this->unavailableCount > 0)
        <p class="rounded-lg bg-warning-50 px-4 py-3 text-sm text-warning-700 dark:bg-warning-500/10 dark:text-warning-400">
            {{ trans_choice(':count question of this set cannot be used now: it has been rejected, or edited and not approved yet. It comes back once it can be used again.|:count questions of this set cannot be used now: they have been rejected, or edited and not approved yet. They come back once they can be used again.', $this->unavailableCount) }}
        </p>
    @endif

    @if ($chapters->isEmpty())
        <x-filament::empty-state
            :heading="__('No questions to show')"
            :description="__('Select questions and save them to this set from the final view of the question picker.')"
            icon="heroicon-o-bookmark"
        />
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <nav class="space-y-2 lg:sticky lg:top-20 lg:self-start" aria-label="{{ __('Chapters') }}">
                @foreach ($chapters as $chapterId => $chapterQuestions)
                    <button
                        type="button"
                        wire:key="set-chapter-{{ $chapterId }}"
                        wire:click="showChapter({{ $chapterId }})"
                        @class([
                            'flex w-full items-start justify-between gap-2 rounded-lg px-3 py-2 text-start text-sm ring-1 transition',
                            'bg-primary-50 ring-primary-500 dark:bg-primary-500/10' => $chapterId === $shownChapterId,
                            'bg-white ring-gray-950/5 hover:bg-gray-50 dark:bg-gray-900 dark:ring-white/10 dark:hover:bg-white/5' => $chapterId !== $shownChapterId,
                        ])
                    >
                        <span class="min-w-0 font-medium text-gray-950 dark:text-white">{{ $chapterQuestions->first()->chapter->name }}</span>
                        <span class="shrink-0 text-xs text-gray-500 dark:text-gray-400">
                            @foreach ([QuestionType::Mcq, QuestionType::Cq] as $type)
                                @php($typeCount = $chapterQuestions->where('question_type', $type)->count())
                                @if ($typeCount > 0)
                                    <span class="ms-1">{{ $type->getLabel() }}: {{ $typeCount }}</span>
                                @endif
                            @endforeach
                        </span>
                    </button>
                @endforeach
            </nav>

            <div class="space-y-6 lg:col-span-2">
                @foreach ($this->shownTopics as $topicName => $topicQuestions)
                    <section wire:key="set-topic-{{ $shownChapterId }}-{{ md5($topicName) }}" class="space-y-3">
                        <h3 class="flex items-center gap-2 text-base font-semibold text-gray-950 dark:text-white">
                            {{ $topicName !== '' ? $topicName : __('Without a topic') }}
                            <x-filament::badge color="gray">{{ $topicQuestions->count() }}</x-filament::badge>
                        </h3>

                        @foreach ($topicQuestions as $question)
                            <div
                                wire:key="set-question-{{ $question->id }}"
                                class="flex gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
                            >
                                @include('filament.support.pages.question-picker.question-card', ['question' => $question, 'showAnswers' => true])

                                <x-filament::icon-button
                                    icon="heroicon-o-trash"
                                    color="danger"
                                    :label="__('Remove from the set')"
                                    wire:click="removeQuestion({{ $question->id }})"
                                    wire:confirm="{{ __('Remove this question from the set?') }}"
                                />
                            </div>
                        @endforeach
                    </section>
                @endforeach
            </div>
        </div>
    @endif
</x-filament-panels::page>
