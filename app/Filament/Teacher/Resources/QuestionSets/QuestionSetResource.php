<?php

namespace App\Filament\Teacher\Resources\QuestionSets;

use App\Filament\Support\Concerns\TranslatesResourceLabels;
use App\Filament\Support\NavigationGroup;
use App\Filament\Teacher\Pages\SelectQuestions;
use App\Filament\Teacher\Resources\QuestionSets\Pages\ListQuestionSets;
use App\Filament\Teacher\Resources\QuestionSets\Pages\ViewQuestionSet;
use App\Models\QuestionSet;
use App\Services\QuestionSetService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * The Teacher's question sets (CLAUDE.md rule 10.13): questions of one
 * class + subject kept under a name, to build exams from again. A set is
 * made, and added to, from the question picker's final view or from an
 * exam on the exams list — so this resource has no create form; every
 * change goes through QuestionSetService.
 */
class QuestionSetResource extends Resource
{
    use TranslatesResourceLabels;

    protected static ?string $model = QuestionSet::class;

    protected static ?string $modelLabel = 'Question set';

    protected static ?string $pluralModelLabel = 'Question sets';

    protected static ?string $navigationLabel = 'Question sets';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookmark;

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::QuestionBank;

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('classSubject.academicClass', 'classSubject.subject')->withCount('firstVersions'))
            ->defaultSort('updated_at', 'desc')
            ->recordUrl(fn (QuestionSet $record): string => ViewQuestionSet::getUrl(['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('classSubject')
                    ->label(__('Class · Subject'))
                    ->state(fn (QuestionSet $record): string => $record->classSubject->label()),
                TextColumn::make('first_versions_count')
                    ->label(__('Questions'))
                    ->numeric(),
                TextColumn::make('updated_at')
                    ->label(__('Last changed'))
                    ->localDateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('class_subject_id')
                    ->label(__('Class · Subject'))
                    ->options(fn (): array => QuestionSet::query()
                        ->where('user_id', Auth::id())
                        ->with('classSubject.academicClass', 'classSubject.subject')
                        ->get()
                        ->pluck('classSubject')
                        ->unique('id')
                        ->mapWithKeys(fn ($classSubject): array => [$classSubject->id => $classSubject->label()])
                        ->all()),
            ])
            ->recordActions([
                self::buildExamAction(),
                self::renameAction(),
                DeleteAction::make()->iconButton(),
            ]);
    }

    /**
     * Opens the question picker with the set's usable questions selected.
     */
    public static function buildExamAction(): Action
    {
        return Action::make('buildExam')
            ->label(__('Build an exam'))
            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
            ->color('primary')
            ->url(fn (QuestionSet $record): string => SelectQuestions::getUrl(['set' => $record->id]));
    }

    public static function renameAction(): Action
    {
        return Action::make('rename')
            ->label(__('Rename'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->iconButton()
            ->fillForm(fn (QuestionSet $record): array => ['name' => $record->name])
            ->schema([
                TextInput::make('name')->label(__('Question set name'))->required()->maxLength(255),
            ])
            ->modalSubmitActionLabel(__('Save'))
            ->authorize('update')
            ->action(function (QuestionSet $record, array $data): void {
                app(QuestionSetService::class)->rename($record, Auth::user(), $data['name']);

                Notification::make()->title(__('Saved'))->success()->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuestionSets::route('/'),
            'view' => ViewQuestionSet::route('/{record}'),
        ];
    }
}
