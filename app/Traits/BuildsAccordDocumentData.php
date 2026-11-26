<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

// 3-stage legal document system, 18 Oct 2026. Owner's exact spec for what "common agreement
// details" every stage's PDF must carry: "(i) property name, property details (like area,
// build type 2bhk etc, seller details), property number reference on our website, members of
// the group and share break up of 100%, consensus terms for db questions, non-db question
// responses, comments if any fed at the time of consensus completion." Stage 2/3 reuse the same
// block but the owner was explicit it must be freshly re-read each time ("take from here as it
// may change also"), not copied from a stale Stage 1 snapshot -- hence a single shared method
// called fresh by each stage's own PDF-generation action, never persisted/cached.
trait BuildsAccordDocumentData
{
    protected function commonAgreementDetails(string $groupId): array
    {
        $group = DB::table('groups')->where('id', $groupId)->first();
        $property = $group?->property_id ? DB::table('properties')->where('id', $group->property_id)->first() : null;

        $members = DB::table('group_members')
            ->join('users', 'users.id', '=', 'group_members.user_id')
            ->where('group_members.group_id', $groupId)
            ->where('group_members.status', 'active')
            ->orderBy('group_members.joined_at')
            ->get([
                'group_members.id', 'group_members.anonymous_label', 'group_members.stake_pct',
                'users.name as user_name',
            ]);

        $accord = DB::table('accord_records')->where('group_id', $groupId)->first();

        $terms = [];
        $qMap = ['db1_option_id' => 'DB1', 'db2_option_id' => 'DB2', 'db3_option_id' => 'DB3', 'valuation_option_id' => 'VAL'];
        foreach ($qMap as $col => $code) {
            if ($accord && $accord->$col) {
                $opt = DB::table('options')->where('id', $accord->$col)->first();
                $q = DB::table('db_questions')->where('code', $code)->first();
                if ($opt && $q) {
                    $terms[] = ['label' => $q->label, 'code' => $code, 'value' => $opt->display_name];
                }
            }
        }

        // 26 Nov 2026 -- the restored (24 Nov) DB basket has 5 questions, not 3, and
        // GenerateAccordCard now writes their resolved terms to charter_terms (JSON), not the
        // legacy db1/db2/db3_option_id columns above (which it only still populates for
        // pre-restoration groups still on the old DB1_LEGACY/DB2_LEGACY/DB3_LEGACY codes). This
        // trait's $terms never read charter_terms at all -- confirmed real: every group that
        // resolves AFTER the restoration got a legal PDF with zero deal-breaker terms shown,
        // while the live Accord Card web page (VoterController::accordCard()/purchaseVote(),
        // which already reads charter_terms) displayed them correctly. Same ['label','value']
        // shape those two call sites already use, so the blade views need no change.
        foreach (collect(json_decode($accord?->charter_terms ?? '[]', true)) as $t) {
            $terms[] = ['label' => $t['label'] ?? '', 'code' => $t['question_code'] ?? '', 'value' => $t['option_name'] ?? ''];
        }

        $allResolvedTerms = $accord?->all_resolved_terms ? json_decode($accord->all_resolved_terms, true) : [];

        return [
            'group' => $group,
            'property' => $property,
            'members' => $members,
            'totalStakePct' => round($members->sum('stake_pct'), 2),
            'terms' => $terms,
            'allResolvedTerms' => $allResolvedTerms ?: [],
            'accord' => $accord,
        ];
    }

    protected function signaturesFor(string $groupId, string $documentType)
    {
        return DB::table('group_document_signatures')
            ->where('group_id', $groupId)
            ->where('document_type', $documentType)
            ->get();
    }

    // Still Open #32(a), 23 Oct 2026 -- these PDFs/uploads used to sit on the public disk at a
    // plain, no-login-required URL; anyone with the link (pasted into WhatsApp/email, or found
    // in a log) could read a group's legal documents. Moved to the private ('local') disk; this
    // helper is the only URL these records ever get, and it always routes through
    // GroupDocumentController::download(), which re-checks admin/seller/active-member on every
    // request rather than trusting a static link.
    protected function secureAccordUrl(string $groupId, string $relativePath): string
    {
        return route('groups.documents.file', ['groupId' => $groupId, 'path' => $relativePath]);
    }
}
