<?php

namespace App\Http\Controllers;

use App\Services\DashboardConsensusTracker;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * 22 Dec 2026 -- member dashboard sidebar pages (owner spec): Saved properties, Month-wise
 * statement, History and My roles. Financials / My records live in DashboardController.
 * Every page also sends `tracker` so the top-bar Reminders bell works on it.
 */
class MemberAreaController extends Controller
{
    private function tracker($user): array
    {
        return (new DashboardConsensusTracker())->tabsFor($user);
    }

    private function propertyTitle($p): string
    {
        $type = $p->property_sub_type ?: $p->property_type;
        return trim(implode(' · ', array_filter([$type ? ucwords(str_replace('_', ' ', $type)) : null, $p->city]))) ?: 'Property';
    }

    // ---------------------------------------------------------------- Saved properties

    // Heart / Save on the property pages. Toggles; returns to the same page.
    public function toggleSave(string $id)
    {
        $user = Auth::user();
        if (!DB::table('properties')->where('id', $id)->exists()) abort(404);

        $existing = DB::table('saved_properties')->where('user_id', $user->id)->where('property_id', $id);
        if ($existing->exists()) {
            $existing->delete();
            $msg = 'Removed from your saved properties.';
        } else {
            DB::table('saved_properties')->insert([
                'id' => (string) Str::uuid(), 'user_id' => $user->id, 'property_id' => $id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $msg = 'Saved. Find it under Saved properties on your dashboard.';
        }
        return back()->with('status', $msg);
    }

    public function saved()
    {
        $user = Auth::user();
        $rows = DB::table('saved_properties')
            ->join('properties', 'properties.id', '=', 'saved_properties.property_id')
            ->where('saved_properties.user_id', $user->id)
            ->orderByDesc('saved_properties.created_at')
            ->get(['properties.*', 'saved_properties.created_at as saved_at']);

        $myInterests = DB::table('property_interests')->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'approved'])->pluck('requested_stake_pct', 'property_id');

        $props = $rows->map(function ($p) use ($myInterests) {
            $photo = DB::table('property_media')->where('property_id', $p->id)->whereNotIn('media_type', ['video', 'virtual_tour'])->orderBy('sequence')->value('url');
            $groupIds = DB::table('groups')->where('property_id', $p->id)->pluck('id');
            $taken = (float) DB::table('property_interests')->where('property_id', $p->id)->where('status', 'pending')->sum('requested_stake_pct')
                + ($groupIds->isEmpty() ? 0 : (float) DB::table('group_members')->whereIn('group_id', $groupIds)->where('status', 'active')->sum('stake_pct'));
            return [
                'id'          => $p->id,
                'title'       => $this->propertyTitle($p),
                'ref'         => $p->reference_code,
                'address'     => $p->property_address,
                'price_lacs'  => $p->expected_price_lacs !== null ? (float) $p->expected_price_lacs : null,
                'yield_pct'   => $p->gross_yield_pct !== null ? (float) $p->gross_yield_pct : null,
                'area_sqft'   => $p->carpet_area_sqft ?? $p->built_up_area_sqft,
                'rating'      => $p->admin_rating !== null ? (float) $p->admin_rating : null,
                'taken_pct'   => round($taken, 2),
                'photo'       => $photo,
                'available'   => $p->admin_status === 'approved' && $p->is_active,
                'my_interest' => isset($myInterests[$p->id]) ? (float) $myInterests[$p->id] : null,
                'saved_at'    => Carbon::parse($p->saved_at)->toIso8601String(),
            ];
        })->values();

        return Inertia::render('DashboardSaved', ['properties' => $props, 'tracker' => $this->tracker($user)]);
    }

    // ---------------------------------------------------------------- Month-wise statement

    public const INCOME = ['rent' => 'Rent / distribution', 'other_income' => 'Other income'];
    public const DEDUCTIONS = ['maintenance' => 'Maintenance', 'tax' => 'Property tax', 'other_expense' => 'Other expense'];

