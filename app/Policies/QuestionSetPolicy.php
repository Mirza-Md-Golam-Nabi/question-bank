<?php

namespace App\Policies;

use App\Models\QuestionSet;
use App\Models\User;

/**
 * A question set is only ever its own teacher's (CLAUDE.md rule 10.13).
 */
class QuestionSetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->keepsQuestionSets();
    }

    public function view(User $user, QuestionSet $questionSet): bool
    {
        return $questionSet->user_id === $user->id;
    }

    public function update(User $user, QuestionSet $questionSet): bool
    {
        return $questionSet->user_id === $user->id;
    }

    public function delete(User $user, QuestionSet $questionSet): bool
    {
        return $questionSet->user_id === $user->id;
    }

    public function deleteAny(User $user): bool
    {
        return $user->role->keepsQuestionSets();
    }
}
