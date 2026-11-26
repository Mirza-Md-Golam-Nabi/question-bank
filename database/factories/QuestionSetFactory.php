<?php

namespace Database\Factories;

use App\Models\ClassSubject;
use App\Models\QuestionSet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuestionSet>
 */
class QuestionSetFactory extends Factory
{
    protected $model = QuestionSet::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->teacher(),
            'class_subject_id' => ClassSubject::factory(),
            'name' => fake()->words(3, true),
        ];
    }
}
