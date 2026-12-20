@php
    $first = explode(' ', trim($a['name']))[0] ?: $a['name'];
    $groups = collect($a['permissions'] ?? [])->groupBy(0);
    $headline = match ($kind) {
        'welcome' => 'Welcome to the admin team',
        'deactivated' => 'Your admin access has been switched off',
        default => 'Your admin access has been updated',
    };
    $badge = match ($kind) { 'welcome' => 'Admin access', 'deactivated' => 'Access removed', default => 'Access updated' };
    $preheader = match ($kind) {
        'welcome' => "Your role: {$a['role']}. Your Admin ID and password are inside.",
        'deactivated' => 'You can no longer sign in to the WeGrowTogetherr admin area.',
        default => "Your role is now {$a['role']}.",
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>{{ $headline }}</title>
<style>
  @media (max-width: 600px) {
    .container { width: 100% !important; }
    .px { padding-left: 22px !important; padding-right: 22px !important; }
    .cred td { display: block !important; width: 100% !important; }
  }
</style>
</head>
<body style="margin:0; padding:0; background:#eef2f6; font-family:-apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0f172a;">
  <div style="display:none; max-height:0; overflow:hidden; opacity:0;">{{ $preheader }}</div>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef2f6;">
    <tr>
      <td align="center" style="padding:32px 12px;">
        <table role="presentation" class="container" width="600" cellpadding="0" cellspacing="0" style="width:600px; max-width:600px; background:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 4px 18px rgba(15,23,42,.08);">

          {{-- Header --}}
          <tr>
            <td class="px" style="background:#0b1f33; padding:24px 36px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td style="font-size:19px; font-weight:700; color:#ffffff; letter-spacing:-.02em;">We<span style="color:#5eead4;">Grow</span>Togetherr</td>
                  <td align="right">
                    <span style="display:inline-block; background:{{ $kind === 'deactivated' ? '#b91c1c' : '#0f766e' }}; color:#ffffff; font-size:11px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; padding:6px 12px; border-radius:999px;">{{ $badge }}</span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          {{-- Intro --}}
          <tr>
            <td class="px" style="padding:34px 36px 8px;">
              <div style="font-size:22px; font-weight:700; letter-spacing:-.01em; color:#0f172a;">{{ $headline }}</div>
              <p style="margin:14px 0 0; font-size:15px; line-height:1.6; color:#334155;">Hello {{ $first }},</p>
              @if ($kind === 'welcome')
                <p style="margin:10px 0 0; font-size:15px; line-height:1.6; color:#334155;">
                  You have been given access to the WeGrowTogetherr admin area with the role
                  <strong style="color:#0f172a;">{{ $a['role'] }}</strong>. Your sign-in details are below.
                </p>
              @elseif ($kind === 'deactivated')
                <p style="margin:10px 0 0; font-size:15px; line-height:1.6; color:#334155;">
                  Your access to the WeGrowTogetherr admin area has been switched off, so you can no longer sign in with your Admin ID
                  <strong style="color:#0f172a;">{{ $a['username'] }}</strong>. Your regular WeGrowTogetherr account, if you have one, is not affected.
                </p>
              @else
                <p style="margin:10px 0 0; font-size:15px; line-height:1.6; color:#334155;">The following changes were made to your admin account:</p>
                <ul style="margin:10px 0 0; padding-left:20px; font-size:15px; line-height:1.7; color:#334155;">
                  @foreach ($a['changes'] ?? [] as $c)<li>{{ $c }}</li>@endforeach
                </ul>
              @endif
            </td>
          </tr>

          @if ($kind !== 'deactivated')
          {{-- Credentials --}}
          <tr>
            <td class="px" style="padding:22px 36px 4px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f8fb; border:1px solid #e2e8f0; border-radius:12px;">
                <tr class="cred">
                  <td style="padding:18px 20px; width:50%; vertical-align:top;">
                    <div style="font-size:12px; font-weight:600; text-transform:uppercase; letter-spacing:.06em; color:#64748b;">Admin ID</div>
                    <div style="margin-top:4px; font-size:17px; font-weight:700; color:#0f172a; font-family:Consolas, Menlo, monospace;">{{ $a['username'] }}</div>
                  </td>
                  <td style="padding:18px 20px; width:50%; vertical-align:top;">
                    <div style="font-size:12px; font-weight:600; text-transform:uppercase; letter-spacing:.06em; color:#64748b;">Role</div>
                    <div style="margin-top:4px; font-size:17px; font-weight:700; color:#0f766e;">{{ $a['role'] }}</div>
                  </td>
                </tr>
                @if (!empty($a['password']))
                <tr>
                  <td colspan="2" style="padding:0 20px 18px;">
                    <div style="font-size:12px; font-weight:600; text-transform:uppercase; letter-spacing:.06em; color:#64748b;">{{ $kind === 'welcome' ? 'Temporary password' : 'New password' }}</div>
                    <div style="margin-top:4px; font-size:17px; font-weight:700; color:#0f172a; font-family:Consolas, Menlo, monospace; word-break:break-all;">{{ $a['password'] }}</div>
                  </td>
                </tr>
                @endif
              </table>
            </td>
          </tr>

          {{-- Button --}}
          <tr>
            <td class="px" style="padding:22px 36px 6px;">
              <a href="{{ $a['login_url'] }}" style="display:inline-block; background:#0f766e; color:#ffffff; text-decoration:none; font-size:15px; font-weight:700; padding:13px 26px; border-radius:10px;">Sign in to the admin area</a>
              <div style="margin-top:10px; font-size:13px; color:#64748b;">Or open <a href="{{ $a['login_url'] }}" style="color:#0f766e;">{{ $a['login_url'] }}</a></div>
            </td>
          </tr>

          {{-- Permissions --}}
          <tr>
            <td class="px" style="padding:24px 36px 4px;">
              <div style="font-size:14px; font-weight:700; color:#0f172a;">What you can access</div>
              @if ($groups->isEmpty())
                <p style="margin:8px 0 0; font-size:14px; color:#64748b;">No admin sections yet. Your administrator will add permissions to your role.</p>
              @else
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:10px; border:1px solid #e2e8f0; border-radius:12px;">
                  @foreach ($groups as $group => $items)
                    <tr>
                      <td style="padding:12px 18px 2px; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.08em; color:#94a3b8;">{{ $group }}</td>
                    </tr>
                    @foreach ($items as $p)
                      <tr>
                        <td style="padding:6px 18px; {{ $loop->parent->last && $loop->last ? 'padding-bottom:14px;' : '' }}">
                          <div style="font-size:14px; font-weight:600; color:#0f172a;">&#10003;&nbsp; {{ $p[1] }}</div>
                          <div style="font-size:13px; color:#64748b; padding-left:20px;">{{ $p[2] }}</div>
                        </td>
                      </tr>
                    @endforeach
                  @endforeach
                </table>
              @endif
            </td>
          </tr>
          @endif

          {{-- Security note --}}
          <tr>
            <td class="px" style="padding:24px 36px 30px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fdf3e3; border:1px solid #f3d9a8; border-radius:10px;">
                <tr>
                  <td style="padding:14px 18px; font-size:13px; line-height:1.6; color:#7c4a03;">
                    @if ($kind === 'deactivated')
                      If you think this is a mistake, reply to this email and we will look into it.
                    @else
                      <strong>Keep your account safe.</strong>
                      @if (!empty($a['password']))
                        Please change this password after you sign in (My account &rarr; Change password).
                      @endif
                      Never share your Admin ID or password. If you did not expect this email, reply to let us know.
                    @endif
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          {{-- Footer --}}
          <tr>
            <td class="px" style="background:#f6f8fb; border-top:1px solid #e2e8f0; padding:18px 36px; font-size:12px; line-height:1.6; color:#94a3b8;">
              @if (!empty($a['set_by']))This change was made by {{ $a['set_by'] }}.<br>@endif
              WeGrowTogetherr &middot; Fractional property co-ownership for India<br>
              This is an account notice for {{ $a['name'] }}, sent from {{ config('mail.admin_from.address') }}.
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