    public function statement()
    {
        $user = Auth::user();
        $memberships = DB::table('group_members')->join('groups', 'groups.id', '=', 'group_members.group_id')
            ->leftJoin('properties', 'properties.id', '=', 'groups.property_id')
            ->where('group_members.user_id', $user->id)
            ->whereIn('group_members.status', ['active', 'exit_request_pending', 'exited'])
            ->get(['groups.id as group_id', 'groups.name as group_name', 'group_members.stake_pct', 'group_members.status as member_status',
                   'properties.city', 'properties.property_type', 'properties.property_sub_type', 'properties.reference_code']);

        $labels = self::INCOME + self::DEDUCTIONS;
        $out = [];
        foreach ($memberships as $m) {
            $share = (float) $m->stake_pct / 100;
            $entries = DB::table('property_ledger_entries')->where('group_id', $m->group_id)
                ->orderBy('entry_month')->orderBy('created_at')->get();

            $months = [];
            foreach ($entries as $e) {
                $key = Carbon::parse($e->entry_month)->format('Y-m');
                $isIncome = isset(self::INCOME[$e->kind]);
                $mine = round((float) $e->amount_inr * $share, 2);
                $months[$key] ??= ['month' => $key, 'income' => 0, 'deductions' => 0, 'entries' => []];
                $months[$key][$isIncome ? 'income' : 'deductions'] += $mine;
                $months[$key]['entries'][] = [
                    'kind' => $e->kind, 'label' => $labels[$e->kind] ?? ucfirst($e->kind), 'income' => $isIncome,
                    'whole_inr' => (float) $e->amount_inr, 'mine_inr' => $mine, 'note' => $e->note,
                ];
            }
            ksort($months);
            $balance = 0;
            foreach ($months as &$mo) {
                $mo['net'] = round($mo['income'] - $mo['deductions'], 2);
                $balance = round($balance + $mo['net'], 2);
                $mo['balance'] = $balance;
            }
            unset($mo);

            $type = $m->property_sub_type ?: $m->property_type;
            $out[] = [
                'group_id'   => $m->group_id,
                'title'      => trim(implode(' · ', array_filter([$type ? ucwords(str_replace('_', ' ', $type)) : null, $m->city]))) ?: $m->group_name,
                'ref'        => $m->reference_code,
                'group_name' => $m->group_name,
                'stake_pct'  => (float) $m->stake_pct,
                'exited'     => $m->member_status === 'exited',
                'months'     => array_values($months),
                'totals'     => [
                    'income'     => round(array_sum(array_column($months, 'income')), 2),
                    'deductions' => round(array_sum(array_column($months, 'deductions')), 2),
                    'balance'    => $balance,
                ],
            ];
        }

        return Inertia::render('DashboardStatement', ['properties' => $out, 'tracker' => $this->tracker($user)]);
    }

    // ---------------------------------------------------------------- History

