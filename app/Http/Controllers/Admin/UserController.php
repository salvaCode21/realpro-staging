<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MemberAreaController;
use App\Services\AdminAccess;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * 24 Dec 2026 -- admin user management.
 * Two tabs (website users / admin users) with the same filters, a full profile per user,
 * and moderation: restrict / unrestrict, text warnings, KYC document review.
 */
class UserController extends Controller
{
    /** No visit in this many days = inactive. */
    public const ACTIVE_DAYS = 30;

    private const DOC_TYPES = [
        'consensus_record'    => ['Consensus record', 'accord_records'],
        'deal_record'         => ['Deal record', 'group_deal_records'],
        'registration_record' => ['Registration record', 'group_registration_records'],
    ];

    public function index(Request $request)
    {
        $me = $request->user();
        $canAdmins = AdminAccess::can($me, 'manage_admins');
        $tab = $request->input('tab') === 'admins' && $canAdmins ? 'admins' : 'users';

        $f = [
            'q'      => trim((string) $request->input('q', '')),
            'status' => $request->input('status', ''),
            'role'   => $request->input('role', ''),
            'group'  => $request->input('group', ''),
            'docs'   => $request->input('docs', ''),
            'joined' => $request->input('joined', ''),  // '' | on | between
            'on'     => $request->input('on', ''),
            'from'   => $request->input('from', ''),
            'to'     => $request->input('to', ''),
            'sort'   => $request->input('sort', 'newest'),
        ];

        $q = $this->base($tab);
        $this->applyFilters($q, $f, $tab);

        match ($f['sort']) {
            'oldest'    => $q->orderBy('u.created_at'),
            'name'      => $q->orderBy('u.name'),
            'last_seen' => $q->orderByRaw('coalesce(u.last_seen_at, u.created_at) desc'),
            'stake'     => $q->orderByRaw("(select coalesce(sum(coalesce(gm.stake_inr, coalesce(g.property_cost, p.expected_price_lacs * 100000) * gm.stake_pct / 100)), 0)
                from group_members gm join groups g on g.id = gm.group_id left join properties p on p.id = g.property_id
                where gm.user_id = u.id and gm.status = 'active') desc"),
            default     => $q->orderByDesc('u.created_at'),
        };

        $page = $q->select($this->columns())->paginate(25)->withQueryString();
        $ids = collect($page->items())->pluck('id')->all();
        $agg = $this->listAggregates($ids);
        $roleLabels = $this->roleLabels();
        $rows = collect($page->items())->map(fn ($u) => $this->row($u, $agg, $roleLabels, $tab));

        return Inertia::render('Admin/Users', [
            'tab'      => $tab,
            'filters'  => $f,
            'rows'     => $rows,
            'paging'   => ['page' => $page->currentPage(), 'last' => $page->lastPage(), 'total' => $page->total(),
                           'from' => $page->firstItem(), 'to' => $page->lastItem()],
            'counts'   => ['users' => $this->counts('users')] + ($canAdmins ? ['admins' => $this->counts('admins')] : []),
            'options'  => [
                'roles'      => $tab === 'admins'
                    ? DB::table('admin_roles')->orderBy('name')->get(['id as value', 'name as label'])
                    : collect($roleLabels)->map(fn ($l, $k) => ['value' => $k, 'label' => $l])->values(),
                'groups'     => DB::table('groups')->orderBy('name')->get(['id as value', 'name as label']),
                'activeDays' => self::ACTIVE_DAYS,
            ],
            'canAdmins'  => $canAdmins,
            'canModerate'=> AdminAccess::can($me, 'moderate_users'),
        ]);
    }

