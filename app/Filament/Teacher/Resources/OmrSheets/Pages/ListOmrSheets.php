<?php

namespace App\Filament\Teacher\Resources\OmrSheets\Pages;

use App\Filament\Support\Concerns\NotifiesValidationFailures;
use App\Filament\Support\CurrentPanel;
use App\Filament\Teacher\Resources\OmrChecks\Schemas\OmrCheckForm;
use App\Filament\Teacher\Resources\OmrSheets\OmrSheetResource;
use App\Models\Exam;
use App\Services\OmrCheckService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * The blank OMR sheets, and making a new one: the form in a window, saved by
 * OmrCheckService — then straight on to its printed sheet.
 */
class ListOmrSheets extends ListRecords
{
    use NotifiesValidationFailures;

    protected static string $resource = OmrSheetResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        return __('Make an OMR sheet once, print as many copies as you need and use them in any exam. To mark the filled-in sheets, make an OMR check with the answer key and scan them there.');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label(__('New OMR sheet'))
                ->icon('heroicon-o-plus')
                ->modalHeading(__('New OMR sheet'))
                ->modalWidth(Width::TwoExtraLarge)
                ->fillForm(fn (): array => OmrCheckForm::fillBlankSheet())
                ->schema(OmrCheckForm::blankSheetComponents())
                ->modalSubmitActionLabel(__('Save'))
                ->action(fn (array $data, Action $action) => $this->saveSheet($data, $action)),
        ];
    }

    /**
     * Saves a new sheet, or changes `$exam` — or says why not.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveSheet(array $data, Action $action, ?Exam $exam = null): void
    {
        $saved = $this->rescueWithNotification(
            fn (): Exam => app(OmrCheckService::class)->saveBlankSheet(Auth::user(), $data, $exam),
            $action,
        );

        if (! $saved) {
            return;
        }

        Notification::make()->title(__('OMR sheet saved'))->success()->send();

        if (! $exam) {
            $this->redirect(CurrentPanel::route('exams.print', ['exam' => $saved, 'answers' => 'omr']));
        }
    }
}
