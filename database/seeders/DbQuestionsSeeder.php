<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DbQuestionsSeeder extends Seeder
{
    public function run(): void
    {
        $questions = [
            [
                'id' => Str::uuid()->toString(),
                'code' => 'DB1',
                'label' => 'Ownership Structure',
                'question_text' => 'How should the co-ownership be legally structured? Each option has different implications for liability, taxation, and management.',
                'anchor_option_code' => 'c',
                'consensus_threshold' => 90.00,
                'sequence' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => Str::uuid()->toString(),
                'code' => 'DB2',
                'label' => 'Early Exit Mechanism',
                'question_text' => 'What should happen if a member wants to exit before the group\'s agreed hold period ends?',
                'anchor_option_code' => 'b',
                'consensus_threshold' => 90.00,
                'sequence' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => Str::uuid()->toString(),
                'code' => 'DB3',
                'label' => 'Distress Exit Mechanism',
                'question_text' => 'What happens if a member faces financial distress and must exit urgently — before the agreed hold period?',
                'anchor_option_code' => 'b',
                'consensus_threshold' => 90.00,
                'sequence' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => Str::uuid()->toString(),
                'code' => 'VAL',
                'label' => 'Valuation Formula',
                'question_text' => 'How should the property be valued when a member exits or the group sells?',
                'anchor_option_code' => 'b',
                'consensus_threshold' => 80.00,
                'sequence' => 4,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => Str::uuid()->toString(),
                'code' => 'PUR',
                'label' => 'Purchase Vote',
                'question_text' => 'The group has reached governance consensus. Do you vote GO to proceed with purchasing this property?',
                'anchor_option_code' => 'a',
                'consensus_threshold' => 75.00,
                'sequence' => 5,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('db_questions')->insert($questions);
        $this->command->info('DB Questions seeded: ' . count($questions));
    }
}