    public function show(Request $request, string $id)
    {
        $u = DB::table('users')->where('id', $id)->first();
        abort_unless($u, 404);
        $me = $request->user();
        $isAdminAcct = $u->is_admin || $u->admin_role_id;
        // Admin accounts' profiles are for whoever manages admins.
        abort_if($isAdminAcct && !AdminAccess::can($me, 'manage_admins') && $me->id !== $u->id, 403);

        $names = fn ($ids) => DB::table('users')->whereIn('id', array_filter($ids))->pluck('name', 'id');
        $roleLabels = $this->roleLabels();

        // ── groups / shares / documents / income ─────────────────────
        $members = DB::table('group_members as gm')->join('groups as g', 'g.id', '=', 'gm.group_id')
            ->leftJoin('properties as p', 'p.id', '=', 'g.property_id')
            ->where('gm.user_id', $id)->orderByDesc('gm.joined_at')
            ->get(['gm.id as member_id', 'gm.group_id', 'gm.stake_pct', 'gm.stake_inr', 'gm.anonymous_label', 'gm.status as member_status',
                   'gm.joined_at', 'gm.stake_confirmed_at', 'g.name as group_name', 'g.status as group_status', 'g.property_cost',
                   'g.property_id', 'p.reference_code', 'p.project_name', 'p.property_type', 'p.property_sub_type', 'p.city', 'p.expected_price_lacs']);
        $groupIds = $members->pluck('group_id')->unique()->values()->all();
        $memberIds = $members->pluck('member_id')->all();

        $votes = DB::table('vote_history')->whereIn('member_id', $memberIds)->where('response_type', 'vote')
            ->selectRaw('member_id, count(*) n')->groupBy('member_id')->pluck('n', 'member_id');
        $sigs = DB::table('group_document_signatures')->whereIn('member_id', $memberIds)->get()
            ->groupBy(fn ($s) => $s->member_id . '|' . $s->document_type);
        $generated = [];
        foreach (self::DOC_TYPES as $type => [, $table]) {
            $generated[$type] = DB::table($table)->whereIn('group_id', $groupIds)->whereNotNull('pdf_generated_at')->pluck('pdf_generated_at', 'group_id');
        }
        $incomeKinds = array_keys(MemberAreaController::INCOME);
        $ledger = DB::table('property_ledger_entries')->whereIn('group_id', $groupIds)
            ->selectRaw('group_id, kind, sum(amount_inr) amt')->groupBy('group_id', 'kind')->get()->groupBy('group_id');

        $phaseOf = [];
        foreach (AdminController::GROUP_PHASES as $phase => $statuses) foreach ($statuses as $st) $phaseOf[$st] = $phase;

        $groups = $members->map(function ($m) use ($votes, $sigs, $generated, $ledger, $incomeKinds, $phaseOf) {
            $cost = $m->property_cost !== null ? (float) $m->property_cost : ($m->expected_price_lacs !== null ? (float) $m->expected_price_lacs * 1e5 : null);
            $value = $m->stake_inr !== null ? (float) $m->stake_inr : ($cost ? $cost * (float) $m->stake_pct / 100 : null);
            $net = 0.0;
            foreach ($ledger[$m->group_id] ?? [] as $e) $net += in_array($e->kind, $incomeKinds, true) ? (float) $e->amt : -(float) $e->amt;
            $docs = [];
            foreach (self::DOC_TYPES as $type => [$label]) {
                $s = ($sigs[$m->member_id . '|' . $type] ?? collect())->first();
                $docs[] = ['type' => $type, 'label' => $label, 'generated' => isset($generated[$type][$m->group_id]),
                           'signed' => (bool) ($s->agreed ?? false), 'signed_at' => self::iso($s->signed_at ?? null)];
            }
            return [
                'group_id' => $m->group_id, 'group_name' => $m->group_name, 'group_status' => $m->group_status,
                'phase' => $phaseOf[$m->group_status] ?? 'consensus',
                'property' => $m->property_id ? ['id' => $m->property_id, 'ref' => $m->reference_code, 'title' => self::ptitle($m)] : null,
                'label' => $m->anonymous_label, 'member_status' => $m->member_status,
                'stake_pct' => (float) $m->stake_pct, 'stake_inr' => $value, 'property_cost' => $cost,
                'joined_at' => self::iso($m->joined_at), 'stake_confirmed_at' => self::iso($m->stake_confirmed_at),
                'votes' => (int) ($votes[$m->member_id] ?? 0),
                'income_share' => $ledger->has($m->group_id) ? round($net * (float) $m->stake_pct / 100, 2) : null,
                'docs' => $docs,
            ];
        });

        // ── property activity ───────────────────────────────────────
        $pcols = ['p.id', 'p.reference_code', 'p.project_name', 'p.property_type', 'p.property_sub_type', 'p.city', 'p.expected_price_lacs'];
        $interests = DB::table('property_interests as i')->join('properties as p', 'p.id', '=', 'i.property_id')
            ->leftJoin('groups as g', 'g.id', '=', 'i.group_id')->where('i.user_id', $id)->orderByDesc('i.created_at')
            ->get(array_merge($pcols, ['i.requested_stake_pct', 'i.approved_stake_pct', 'i.status', 'i.created_at as at', 'i.decided_at', 'g.name as group_name']))
            ->map(fn ($r) => ['property' => $this->prop($r), 'requested_pct' => (float) $r->requested_stake_pct,
                'approved_pct' => $r->approved_stake_pct !== null ? (float) $r->approved_stake_pct : null,
                'status' => $r->status, 'at' => self::iso($r->at), 'decided_at' => self::iso($r->decided_at), 'group_name' => $r->group_name]);
        $saved = DB::table('saved_properties as s')->join('properties as p', 'p.id', '=', 's.property_id')->where('s.user_id', $id)
            ->orderByDesc('s.created_at')->get(array_merge($pcols, ['s.created_at as at']))
            ->map(fn ($r) => ['property' => $this->prop($r), 'at' => self::iso($r->at)]);
        $visits = DB::table('property_visit_requests as v')->join('properties as p', 'p.id', '=', 'v.property_id')->where('v.user_id', $id)
            ->orderByDesc('v.created_at')->get(array_merge($pcols, ['v.requested_date', 'v.requested_time_slot', 'v.confirmed_date', 'v.confirmed_time_slot', 'v.status', 'v.note', 'v.created_at as at']))
            ->map(fn ($r) => ['property' => $this->prop($r), 'date' => $r->confirmed_date ?: $r->requested_date,
                'slot' => $r->confirmed_time_slot ?: $r->requested_time_slot, 'status' => $r->status, 'note' => $r->note, 'at' => self::iso($r->at)]);
        $docCounts = DB::table('property_documents')->selectRaw('property_id, count(*) n')->groupBy('property_id')->pluck('n', 'property_id');
        $listings = DB::table('properties as p')->where('p.seller_user_id', $id)->orderByDesc('p.created_at')
            ->get(array_merge($pcols, ['p.submission_stage', 'p.admin_status', 'p.is_active', 'p.mobile_verified_at', 'p.created_at as at']))
            ->map(fn ($r) => ['property' => $this->prop($r), 'stage' => (int) $r->submission_stage, 'admin_status' => $r->admin_status,
                'live' => (bool) $r->is_active, 'otp_verified' => (bool) $r->mobile_verified_at, 'documents' => (int) ($docCounts[$r->id] ?? 0), 'at' => self::iso($r->at)]);
        $listingDocs = DB::table('property_documents as d')->join('properties as p', 'p.id', '=', 'd.property_id')->where('p.seller_user_id', $id)
            ->orderByDesc('d.created_at')->get(['d.doc_type', 'd.file_url', 'd.uploaded_at', 'd.created_at', 'p.reference_code'])
            ->map(fn ($d) => ['type' => $d->doc_type, 'url' => $d->file_url, 'ref' => $d->reference_code, 'at' => self::iso($d->uploaded_at ?: $d->created_at)]);

        $providers = DB::table('resource_providers')->where('user_id', $id)->get(['id', 'provider_type', 'company_name', 'contact_name', 'status', 'created_at'])
            ->map(fn ($r) => ['type' => $r->provider_type, 'label' => $roleLabels[$r->provider_type] ?? ucfirst($r->provider_type),
                'company' => $r->company_name, 'contact' => $r->contact_name, 'status' => $r->status, 'at' => self::iso($r->created_at)]);
        $testimonials = DB::table('landing_testimonials')->where('user_id', $id)->orderByDesc('created_at')
            ->get(['rating', 'heading', 'body_text', 'status', 'created_at'])
            ->map(fn ($t) => ['rating' => (int) $t->rating, 'heading' => $t->heading, 'body' => $t->body_text, 'status' => $t->status, 'at' => self::iso($t->created_at)]);

        $gname = $members->pluck('group_name', 'group_id');
        $activity = DB::table('vote_history')->whereIn('member_id', $memberIds)->orderByDesc('recorded_at')->limit(60)
            ->get(['group_id', 'question_code', 'round', 'option_code', 'response_type', 'response_value', 'recorded_at'])
            ->map(fn ($a) => ['group' => $gname[$a->group_id] ?? '—', 'question' => $a->question_code, 'round' => $a->round,
                'option' => $a->option_code, 'type' => $a->response_type, 'value' => $a->response_value, 'at' => self::iso($a->recorded_at)]);

        $warnRows = DB::table('user_warnings')->where('user_id', $id)->orderByDesc('created_at')->get();
        $warnNames = $names($warnRows->pluck('sent_by')->all());
        $warnings = $warnRows->map(fn ($w) => ['id' => $w->id, 'level' => $w->level, 'message' => $w->message,
            'by' => $warnNames[$w->sent_by] ?? 'Admin', 'at' => self::iso($w->created_at), 'read_at' => self::iso($w->read_at)]);
        $audit = DB::table('admin_audit_logs')->where('target_type', 'user')->where('target_id', $id)->orderByDesc('created_at')->limit(30)->get();
        $auditNames = $names($audit->pluck('actor_user_id')->all());

        $who = $names([$u->restricted_by, $u->kyc_reviewed_by]);
        $active = $groups->where('member_status', 'active');
        $lastSeen = $u->last_seen_at ?: $u->created_at;

        return Inertia::render('Admin/UserDetail', [
            'user' => [
                'id' => $u->id, 'name' => $u->name, 'username' => $u->username, 'phone' => $u->phone, 'email' => $u->email, 'city' => $u->city,
                'role' => $u->role, 'role_label' => $roleLabels[$u->role] ?? ($u->role ? ucfirst($u->role) : null),
                'entity_type' => $u->entity_type, 'ui_flow' => $u->ui_flow_preference,
                'liquidity' => self::LIQUIDITY[$u->liquidity_tier] ?? null, 'interest' => self::INTEREST[$u->investment_interest] ?? null,
                'joint' => self::JOINT[$u->joint_preference] ?? null,
                'consensus_score' => (float) $u->consensus_score, 'rounds_completed' => (int) $u->rounds_completed,
                'pan_verified' => (bool) $u->pan_verified, 'kyc_complete' => (bool) $u->kyc_complete,
                'kyc_reviewed_at' => self::iso($u->kyc_reviewed_at), 'kyc_reviewed_by' => $who[$u->kyc_reviewed_by] ?? null,
                'phone_verified_at' => self::iso($u->phone_verified_at),
                'created_at' => self::iso($u->created_at), 'updated_at' => self::iso($u->updated_at),
                'last_seen_at' => self::iso($u->last_seen_at), 'last_admin_login_at' => self::iso($u->last_admin_login_at),
                'active' => Carbon::parse($lastSeen)->gte(now()->subDays(self::ACTIVE_DAYS)),
                'is_admin' => (bool) $u->is_admin, 'is_admin_account' => (bool) $isAdminAcct,
                'admin_role' => $u->admin_role_id ? DB::table('admin_roles')->where('id', $u->admin_role_id)->value('name') : null,
                'restricted' => (bool) $u->restricted_at, 'restricted_at' => self::iso($u->restricted_at),
                'restricted_reason' => $u->restricted_reason, 'restricted_by' => $who[$u->restricted_by] ?? null,
            ],
            'stats' => [
                'groups_active' => $active->count(),
                'groups_total' => $groups->count(),
                'invested_inr' => round($active->sum(fn ($g) => $g['stake_inr'] ?? 0)),
                'avg_stake_pct' => $active->count() ? round($active->avg('stake_pct'), 1) : 0,
                'income_share' => round($groups->sum(fn ($g) => $g['income_share'] ?? 0)),
                'votes' => $groups->sum('votes'),
                'interests' => $interests->count(),
                'interests_pending' => $interests->where('status', 'pending')->count(),
                'saved' => $saved->count(),
                'visits' => $visits->count(),
                'listings' => $listings->count(),
                'docs_pending' => $groups->sum(fn ($g) => collect($g['docs'])->filter(fn ($d) => $d['generated'] && !$d['signed'])->count()),
                'docs_signed' => $groups->sum(fn ($g) => collect($g['docs'])->where('signed', true)->count()),
                'warnings' => $warnings->count(),
            ],
            'groups' => $groups->values(), 'interests' => $interests, 'saved' => $saved, 'visits' => $visits,
            'listings' => $listings, 'listingDocs' => $listingDocs, 'providers' => $providers, 'testimonials' => $testimonials,
            'activity' => $activity, 'warnings' => $warnings,
            'audit' => $audit->map(fn ($a) => ['action' => $a->action, 'by' => $auditNames[$a->actor_user_id] ?? 'Admin',
                'meta' => json_decode($a->details ?? 'null', true), 'at' => self::iso($a->created_at)]),
            'canModerate' => AdminAccess::can($me, 'moderate_users') && $this->mayModerate($me, $u) === null,
            'moderateBlock' => $this->mayModerate($me, $u),
        ]);
    }

