<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\BuildsAccordDocumentData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

// 3-stage legal document system, 18 Oct 2026 -- the admin half of Stage 1 ("Consensus
// Record"). Owner's exact spec: once consensus is reached, "the generate document system shall
// ask admin, any comment to add, then pdf document generates." GenerateAccordCard already
// creates the accord_records row with real db1/db2/db3_option_id the moment consensus
// resolves + stake hits 100% -- this controller is the deliberate admin review step that turns
// that data into the actual signed-off PDF, patterned after the existing propertyListings()
// review-queue (same requireAdmin() gate, same list-then-detail shape).
class AccordDocumentController extends Controller
{
    use BuildsAccordDocumentData;

    private function requireAdmin()
    {
        $user = Auth::user();
        if (!$user || !$user->is_admin) abort(403, 'Admin access required');
        return $user;
    }

    public function index()
    {
        $this->requireAdmin();

        $records = DB::table('accord_records')
            ->join('groups', 'groups.id', '=', 'accord_records.group_id')
            ->orderByRaw('accord_records.pdf_generated_at IS NOT NULL, accord_records.created_at DESC')
            ->get([
                'accord_records.group_id', 'accord_records.pdf_generated_at', 'accord_records.created_at',
                'groups.name as group_name', 'groups.status as group_status',
            ]);

        return Inertia::render('Admin/AccordDocuments', ['records' => $records]);
    }

    public function show(string $groupId)
    {
        $this->requireAdmin();
        $data = $this->commonAgreementDetails($groupId);
        if (!$data['group']) abort(404);

        return Inertia::render('Admin/AccordDocumentDetail', [
            'groupId' => $groupId,
            'groupName' => $data['group']->name,
            'property' => $data['property'],
            'members' => $data['members'],
            'totalStakePct' => $data['totalStakePct'],
            'terms' => $data['terms'],
            'allResolvedTerms' => $data['allResolvedTerms'],
            'adminComment' => $data['accord']?->admin_comment,
            'pdfGeneratedAt' => $data['accord']?->pdf_generated_at,
            'pdfUrl' => $data['accord']?->charter_pdf_url,
            'signatures' => $this->signaturesFor($groupId, 'consensus_record'),
        ]);
    }

    public function generate(Request $request, string $groupId)
    {
        $admin = $this->requireAdmin();
        $request->validate(['admin_comment' => 'nullable|string|max:2000']);

        $accord = DB::table('accord_records')->where('group_id', $groupId)->first();
        if (!$accord) abort(404, 'No consensus record exists yet for this group.');

        DB::table('accord_records')->where('group_id', $groupId)->update([
            'admin_comment' => $request->admin_comment,
            'updated_at' => now(),
        ]);

        $data = $this->commonAgreementDetails($groupId);
        $data['signatures'] = $this->signaturesFor($groupId, 'consensus_record');

        $pdf = Pdf::loadView('pdf.consensus-record', $data);
        $path = "accord-documents/{$groupId}/consensus-record.pdf";
        Storage::disk('public')->put($path, $pdf->output());
        $url = Storage::disk('public')->url($path);

        DB::table('accord_records')->where('group_id', $groupId)->update([
            'charter_pdf_url' => $url,
            'pdf_generated_at' => now(),
            'pdf_generated_by' => $admin->id,
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Consensus Record generated.');
    }
}
