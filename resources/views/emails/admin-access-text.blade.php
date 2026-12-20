@php $first = explode(' ', trim($a['name']))[0] ?: $a['name']; @endphp
WeGrowTogetherr

Hello {{ $first }},

@if ($kind === 'welcome')
You have been given access to the WeGrowTogetherr admin area with the role: {{ $a['role'] }}.
@elseif ($kind === 'deactivated')
Your access to the WeGrowTogetherr admin area has been switched off, so you can no longer sign in with your Admin ID {{ $a['username'] }}.
Your regular WeGrowTogetherr account, if you have one, is not affected.
@else
The following changes were made to your admin account:
@foreach ($a['changes'] ?? [] as $c)
- {{ $c }}
@endforeach
@endif
@if ($kind !== 'deactivated')

SIGN-IN DETAILS
Admin ID: {{ $a['username'] }}
Role:     {{ $a['role'] }}
@if (!empty($a['password']))
{{ $kind === 'welcome' ? 'Temporary password' : 'New password' }}: {{ $a['password'] }}
@endif
Sign in:  {{ $a['login_url'] }}

WHAT YOU CAN ACCESS
@forelse ($a['permissions'] ?? [] as $p)
- {{ $p[1] }} ({{ $p[0] }}): {{ $p[2] }}
@empty
- No admin sections yet. Your administrator will add permissions to your role.
@endforelse

@if (!empty($a['password']))
Please change this password after you sign in (My account > Change password).
@endif
Never share your Admin ID or password. If you did not expect this email, reply to let us know.
@else

If you think this is a mistake, reply to this email and we will look into it.
@endif

@if (!empty($a['set_by']))
This change was made by {{ $a['set_by'] }}.
@endif
WeGrowTogetherr - Fractional property co-ownership for India