    // ── moderation ───────────────────────────────────────────────────
    public function restrict(Request $request, string $id)
    {
        $data = $request->validate(['reason' => 'required|string|min:5|max:500', 'notify' => 'boolean']);
        $u = $this->target($request, $id);
        DB::table('users')->where('id', $id)->update(['restricted_at' => now(), 'restricted_reason' => $data['reason'],
            'restricted_by' => $request->user()->id, 'updated_at' => now()]);
        if ($request->boolean('notify', true)) {
            $this->addWarning($id, $request->user()->id, 'final', "Your account has been restricted. Reason: {$data['reason']}");
        }
        AdminAccess::log($request->user()->id, 'user.restrict', 'user', $id, ['reason' => $data['reason']], $request);
        return back()->with('status', "{$u->name} is now restricted.");
    }

    public function unrestrict(Request $request, string $id)
    {
        $u = $this->target($request, $id);
        DB::table('users')->where('id', $id)->update(['restricted_at' => null, 'restricted_reason' => null, 'restricted_by' => null, 'updated_at' => now()]);
        $this->addWarning($id, $request->user()->id, 'notice', 'Your account restriction has been lifted. You can use WeGrowTogetherr normally again.');
        AdminAccess::log($request->user()->id, 'user.unrestrict', 'user', $id, [], $request);
        return back()->with('status', "{$u->name} is no longer restricted.");
    }

