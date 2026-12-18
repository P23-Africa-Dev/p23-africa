@php
    // Images load from www (Cloudflare cache). Every coloured area also has a solid
    // background colour, so the email stays readable when images are blocked or slow.
    $img = 'https://www.p23africa.com/images/';
    $headerBg = $img . 'thank-you-header-email.jpg';
    $teal = '#193E47';
    $ink = '#0D4036';
    $font = "'GT Walsheim Con', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>Thank You - P23 Africa</title>
    <!--[if mso]>
    <noscript><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript>
    <![endif]-->
    <style>
        @font-face {
            font-family: "GT Walsheim Con";
            font-weight: 400;
            font-style: normal;
            font-display: swap;
            src: url("https://www.p23africa.com/fonts/gt-walsheim-pro/GTWalsheimPro-CondensedRegular.woff2") format("woff2"),
                url("https://www.p23africa.com/fonts/gt-walsheim-pro/GTWalsheimPro-CondensedRegular.woff") format("woff");
        }

        @font-face {
            font-family: "GT Walsheim Con";
            font-weight: 700;
            font-style: normal;
            font-display: swap;
            src: url("https://www.p23africa.com/fonts/gt-walsheim-pro/GTWalsheimPro-CondensedBold.woff2") format("woff2"),
                url("https://www.p23africa.com/fonts/gt-walsheim-pro/GTWalsheimPro-CondensedBold.woff") format("woff");
        }

        body { margin: 0 !important; padding: 0 !important; }
        a[x-apple-data-detectors] { color: inherit !important; text-decoration: none !important; }

        @media (max-width: 620px) {
            .p23-outer { padding: 12px 8px !important; }
            .p23-pad { padding-left: 22px !important; padding-right: 22px !important; }
            .p23-header-wrap { padding: 14px 14px 0 !important; }
        }
    </style>
</head>

