<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - {{ $projectName }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #f4f6f9;
            color: #333333;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }
        .container {
            max-width: 580px;
            margin: 40px auto;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
            border: 1px solid #e5e7eb;
        }
        .header {
            background-color: #111827;
            padding: 28px 24px;
            text-align: center;
        }
        .header h1 {
            color: #ffffff;
            font-size: 22px;
            margin: 0;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .body {
            padding: 32px 28px;
        }
        .otp-box {
            background-color: #f8fafc;
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin: 24px 0;
        }
        .otp-code {
            font-size: 32px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: 6px;
            font-family: 'Courier New', Courier, monospace;
        }
        .notice {
            font-size: 14px;
            color: #64748b;
            margin-top: 12px;
        }
        .warning {
            font-size: 13px;
            color: #dc2626;
            margin-top: 8px;
            font-weight: 500;
        }
        .footer {
            background-color: #f8fafc;
            padding: 20px 24px;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
            border-top: 1px solid #f1f5f9;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ $projectName }}</h1>
        </div>
        <div class="body">
            <p style="font-size: 16px; margin-top: 0;">Welcome to <strong>{{ $projectName }}</strong>.</p>
            <p>Your email verification code is:</p>
            
            <div class="otp-box">
                <div class="otp-code">{{ $otp }}</div>
                <div class="notice">This code will expire in 10 minutes.</div>
                <div class="warning">Do not share this code with anyone.</div>
            </div>

            <p style="font-size: 14px; color: #475569;">
                If you did not request this verification code, please ignore this email.
            </p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} {{ $projectName }}. All rights reserved.
        </div>
    </div>
</body>
</html>

