{{--
    Henna Box email layout. Email programs do not understand the site's CSS
    tokens, so colours here are written out (the same palette as app.css):
    cream #fefaf0, card #ffffff, ink #270b17, maroon accent #b4065f,
    henna gold #ffb113, border #e4dacb, muted #724f5c.
    Pages extend it, pass $preheader (the short preview line) and fill @section('body').
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $subject ?? 'Henna Box' }}</title>
</head>
<body style="margin:0;padding:0;background:#fefaf0;font-family:Jost,'Segoe UI',Arial,sans-serif;color:#270b17;">
    <span style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader ?? '' }}</span>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fefaf0;">
        <tr>
            <td align="center" style="padding:28px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
                    <tr>
                        <td style="padding:0 4px 18px;font-family:'Rozha One',Georgia,serif;font-size:26px;color:#270b17;">
                            <a href="{{ url('/') }}" style="color:#270b17;text-decoration:none;">Henna Box</a>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ffffff;border:1px solid #e4dacb;border-radius:20px;padding:28px 26px;font-size:16px;line-height:1.6;">
                            @yield('body')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 6px;font-size:12px;line-height:1.6;color:#724f5c;text-align:center;">
                            Henna Box · Fresh henna hair colour · {{ config('hennabox.town') }}, {{ config('hennabox.region') }}<br>
                            Questions? <a href="https://wa.me/{{ config('hennabox.whatsapp') }}" style="color:#b4065f;">WhatsApp us</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
