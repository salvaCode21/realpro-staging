<?php

namespace App\Http\Controllers;

use App\Traits\BuildsAccordDocumentData;
use App\Traits\RecordsVoteHistory;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

// 3-stage legal document system, 18 Oct 2026 -- Stages 2 and 3 (Deal-Closed/Purchase Record,
// Post-Registration Record), plus the shared tick+typed-name sign-off endpoint used by all 3
// stages (Stage 1's "Consensus Record" itself is admin-generated, see
// Admin\AccordDocumentController; this controller is the member/seller/admin-facing half).
class GroupDocumentController extends Controller
{
    use BuildsAccordDocumentData, RecordsVoteHistory;

    // Owner's exact spec: "let there be an update from group members, seller, admin either to
    // do that by tap to update... that shall trigger once succeeded tapped by someone." Any of
    // the three roles may act -- resolved server-side, never trusted from the client, same
    // discipline as group_messages.sender_role.
    private function actorRole(string $groupId): array
    {
        $user = Auth::user();
        $group = DB::table('groups')->where('id', $groupId)->first();
        if (!$group) abort(404);

        if ($user->is_admin) {
            return ['role' => 'admin', 'member' => null, 'group' => $group];
        }
        if ($group->seller_user_id === $user->id) {
            return ['role' => 'seller', 'member' => null, 'group' => $group];
        }
        $member = DB::table('group_members')->where('group_id', $groupId)->where('user_id', $user->id)->where('status', 'active')->first();
        if ($member) {
            return ['role' => 'member', 'member' => $member, 'group' => $group];
        }
        abort(403, 'You are not part of this group.');
    }

    private function mySignerId(array $ctx): string
    {
        return $ctx['member']?->id ?? Auth::id();
    }

    // ────────────────────────────────────────────────────────────────────
    // Stage 2 — Deal-Closed / Purchase Record
    // ────────────────────────────────────────────────────────────────────

    public function dealShow(string $groupId)
    {
        $ctx = $this->actorRole($groupId);
        $deal = DB::table('group_deal_records')->where('group_id', $groupId)->first();
        $signatures = $deal ? $this->signaturesFor($groupId, 'deal_record') : collect();

        return Inertia::render('Groups/DealRecord', [
            'groupId' => $groupId,
            'groupName' => $ctx['group']->name,
            'myRole' => $ctx['role'],
            'deal' => $deal,
            'pdfUrl' => $deal?->pdf_url,
            'signatures' => $signatures,
            'mySigned' => $signatures->contains('member_id', $this->mySignerId($ctx)),
            'consensusPdfReady' => (bool) DB::table('accord_records')->where('group_id', $groupId)->whereNotNull('pdf_generated_at')->exists(),
        ]);
    }

    public function dealUpdate(Request $request, string $groupId)
    {
        $ctx = $this->actorRole($groupId);

        $request->validate([
            'status' => 'required|in:in_process,failed,succeeded',
            'company_registration_status' => 'required_if:status,succeeded|in:registered,applied,under_formation',
            'company_registration_number' => 'nullable|string|max:100',
            'purchase_price_inr' => 'required_if:status,succeeded|nullable|numeric|min:0',
            'payment_terms' => 'required_if:status,succeeded|nullable|string',
            'company_registration_doc' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx',
        ]);

        // Guard against the Stage 1 doc not existing yet -- the deal record's own PDF reuses
        // Stage 1's consensus terms, so it makes no sense to mark "succeeded" before Stage 1
        // has even been generated.
        if ($request->status === 'succeeded') {
            $hasConsensusDoc = DB::table('accord_records')->where('group_id', $groupId)->whereNotNull('pdf_generated_at')->exists();
            if (!$hasConsensusDoc) abort(422, 'The Stage 1 Consensus Record must be generated before the deal can be marked succeeded.');
        }

        $docUrl = null;
        if ($request->hasFile('company_registration_doc')) {
            $path = $request->file('company_registration_doc')->store("accord-documents/{$groupId}/deal", 'local');
            $docUrl = $this->secureAccordUrl($groupId, Str::after($path, "accord-documents/{$groupId}/"));
        }

        $existing = DB::table('group_deal_records')->where('group_id', $groupId)->first();
        // Double-fire guard -- once succeeded, the record is locked; later taps cannot flip it
        // back or regenerate the PDF with different numbers (owner's "records locked/immutable,
        // each lifecycle change gets its own new timestamped record" instruction).
        if ($existing && $existing->status === 'succeeded') {
            abort(422, 'This deal has already been marked succeeded and is locked.');
        }

        $update = [
            'status' => $request->status,
            'last_updated_by_user_id' => Auth::id(),
            'last_updated_by_role' => $ctx['role'],
            'updated_at' => now(),
        ];

        if ($request->status === 'succeeded') {
            $update = array_merge($update, [
                'company_registration_status' => $request->company_registration_status,
                'company_registration_number' => $request->company_registration_number,
                'succeeded_at' => now(),
            ]);
            if ($docUrl) $update['company_registration_doc_url'] = $docUrl;
            $update['purchase_price_inr'] = $request->purchase_price_inr;
            $update['payment_terms'] = $request->payment_terms;
        }

        if ($existing) {
            DB::table('group_deal_records')->where('group_id', $groupId)->update($update);
        } else {
            DB::table('group_deal_records')->insert(array_merge($update, [
                'id' => Str::uuid()->toString(), 'group_id' => $groupId, 'created_at' => now(),
            ]));
        }

        if ($ctx['member']) {
            $this->recordVoteHistory($groupId, $ctx['member']->id, null, null, null, 'deal_status', $request->status);
        }

        if ($request->status === 'succeeded') {
            $this->generateDealPdf($groupId);
        }

        return back()->with('status', 'Deal status updated.');
    }

