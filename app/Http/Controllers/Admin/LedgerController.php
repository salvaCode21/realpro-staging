<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MemberAreaController;
use App\Services\AdminAccess;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * 22 Dec 2026 -- admin entry for the member month-wise statement. There is no payment rail
 * yet, so the monthly figures (rent received, maintenance, tax, ...) for each group's whole
 * property are entered here by admin; every member's statement shows their stake-% share.
 */
class LedgerController extends Controller
{
    private function kinds(): array
    {
        return MemberAreaController::INCOME + MemberAreaController::DEDUCTIONS;
    }

    public function index(Request $request)
    {
        $groups = DB::table('groups')->leftJoin('properties', 'properties.id', '=', 'groups.property_id')
            ->orderBy('groups.name')
            ->get(['groups.id', 'groups.name', 'groups.status', 'properties.city', 'properties.reference_code'])
            ->map(fn ($g) => ['id' => $g->id, 'label' => $g->name . ($g->city ? " · {$g->city}" : '') . ($g->reference_code ? " ({$g->reference_code})" : '')]);

        $groupId = $request->query('group') ?: ($groups->first()['id'] ?? null);
        $entries = $groupId ? DB::table('property_ledger_entries')->where('group_id', $groupId)
            ->orderByDesc('entry_month')->orderByDesc('created_at')->get()
            ->map(fn ($e) => [
                'id' => $e->id, 'month' => Carbon::parse($e->entry_month)->format('Y-m'), 'kind' => $e->kind,
                'income' => isset(MemberAreaController::INCOME[$e->kind]), 'amount_inr' => (float) $e->amount_inr, 'note' => $e->note,
            ]) : collect();

        return Inertia::render('Admin/Ledger', [
            'groups'  => $groups,
            'groupId' => $groupId,
            'entries' => $entries,
            'kinds'   => collect($this->kinds())->map(fn ($l, $k) => ['key' => $k, 'label' => $l, 'income' => isset(MemberAreaController::INCOME[$k])])->values(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'group_id'   => 'required|uuid|exists:groups,id',
            'month'      => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'kind'       => ['required', 'in:' . implode(',', array_keys($this->kinds()))],
            'amount_inr' => 'required|numeric|min:0.01|max:999999999999',
            'note'       => 'nullable|string|max:300',
        ]);
        $id = (string) Str::uuid();
        DB::table('property_ledger_entries')->insert([
            'id' => $id, 'group_id' => $data['group_id'], 'entry_month' => $data['month'] . '-01',
            'kind' => $data['kind'], 'amount_inr' => $data['amount_inr'], 'note' => $data['note'] ?? null,
            'created_by' => Auth::id(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        AdminAccess::log(Auth::id(), 'ledger.add', 'group', $data['group_id'],
            ['entry' => $id, 'month' => $data['month'], 'kind' => $data['kind'], 'amount_inr' => (float) $data['amount_inr']], $request);

        return redirect()->route('admin.ledger', ['group' => $data['group_id']])->with('status', 'Entry added.');
    }

    public function destroy(Request $request, string $id)
    {
        $e = DB::table('property_ledger_entries')->where('id', $id)->first();
        if (!$e) abort(404);
        DB::table('property_ledger_entries')->where('id', $id)->delete();
        AdminAccess::log(Auth::id(), 'ledger.delete', 'group', $e->group_id,
            ['entry' => $id, 'month' => substr($e->entry_month, 0, 7), 'kind' => $e->kind, 'amount_inr' => (float) $e->amount_inr], $request);

        return redirect()->route('admin.ledger', ['group' => $e->group_id])->with('status', 'Entry removed.');
    }
}
