{{--
    The OMR answer sheet a student fills in by hand — and the teacher's phone
    reads (CLAUDE.md rule 10.11). Everything inside the frame sits exactly
    where App\Support\OmrSheet says, in millimetres: the four corner squares
    and the row of code cells between the top two are what the scanner finds
    the sheet and tells the exam and page by. Below the heading, every MCQ
    (numbered as on the question paper) in columns with a circle per option,
    then blank rows up to the number of questions the teacher chose;
    on the right the number grids — only the roll number's is read, and it
    shows as many columns as the print settings' `omr_roll_digits`
    (print-settings.js) — and the boxes written in by hand. Circles, their
    letters and the stripes are red/pink, which the reader does not see.
    A paper too long for one sheet goes on to the next. On A5 the whole
    frame is printed smaller (OmrSheet::A5_SCALE, print-settings.js), its
    words not as much (--qb-omr-text). Each part — the answer list with
    every other word, and each number grid — is printed in its own language
    from the print settings (PrintSettings::OMR_LANGUAGES): words, letters
    and numbers, whatever language the panel is in.

    @var \App\Models\Exam $exam
    @var \Illuminate\Support\Collection $mcqQuestions
    @var array<string, string> $languages  part => 'bn' or 'en' (PrintSettings::omrLanguages())
--}}
@php
    use App\Enums\Locale;
    use App\Filament\Support\QuestionDisplay;
    use App\Support\OmrSheet;

    $panelLocale = app()->getLocale();
    $language = $languages['sheet'];
    app()->setLocale($language);

    $digits = fn (string $text): string => Locale::current()->writeDigits($text);
    $mm = fn (float $value): string => round($value, 2).'mm';
    $pages = (new OmrSheet($exam, $mcqQuestions))->pages();
    $half = OmrSheet::MARKER_SIZE / 2;
    $gridLabel = fn (array $grid, string $gridLanguage, int $row): string => $grid['labels'] === 'letters'
        ? QuestionDisplay::letter($row, $gridLanguage)
        : Locale::from($gridLanguage)->writeDigits((string) $row);
@endphp