    public function warn(Request $request, string $id)
    {
        $data = $request->validate(['message' => 'required|string|min:5|max:1000', 'level' => 'required|in:notice,warning,final']);
        $u = $this->target($request, $id);
        $this->addWarning($id, $request->user()->id, $data['level'], $data['message']);
        AdminAccess::log($request->user()->id, 'user.warn', 'user', $id, ['level' => $data['level'], 'message' => Str::limit($data['message'], 200)], $request);
        return back()->with('status', "Warning sent to {$u->name}.");
    }

    public function kyc(Request $request, string $id)
    {
        $data = $request->validate(['verified' => 'required|boolean']);
        $u = $this->target($request, $id);
        DB::table('users')->where('id', $id)->update(['kyc_complete' => $data['verified'], 'kyc_reviewed_at' => now(),
            'kyc_reviewed_by' => $request->user()->id, 'updated_at' => now()]);
        AdminAccess::log($request->user()->id, $data['verified'] ? 'user.kyc_verify' : 'user.kyc_unverify', 'user', $id, [], $request);
        return back()->with('status', $data['verified'] ? "{$u->name}'s documents are marked verified." : "{$u->name}'s documents are marked pending.");
    }

    // ── helpers ──────────────────────────────────────────────────────
    private function target(Request $request, string $id): object
    {
        $u = DB::table('users')->where('id', $id)->first();
        abort_unless($u, 404);
        if ($why = $this->mayModerate($request->user(), $u)) abort(403, $why);
        return $u;
    }

