<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

// Rebuilt 18 Oct 2026 as part of the 3-stage legal document system -- this closes CLAUDE.md's
// Still Open #4, confirmed real with direct live evidence on 18 Oct 2026 (the Accord Card
// screen's own real JSON payload showed "terms":[] even for a fully-resolved group): this job
// previously computed a $terms array used only for Log::info(), never actually writing
// db1_option_id/db2_option_id/db3_option_id/valuation_option_id -- the one thing the closing
// record is for. Fixed: now writes the real resolved option for each DB question, plus a JSON
// snapshot of any resolved group-scoped ad-hoc question (built via question_proposals) under
// all_resolved_terms, since those have no dedicated column.
//
// Per the owner's exact spec for Stage 1 ("Consensus Record"): PDF rendering is a deliberate,
// admin-triggered step (admin may add a comment first, via Admin\AccordDocumentController), not
// something this job does automatically on dispatch -- so this job's only job is to make sure
// the record exists with the real, correct data the moment it's needed. charter_pdf_url/
// pdf_generated_at stay null until an admin actually generates the document.
class GenerateAccordCard implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $groupId) {}

    public function handle(): void
    {
        $group = DB::table('groups')->where('id', $this->groupId)->first();
        if (!$group) return;

        $resolved = DB::table('group_consensus')
            ->where('group_id', $this->groupId)
            ->where('status', 'resolved')
            ->get();

        $update = [
            'id' => Str::uuid()->toString(),
            'created_at' => now(),
            'updated_at' => now(),
            'accord_reached_at' => now(),
        ];

        $allResolvedTerms = [];
        $charterTerms = [];

        foreach ($resolved as $c) {
            $question = DB::table('db_questions')->where('id', $c->question_id)->first();
            $option = $c->majority_option_id ? DB::table('options')->where('id', $c->majority_option_id)->first() : null;
            if (!$question) continue;

            // Legacy 3-question DB set (pre-24 Nov groups, code renamed to DB1_LEGACY etc. by
            // the 24 Nov migration) -- keep writing the dedicated columns so an already-
            // in-flight group's Accord Card keeps resolving correctly.
            $legacyCol = match ($question->code) {
                'DB1_LEGACY' => 'db1_option_id',
                'DB2_LEGACY' => 'db2_option_id',
                'DB3_LEGACY' => 'db3_option_id',
                default => null,
            };
            if ($question->code === 'VAL') {
                $update['valuation_option_id'] = $option?->id;
                continue;
            }
            if ($legacyCol) {
                $update[$legacyCol] = $option?->id;
                continue;
            }

            // 24 Nov 2026 -- restored "Final Consensus Charter" depth from the owner's
            // uploaded Consensus_Engine_Closeout_Complete file: each term now carries its own
            // rationale (the option's own real description/anchor rationale, already seeded
            // with the restored question set) and a vote-basis breakdown of who reached the
            // position independently vs via BATNA/MAQ, not just a bare option id.
            $voteBasis = $this->voteBasisFor($this->groupId, $question->id, $option?->id);

            if ($question->basket === 'DB') {
                $charterTerms[] = [
                    'question_code' => $question->code,
                    'label' => $question->label,
                    'option_code' => $option?->code,
                    'option_name' => $option?->display_name,
                    'rationale' => $option?->description,
                    'achieved_pct' => $c->majority_pct,
                    'vote_basis' => $voteBasis,
                ];
            } else {
                // MH/MI resolved terms -- governance detail, not deal-breaker terms, kept in
                // the lighter JSON snapshot rather than the full Charter term list.
                $allResolvedTerms[] = [
                    'question_code' => $question->code,
                    'label' => $question->label,
                    'option_code' => $option?->code,
                    'option_label' => $option?->display_name,
                    'achieved_pct' => $c->majority_pct,
                ];
            }
        }

        $update['all_resolved_terms'] = json_encode($allResolvedTerms);
        if (!empty($charterTerms)) {
            $update['charter_terms'] = json_encode($charterTerms);
        }

        DB::table('accord_records')->updateOrInsert(['group_id' => $this->groupId], $update);

        Log::info("Accord Consensus Record (Stage 1) populated for group {$this->groupId}");
    }

    // Restored from the Closeout file's own Charter format ("Vote basis | V2(30%)+V3(15%)+...
    // = 70% independent anchor. V1(20%) accepted by MAQ. Total: 90%."): names which active
    // members reached the resolved position on their own KR1/KR2 vote vs. via MAQ acceptance.
    private function voteBasisFor(string $groupId, string $questionId, ?string $resolvedOptionId): string
    {
        if (!$resolvedOptionId) return '';
        $members = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->get();
        $latest = DB::table('votes')->where('group_id', $groupId)->where('question_id', $questionId)->where('is_current', true)->get()->keyBy('member_id');
        $maq = DB::table('maq_responses')->where('group_id', $groupId)->where('question_id', $questionId)->where('response', 'yes')->pluck('member_id');

        $independent = []; $viaMaq = [];
        foreach ($members as $m) {
            $v = $latest[$m->id] ?? null;
            if ($v && $v->option_id === $resolvedOptionId) {
                $independent[] = "{$m->anonymous_label}({$m->stake_pct}%)";
            } elseif ($maq->contains($m->id)) {
                $viaMaq[] = "{$m->anonymous_label}({$m->stake_pct}%)";
            }
        }
        $indStake = $members->whereIn('anonymous_label', array_map(fn($s) => explode('(', $s)[0], $independent))->sum('stake_pct');
        $parts = [];
        if ($independent) $parts[] = implode('+', $independent) . " = {$indStake}% independent anchor";
        if ($viaMaq) $parts[] = implode('+', $viaMaq) . ' accepted by MAQ';
        return implode('. ', $parts);
    }
}
