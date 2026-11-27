<?php

namespace App\Support;

use App\Models\Chapter;
use App\Models\Question;
use App\Models\QuestionRate;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * What paying a Staff member for an approved question reads — who wrote
 * it, its subject, the rate in effect, the writer's profile — each read
 * once for as long as one approval (or one batch of them) runs, instead of
 * again for every question. Only the reading is here; what is paid is
 * Question::recordStaffEarningIfOwnerIsStaff()'s (CLAUDE.md rule 6).
 */
final class StaffEarningLookups
{
    /** @var array<int, User|null> */
    private array $writers = [];

    /** @var array<int, int|null> */
    private array $subjects = [];

    /** @var array<int, float> Keyed by subject id (0 for "no subject"). */
    private array $rates = [];

    /** @var array<int, StaffProfile> */
    private array $profiles = [];

    /**
     * Reads at once what approving these questions will ask for: their
     * writers, and the subjects and rates of the Staff members' ones.
     *
     * @param  Collection<int, Question>  $questions
     */
    public function prime(Collection $questions): self
    {
        $writerIds = $questions->pluck('created_by')->filter()->unique()->diff(array_keys($this->writers));

        if ($writerIds->isNotEmpty()) {
            $found = User::query()->whereKey($writerIds)->get()->keyBy('id');
            $writerIds->each(fn (int $id) => $this->writers[$id] = $found->get($id));
        }

        $chapterIds = $questions->pluck('chapter_id')->filter()->unique()->diff(array_keys($this->subjects));

        if ($chapterIds->isNotEmpty()) {
            $found = Chapter::query()->whereKey($chapterIds)->with('classSubject:id,subject_id')->get(['id', 'class_subject_id'])->keyBy('id');
            $chapterIds->each(fn (int $id) => $this->subjects[$id] = $found->get($id)?->classSubject?->subject_id);
        }

        $subjectIds = collect($this->subjects)->map(fn (?int $id): int => (int) $id)->unique()->diff(array_keys($this->rates));

        if ($subjectIds->isNotEmpty()) {
            $this->rates += QuestionRate::ratesFor($subjectIds);
        }

        return $this;
    }

    /**
     * Who wrote a question — read now, not from a loaded relation: a list
     * loads only the writer's name, and without the role no one would be
     * paid.
     */
    public function writer(int $userId): ?User
    {
        if (! array_key_exists($userId, $this->writers)) {
            $this->writers[$userId] = User::query()->find($userId);
        }

        return $this->writers[$userId];
    }

    public function rateForChapter(int $chapterId): float
    {
        if (! array_key_exists($chapterId, $this->subjects)) {
            $this->subjects[$chapterId] = Chapter::query()->with('classSubject:id,subject_id')->find($chapterId, ['id', 'class_subject_id'])?->classSubject?->subject_id;
        }

        $subjectId = (int) $this->subjects[$chapterId];

        return $this->rates[$subjectId] ??= QuestionRate::rateFor($subjectId);
    }

    public function profileOf(User $staff): StaffProfile
    {
        return $this->profiles[$staff->id] ??= StaffProfile::firstOrCreateFor($staff);
    }
}
