{{--
    Layout for emails sent to the P23 Africa team (not to customers).
    Variables: $preheader, $greeting, $intro, $buttonUrl, $buttonLabel, $footerNote (all optional).
    Sections: alert (optional), content.
--}}
@php
    $logoPath = public_path('images/p23-logo-white.png');
    $logoSrc = isset($message) && method_exists($message, 'embed') && is_file($logoPath)
        ? $message->embed($logoPath)
        : asset('images/p23-logo-white.png');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $preheader ?? 'P23 Africa' }}</title>
</head>
<body style="margin:0;padding:0;background:#eef2f3;-webkit-text-size-adjust:100%;">
    @if (!empty($preheader))
        <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">{{ $preheader }}</div>
    @endif
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#eef2f3;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;font-family:Arial,Helvetica,sans-serif;color:#1f2a2e;">
                    {{-- Header --}}
                    <tr>
                        <td align="center" style="background:#0e3b43;border-radius:14px 14px 0 0;padding:30px 24px;">
                            <img src="{{ $logoSrc }}" width="88" height="44" alt="P23 Africa" style="display:block;margin:0 auto;border:0;">
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#df77c5;height:4px;line-height:4px;font-size:0;">&nbsp;</td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="background:#ffffff;padding:32px 36px 28px;border-radius:0 0 14px 14px;">
                            @hasSection('alert')
                                @yield('alert')
                            @endif

                            <h1 style="margin:0 0 14px;font-size:22px;line-height:28px;color:#10181b;">{{ $greeting ?? 'Hello P23 Africa team,' }}</h1>
                            @if (!empty($intro))
                                <p style="margin:0 0 22px;font-size:15px;line-height:22px;color:#3a4a50;">{{ $intro }}</p>
                            @endif

                            @yield('content')

                            @if (!empty($buttonUrl))
                                <table role="presentation" cellspacing="0" cellpadding="0" align="center" style="margin:28px auto 8px;">
                                    <tr>
                                        <td style="background:#0e3b43;border-radius:10px;">
                                            <a href="{{ $buttonUrl }}" style="display:inline-block;padding:14px 30px;color:#ffffff;font-size:15px;font-weight:bold;text-decoration:none;">{{ $buttonLabel ?? 'Open in admin dashboard' }}</a>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <p style="margin:26px 0 0;font-size:15px;color:#3a4a50;">P23 Africa website</p>

                            @if (!empty($buttonUrl) || !empty($footerNote))
                                <div style="border-top:1px solid #e3e8ea;margin-top:24px;padding-top:16px;font-size:12px;line-height:18px;color:#6b7a80;">
                                    @if (!empty($footerNote))
                                        <p style="margin:0 0 8px;">{{ $footerNote }}</p>
                                    @endif
                                    @if (!empty($buttonUrl))
                                        <p style="margin:0;">If the "{{ $buttonLabel ?? 'Open in admin dashboard' }}" button doesn't work, copy this link into your browser:<br>
                                            <a href="{{ $buttonUrl }}" style="color:#1f2a2e;word-break:break-all;">{{ $buttonUrl }}</a></p>
                                    @endif
                                </div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:16px 12px 0;font-size:11px;color:#8a979c;">
                            Sent automatically by p23africa.com to the P23 Africa team.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