    private function generateDealPdf(string $groupId): void
    {
        $data = $this->commonAgreementDetails($groupId);
        $deal = DB::table('group_deal_records')->where('group_id', $groupId)->first();
        $data['deal'] = $deal;
        $data['signatures'] = $this->signaturesFor($groupId, 'deal_record');

        $pdf = Pdf::loadView('pdf.deal-record', $data);
        $path = "accord-documents/{$groupId}/deal-record.pdf";
        Storage::disk('local')->put($path, $pdf->output());

        DB::table('group_deal_records')->where('group_id', $groupId)->update([
            'pdf_url' => $this->secureAccordUrl($groupId, 'deal-record.pdf'), 'pdf_generated_at' => now(), 'updated_at' => now(),
        ]);
    }

    // ────────────────────────────────────────────────────────────────────
    // Stage 3 — Post-Registration Record
    // ────────────────────────────────────────────────────────────────────

    public function registrationShow(string $groupId)
    {
        $ctx = $this->actorRole($groupId);
        $deal = DB::table('group_deal_records')->where('group_id', $groupId)->first();
        $registration = DB::table('group_registration_records')->where('group_id', $groupId)->first();
        $signatures = $registration ? $this->signaturesFor($groupId, 'registration_record') : collect();

        return Inertia::render('Groups/RegistrationRecord', [
            'groupId' => $groupId,
            'groupName' => $ctx['group']->name,
            'myRole' => $ctx['role'],
            'dealSucceeded' => $deal && $deal->status === 'succeeded',
            'registration' => $registration,
            'pdfUrl' => $registration?->pdf_url,
            'signatures' => $signatures,
            'mySigned' => $signatures->contains('member_id', $this->mySignerId($ctx)),
        ]);
    }

