<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

// Built 14 Oct 2026 -- group_messages existed only as a table with one seeded welcome message;
// no controller, route, or screen existed at all. sender_role is always determined server-side
// here, never trusted from the client, so nobody can spoof being the "Coordinator" or the
// seller. Chat participation is intentionally decoupled from group_members (confirmed by
// AdminController::storeGroup()'s own existing welcome-message insert, which posts as the admin
// without the admin ever being a group_members row) -- the same pattern extends to the seller.
class GroupMessageController extends Controller
{
    private function roleFor(string $groupId, string $userId): ?string
    {
        $user = Auth::user();
        if ($user->is_admin) return 'admin';

        $group = DB::table('groups')->where('id', $groupId)->first();
        if ($group && $group->seller_user_id === $userId) return 'seller';

        // 25 Nov 2026 -- broadened to include reserve_list: the deadline chain's own
        // "consensus is not succeeding" notice is explicitly meant to reach members already
        // parked on Reserve too ("conveyed to all group members including parked/reserved"),
        // and the only real notification channel this app has is this chat.
        $isMember = DB::table('group_members')->where('group_id', $groupId)->where('user_id', $userId)->whereIn('status', ['active', 'reserve_list'])->exists();
        if ($isMember) return 'owner';

        return null;
    }

    public function index(string $groupId)
    {
        $user = Auth::user();
        if (!$this->roleFor($groupId, $user->id)) abort(403);

        $group = DB::table('groups')->where('id', $groupId)->first();
        if (!$group) abort(404);

        $messages = DB::table('group_messages')
            ->join('users', 'users.id', '=', 'group_messages.sender_user_id')
            ->where('group_messages.group_id', $groupId)
            ->orderBy('group_messages.created_at')
            ->select('group_messages.id', 'group_messages.sender_role', 'group_messages.body', 'group_messages.attachment_url', 'group_messages.created_at', 'users.name as sender_name')
            ->get()
            ->map(fn($m) => [
                'id' => $m->id,
                // Admin-side messages always display as "Coordinator" (owner's exact naming,
                // 14 Oct 2026), never the individual staff member's name -- "anyone from
                // website side" can fill the role; the chat shows the role, not the person.
                'sender_label' => $m->sender_role === 'admin' ? 'Coordinator' : ($m->sender_role === 'seller' ? 'Seller' : $m->sender_name),
                'sender_role' => $m->sender_role,
                'body' => $m->body,
                'attachment_url' => $m->attachment_url,
                'created_at' => $m->created_at,
            ]);

        return Inertia::render('Groups/Chat', [
            'groupId' => $groupId,
            'groupName' => $group->name,
            'messages' => $messages,
        ]);
    }

    public function store(Request $request, string $groupId)
    {
        $request->validate(['body' => 'required|string|max:2000']);
        $user = Auth::user();
        $role = $this->roleFor($groupId, $user->id);
        if (!$role) abort(403);

        DB::table('group_messages')->insert([
            'id' => Str::uuid()->toString(),
            'group_id' => $groupId,
            'sender_user_id' => $user->id,
            'sender_role' => $role,
            'body' => $request->body,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back();
    }
}