    /** Null when allowed, otherwise the reason it isn't. */
    private function mayModerate($me, object $u): ?string
    {
        if ($me->id === $u->id) return 'You cannot restrict or warn your own account.';
        if ($u->is_admin || $u->admin_role_id) {
            if (!AdminAccess::forUser($me)['super']) return 'Only a Super Admin can restrict or warn an admin user.';
            $slug = $u->admin_role_id ? DB::table('admin_roles')->where('id', $u->admin_role_id)->value('slug') : null;
            if ($slug === AdminAccess::SUPER) return 'A Super Admin account cannot be restricted or warned.';
        }
        return null;
    }

    private function addWarning(string $userId, string $by, string $level, string $message): void
    {
        DB::table('user_warnings')->insert(['id' => Str::uuid()->toString(), 'user_id' => $userId, 'sent_by' => $by,
            'level' => $level, 'message' => $message, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function base(string $tab): Builder
    {
        $q = DB::table('users as u');
        return $tab === 'admins'
            ? $q->where(fn ($w) => $w->where('u.is_admin', true)->orWhereNotNull('u.admin_role_id'))
            : $q->where('u.is_admin', false)->whereNull('u.admin_role_id');
    }

    private function applyFilters(Builder $q, array $f, string $tab): void
    {
        if ($f['q'] !== '') {
            $s = '%' . str_replace(['%', '_'], ['\%', '\_'], mb_strtolower($f['q'])) . '%';
            $digits = preg_replace('/\D/', '', $f['q']);
            $q->where(function ($w) use ($s, $digits) {
                $w->whereRaw('lower(u.name) like ?', [$s])->orWhereRaw('lower(coalesce(u.email, \'\')) like ?', [$s])
                  ->orWhereRaw('lower(coalesce(u.username, \'\')) like ?', [$s])->orWhereRaw('lower(coalesce(u.city, \'\')) like ?', [$s]);
                if (strlen($digits) >= 3) $w->orWhere('u.phone', 'like', "%{$digits}%");
            });
        }

        $cut = now()->subDays(self::ACTIVE_DAYS);
        match ($f['status']) {
            'active'     => $tab === 'admins'
                ? $q->where('u.is_admin', true)->whereNull('u.restricted_at')
                : $q->whereNull('u.restricted_at')->whereRaw('coalesce(u.last_seen_at, u.created_at) >= ?', [$cut]),
            'inactive'   => $tab === 'admins'
                ? $q->where('u.is_admin', false)
                : $q->whereNull('u.restricted_at')->whereRaw('coalesce(u.last_seen_at, u.created_at) < ?', [$cut]),
            'restricted' => $q->whereNotNull('u.restricted_at'),
            'warned'     => $q->whereExists(fn ($e) => $e->from('user_warnings as w')->whereColumn('w.user_id', 'u.id')),
            default      => null,
        };

        if ($f['role'] !== '') {
            $tab === 'admins' ? $q->where('u.admin_role_id', $f['role']) : $q->where('u.role', $f['role']);
        }
        if ($f['group'] !== '' && Str::isUuid($f['group'])) {
            $q->whereExists(fn ($e) => $e->from('group_members as gm')->whereColumn('gm.user_id', 'u.id')->where('gm.group_id', $f['group']));
        }

        match ($f['docs']) {
            'verified'     => $q->where('u.kyc_complete', true),
            'pending'      => $q->where('u.kyc_complete', false),
            'sign_pending' => $q->whereRaw($this->signPendingSql()),
            default        => null,
        };

        $valid = fn ($d) => $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
        if ($f['joined'] === 'on' && $valid($f['on'])) {
            $q->whereDate('u.created_at', $f['on']);
        } elseif ($f['joined'] === 'between') {
            if ($valid($f['from'])) $q->whereDate('u.created_at', '>=', $f['from']);
            if ($valid($f['to'])) $q->whereDate('u.created_at', '<=', $f['to']);
        }
    }

    /** Member of a group whose document was generated, but not signed by them yet. */
    private function signPendingSql(): string
    {
        $parts = [];
        foreach (self::DOC_TYPES as $type => [, $table]) {
            $parts[] = "exists (select 1 from group_members gm join {$table} d on d.group_id = gm.group_id and d.pdf_generated_at is not null
                where gm.user_id = u.id and gm.status = 'active' and not exists (select 1 from group_document_signatures s
                where s.group_id = gm.group_id and s.member_id = gm.id and s.document_type = '{$type}' and s.agreed = true))";
        }
        return '(' . implode(' or ', $parts) . ')';
    }

    private function columns(): array
    {
        return ['u.id', 'u.name', 'u.username', 'u.phone', 'u.email', 'u.city', 'u.role', 'u.is_admin', 'u.admin_role_id', 'u.kyc_complete',
                'u.created_at', 'u.last_seen_at', 'u.last_admin_login_at', 'u.restricted_at', 'u.restricted_reason', 'u.consensus_score'];
    }

    private function listAggregates(array $ids): array
    {
        if (!$ids) return ['gm' => collect(), 'groups' => collect(), 'interests' => collect(), 'warn' => collect(), 'roles' => collect(), 'sign' => collect()];
        $gm = DB::table('group_members as gm')->join('groups as g', 'g.id', '=', 'gm.group_id')->leftJoin('properties as p', 'p.id', '=', 'g.property_id')
            ->whereIn('gm.user_id', $ids)->where('gm.status', 'active')
            ->selectRaw('gm.user_id, count(*) n, avg(gm.stake_pct) pct,
                sum(coalesce(gm.stake_inr, coalesce(g.property_cost, p.expected_price_lacs * 100000) * gm.stake_pct / 100)) inr')
            ->groupBy('gm.user_id')->get()->keyBy('user_id');
        $groups = DB::table('group_members as gm')->join('groups as g', 'g.id', '=', 'gm.group_id')
            ->whereIn('gm.user_id', $ids)->orderBy('g.name')->get(['gm.user_id', 'g.name'])->groupBy('user_id');
        $interests = DB::table('property_interests')->whereIn('user_id', $ids)->selectRaw('user_id, count(*) n')->groupBy('user_id')->pluck('n', 'user_id');
        $warn = DB::table('user_warnings')->whereIn('user_id', $ids)->selectRaw('user_id, count(*) n')->groupBy('user_id')->pluck('n', 'user_id');
        $roles = DB::table('admin_roles')->pluck('name', 'id');
        $sign = DB::table('users as u')->whereIn('u.id', $ids)->whereRaw($this->signPendingSql())->pluck('u.id')->flip();
        return compact('gm', 'groups', 'interests', 'warn', 'roles', 'sign');
    }

    private function row(object $u, array $agg, array $roleLabels, string $tab): array
    {
        $g = $agg['gm'][$u->id] ?? null;
        $seen = $tab === 'admins' ? ($u->last_admin_login_at ?: $u->last_seen_at) : $u->last_seen_at;
        $active = $tab === 'admins' ? (bool) $u->is_admin
            : Carbon::parse($u->last_seen_at ?: $u->created_at)->gte(now()->subDays(self::ACTIVE_DAYS));
        return [
            'id' => $u->id, 'name' => $u->name, 'username' => $u->username,
            'phone' => $u->phone ? substr($u->phone, -10) : null, 'email' => $u->email, 'city' => $u->city,
            'role' => $tab === 'admins' ? ($agg['roles'][$u->admin_role_id] ?? 'No role') : ($roleLabels[$u->role] ?? ($u->role ? ucfirst($u->role) : '—')),
            'status' => $u->restricted_at ? 'restricted' : ($active ? 'active' : 'inactive'),
            'restricted_reason' => $u->restricted_reason,
            'kyc' => (bool) $u->kyc_complete, 'sign_pending' => isset($agg['sign'][$u->id]),
            'groups' => (int) ($g->n ?? 0), 'group_names' => ($agg['groups'][$u->id] ?? collect())->pluck('name')->unique()->values(),
            'stake_pct' => round((float) ($g->pct ?? 0), 2), 'invested_inr' => $g && $g->inr !== null ? round((float) $g->inr) : 0,
            'interests' => (int) ($agg['interests'][$u->id] ?? 0), 'warnings' => (int) ($agg['warn'][$u->id] ?? 0),
            'joined' => self::iso($u->created_at), 'last_seen' => self::iso($seen),
        ];
    }

    private function counts(string $tab): array
    {
        $cut = now()->subDays(self::ACTIVE_DAYS);
        $active = $tab === 'admins' ? 'u.is_admin and u.restricted_at is null'
            : "u.restricted_at is null and coalesce(u.last_seen_at, u.created_at) >= '{$cut->toDateTimeString()}'";
        $r = $this->base($tab)->selectRaw("count(*) total,
            sum(case when {$active} then 1 else 0 end) active,
            sum(case when u.restricted_at is not null then 1 else 0 end) restricted,
            sum(case when u.kyc_complete then 1 else 0 end) kyc_verified,
            sum(case when u.created_at >= ? then 1 else 0 end) new_7d", [now()->subDays(7)])->first();
        $total = (int) $r->total;
        return ['total' => $total, 'active' => (int) $r->active, 'inactive' => $total - (int) $r->active - (int) $r->restricted,
                'restricted' => (int) $r->restricted, 'kyc_verified' => (int) $r->kyc_verified, 'kyc_pending' => $total - (int) $r->kyc_verified,
                'new_7d' => (int) $r->new_7d];
    }

    private function roleLabels(): array
    {
        $out = [];
        foreach (config('roles.groups', []) as $g) foreach ($g['roles'] as $k => $r) $out[$k] = $r['label'];
        return $out;
    }

    private function prop(object $r): array
    {
        return ['id' => $r->id, 'ref' => $r->reference_code, 'title' => self::ptitle($r), 'city' => $r->city,
                'price_lacs' => $r->expected_price_lacs !== null ? (float) $r->expected_price_lacs : null];
    }

    private static function ptitle(object $p): string
    {
        if (!empty($p->project_name)) return $p->project_name . ($p->city ? " · {$p->city}" : '');
        $type = $p->property_sub_type ?: $p->property_type;
        return trim(implode(' · ', array_filter([$type ? ucwords(str_replace('_', ' ', $type)) : null, $p->city]))) ?: 'Property';
    }

    private static function iso($v): ?string
    {
        return $v ? Carbon::parse($v)->toIso8601String() : null;
    }

    private const LIQUIDITY = [1 => 'Under ₹10L', 2 => '₹10L – ₹25L', 3 => '₹25L – ₹50L', 4 => 'Above ₹50L'];
    private const INTEREST = [1 => 'Capital growth', 2 => 'Rental income', 3 => 'Both'];
    private const JOINT = [1 => 'Open to anyone', 2 => 'Wants to know more', 3 => 'Flexible'];
}
