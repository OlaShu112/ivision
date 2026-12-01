<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Your IVISION Employee Invitation</title>
</head>

<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,sans-serif;color:#172033;">

<table role="presentation"
       width="100%"
       cellspacing="0"
       cellpadding="0"
       style="background:#f1f5f9;">

    <tr>
        <td align="center" style="padding:40px 15px;">

            <table role="presentation"
                   width="100%"
                   cellspacing="0"
                   cellpadding="0"
                   style="max-width:640px;background:#ffffff;border-radius:12px;overflow:hidden;">

                <tr>
                    <td style="background:#111827;padding:35px;color:#ffffff;">

                        <h1 style="margin:0;font-size:32px;letter-spacing:3px;">
                            IVISION
                        </h1>

                        <p style="margin:10px 0 0;font-size:12px;color:#cbd5e1;">
                            Intelligent Digital Technology
                        </p>

                    </td>
                </tr>

                <tr>
                    <td style="padding:35px;">

                        <p style="font-size:11px;letter-spacing:2px;color:#64748b;font-weight:bold;">
                            EMPLOYEE ONBOARDING
                        </p>

                        <h2 style="font-size:25px;margin:20px 0;">
                            Welcome to IVISION
                        </h2>

                        <p style="font-size:15px;line-height:1.8;">
                            Dear {{ $employeeName }},
                        </p>

                        <p style="font-size:15px;line-height:1.8;">
                            You have been invited to join the IVISION
                            Platform Administration team.
                        </p>

                        <p style="font-size:15px;line-height:1.8;">
                            Your employee account has been registered.
                            Please complete the secure onboarding process
                            using the invitation link below.
                        </p>

                        <table role="presentation"
                               width="100%"
                               cellpadding="12"
                               cellspacing="0"
                               style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;margin:25px 0;">

                            <tr>
                                <td style="color:#64748b;">
                                    Employee
                                </td>

                                <td style="font-weight:bold;">
                                    {{ $employeeName }}
                                </td>
                            </tr>

                            <tr>
                                <td style="color:#64748b;">
                                    Work Email
                                </td>

                                <td style="font-weight:bold;">
                                    {{ $employeeEmail }}
                                </td>
                            </tr>

                            <tr>
                                <td style="color:#64748b;">
                                    Invitation Expires
                                </td>

                                <td style="font-weight:bold;">
                                    {{ $expiresAt }}
                                </td>
                            </tr>

                        </table>

                        <table role="presentation"
                               cellspacing="0"
                               cellpadding="0"
                               style="margin:30px auto;">

                            <tr>
                                <td style="background:#111827;border-radius:7px;">

                                    <a href="{{ $invitationUrl }}"
                                       style="display:inline-block;padding:16px 28px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:bold;">

                                        Accept Employee Invitation

                                    </a>

                                </td>
                            </tr>

                        </table>

                        <h3 style="font-size:16px;">
                            Completing Your Onboarding
                        </h3>

                        <ol style="font-size:14px;line-height:2;padding-left:20px;">

                            <li>Accept your employee invitation.</li>

                            <li>Create a secure password.</li>

                            <li>Complete the required identity and security checks.</li>

                            <li>Await confirmation of your administrative access.</li>

                        </ol>

                        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:18px;margin:25px 0;">

                            <strong style="font-size:13px;">
                                Important Security Information
                            </strong>

                            <p style="font-size:13px;line-height:1.7;color:#475569;">

                                This invitation is personal, confidential
                                and intended exclusively for the designated
                                recipient. Do not forward or share this link.

                                If you were not expecting this invitation,
                                please contact your IVISION administrator.

                            </p>

                        </div>

                        <p style="font-size:14px;line-height:1.8;">

                            We look forward to welcoming you to IVISION.

                        </p>

                        <p style="font-size:14px;line-height:1.8;">

                            Kind regards,<br>

                            <strong>
                                IVISION Platform Administration
                            </strong><br>

                            Intelligent Digital Technology

                        </p>

                    </td>
                </tr>

                <tr>
                    <td style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:25px;text-align:center;">

                        <p style="font-size:11px;color:#64748b;line-height:1.7;">

                            This is an automated employee onboarding
                            communication from IVISION.

                        </p>

                        <p style="font-size:11px;color:#64748b;">

                            &copy; {{ date('Y') }} IVISION.
                            All rights reserved.

                        </p>

                    </td>
                </tr>

            </table>

        </td>
    </tr>

</table>

</body>
</html>