@foreach ($pages as $page)
    <section class="qb-omr" data-omr-sheet lang="{{ $language }}">
        <div class="qb-omr-frame" style="width: {{ $mm(OmrSheet::WIDTH) }}; height: {{ $mm(OmrSheet::HEIGHT) }}">
            @foreach (OmrSheet::markers() as [$x, $y])
                <span class="qb-omr-solid" style="left: {{ $mm($x - $half) }}; top: {{ $mm($y - $half) }}; border-width: {{ $mm($half) }}"></span>
            @endforeach

            @foreach (OmrSheet::codeCells() as $bit => [$x, $y])
                @if ($page['code'][$bit] === '1')
                    <span class="qb-omr-solid" style="left: {{ $mm($x - OmrSheet::CODE_CELL / 2) }}; top: {{ $mm($y - OmrSheet::CODE_CELL / 2) }}; border-width: {{ $mm(OmrSheet::CODE_CELL / 2) }}"></span>
                @endif
            @endforeach

            <header class="qb-omr-heading" style="left: 10mm; top: {{ $mm(OmrSheet::HEADING_TOP) }}; width: {{ $mm(OmrSheet::WIDTH - 20) }}; height: {{ $mm(OmrSheet::HEADING_HEIGHT) }}">
                {{-- The institution's name, then the heading — the largest words on the sheet — with the logo to the left of them both. --}}
                <div class="qb-paper-brand qb-omr-brand" data-print-brand>
                    <img class="qb-paper-logo" data-print-logo alt="" hidden>
                    <p class="qb-paper-institution" data-print-institution hidden></p>
                    <p class="qb-omr-exam-title" data-print-part="exam_title">{{ $exam->title }}</p>
                </div>

                @if ($exam->classSubject || $exam->subject)
                    <p class="qb-omr-exam">
                        @if ($exam->classSubject)
                            <span data-print-part="class">{{ $exam->classSubject->academicClass->name }}</span>
                        @endif
                        @if ($exam->subject)
                            <span data-print-part="subject">{{ $exam->subject->display_name }}</span>
                        @endif
                    </p>
                @endif

                <p class="qb-omr-title">
                    {{ __('Answer sheet of the objective test') }}
                    @if (count($pages) > 1)
                        <span class="qb-omr-page">({{ __('Sheet :page of :pages', ['page' => $digits((string) ($page['index'] + 1)), 'pages' => $digits((string) count($pages))]) }})</span>
                    @endif
                </p>

                <p class="qb-omr-warning">{{ __('Do not make any mark or write anything on the answer sheet except in the places given for it') }}</p>
                <p class="qb-omr-pen">{{ __('Must be filled in with a ball-point pen') }}</p>
            </header>

            {{--
                The lines of the question columns and the number grids are drawn in SVG, in mm, each line once —
                as CSS borders the browser rounds each to a whole pixel when printing, so two lines meant to lie
                on top of each other show double, and a PDF viewer draws a border on one side thicker than a
                border all round.
            --}}
            {{-- The question columns: a head row (the only place with a line between the numbers and the circles), then a row per question. --}}
            @foreach ($page['columns'] as $column)
                @php
                    $columnHeight = OmrSheet::COLUMN_HEAD + $column['rows'] * $page['rowPitch'] + 0.6;
                    $headLine = OmrSheet::COLUMN_HEAD + 0.2;
                    $numberLine = OmrSheet::NUMBER_WIDTH + 0.5;
                @endphp
                <svg class="qb-omr-lines" aria-hidden="true" style="left: {{ $mm($column['x']) }}; top: {{ $mm(OmrSheet::BODY_TOP) }}" width="{{ $mm($column['width']) }}" height="{{ $mm($columnHeight) }}" viewBox="0 0 {{ round($column['width'], 3) }} {{ round($columnHeight, 3) }}">
                    <rect class="qb-omr-lines-frame" x="0.175" y="0.175" width="{{ round($column['width'] - 0.35, 3) }}" height="{{ round($columnHeight - 0.35, 3) }}" />
                    <line x1="0.35" y1="{{ $headLine }}" x2="{{ round($column['width'] - 0.35, 3) }}" y2="{{ $headLine }}" />
                    <line x1="{{ $numberLine }}" y1="0.35" x2="{{ $numberLine }}" y2="{{ $headLine }}" />
                </svg>
                <div class="qb-omr-column" style="left: {{ $mm($column['x']) }}; top: {{ $mm(OmrSheet::BODY_TOP) }}; width: {{ $mm($column['width']) }}; height: {{ $mm($columnHeight) }}; --qb-omr-number-width: {{ $mm(OmrSheet::NUMBER_WIDTH) }}; --qb-omr-head: {{ $mm(OmrSheet::COLUMN_HEAD) }}">
                    <span class="qb-omr-column-head">{{ __('Q. no.') }}</span>
                    <span class="qb-omr-column-head">{{ __('Answer list') }}</span>
                </div>
            @endforeach

            @foreach ($page['questions'] as $question)
                @php $column = $page['columns'][intdiv($loop->index, $page['columns'][0]['rows'])]; @endphp
                <span class="qb-omr-stripe" style="left: {{ $mm($column['x'] + OmrSheet::NUMBER_WIDTH + 0.6) }}; top: {{ $mm($question['y'] - $page['stripe'] / 2) }}; width: {{ $mm($column['width'] - OmrSheet::NUMBER_WIDTH - 1.2) }}; height: {{ $mm($page['stripe']) }}"></span>
                <span class="qb-omr-number" style="left: {{ $mm($question['x']) }}; top: {{ $mm($question['y'] - $page['rowPitch'] / 2) }}; width: {{ $mm(OmrSheet::NUMBER_WIDTH) }}; height: {{ $mm($page['rowPitch']) }}; font-size: calc({{ $mm(min(4.2, $page['rowPitch'] * 0.55)) }} * var(--qb-omr-text))">{{ $digits((string) $question['number']) }}</span>
                @foreach ($question['options'] as $option => [$x, $y])
                    <span class="qb-omr-bubble"
                          style="left: {{ $mm($x - $page['bubble'] / 2) }}; top: {{ $mm($y - $page['bubble'] / 2) }}; width: {{ $mm($page['bubble']) }}; height: {{ $mm($page['bubble']) }}; font-size: calc({{ $mm($page['bubble'] * 0.55) }} * var(--qb-omr-text))">{{ QuestionDisplay::letter($option) }}</span>
                @endforeach
            @endforeach

            {{-- The number grids: a column per digit, a box on top to write it in. --}}
            @foreach (OmrSheet::grids() as $key => $grid)
                @php
                    $gridLanguage = $languages[$key];
                    $gridHeight = round(OmrSheet::gridHeight($grid), 3);
                    $stripWidth = round($grid['pitch'] + 0.3, 3);
                    $titleLine = OmrSheet::GRID_TITLE + 0.15;
                    $writeLine = OmrSheet::GRID_TITLE + OmrSheet::GRID_WRITE_ROW + 0.45;
                @endphp
                <div class="qb-omr-grid" data-omr-grid="{{ $key }}" lang="{{ $gridLanguage }}" @if ($key === 'roll') data-omr-roll @endif>
                    {{-- On white, inside the lines around it: it hides the digit columns' lines that run up through it. --}}
                    <span class="qb-omr-grid-title @if ($key === 'roll') qb-omr-grid-title--roll @endif"
                          style="left: {{ $mm($grid['x'] + 0.3) }}; top: {{ $mm($grid['y'] + 0.3) }}; width: {{ $mm($grid['columns'] * $grid['pitch'] - 0.3) }}; height: {{ $mm(OmrSheet::GRID_TITLE - 0.3) }}; --qb-omr-pitch: {{ $mm($grid['pitch']) }}">{{ __($grid['title'], [], $gridLanguage) }}</span>

                    {{--
                        A digit's column draws its own part of the lines across (over the line between it and the
                        next, where they overlap: parts that only met would leave a pale seam), and its right line
                        from the top line to the bottom one (the first its left too; ending inside them, not darkening their edge) — so a roll number with fewer digits
                        (print-settings.js hides the columns after them) still ends in a line, and the title's
                        right side is the last shown column's line.
                    --}}
                    @foreach (OmrSheet::gridColumns($grid) as $index => $circles)
                        <div @if ($key === 'roll') data-omr-roll-column="{{ $index }}" @endif>
                            <svg class="qb-omr-lines" aria-hidden="true" style="left: {{ $mm($grid['x'] + $index * $grid['pitch']) }}; top: {{ $mm($grid['y']) }}" width="{{ $mm($stripWidth) }}" height="{{ $mm($gridHeight) }}" viewBox="0 0 {{ $stripWidth }} {{ $gridHeight }}">
                                <rect class="qb-omr-lines-write" x="0.3" y="{{ OmrSheet::GRID_TITLE + 0.3 }}" width="{{ round($grid['pitch'] - 0.3, 3) }}" height="{{ OmrSheet::GRID_WRITE_ROW }}" />
                                <rect class="qb-omr-lines-circles" x="0.3" y="{{ $writeLine + 0.15 }}" width="{{ round($grid['pitch'] - 0.3, 3) }}" height="{{ round($gridHeight - $writeLine - 0.45, 3) }}" />
                                @foreach ([0.15, $titleLine, $writeLine, $gridHeight - 0.15] as $lineY)
                                    <line x1="0" y1="{{ round($lineY, 3) }}" x2="{{ $stripWidth }}" y2="{{ round($lineY, 3) }}" />
                                @endforeach
                                @if ($index === 0)
                                    <line x1="0.15" y1="0.15" x2="0.15" y2="{{ $gridHeight - 0.15 }}" />
                                @endif
                                <line x1="{{ round($grid['pitch'] + 0.15, 3) }}" y1="0.15" x2="{{ round($grid['pitch'] + 0.15, 3) }}" y2="{{ $gridHeight - 0.15 }}" />
                            </svg>
                            @foreach ($circles as $row => [$x, $y])
                                @php $label = $gridLabel($grid, $gridLanguage, $row); @endphp
                                {{-- The Bangla ০ already sits in the middle of its line (exam-print's .qb-omr-bubble). --}}
                                <span class="qb-omr-bubble qb-omr-bubble--grid" @if ($label === '০') data-omr-centred-glyph @endif
                                      style="left: {{ $mm($x - $grid['bubble'] / 2) }}; top: {{ $mm($y - $grid['bubble'] / 2) }}; width: {{ $mm($grid['bubble']) }}; height: {{ $mm($grid['bubble']) }}">{{ $label }}</span>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endforeach

            @foreach (OmrSheet::boxes() as $box)
                <span class="qb-omr-box" style="left: {{ $mm($box['x']) }}; top: {{ $mm($box['y']) }}; width: {{ $mm($box['width']) }}; height: {{ $mm($box['height']) }}"></span>
                @if ($box['labelBefore'])
                    <span class="qb-omr-box-label qb-omr-box-label--before" style="right: {{ $mm(OmrSheet::WIDTH - $box['x'] + 1.5) }}; top: {{ $mm($box['y']) }}; height: {{ $mm($box['height']) }}">{{ __($box['label']) }} :</span>
                @else
                    <span class="qb-omr-box-label" style="left: {{ $mm($box['x']) }}; top: {{ $mm($box['y'] + $box['height'] + 0.8) }}; width: {{ $mm($box['width']) }}">{{ __($box['label']) }}</span>
                @endif
            @endforeach
        </div>
    </section>
@endforeach

@php app()->setLocale($panelLocale); @endphp
