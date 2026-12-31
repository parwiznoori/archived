@extends('layouts.app')

@section('content')
    @php
        $status = $state['status'];
        $mine = ($state['operator'] ?? null) === auth()->id();
        $labels = [
            'idle' => 'آمادهٔ دریافت درخواست', 'pending' => 'در انتظار تأیید مسئول دوم',
            'queued' => 'در صف اجرای بکاپ', 'running' => 'در حال ساخت و بررسی نسخه',
            'rejected' => 'درخواست رد شد.', 'failed' => 'ساخت نسخه ناکام شد. فضای دیسک، رمز و ابزار دیتابیس را بررسی کنید.',
            'complete' => 'نسخهٔ پشتیبان آماده است.',
        ];
    @endphp
    <section class="portlet light" dir="rtl" aria-labelledby="backup-title">
        <div class="portlet-title">
            <h2 id="backup-title" class="caption">پشتیبان‌گیری آرشیف دولتی</h2>
            <div class="actions"><a class="btn btn-default" href="{{ route('laravel_backup_panel.index') }}">تازه‌سازی وضعیت</a></div>
        </div>
        <div class="portlet-body">
            <p>نسخهٔ اول شامل دیتابیس کامل، اسناد، فایل‌های PDF، عکس‌ها و ضمایم است. در دفعات بعد، دیتابیس کامل و فقط فایل‌های جدید یا تغییرکرده بدون افت کیفیت ذخیره می‌شوند. برای بازیابی، برنامه باید جداگانه نصب باشد.</p>
            @if (! $ready)
                <div class="alert alert-warning" role="alert">مسئول سیستم باید مسیر خصوصی و رمز پشتیبان را تنظیم کند و افزونهٔ ZIP فعال باشد.</div>
            @else
                <div class="alert {{ $status === 'failed' ? 'alert-danger' : 'alert-info' }}" role="status">
                    {{ $labels[$status] }}
                    @if ($status === 'complete')
                        تعداد فایل‌های جدید یا تغییرکرده: <bdi>{{ number_format($state['changed']) }}</bdi>
                    @elseif (in_array($status, ['queued', 'running'], true))
                        می‌توانید صفحه را ببندید و بعداً وضعیت را بررسی کنید.
                    @endif
                </div>
                @if ($operator && ! in_array($status, ['pending', 'queued', 'running'], true))
                    <form method="post" action="{{ route('archive-backup.store') }}">
                        @csrf
                        <button class="btn btn-primary" type="submit">{{ $direct ? 'شروع بکاپ' : 'درخواست بکاپ' }} {{ $parts ? 'افزایشی' : 'کامل' }}</button>
                    </form>
                @endif
                @if ($approver && ! $mine && $status === 'pending')
                    <p>درخواست کاربر شمارهٔ <bdi>{{ $state['operator'] }}</bdi> برای ساخت و دانلود تمام بخش‌های پشتیبان همهٔ پوهنتون‌ها</p>
                    <form method="post" action="{{ route('archive-backup.approve', $state['id']) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">تأیید درخواست</button>
                        <button type="submit" class="btn btn-default" formaction="{{ route('archive-backup.reject', $state['id']) }}">رد درخواست</button>
                    </form>
                @endif
            @endif
        </div>
    </section>
    <section class="portlet light" dir="rtl" aria-labelledby="parts-title">
        <div class="portlet-title"><h3 id="parts-title" class="caption">مجموعهٔ پشتیبان · <bdi>{{ count($parts) }}</bdi> بخش · <bdi dir="ltr">{{ Illuminate\Support\Number::fileSize(array_sum(array_column($parts, 'size')), 2) }}</bdi></h3></div>
        <div class="portlet-body">
            <p>برای انتقال به کمپیوتر دیگر، تمام بخش‌ها را در یک پوشه نگه دارید. اگر بخش‌های قبلی را دارید، تنها بخش‌های جدید را دانلود کنید. رمز را جداگانه نگه دارید.</p>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead><tr><th scope="col">نام فایل</th><th scope="col">نوع</th><th scope="col">تاریخ و ساعت</th><th scope="col">حجم</th><th scope="col">دریافت</th></tr></thead>
                    <tbody>
                    @forelse (array_reverse($parts, true) as $file => $part)
                        <tr>
                            <td><bdi dir="ltr">{{ $file }}</bdi></td>
                            <td>{{ $file === 'archive-data-000001.zip' ? 'کامل' : 'افزایشی' }}</td>
                            <td><bdi dir="ltr">{{ \Morilog\Jalali\Jalalian::fromDateTime(date('Y-m-d H:i:s', $part['time']))->format('Y/m/d H:i') }}</bdi></td>
                            <td><bdi dir="ltr">{{ Illuminate\Support\Number::fileSize($part['size'], 2) }}</bdi></td>
                            <td>
                                @if ($operator && $mine && $status === 'complete')
                                    <a class="btn btn-default" aria-label="دانلود {{ $file }}" href="{{ route('archive-backup.download', $file) }}">دانلود ZIP</a>
                                @else
                                    مخصوص درخواست‌کننده پس از تکمیل بکاپ
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">هنوز نسخهٔ پشتیبان ساخته نشده است.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
