<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Verify your email - JobPilot</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f4f4f5; font-family: Arial, Helvetica, sans-serif; color: #18181b">
    <table
        role="presentation"
        width="100%"
        cellpadding="0"
        cellspacing="0"
        border="0"
        style="background-color: #f4f4f5; padding: 40px 16px"
    >
        <tr>
            <td align="center">
                <table
                    role="presentation"
                    width="100%"
                    cellpadding="0"
                    cellspacing="0"
                    border="0"
                    style="max-width: 600px; background-color: #ffffff; border-radius: 12px"
                >
                    <!-- Header -->
                    <tr>
                        <td align="center" style="padding: 36px 32px 24px">
                            <h1 style="margin: 0; font-size: 28px; font-weight: 700; color: #2563eb">JobPilot</h1>
                        </td>
                    </tr>

                    <!-- Content -->
                    <tr>
                        <td style="padding: 16px 40px 40px">
                            <h2 style="margin: 0 0 20px; font-size: 24px; line-height: 32px; color: #18181b">
                                Verify your email address
                            </h2>

                            <p style="margin: 0 0 16px; font-size: 16px; line-height: 26px; color: #52525b">
                                Hello {{ $user->name }},
                            </p>

                            <p style="margin: 0 0 24px; font-size: 16px; line-height: 26px; color: #52525b">
                                Welcome to JobPilot! Thanks for creating an account. Please verify your email address to
                                activate your account and get started.
                            </p>

                            <!-- Button -->
                            <table
                                role="presentation"
                                cellpadding="0"
                                cellspacing="0"
                                border="0"
                                align="center"
                                style="margin: 0 auto 28px"
                            >
                                <tr>
                                    <td align="center" bgcolor="#2563eb" style="border-radius: 8px">
                                        <a
                                            href="{{ $url }}"
                                            target="_blank"
                                            style="
                                                display: inline-block;
                                                padding: 15px 32px;
                                                font-size: 16px;
                                                font-weight: 600;
                                                color: #ffffff;
                                                text-decoration: none;
                                                border-radius: 8px;
                                            "
                                        >
                                            Verify Email Address
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 12px; font-size: 14px; line-height: 22px; color: #71717a">
                                If the button doesn't work, copy and paste this link into your browser:
                            </p>

                            <p style="margin: 0 0 24px; font-size: 13px; line-height: 22px; word-break: break-all">
                                <a href="{{ $url }}" style="color: #2563eb; text-decoration: underline"> {{ $url }} </a>
                            </p>

                            <p style="margin: 0; font-size: 14px; line-height: 22px; color: #71717a">
                                This link expires in {{ config('auth.verification.expire', 60) }} minutes. If you didn't
                                create a JobPilot account, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding: 24px 32px; border-top: 1px solid #e4e4e7">
                            <p style="margin: 0; font-size: 13px; color: #a1a1aa">
                                © {{ date('Y') }} JobPilot. All rights reserved.
                            </p>
                            <p style="margin: 8px 0 0; font-size: 12px; color: #a1a1aa">
                                Automated notification. Please do not reply to this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
