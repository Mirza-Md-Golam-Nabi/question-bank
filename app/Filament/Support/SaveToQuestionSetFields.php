<?php

namespace App\Filament\Support;

use App\Models\QuestionSet;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;

/**
 * The window's fields for saving questions to a question set (CLAUDE.md
 * rule 10.13) — a new set, or one of the teacher's sets of the same class
 * + subject. The same from the question picker's final view and from an
 * exam on the exams list; QuestionSetService does the saving.
 */
class SaveToQuestionSetFields
{
    public const NEW_SET = 'new';

    public const EXISTING_SET = 'existing';

    /**
     * @param  Closure  $classSubjectId  The class + subject being saved — evaluated by Filament, so it may take `$record`.
     * @return array<int, Component|Field>
     */
    public static function make(Closure $classSubjectId): array
    {
        $options = fn (Component $component): array => QuestionSet::optionsFor(Auth::user(), $component->evaluate($classSubjectId));

        return [
            ToggleButtons::make('target')
                ->label(__('Save to'))
                ->options([
                    self::NEW_SET => __('A new question set'),
                    self::EXISTING_SET => __('One of my question sets'),
                ])
                ->default(self::NEW_SET)
                ->inline()
                ->live()
                ->required()
                // Nothing to add to until the teacher has a set of this subject.
                ->visible(fn (ToggleButtons $component): bool => $options($component) !== []),
            TextInput::make('name')
                ->label(__('Question set name'))
                ->placeholder(__('e.g. Chapter 3 — weekly test'))
                ->required()
                ->maxLength(255)
                ->visible(fn (Get $get): bool => ($get('target') ?? self::NEW_SET) === self::NEW_SET),
            Select::make('question_set_id')
                ->label(__('Question set'))
                ->options($options)
                ->required()
                ->visible(fn (Get $get): bool => $get('target') === self::EXISTING_SET),
        ];
    }

    /**
     * The teacher's own set picked in the window, if adding to one.
     *
     * @param  array<string, mixed>  $data
     */
    public static function setFrom(array $data): ?QuestionSet
    {
        if (($data['target'] ?? self::NEW_SET) !== self::EXISTING_SET) {
            return null;
        }

        return QuestionSet::query()->where('user_id', Auth::id())->findOrFail($data['question_set_id'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function nameFrom(array $data): ?string
    {
        return ($data['target'] ?? self::NEW_SET) === self::EXISTING_SET ? null : ($data['name'] ?? null);
    }
}
