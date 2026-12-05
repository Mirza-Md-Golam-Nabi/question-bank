<?php

namespace App\Filament\Teacher\Resources\OmrSheets;

use App\Enums\ExamType;
use App\Filament\Support\Concerns\TranslatesResourceLabels;
use App\Filament\Support\NavigationGroup;
use App\Filament\Teacher\Resources\OmrSheets\Pages\ListOmrSheets;
use App\Filament\Teacher\Resources\OmrSheets\Tables\OmrSheetsTable;
use App\Models\Exam;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The Teacher's and School's blank OMR sheets (CLAUDE.md rule 10.12): a
 * heading, how many questions and options — no answer key — printed free in
 * as many copies as needed and used for any exam. Scanned on an OMR check
 * (OmrCheckResource), never here. Each is an exam of its own type, printed
 * by the exams' own printed sheet; made and changed only through
 * OmrCheckService::saveBlankSheet().
 */
class OmrSheetResource extends Resource
{
    use TranslatesResourceLabels;

    protected static ?string $model = Exam::class;

    protected static ?string $modelLabel = 'blank OMR sheet';

    protected static ?string $pluralModelLabel = 'blank OMR sheets';

    protected static ?string $navigationLabel = 'Make OMR sheets';

    protected static ?string $slug = 'omr-sheets';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Exams;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('created_by', auth()->id())
            ->where('exam_type', ExamType::BlankOmrSheet);
    }

    public static function table(Table $table): Table
    {
        return OmrSheetsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOmrSheets::route('/'),
        ];
    }
}
