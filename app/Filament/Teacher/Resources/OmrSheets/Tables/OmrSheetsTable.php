<?php

namespace App\Filament\Teacher\Resources\OmrSheets\Tables;

use App\Enums\Locale;
use App\Filament\Support\CurrentPanel;
use App\Filament\Support\TableActions;
use App\Filament\Teacher\Resources\OmrChecks\Schemas\OmrCheckForm;
use App\Filament\Teacher\Resources\OmrSheets\Pages\ListOmrSheets;
use App\Models\Exam;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The Teacher's / School's blank OMR sheets (CLAUDE.md rule 10.12): each to
 * print, change or delete — a change to its numbers, or deleting it, means
 * the copies printed before are no longer read on an OMR check.
 */
class OmrSheetsTable
{
    public static function configure(Table $table): Table
    {
        $digits = fn (int $number): string => Locale::current()->writeDigits((string) $number);

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')->label(__('Heading'))->searchable(),
                TextColumn::make('questions')
                    ->label(__('Questions'))
                    ->state(fn (Exam $record): string => $digits($record->answerKey()['questions']))
                    ->alignCenter(),
                TextColumn::make('options')
                    ->label(__('Options'))
                    ->state(fn (Exam $record): string => $digits($record->answerKey()['options']))
                    ->alignCenter(),
                TextColumn::make('created_at')->label(__('Created'))->localDate()->alignCenter(),
            ])
            ->recordUrl(null)
            ->recordActions([
                Action::make('print')
                    ->label(__('Print / download'))
                    ->icon('heroicon-o-printer')
                    ->color('primary')
                    ->url(fn (Exam $record): string => CurrentPanel::route('exams.print', ['exam' => $record, 'answers' => 'omr']))
                    ->openUrlInNewTab(),
                Action::make('edit')
                    ->label(__('Edit'))
                    ->icon('heroicon-o-pencil-square')
                    ->color('gray')
                    ->modalHeading(__('Edit OMR sheet'))
                    ->modalDescription(__('Changing the number of questions or options changes the sheet: copies printed before can no longer be scanned. The heading can be changed freely.'))
                    ->modalWidth(Width::TwoExtraLarge)
                    ->fillForm(fn (Exam $record): array => OmrCheckForm::fillBlankSheet($record))
                    ->schema(OmrCheckForm::blankSheetComponents())
                    ->modalSubmitActionLabel(__('Save'))
                    ->authorize('update')
                    ->action(fn (Exam $record, array $data, ListOmrSheets $livewire, Action $action) => $livewire->saveSheet($data, $action, $record)),
                DeleteAction::make()
                    ->modalDescription(__('Copies of this sheet already printed can no longer be scanned on an OMR check.')),
            ])
            ->toolbarActions(TableActions::bulkDelete());
    }
}