    public function registrationStore(Request $request, string $groupId)
    {
        $ctx = $this->actorRole($groupId);

        $deal = DB::table('group_deal_records')->where('group_id', $groupId)->first();
        if (!$deal || $deal->status !== 'succeeded') {
            abort(422, 'The deal must be marked succeeded (Stage 2) before registration can be recorded.');
        }
        if (DB::table('group_registration_records')->where('group_id', $groupId)->exists()) {
            abort(422, 'A registration record already exists for this group and is locked.');
        }

        $request->validate([
            'registration_proof' => 'required|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx',
            'registration_number' => 'nullable|string|max:100',
        ]);

        $path = $request->file('registration_proof')->store("accord-documents/{$groupId}/registration", 'local');
        $url = $this->secureAccordUrl($groupId, Str::after($path, "accord-documents/{$groupId}/"));

        DB::table('group_registration_records')->insert([
            'id' => Str::uuid()->toString(),
            'group_id' => $groupId,
            'registration_proof_url' => $url,
            'registration_number' => $request->registration_number,
            'uploaded_by_user_id' => Auth::id(),
            'uploaded_by_role' => $ctx['role'],
            'registered_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($ctx['member']) {
            $this->recordVoteHistory($groupId, $ctx['member']->id, null, null, null, 'registration_record', 'uploaded');
        }

        $data = $this->commonAgreementDetails($groupId);
        $data['deal'] = $deal;
        $data['registration'] = DB::table('group_registration_records')->where('group_id', $groupId)->first();
        $data['signatures'] = $this->signaturesFor($groupId, 'registration_record');

        $pdf = Pdf::loadView('pdf.registration-record', $data);
        $pdfPath = "accord-documents/{$groupId}/registration-record.pdf";
        Storage::disk('local')->put($pdfPath, $pdf->output());

        DB::table('group_registration_records')->where('group_id', $groupId)->update([
            'pdf_url' => $this->secureAccordUrl($groupId, 'registration-record.pdf'), 'pdf_generated_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('status', 'Registration proof uploaded and record generated.');
    }

    // ────────────────────────────────────────────────────────────────────
    // Shared sign-off — tick + typed name, all 3 stages
    // ────────────────────────────────────────────────────────────────────

    public function sign(Request $request, string $groupId, string $documentType)
    {
        if (!in_array($documentType, ['consensus_record', 'deal_record', 'registration_record'], true)) abort(404);

        $request->validate(['signed_name' => 'required|string|max:150', 'agreed' => 'required|boolean']);
        if (!$request->boolean('agreed')) abort(422, 'You must tick "I agree" to sign.');

        $user = Auth::user();
        $group = DB::table('groups')->where('id', $groupId)->first();
        if (!$group) abort(404);

        $isSeller = $group->seller_user_id === $user->id;
        $member = DB::table('group_members')->where('group_id', $groupId)->where('user_id', $user->id)->where('status', 'active')->first();

        if (!$member && !$isSeller) abort(403, 'Only active group members or the seller may sign.');

        $signId = $member->id ?? $user->id;
        $existing = DB::table('group_document_signatures')
            ->where('group_id', $groupId)->where('document_type', $documentType)->where('member_id', $signId)->first();

        $values = [
            'signed_as_seller' => $isSeller && !$member,
            'signed_name' => $request->signed_name,
            'agreed' => true,
            'signed_at' => now(),
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('group_document_signatures')->where('id', $existing->id)->update($values);
        } else {
            DB::table('group_document_signatures')->insert(array_merge($values, [
                'id' => Str::uuid()->toString(),
                'group_id' => $groupId,
                'document_type' => $documentType,
                'member_id' => $signId,
                'created_at' => now(),
            ]));
        }

        // Real gap found by live testing, not static review: a document generated before a
        // member signs would otherwise show "No members have signed yet" forever -- the sign-off
        // tick is pointless if it never reaches the actual legal PDF. Content (property/terms/
        // deal numbers) stays locked once generated, per the owner's "records locked/immutable"
        // instruction -- only the sign-off list is re-rendered here, by re-running the exact same
        // generation each stage already uses.
        // 2 Dec 2026 -- "Blockchain hashing/timestamping of the Accord Record" (columns existed,
        // designed, never written -- see accord_records.blockchain_hash/_block/_stamped_at,
        // deliberately deferred in the original 3-stage build per the owner's own words: "note
        // as pending to build"). This app's own established framing of "blockchain" elsewhere
        // (Seven Steps Step 6, why-invest card 3's "chronologically recorded... non-tamperable")
        // is a tamper-evident hash chain, not an external blockchain network -- built that way:
        // SHA-256 of (previous block's own hash + this record's full agreed content + every
        // signature + a timestamp), giving a verifiable, append-only chain across every group's
        // Consensus Record. Stamped once, the moment every ACTIVE member has signed the
        // Consensus Record specifically (Stage 1 -- the record that actually carries the
        // resolved DB/MH/MI terms this hash is meant to lock in); never re-stamped afterward.
        // Run BEFORE regeneratePdfAfterSign() below, not after -- so the one PDF render that
        // completes the signature set already reflects the fresh stamp, rather than needing a
        // second sign to catch up.
        if ($documentType === 'consensus_record') {
            $this->stampBlockchainIfComplete($groupId);
        }

        $this->regeneratePdfAfterSign($groupId, $documentType);

        return back()->with('status', 'Signature recorded.');
    }

    private function stampBlockchainIfComplete(string $groupId): void
    {
        $accord = DB::table('accord_records')->where('group_id', $groupId)->first();
        if (!$accord || !$accord->pdf_generated_at || $accord->blockchain_stamped_at) {
            return; // not generated yet, or already stamped -- an append-only ledger entry is
            // never overwritten once set.
        }

        $activeMemberIds = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->pluck('id');
        if ($activeMemberIds->isEmpty()) return;

        $signatures = DB::table('group_document_signatures')
            ->where('group_id', $groupId)->where('document_type', 'consensus_record')
            ->whereIn('member_id', $activeMemberIds)
            ->orderBy('signed_at')
            ->get();
        if ($signatures->count() < $activeMemberIds->count()) return; // still waiting on someone

        $contentParts = [
            $groupId, $accord->db1_option_id, $accord->db2_option_id, $accord->db3_option_id,
            $accord->valuation_option_id, $accord->all_resolved_terms, $accord->admin_comment,
        ];
        foreach ($signatures as $s) {
            $contentParts[] = $s->member_id.'|'.$s->signed_name.'|'.$s->signed_at;
        }
        $content = implode("\n", array_map(fn ($p) => (string) $p, $contentParts));

        // Sequential block number, chained off whatever the previous block (across EVERY
        // group's own Consensus Record -- one shared chain, not one per group) last hashed to.
        $prevBlock = DB::table('accord_records')->whereNotNull('blockchain_block')
            ->orderByRaw('CAST(blockchain_block AS INTEGER) DESC')->first();
        $prevHash = $prevBlock->blockchain_hash ?? 'GENESIS';
        $blockNumber = $prevBlock ? ((int) $prevBlock->blockchain_block + 1) : 1;
        $stampedAt = now();
        $hash = hash('sha256', $prevHash.'|'.$content.'|'.$stampedAt->toIso8601String());

        DB::table('accord_records')->where('group_id', $groupId)->update([
            'blockchain_hash' => $hash,
            'blockchain_block' => (string) $blockNumber,
            'blockchain_stamped_at' => $stampedAt,
            'updated_at' => $stampedAt,
        ]);

        DB::table('group_messages')->insert([
            'id' => Str::uuid()->toString(),
            'group_id' => $groupId,
            'sender_user_id' => Auth::id(),
            'sender_role' => 'admin',
            'body' => "Every active member has now signed the Consensus Record -- it has been stamped into this platform's tamper-evident record chain (block #{$blockNumber}).",
            'created_at' => $stampedAt,
            'updated_at' => $stampedAt,
        ]);
    }

    private function regeneratePdfAfterSign(string $groupId, string $documentType): void
    {
        if ($documentType === 'consensus_record') {
            $accord = DB::table('accord_records')->where('group_id', $groupId)->first();
            if (!$accord?->pdf_generated_at) return; // not generated by admin yet -- nothing to refresh
            $data = $this->commonAgreementDetails($groupId);
            $data['signatures'] = $this->signaturesFor($groupId, 'consensus_record');
            $pdf = Pdf::loadView('pdf.consensus-record', $data);
            $path = "accord-documents/{$groupId}/consensus-record.pdf";
            Storage::disk('local')->put($path, $pdf->output());
        } elseif ($documentType === 'deal_record') {
            $deal = DB::table('group_deal_records')->where('group_id', $groupId)->first();
            if (!$deal?->pdf_generated_at) return;
            $this->generateDealPdf($groupId);
        } elseif ($documentType === 'registration_record') {
            $registration = DB::table('group_registration_records')->where('group_id', $groupId)->first();
            if (!$registration?->pdf_generated_at) return;
            $data = $this->commonAgreementDetails($groupId);
            $data['deal'] = DB::table('group_deal_records')->where('group_id', $groupId)->first();
            $data['registration'] = $registration;
            $data['signatures'] = $this->signaturesFor($groupId, 'registration_record');
            $pdf = Pdf::loadView('pdf.registration-record', $data);
            $path = "accord-documents/{$groupId}/registration-record.pdf";
            Storage::disk('local')->put($path, $pdf->output());
        }
    }

    // Still Open #32(a) fix -- the only way to reach any of these files now. Reuses the exact
    // same actorRole() gate every other screen in this controller uses (admin/seller/active
    // member), re-checked on every single download, not just once when the page first renders.
    public function download(string $groupId, string $path)
    {
        $this->actorRole($groupId);

        if (str_contains($path, '..')) abort(404);
        $diskPath = "accord-documents/{$groupId}/{$path}";
        if (!Storage::disk('local')->exists($diskPath)) abort(404);

        return Storage::disk('local')->response($diskPath);
    }
}
