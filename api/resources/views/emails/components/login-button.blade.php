@php
    $frontendUrl = rtrim(
        config('stripe.frontend_url'),
        '/'
    );

    $loginUrl = $frontendUrl . $loginPath;
@endphp

<table role="presentation"
       width="100%"
       cellspacing="0"
       cellpadding="0">
    <tr>
        <td align="center" style="padding:24px 0;">
            <a href="{{ $loginUrl }}"
               style="display:inline-block;
                      background:#0f172a;
                      color:#ffffff;
                      padding:14px 28px;
                      border-radius:6px;
                      font-size:15px;
                      font-weight:600;
                      text-decoration:none;">
                {{ $buttonText ?? 'Login to Your Account' }}
            </a>
        </td>
    </tr>
</table>

<p style="font-size:12px;color:#64748b;">
    If the button does not work, use the following link:
    <br>
    <a href="{{ $loginUrl }}">{{ $loginUrl }}</a>
</p>
