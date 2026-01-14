<?php

namespace Database\Seeders;

use App\Models\Contest;
use App\Models\ContestQuestion;
use App\Models\QuestionOption;
use App\Models\User;
use Illuminate\Database\Seeder;

class ContestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();

        if (!$admin) {
            return;
        }

        $normalContest = Contest::firstOrCreate(
            ['name' => 'General Knowledge'],
            [
                'description' => 'Normal contest example',
                'access_level' => 'normal',
                'start_at' => now()->subDay(),
                'end_at' => now()->addDays(7),
                'prize' => 'Gift Card',
                'status' => 'active',
                'created_by' => $admin->id,
            ]
        );

        $vipContest = Contest::firstOrCreate(
            ['name' => 'VIP Challenge'],
            [
                'description' => 'VIP only contest example',
                'access_level' => 'vip',
                'start_at' => now()->subDay(),
                'end_at' => now()->addDays(7),
                'prize' => 'VIP Box',
                'status' => 'active',
                'created_by' => $admin->id,
            ]
        );

        $this->seedQuestions($normalContest);
        $this->seedQuestions($vipContest, true);
    }

    protected function seedQuestions(Contest $contest, bool $vip = false): void
    {
        if ($contest->questions()->exists()) {
            return;
        }

        $q1 = ContestQuestion::create([
            'contest_id' => $contest->id,
            'question' => 'What is 2 + 2?',
            'type' => 'single',
            'points' => 1,
            'sort_order' => 1,
        ]);

        QuestionOption::insert([
            [
                'contest_question_id' => $q1->id,
                'option_text' => '3',
                'is_correct' => false,
                'sort_order' => 1,
            ],
            [
                'contest_question_id' => $q1->id,
                'option_text' => '4',
                'is_correct' => true,
                'sort_order' => 2,
            ],
        ]);

        $q2 = ContestQuestion::create([
            'contest_id' => $contest->id,
            'question' => 'Select prime numbers',
            'type' => 'multi',
            'points' => 2,
            'sort_order' => 2,
        ]);

        QuestionOption::insert([
            [
                'contest_question_id' => $q2->id,
                'option_text' => '2',
                'is_correct' => true,
                'sort_order' => 1,
            ],
            [
                'contest_question_id' => $q2->id,
                'option_text' => '4',
                'is_correct' => false,
                'sort_order' => 2,
            ],
            [
                'contest_question_id' => $q2->id,
                'option_text' => '5',
                'is_correct' => true,
                'sort_order' => 3,
            ],
        ]);

        $q3 = ContestQuestion::create([
            'contest_id' => $contest->id,
            'question' => $vip ? 'VIP access includes special perks.' : 'The sky is blue.',
            'type' => 'boolean',
            'points' => 1,
            'sort_order' => 3,
        ]);

        QuestionOption::insert([
            [
                'contest_question_id' => $q3->id,
                'option_text' => 'True',
                'is_correct' => true,
                'sort_order' => 1,
            ],
            [
                'contest_question_id' => $q3->id,
                'option_text' => 'False',
                'is_correct' => false,
                'sort_order' => 2,
            ],
        ]);
    }
}
