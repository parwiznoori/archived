@extends('layouts.app')

@section('content')
    @php
        $status = $state['status'];
        $mine = ($state['operator'] ?? null) === auth()->id();
        $labels = [
            'idle' => 'آمادهٔ دریافت درخواست', 'pending' => 'در انتظار تأیید مسئول دوم',
            'queued' => 'در صف اجرای بکاپ', 'running' => 'در حال ساخت و بررسی نسخه',
            'rejected' => 'درخواست رد شد.', 'failed' => 'ساخت نسخه ناکام شد. فضای دیسک و ابزار دیتابیس را بررسی کنید.',
            'approved' => 'درخواست تأیید شد. درخواست‌کننده می‌تواند دانلود را آغاز کند.',
            'download-authorized' => 'مجوز دانلود صادر شد. برای بررسی تکمیل دانلود، فایل را در درایو انتخاب‌شده ببینید.',
            'complete' => 'نسخهٔ پشتیبان آماده است.',
        ];
    @endphp
    <section class="portlet light" dir="rtl" aria-labelledby="backup-title">
        <div class="portlet-title">
            <h2 id="backup-title" class="caption">پشتیبان‌گیری آرشیف دولتی</h2>
            <div class="actions"><a class="btn btn-default" href="{{ route('laravel_backup_panel.index') }}">تازه‌سازی وضعیت</a></div>
        </div>
        <div class="portlet-body">
            <p>هر بار دیتابیس کامل، اسناد و اسکن‌ها، فایل‌های PDF، عکس‌ها، لوگوها و ضمایم در یک فایل ZIP دانلود می‌شود.</p>
            <p>فایل مستقیماً دانلود می‌شود و نسخهٔ دیگری روی سرور ذخیره نمی‌شود. پیش از شروع، یک درایو با فضای کافی را برای دانلود انتخاب کنید.</p>
            <p>این فایل حاوی اطلاعات محرمانه است و رمزگذاری نشده است. آن را در محل امن نگهداری کنید.</p>
            <p>پس از دانلود، وجود فایل <bdi dir="ltr">BACKUP-COMPLETE.txt</bdi> را در داخل ZIP بررسی کنید. اگر این فایل موجود نباشد، بکاپ ناقص است.</p>
            @if (! $ready)
                <div class="alert alert-warning" role="alert">مسئول سیستم باید مسیر خصوصی بکاپ را تنظیم کند.</div>
            @else
                <div class="alert {{ $status === 'failed' ? 'alert-danger' : 'alert-info' }}" role="status">
                    {{ $labels[$status] }}
                    @if ($status === 'complete')
                        تعداد فایل‌های جدید یا تغییرکرده: <bdi>{{ number_format($state['changed']) }}</bdi>
                    @elseif (in_array($status, ['queued', 'running'], true))
                        می‌توانید صفحه را ببندید و بعداً وضعیت را بررسی کنید.
                    @endif
                </div>
                @php
                    $available = ! in_array($status, ['pending', 'approved', 'queued', 'running'], true);
                    $approved = $mine && $status === 'approved';
                @endphp
                @if ($operator && ($approved || ($direct && $available)))
                    <form id="direct-backup" method="post" action="{{ route('archive-backup.direct', $approved ? ['id' => $state['id']] : []) }}">
                        @csrf
                        <p id="backup-help">اگر مرورگر محل ذخیره را نمی‌پرسد، پیش از شروع گزینهٔ پرسش محل ذخیره را در تنظیمات دانلود فعال کنید.</p>
                        <button class="btn btn-primary" type="submit" aria-describedby="backup-help">دانلود بکاپ کامل</button>
                        <p role="status" aria-live="polite" id="backup-progress"></p>
                    </form>
                @elseif ($operator && $available)
                    <form method="post" action="{{ route('archive-backup.store') }}">
                        @csrf
                        <button class="btn btn-primary" type="submit">درخواست بکاپ کامل</button>
                    </form>
                @endif
                @if ($approver && ! $mine && $status === 'pending')
                    <p>درخواست کاربر شمارهٔ <bdi>{{ $state['operator'] }}</bdi> برای ساخت و دانلود بکاپ کامل همهٔ پوهنتون‌ها</p>
                    <form method="post" action="{{ route('archive-backup.approve', $state['id']) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">تأیید درخواست</button>
                        <button type="submit" class="btn btn-default" formaction="{{ route('archive-backup.reject', $state['id']) }}">رد درخواست</button>
                    </form>
                @endif
            @endif
        </div>
    </section>
    @if ($parts)
    <section class="portlet light" dir="rtl" aria-labelledby="parts-title">
        <div class="portlet-title"><h3 id="parts-title" class="caption">بکاپ‌های قبلی · <bdi>{{ count($parts) }}</bdi> بخش · <bdi dir="ltr">{{ Illuminate\Support\Number::fileSize(array_sum(array_column($parts, 'size')), 2) }}</bdi></h3></div>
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
    @endif
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('direct-backup');
    if (!form || !window.showSaveFilePicker || !window.ReadableStream || !ReadableStream.prototype.pipeTo) return;
    const button = form.querySelector('button');
    const status = document.getElementById('backup-progress');
    document.getElementById('backup-help').textContent = 'پس از انتخاب محل ذخیره، صفحه را تا پایان دانلود باز نگه دارید.';
    button.textContent = 'انتخاب محل ذخیره و دانلود بکاپ';
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (button.disabled) return;
        button.disabled = true;
        let output;
        try {
            const handle = await window.showSaveFilePicker({
                suggestedName: 'archive-data-000001.zip',
                types: [{description: 'ZIP', accept: {'application/zip': ['.zip']}}]
            });
            output = await handle.createWritable();
            status.textContent = 'بکاپ در حال ساخت و بررسی است. صفحه را باز نگه دارید.';
            const response = await fetch(form.action, {method: 'POST', body: new FormData(form), redirect: 'error'});
            if (!response.ok || response.headers.get('Content-Type') !== 'application/zip') throw new Error();
            status.textContent = 'در حال ذخیره روی درایو انتخاب‌شده…';
            await response.body.pipeTo(output);
            status.textContent = 'فایل ذخیره شد. وجود BACKUP-COMPLETE.txt را در ZIP بررسی کنید.';
        } catch (error) {
            if (output) await output.abort().catch(() => {});
            status.textContent = error.name === 'AbortError' && !output ? 'انتخاب محل ذخیره لغو شد.' :
                'دانلود تکمیل نشد. فضای درایو و اتصال را بررسی کنید و وضعیت را تازه‌سازی کنید.';
        } finally {
            button.disabled = false;
        }
    });
})();
</script>
@endpush
