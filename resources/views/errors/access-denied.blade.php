<!DOCTYPE html>
<html lang="fa-AF" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ trans('general.access_denied_title') }}</title>
    <style>
        html, body {
            height: 100%;
            margin: 0;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            background: #f3f5f8;
            color: #1f2937;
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
            background: #ffffff;
            border: 1px solid #e2e7ef;
            border-radius: 12px;
            padding: 36px 32px;
            text-align: center;
            box-shadow: 0 8px 28px rgba(15, 23, 42, 0.08);
        }
        .icon {
            width: 56px;
            height: 56px;
            margin: 0 auto 18px;
            border-radius: 50%;
            background: #fef2f2;
            color: #dc2626;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            line-height: 1;
        }
        h1 {
            margin: 0 0 12px;
            font-size: 22px;
            font-weight: 700;
            color: #111827;
        }
        p {
            margin: 0;
            font-size: 16px;
            line-height: 1.9;
            color: #4b5563;
        }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card" role="alert">
            <div class="icon" aria-hidden="true">&#128274;</div>
            <h1>{{ trans('general.access_denied_title') }}</h1>
            <p>{{ trans('general.access_denied_message') }}</p>
        </div>
    </div>
</body>
</html>
