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

        foreach ($resolved as $c) {
            $question = DB::table('db_questions')->where('id', $c->question_id)->first();
            $option = $c->majority_option_id ? DB::table('options')->where('id', $c->majority_option_id)->first() : null;
            if (!$question) continue;

            $col = match ($question->code) {
                'DB1' => 'db1_option_id',
                'DB2' => 'db2_option_id',
                'DB3' => 'db3_option_id',
                'VAL' => 'valuation_option_id',
                default => null,
            };

            if ($col) {
                $update[$col] = $option?->id;
            } else {
                // A group-added ad-hoc question (question_proposals -> populateProposal()) or
                // any future non-DB question -- no dedicated column, captured in the JSON
                // snapshot instead. Per the owner's spec item (3)(i): "non-db question responses"
                // belong in the same Stage 1 document.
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

        DB::table('accord_records')->updateOrInsert(['group_id' => $this->groupId], $update);

        Log::info("Accord Consensus Record (Stage 1) populated for group {$this->groupId}");
    }
}
