<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 600px;
            margin: 40px auto;
            background: #ffffff;
            border-radius: 8px;
            padding: 40px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .header {
            font-size: 22px;
            font-weight: bold;
            color: #1a1a1a;
            margin-bottom: 16px;
        }

        .body-text {
            font-size: 15px;
            color: #444444;
            line-height: 1.6;
            margin-bottom: 24px;
        }

        .token-box {
            background: #f0f4ff;
            border: 1px solid #c7d4f0;
            border-radius: 6px;
            padding: 16px 24px;
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 4px;
            color: #2c4ecf;
            text-align: center;
            margin-bottom: 24px;
        }

        .expiry {
            font-size: 13px;
            color: #888888;
            margin-bottom: 24px;
        }

        .footer {
            font-size: 13px;
            color: #aaaaaa;
            border-top: 1px solid #eeeeee;
            padding-top: 20px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">Password Reset Request</div>
    <div class="body-text">
        Hi <strong>{{ $userName }}</strong>,<br><br>
        We received a request to reset your password. Use the token below to complete your password reset.
    </div>
    <div class="token-box">{{ $resetToken }}</div>
    <div class="expiry">⏱ This token will expire in <strong>60 minutes</strong>.</div>
    <div class="body-text">
        If you did not request a password reset, you can safely ignore this email. Your password will not change.
    </div>
    <div class="footer">
        &copy; {{ date('Y') }} G Labs IT Solutions. All rights reserved.
    </div>
</div>
</body>
</html>
