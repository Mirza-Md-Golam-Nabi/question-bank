<?php

namespace App\Filament\Teacher\Resources\QuestionSets\Pages;

use App\Filament\Teacher\Pages\SelectQuestions;
use App\Filament\Teacher\Resources\QuestionSets\QuestionSetResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * The teacher's question sets. A new one is made from the question
 * picker's final view (or an exam's menu), so the button goes there.
 */
class ListQuestionSets extends ListRecords
{
    protected static string $resource = QuestionSetResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        return __('Keep questions you use again under a name, then build an exam from them in one click. To make a set, select questions chapter by chapter and press "Save as a question set" on the final view — or save the questions of an exam you have already made from the exams list.');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('select')
                ->label(__('Select questions for a new set'))
                ->icon(Heroicon::OutlinedPlus)
                ->url(SelectQuestions::getUrl()),
        ];
    }
}