<body style="margin:0; padding:0; background-color:#f5f5f5;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f5f5f5" style="background-color:#f5f5f5;">
        <tr>
            <td class="p23-outer" align="center" style="padding:20px 10px;">
                <!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff"
                    style="max-width:600px; background-color:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 4px 20px rgba(0,0,0,0.1);">

                    {{-- Header: solid brand colour first, texture image on top when it loads --}}
                    <tr>
                        <td class="p23-header-wrap" style="padding:20px 20px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td align="center" valign="middle" bgcolor="{{ $teal }}" background="{{ $headerBg }}"
                                        style="background-color:{{ $teal }}; background-image:url('{{ $headerBg }}'); background-position:center center; background-size:cover; background-repeat:no-repeat; border-radius:12px; box-shadow:0 4px 4px rgba(0,0,0,0.3); padding:40px 30px; text-align:center;">
                                        <!--[if gte mso 9]>
                                        <v:rect xmlns:v="urn:schemas-microsoft-com:vml" fill="true" stroke="false" style="width:560px;">
                                        <v:fill type="frame" src="{{ $headerBg }}" color="{{ $teal }}" />
                                        <v:textbox style="mso-fit-shape-to-text:true" inset="30px,40px,30px,40px">
                                        <![endif]-->
                                        <div>
                                            <img src="{{ $img }}email-envelope.png" width="115" height="98" alt=""
                                                style="display:block; margin:0 auto 20px; width:115px; height:98px; border:0;">
                                            <h1 style="margin:0; font-family:{{ $font }}; font-size:16px; line-height:1.4; font-weight:600; letter-spacing:-0.5px; color:#ffffff;">
                                                {{ __('mail.hello', ['name' => $data['name']]) }}
                                            </h1>
                                            <p style="margin:8px 0 0; font-family:{{ $font }}; font-size:10px; line-height:1.6; color:#e8eeef;">
                                                {!! __('mail.subtitle') !!}
                                            </p>
                                        </div>
                                        <!--[if gte mso 9]>
                                        </v:textbox>
                                        </v:rect>
                                        <![endif]-->
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Message --}}
                    <tr>
                        <td class="p23-pad" style="padding:40px 48px; font-family:{{ $font }}; color:{{ $ink }};">
                            <h3 style="margin:0 0 20px; font-family:{{ $font }}; font-size:16px; line-height:1.4; font-weight:500; color:{{ $ink }};">
                                {{ __('mail.ack') }}
                            </h3>
                            <p style="margin:0 0 20px; font-family:{{ $font }}; font-size:16px; line-height:1.7; color:{{ $ink }};">
                                {{ __('mail.review') }}
                            </p>
                            <p style="margin:0 0 20px; font-family:{{ $font }}; font-size:16px; line-height:1.7; color:{{ $ink }};">
                                {{ __('mail.prepare') }}
                                <a href="mailto:contact@p23africa.com" style="color:#D65F5F; text-decoration:none;"><i>contact@p23africa.com</i></a>
                            </p>
                            <p style="margin:25px 0; font-family:{{ $font }}; font-size:16px; line-height:1.7; font-weight:700; color:{{ $ink }};">
                                {{ __('mail.appreciate') }}
                            </p>
                            <img src="{{ $img }}signature.png" width="105" height="46" alt="Kind regards"
                                style="display:block; width:105px; height:46px; margin:0 0 4px -6px; border:0;">
                            <img src="{{ $img }}Logo2.png" width="31" height="15" alt="P23 Africa"
                                style="display:block; width:31px; height:15px; border:0;">
                        </td>
                    </tr>

                    {{-- NOEL call to action: gradient where supported, solid teal otherwise --}}
                    <tr>
                        <td class="p23-pad" bgcolor="#23444C"
                            style="background-color:#23444C; background-image:linear-gradient(72.69deg, #1A3E47 3.43%, #23444C 38.4%, #2F626E 60.06%); padding:30px 48px; font-family:{{ $font }}; color:#ffffff;">
                            <h2 style="margin:0 0 8px; font-family:{{ $font }}; font-size:27px; line-height:1.3; font-weight:600; letter-spacing:0.5px; color:#ffffff;">
                                {{ __('mail.join') }}
                            </h2>
                            <p style="margin:0 0 20px; max-width:308px; font-family:{{ $font }}; font-size:14px; line-height:1.6; color:#e8eeef;">
                                {{ __('mail.network') }}
                            </p>
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td bgcolor="#FCDD0A" style="background-color:#FCDD0A; border-radius:25px;">
                                        <a href="https://p23africa.com/noel54/interest-form"
                                            style="display:inline-block; padding:12px 30px; font-family:{{ $font }}; font-size:11px; font-weight:600; line-height:1; color:{{ $teal }}; text-decoration:none; border-radius:25px;">
                                            {{ __('mail.register') }}
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td align="center" bgcolor="#f8fafa" style="background-color:#f8fafa; padding:25px 30px; text-align:center; font-family:{{ $font }};">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:15px auto 0;">
                                <tr>
                                    <td style="padding:0 13px;"><a href="https://instagram.com/p23africa/"><img src="{{ $img }}instagram.png" width="24" height="24" alt="Instagram" style="display:block; border:0;"></a></td>
                                    <td style="padding:0 13px;"><a href="https://tiktok.com/@p23africa"><img src="{{ $img }}tiktok.png" width="24" height="24" alt="TikTok" style="display:block; border:0;"></a></td>
                                    <td style="padding:0 13px;"><a href="https://linkedin.com/company/p23-africa/"><img src="{{ $img }}linkedin.png" width="24" height="24" alt="LinkedIn" style="display:block; border:0;"></a></td>
                                    <td style="padding:0 13px;"><a href="https://p23africa.com/"><img src="{{ $img }}web.png" width="24" height="24" alt="Website" style="display:block; border:0;"></a></td>
                                </tr>
                            </table>
                            <p style="margin:15px 0 0; font-family:{{ $font }}; font-size:12px; color:#000000;">
                                <b>Copyright</b> &copy; {{ date('Y') }}, <b>P23 Africa</b>
                            </p>
                        </td>
                    </tr>
                </table>
                <!--[if mso]></td></tr></table><![endif]-->
            </td>
        </tr>
    </table>
</body>

</html>
