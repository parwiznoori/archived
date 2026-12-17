<!DOCTYPE html>
<html lang="fa-AF" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ trans('general.security_too_many_attempts') }}</title>
    <style>
        html, body {
            height: 100%;
            margin: 0;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            background: #f5f6f8;
            color: #222;
        }
        .wrap {
            min-height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            box-sizing: border-box;
        }
        .card {
            max-width: 560px;
            width: 100%;
            background: #fff;
            border: 1px solid #e2e5ea;
            border-radius: 8px;
            padding: 32px;
            text-align: center;
        }
        p { margin: 0 0 12px; font-size: 18px; line-height: 1.9; }
        a { color: #2563eb; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card" role="alert">
            <p>{{ trans('general.security_too_many_attempts') }}</p>
            <p>{{ trans('general.security_try_again_seconds', ['seconds' => $retryAfter ?? 60]) }}</p>
            <a href="{{ url()->current() }}">{{ trans('general.security_back') }}</a>
        </div>
    </div>
</body>
</html>
