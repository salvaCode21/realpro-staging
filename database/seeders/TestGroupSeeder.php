<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TestGroupSeeder extends Seeder
{
    public function run(): void
    {
        $user = DB::table('users')->first();
        if (!$user) {
            $this->command->error('No users found. Register first.');
            return;
        }

        // Create dummy users for M2 and M3
        $m2Id = Str::uuid()->toString();
        $m3Id = Str::uuid()->toString();

        DB::table('users')->insert([
            ['id'=>$m2Id,'name'=>'Test Member 2','phone'=>'910000000002','city'=>'Delhi','created_at'=>now(),'updated_at'=>now()],
            ['id'=>$m3Id,'name'=>'Test Member 3','phone'=>'910000000003','city'=>'Mumbai','created_at'=>now(),'updated_at'=>now()],
        ]);

        // Create group
        $groupId = Str::uuid()->toString();
        DB::table('groups')->insert([
            'id'                 => $groupId,
            'name'               => 'Group G-001 — Sector 18',
            'property_city'      => 'Noida',
            'property_type'      => 'commercial',
            'property_cost'      => 4100000,
            'status'             => 'active',
            'creation_permitted' => true,
            'permitted_at'       => now(),
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        // Add members
        foreach ([
            [$user->id, 'M1', 20],
            [$m2Id,     'M2', 30],
            [$m3Id,     'M3', 30],
        ] as [$uid, $label, $stake]) {
            DB::table('group_members')->insert([
                'id'              => Str::uuid()->toString(),
                'group_id'        => $groupId,
                'user_id'         => $uid,
                'stake_pct'       => $stake,
                'stake_inr'       => ($stake / 100) * 4100000,
                'anonymous_label' => $label,
                'status'          => 'active',
                'joined_at'       => now(),
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }

        $this->command->info('Test group created: ' . $groupId);
        $this->command->info('Visit: http://54.221.9.120/groups/' . $groupId);
    }
}
