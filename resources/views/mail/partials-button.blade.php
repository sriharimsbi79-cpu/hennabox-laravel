{{-- Email button: @include('mail.partials-button', ['url' => ..., 'label' => ...]) --}}
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:22px 0 6px;">
    <tr>
        <td style="background:#ffb113;border-radius:999px;">
            <a href="{{ $url }}" style="display:inline-block;padding:13px 26px;font-size:13px;font-weight:600;letter-spacing:0.1em;text-transform:uppercase;color:#270b17;text-decoration:none;">{{ $label }}</a>
        </td>
    </tr>
</table>
