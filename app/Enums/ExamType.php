<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ExamType: string implements HasLabel
{
    case TeacherExam = 'teacher_exam';
    case SelfPractice = 'self_practice';
    /** Only OMR sheets checked against an answer key the teacher typed in — no questions (CLAUDE.md rule 10.12). */
    case OmrCheck = 'omr_check';
    /** A blank OMR sheet to print and use with any OMR check — no questions, no answer key (CLAUDE.md rule 10.12). */
    case BlankOmrSheet = 'blank_omr_sheet';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::TeacherExam => __('Teacher Exam'),
            self::SelfPractice => __('Self Practice'),
            self::OmrCheck => __('OMR check'),
            self::BlankOmrSheet => __('Blank OMR sheet'),
        };
    }

    /**
     * The kinds with no questions of their own — only OMR sheet rows from
     * `exams.answer_key` (Exam::answerKeyQuestions()): never in the exams
     * list, the question picker or anything counted over exams.
     *
     * @return list<self>
     */
    public static function questionless(): array
    {
        return [self::OmrCheck, self::BlankOmrSheet];
    }
}
