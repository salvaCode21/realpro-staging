@php
    $phoneIntl = '91' . $e['phone'];
    $phonePretty = '+91 ' . substr($e['phone'], 0, 5) . ' ' . substr($e['phone'], 5);
    $firstName = explode(' ', trim($e['name']))[0];
    $waText = rawurlencode("Hi {$firstName}, thanks for contacting WeGrowTogetherr. ");
    $mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($e['location']);
    $received = now()->timezone('Asia/Kolkata')->format('D, j M Y \a\t g:i A') . ' IST';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>New enquiry from {{ $e['name'] }}</title>
<style>
  @media (max-width: 600px) {
    .container { width: 100% !important; }
    .px { padding-left: 20px !important; padding-right: 20px !important; }
    .btn-cell { display: block !important; width: 100% !important; padding: 0 0 10px 0 !important; }
    .btn { display: block !important; }
  }
  a.btn:hover { opacity: .9; }
</style>
</head>
<body style="margin:0; padding:0; background:#eef2f6; font-family:-apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0f172a;">
  <div style="display:none; max-height:0; overflow:hidden; opacity:0;">
    {{ $e['name'] }} from {{ $e['location'] }}: {{ \Illuminate\Support\Str::limit($e['message'], 90) }}
  </div>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef2f6;">
    <tr>
      <td align="center" style="padding:32px 12px;">
        <table role="presentation" class="container" width="600" cellpadding="0" cellspacing="0" style="width:600px; max-width:600px; background:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 4px 18px rgba(15,23,42,.08);">

          {{-- Header --}}
          <tr>
            <td class="px" style="background:#0b1f33; padding:26px 32px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td style="font-size:19px; font-weight:700; color:#ffffff; letter-spacing:-.02em;">
                    We<span style="color:#5eead4;">Grow</span>Togetherr
                  </td>
                  <td align="right">
                    <span style="display:inline-block; background:#0f766e; color:#ffffff; font-size:11px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; padding:6px 12px; border-radius:999px;">New enquiry</span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          {{-- Intro --}}
          <tr>
            <td class="px" style="padding:30px 32px 8px;">
              <div style="font-size:22px; font-weight:700; line-height:1.3; color:#0f172a;">
                {{ $e['name'] }} wants to get in touch
              </div>
              <div style="font-size:13px; color:#64748b; margin-top:6px;">
                Enquiry #{{ $e['id'] }} &nbsp;&middot;&nbsp; {{ $received }}
              </div>
            </td>
          </tr>

          {{-- Details card --}}
          <tr>
            <td class="px" style="padding:18px 32px 4px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2e8f0; border-radius:12px;">
                <tr>
                  <td style="padding:14px 18px; border-bottom:1px solid #e2e8f0; width:110px; font-size:12px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#64748b;">Name</td>
                  <td style="padding:14px 18px; border-bottom:1px solid #e2e8f0; font-size:15px; font-weight:600; color:#0f172a;">{{ $e['name'] }}</td>
                </tr>
                <tr>
                  <td style="padding:14px 18px; border-bottom:1px solid #e2e8f0; font-size:12px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#64748b;">Mobile</td>
                  <td style="padding:14px 18px; border-bottom:1px solid #e2e8f0; font-size:15px; font-weight:600;">
                    <a href="tel:+{{ $phoneIntl }}" style="color:#0f766e; text-decoration:none;">{{ $phonePretty }}</a>
                  </td>
                </tr>
                <tr>
                  <td style="padding:14px 18px; font-size:12px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#64748b;">Location</td>
                  <td style="padding:14px 18px; font-size:15px; font-weight:600;">
                    <a href="{{ $mapUrl }}" style="color:#0f172a; text-decoration:none;">{{ $e['location'] }}</a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          {{-- Message --}}
          <tr>
            <td class="px" style="padding:22px 32px 6px;">
              <div style="font-size:12px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#64748b; margin-bottom:8px;">Message</div>
              <div style="background:#f0fdfa; border-left:4px solid #0f766e; border-radius:8px; padding:16px 18px; font-size:15px; line-height:1.65; color:#0f172a;">{!! nl2br(e($e['message'])) !!}</div>
            </td>
          </tr>

          {{-- Action buttons --}}
          <tr>
            <td class="px" style="padding:24px 32px 8px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td class="btn-cell" style="padding-right:8px;" width="33%">
                    <a class="btn" href="tel:+{{ $phoneIntl }}" style="display:block; background:#0f766e; color:#ffffff; text-align:center; font-size:14px; font-weight:700; text-decoration:none; padding:13px 10px; border-radius:10px;">&#128222;&nbsp; Call now</a>
                  </td>
                  <td class="btn-cell" style="padding:0 4px;" width="34%">
                    <a class="btn" href="https://wa.me/{{ $phoneIntl }}?text={{ $waText }}" style="display:block; background:#25d366; color:#ffffff; text-align:center; font-size:14px; font-weight:700; text-decoration:none; padding:13px 10px; border-radius:10px;">&#128172;&nbsp; WhatsApp</a>
                  </td>
                  <td class="btn-cell" style="padding-left:8px;" width="33%">
                    <a class="btn" href="{{ $mapUrl }}" style="display:block; background:#ffffff; color:#0f172a; border:1px solid #cbd5e1; text-align:center; font-size:14px; font-weight:700; text-decoration:none; padding:12px 10px; border-radius:10px;">&#128205;&nbsp; View on map</a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          {{-- Footer --}}
          <tr>
            <td class="px" style="padding:22px 32px 28px;">
              <div style="border-top:1px solid #e2e8f0; padding-top:16px; font-size:12px; line-height:1.6; color:#94a3b8;">
                Sent from the Contact page on WeGrowTogetherr. This enquiry is also saved as #{{ $e['id'] }} in the database, so it is not lost if this email is deleted.
              </div>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
