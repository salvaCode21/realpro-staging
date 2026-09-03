<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MlSeedDataSeeder extends Seeder
{
    public function run(): void
    {
        $records = [];

        // 15 synthetic group runs — varied profiles
        $syntheticRuns = [
            // [predicted_rounds, consistent_no_confidence, model_accuracy, input_profile]
            [3.2, 62.5, 64.0, 'mixed_commercial_5members'],
            [2.1, 71.0, 66.0, 'aligned_residential_3members'],
            [3.5, 58.0, 65.0, 'scattered_commercial_4members'],
            [2.4, 74.0, 67.0, 'near_aligned_mixed_5members'],
            [1.9, 68.0, 68.0, 'aligned_commercial_3members'],
            [3.1, 55.0, 66.5, 'mixed_residential_5members'],
            [2.7, 72.0, 67.5, 'near_aligned_commercial_4members'],
            [2.0, 76.0, 68.5, 'aligned_residential_4members'],
            [3.4, 59.0, 67.0, 'scattered_mixed_5members'],
            [2.3, 70.0, 68.0, 'near_aligned_residential_3members'],
            [2.8, 65.0, 68.5, 'mixed_commercial_4members'],
            [1.8, 78.0, 69.0, 'aligned_commercial_5members'],
            [3.3, 57.0, 68.0, 'scattered_residential_4members'],
            [2.5, 73.0, 69.0, 'near_aligned_commercial_3members'],
            [2.2, 75.0, 69.5, 'aligned_mixed_5members'],
        ];

        foreach ($syntheticRuns as $i => [$rounds, $confidence, $accuracy, $profile]) {
            $records[] = [
                'id'                                    => Str::uuid()->toString(),
                'group_id'                              => null,
                'is_synthetic'                          => true,
                'predicted_rounds'                      => $rounds,
                'predicted_consistent_no_member_id'     => null,
                'predicted_consistent_no_question_id'   => null,
                'consistent_no_confidence'              => $confidence,
                'model_accuracy'                        => $accuracy,
                'model_version'                         => 'v1.0-seed',
                'input_features'                        => json_encode([
                    'profile'       => $profile,
                    'run_number'    => $i + 1,
                    'synthetic'     => true,
                ]),
                'raw_output'                            => json_encode([
                    'predicted_rounds'       => $rounds,
                    'confidence'             => $confidence,
                    'model_accuracy'         => $accuracy,
                    'note'                   => 'Synthetic seed data — accuracy improving as real data accumulates',
                ]),
                'predicted_at'                          => now()->subDays(rand(1, 30)),
                'created_at'                            => now(),
                'updated_at'                            => now(),
            ];
        }

        DB::table('ml_predictions')->insert($records);
        $this->command->info('ML synthetic seed data created: ' . count($records) . ' runs');
        $this->command->info('Model version: v1.0-seed');
        $this->command->info('Average predicted rounds: ' . round(array_sum(array_column($syntheticRuns, 0)) / count($syntheticRuns), 1));
        $this->command->info('Average model accuracy: ' . round(array_sum(array_column($syntheticRuns, 2)) / count($syntheticRuns), 1) . '%');
    }
}
