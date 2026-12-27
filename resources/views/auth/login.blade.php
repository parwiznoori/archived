<!DOCTYPE html>
<html lang="fa-AF" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'HEMIS') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/archive-sign-in.css') }}">
</head>
<body>
    @php
        $loginRoute = match ($guard) {
            'teacher' => 'teacher.login',
            'student' => 'student.login',
            default => 'login',
        };
        $recovering = request()->query('form') === 'forgot';
        $emailId = $recovering ? 'recovery-email' : 'login-email';
    @endphp

    <main class="sign-in">
        <div class="sign-in__card">
            <section class="sign-in__panel" aria-labelledby="sign-in-title">
                <img class="sign-in__logo" src="{{ asset('img/hemis-logo.png') }}" alt="آرشیف محصلان دولتی">

                <header class="sign-in__header">
                    <h1 id="sign-in-title">{{ $recovering ? 'بازیابی رمز عبور' : trans('general.login') }}</h1>
                    <p class="sign-in__instruction">
                        {{ $recovering ? 'ایمیل حساب خود را برای دریافت لینک بازیابی وارد کنید.' : 'با حساب کاربری خود وارد آرشیف شوید.' }}
                    </p>
                </header>

                @if (session('status'))
                    <p class="sign-in__status" role="status">{{ session('status') }}</p>
                @endif

                <form class="sign-in__form" method="post" action="{{ $recovering ? route('password.email', ['form' => 'forgot']) : route($loginRoute) }}">
                    @csrf

                    @unless ($recovering)
                        <input type="hidden" name="form" value="login">

                        {{--
                        <div class="sign-in__field">
                            <label for="login-guard">نوع حساب</label>
                            <select id="login-guard" name="guard">
                                <option value="user">{{ trans('general.user_guard') }}</option>
                            </select>
                        </div>
                        --}}
                    @endunless

                    <div class="sign-in__field">
                        <label for="{{ $emailId }}">ایمیل</label>
                        <input
                            id="{{ $emailId }}"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            autocomplete="{{ $recovering ? 'email' : 'username' }}"
                            dir="ltr"
                            required
                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                        >
                        @error('email')
                            <p class="sign-in__error" id="email-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    @unless ($recovering)
                        <div class="sign-in__field">
                            <label for="login-password">رمز عبور</label>
                            <input
                                id="login-password"
                                type="password"
                                name="password"
                                autocomplete="current-password"
                                dir="ltr"
                                required
                                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                            >
                            @error('password')
                                <p class="sign-in__error" id="password-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sign-in__options">
                            <label class="sign-in__remember">
                                <input type="checkbox" name="remember" @checked(old('remember'))>
                                مرا به یاد داشته باش
                            </label>
                            {{-- <a href="{{ route($loginRoute, ['form' => 'forgot']) }}">رمز عبور را فراموش کرده‌اید؟</a> --}}
                        </div>
                    @endunless

                    <button class="sign-in__submit" type="submit">
                        {{ $recovering ? 'ارسال لینک بازیابی' : trans('general.login') }}
                    </button>

                    @if ($recovering)
                        <a class="sign-in__back" href="{{ route($loginRoute) }}">بازگشت به صفحه ورود</a>
                    @endif
                </form>
            </section>

            <aside class="sign-in__photo" aria-label="{{ trans('general.hemis') }}">
                <div class="sign-in__caption">
                    <p>{{ trans('general.hemis') }}</p>
                    <span>آرشیف محصلان دولتی</span>
                </div>
            </aside>
        </div>

        <footer class="sign-in__footer" lang="en" dir="ltr">
            &copy; {{ date('Y') }} Ministry of Higher Education
        </footer>
    </main>
</body>
</html>