    // Every recorded action across all of the user's groups, newest first, from vote_history
    // (the append-only audit log) plus document signatures.
    public function history()
    {
        $user = Auth::user();
        $members = DB::table('group_members')->join('groups', 'groups.id', '=', 'group_members.group_id')
            ->leftJoin('properties', 'properties.id', '=', 'groups.property_id')
            ->where('group_members.user_id', $user->id)
            ->get(['group_members.id as member_id', 'groups.id as group_id', 'groups.name as group_name',
                   'properties.city', 'properties.property_type', 'properties.property_sub_type']);
        $byMember = $members->keyBy('member_id');

        $titleFor = function ($m) {
            $type = $m->property_sub_type ?: $m->property_type;
            return trim(implode(' · ', array_filter([$type ? ucwords(str_replace('_', ' ', $type)) : null, $m->city]))) ?: $m->group_name;
        };

        $optionNames = DB::table('options')->join('db_questions', 'db_questions.id', '=', 'options.question_id')
            ->whereNull('db_questions.group_id')->get(['db_questions.code as q', 'options.code as o', 'options.display_name as n'])
            ->mapWithKeys(fn ($r) => [$r->q . '|' . $r->o => $r->n]);
        $roundName = [1 => 'KR1', 2 => 'KR1 window', 3 => 'KR2'];
        $pct = fn ($x) => rtrim(rtrim(number_format((float) $x, 2, '.', ''), '0'), '.') . '%';

        $events = [];
        $rows = $members->isEmpty() ? collect() : DB::table('vote_history')->whereIn('member_id', $members->pluck('member_id'))
            ->orderByDesc('recorded_at')->limit(1000)->get();
        foreach ($rows as $e) {
            $m = $byMember[$e->member_id] ?? null;
            if (!$m) continue;
            $q = $e->question_code;
            $basket = $q ? strtoupper(preg_replace('/\d+$/', '', $q)) : null;
            [$cat, $text] = match ($e->response_type) {
                'vote' => [in_array($basket, ['MH', 'MI']) ? $basket : 'DB',
                    "Voted " . strtoupper((string) $e->option_code) . (($n = $optionNames[$q . '|' . $e->option_code] ?? null) ? " ({$n})" : '') . " on {$q}" . (($r = $roundName[(int) $e->round] ?? null) ? " · {$r}" : '')],
                'batna' => ['BATNA', "BATNA answer on {$q}: " . ucfirst((string) $e->response_value) . ($e->option_code ? ' · option ' . strtoupper($e->option_code) : '')],
                'maq' => ['MAQ', "MAQ answer on {$q}: " . ucfirst((string) $e->response_value)],
                'maq_consent' => ['MAQ', "MAQ consent on {$q}: " . ucfirst((string) $e->response_value)],
                'stake_initial' => ['Share', 'Share set at ' . $pct($e->response_value)],
                'stake_confirmed' => ['Share', 'Confirmed share of ' . $pct($e->response_value)],
                'stake_change' => ['Share', 'Share changed ' . implode(' → ', array_map(fn ($v) => $pct(trim($v)), explode('->', (string) $e->response_value)))],
                'exit_initiated' => ['Share', 'Started an exit for ' . $pct($e->response_value)],
                'exit_claimed' => ['Share', 'Claimed ' . $pct($e->response_value) . ' from an exit'],
                'exit_resolved' => ['Share', 'Exit completed'],
                'reserve_list_rejoin' => ['DB', 'Rejoined from the reserve list'],
                'deal_status' => ['Documents', 'Deal status set to ' . str_replace('_', ' ', (string) $e->response_value)],
                'registration_record' => ['Documents', 'Registration record uploaded'],
                default => ['Other', ucfirst(str_replace('_', ' ', $e->response_type)) . ($e->response_value ? ': ' . $e->response_value : '')],
            };
            $events[] = ['at' => Carbon::parse($e->recorded_at)->toIso8601String(), 'category' => $cat, 'text' => $text,
                'property' => $titleFor($m), 'group_id' => $m->group_id];
        }

        $docLabels = ['consensus_record' => 'Consensus Record', 'deal_record' => 'Deal Record', 'registration_record' => 'Registration Record'];
        $sigs = $members->isEmpty() ? collect() : DB::table('group_document_signatures')
            ->whereIn('member_id', $members->pluck('member_id'))->where('signed_as_seller', false)->get();
        foreach ($sigs as $s) {
            $m = $members->firstWhere('group_id', $s->group_id);
            if (!$m) continue;
            $events[] = ['at' => Carbon::parse($s->signed_at)->toIso8601String(), 'category' => 'Documents',
                'text' => 'Signed the ' . ($docLabels[$s->document_type] ?? $s->document_type) . ' as ' . $s->signed_name,
                'property' => $titleFor($m), 'group_id' => $m->group_id];
        }

        usort($events, fn ($a, $b) => strcmp($b['at'], $a['at']));

        return Inertia::render('DashboardHistory', [
            'events'     => $events,
            'properties' => $members->map(fn ($m) => ['group_id' => $m->group_id, 'title' => $titleFor($m)])->unique('group_id')->values(),
            'tracker'    => $this->tracker($user),
        ]);
    }

    // ---------------------------------------------------------------- My roles

    public function roles()
    {
        $user = Auth::user();
        $dash = app(DashboardController::class);
        return Inertia::render('DashboardRoles', [
            'roles'          => $dash->headerSummary($user)['roles'],
            'signupRole'     => $user->role,
            'sellerCards'    => $dash->sellerCards($user),
            'providerStatus' => $dash->providerStatus($user),
            'adminPanel'     => $dash->adminPanel($user),
            'listings'       => DB::table('properties')->where('seller_user_id', $user->id)->where('listing_intent', '!=', 'lease')->count(),
            'leaseListings'  => DB::table('properties')->where('seller_user_id', $user->id)->where('listing_intent', 'lease')->count(),
            'tracker'        => $this->tracker($user),
        ]);
    }
}
