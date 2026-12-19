@php
    $brand = '#f09008';
    $navy = '#16324a';
    $site = rtrim((string) config('app.url'), '/');
    $logo = $site.'/images/logo.png';
    $manager = $manager ?? null;
@endphp
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject ?? 'Look4travel' }}</title>
</head>
<body style="margin:0;padding:0;background:#eef2f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <!--[if mso]><style type="text/css">body,table,td,a{font-family:Arial,Helvetica,sans-serif!important;}</style><![endif]-->
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#eef2f6;border-collapse:collapse;">
        <tr>
            <td align="center" style="padding:28px 12px;background-color:#eef2f6;">
                <table role="presentation" width="620" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:620px;background-color:#ffffff;border-collapse:collapse;border-radius:18px;overflow:hidden;">
                    <tr>
                        <td bgcolor="{{ $navy }}" style="background-color:{{ $navy }};padding:22px 28px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;">
                                <tr>
                                    <td align="left" style="vertical-align:middle;">
                                        <img src="{{ $logo }}" alt="Look4travel" height="36" style="display:block;height:36px;width:auto;border:0;">
                                    </td>
                                    <td align="right" style="vertical-align:middle;color:#ffffff;font-family:Arial,Helvetica,sans-serif;font-size:12px;letter-spacing:.04em;text-transform:uppercase;">
                                        Ваше агентство путешествий
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td bgcolor="{{ $brand }}" style="height:4px;background-color:{{ $brand }};font-size:0;line-height:0;">&nbsp;</td>
                    </tr>

                    <tr>
                        <td style="padding:28px 28px 8px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.65;color:#243447;">
                            {!! $html !!}
                        </td>
                    </tr>

                    @if (is_array($manager) && filled($manager['name'] ?? null))
                        <tr>
                            <td style="padding:8px 28px 28px;font-family:Arial,Helvetica,sans-serif;">
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;border-top:1px solid #e8eef4;">
                                    <tr>
                                        <td style="padding-top:18px;padding-bottom:10px;font-family:Arial,Helvetica,sans-serif;font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:#8a97a8;font-weight:700;">
                                            Ваш менеджер
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;">
                                                <tr>
                                                    <td style="vertical-align:top;padding-right:14px;">
                                                        @if (filled($manager['photo_url'] ?? null))
                                                            <img
                                                                src="{{ $manager['photo_url'] }}"
                                                                alt="{{ $manager['name'] }}"
                                                                width="64"
                                                                height="64"
                                                                style="display:block;width:64px;height:64px;border-radius:50%;border:3px solid #ffffff;"
                                                            >
                                                        @else
                                                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;">
                                                                <tr>
                                                                    <td bgcolor="{{ $brand }}" width="64" height="64" align="center" valign="middle" style="background-color:{{ $brand }};width:64px;height:64px;border-radius:50%;color:#ffffff;font-family:Arial,Helvetica,sans-serif;font-weight:700;font-size:22px;">
                                                                        {{ mb_strtoupper(mb_substr((string) $manager['name'], 0, 1)) }}
                                                                    </td>
                                                                </tr>
                                                            </table>
                                                        @endif
                                                    </td>
                                                    <td style="vertical-align:middle;font-family:Arial,Helvetica,sans-serif;">
                                                        <p style="margin:0;font-size:17px;font-weight:700;color:{{ $navy }};line-height:1.25;">
                                                            {{ $manager['name'] }}
                                                        </p>
                                                        @if (filled($manager['title'] ?? null))
                                                            <p style="margin:2px 0 0;font-size:13px;color:#6b7c8f;">{{ $manager['title'] }}</p>
                                                        @endif
                                                        @if (filled($manager['phone'] ?? null))
                                                            <p style="margin:8px 0 0;font-size:13px;">
                                                                <a href="tel:{{ preg_replace('/\s+/', '', (string) $manager['phone']) }}" style="color:{{ $brand }};text-decoration:none;font-weight:700;">{{ $manager['phone'] }}</a>
                                                            </p>
                                                        @endif
                                                        @if (filled($manager['email'] ?? null))
                                                            <p style="margin:3px 0 0;font-size:13px;">
                                                                <a href="mailto:{{ $manager['email'] }}" style="color:{{ $navy }};text-decoration:none;">{{ $manager['email'] }}</a>
                                                            </p>
                                                        @endif
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    @endif

                    <tr>
                        <td bgcolor="#f7f9fc" style="background-color:#f7f9fc;padding:16px 28px;border-top:1px solid #e8eef4;color:#8a97a8;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.5;">
                            Look4travel · туры и круизы<br>
                            <a href="{{ $site }}" style="color:{{ $brand }};text-decoration:none;">{{ $site }}</a>
                            @if (filled($unsubscribeUrl ?? null))
                                <br><br>
                                Вы получили это письмо, потому что ранее обращались в Look4travel.
                                <br>
                                Если не хотите получать такие письма —
                                <a href="{{ $unsubscribeUrl }}" style="color:#6b7c8f;text-decoration:underline;">отпишитесь по этой ссылке</a>.
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
@if (filled($openPixelUrl ?? null))
    <img src="{{ $openPixelUrl }}" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0;overflow:hidden;">
@endif
</body>
</html>
