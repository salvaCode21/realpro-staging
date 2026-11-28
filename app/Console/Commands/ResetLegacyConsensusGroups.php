<?php

namespace App\Console\Commands;

use App\Traits\RecordsVoteHistory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// 26 Nov 2026 -- owner decision, after the 24 Nov restoration orphaned every pre-existing
// group's votes from the live 5-question DB basket (see CLAUDE.md): every group that voted
// before the restoration is dissolved, including ones already at a signed legal-document
// stage, and members re-enter the normal property-interest pipeline from scratch to vote on
// the real 5 questions. Nothing is deleted -- votes/goal_assignments/batna_responses/
// maq_responses/accord_records/signed documents (group_document_signatures/group_deal_records/
// group_registration_records) all stay exactly as they are, as a historical record, per this
// project's standing never-delete-audit-data rule. They simply become inert: the group is
// marked archived, its members' status flips to 'exited' (an existing, real enum value -- no
// schema change needed there), so nothing live treats this group as current.
//
// A "legacy group" is identified objectively, not by a date cutoff or a specific naming
// pattern: any group with at least one vote against a global (non-group-scoped) db_questions
// row that is no longer active. This generalizes the original 24 Nov "_LEGACY" marker so a
// later content revert (e.g. 27 Nov 2026's DB3 -> "DB3_OLD2") is caught by the same
// command automatically, without needing a new, differently-named reset tool each time.
class ResetLegacyConsensusGroups extends Command
{
    use RecordsVoteHistory;

    protected $signature = 'consensus:reset-legacy-groups {--dry-run}';
    protected $description = 'Archive every pre-24-Nov-restoration group and reset its members to re-opt into the property fresh, on the real 5-question DB basket.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $groupIds = DB::table('votes')
            ->join('db_questions', 'db_questions.id', '=', 'votes.question_id')
            ->where('db_questions.is_active', false)
            ->whereNull('db_questions.group_id')
            ->distinct()
            ->pluck('votes.group_id');

        if ($groupIds->isEmpty()) {
            $this->info('No legacy groups found. Nothing to do.');
            return self::SUCCESS;
        }

        $this->info(($dryRun ? '[DRY RUN] ' : '') . "Found {$groupIds->count()} legacy group(s).");

        $totalMembers = 0;
        $totalInterests = 0;

        foreach ($groupIds as $groupId) {
            $group = DB::table('groups')->where('id', $groupId)->first();
            if (!$group) continue;
            if ($group->archived_at) {
                $this->line("  - {$group->name} ({$groupId}) already archived, skipping.");
                continue;
            }

            $members = DB::table('group_members')->where('group_id', $groupId)->get();
            $this->line("  - {$group->name} ({$groupId}): {$members->count()} member(s), property_id=" . ($group->property_id ?? 'none'));

            if ($dryRun) {
                $totalMembers += $members->count();
                continue;
            }

            DB::transaction(function () use ($group, $groupId, $members, &$totalMembers, &$totalInterests) {
                foreach ($members as $m) {
                    // Reset their original property_interests row back to pending/unassigned so
                    // they re-enter the real admin-approval pipeline fresh, same mechanism any
                    // new interest goes through -- not a parallel/shortcut path.
                    if ($group->property_id) {
                        $affected = DB::table('property_interests')
                            ->where('user_id', $m->user_id)
                            ->where('property_id', $group->property_id)
                            ->where('group_id', $groupId)
                            ->update([
                                'status' => 'pending',
                                'group_id' => null,
                                'decided_by' => null,
                                'decided_at' => null,
                                'updated_at' => now(),
                            ]);
                        $totalInterests += $affected;
                    }

                    DB::table('group_members')->where('id', $m->id)->update([
                        'status' => 'exited',
                        'updated_at' => now(),
                    ]);

                    // response_value is varchar(20) -- 'restoration_fresh_start' (23 chars)
                    // overflowed it, caught live against the test DB. Shortened.
                    $this->recordVoteHistory($groupId, $m->id, null, null, null, 'group_reset', 'fresh_start');
                    $totalMembers++;
                }

                DB::table('groups')->where('id', $groupId)->update([
                    'archived_at' => now(),
                    'archived_reason' => 'restoration_fresh_start',
                    'updated_at' => now(),
                ]);
            });

            $this->line("    -> archived, {$members->count()} member(s) reset.");
        }

        $this->info(($dryRun ? '[DRY RUN] would reset' : 'Reset') . " {$totalMembers} member(s)" . ($dryRun ? '' : " and {$totalInterests} property_interests row(s)") . ".");
        return self::SUCCESS;
    }
}
