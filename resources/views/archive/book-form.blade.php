@php
    $fieldError = fn ($field) => $errors->first($field) ?: $errors->first($field.'.*');
    $attributes = function ($field, array $options = [], ?string $hint = null) use ($fieldError) {
        $description = trim(($hint ?? '').($fieldError($field) ? ' '.$field.'-error' : ''));

        return ['id' => $field] + $options
            + ($description !== '' ? ['aria-describedby' => $description] : [])
            + ($fieldError($field) ? ['aria-invalid' => 'true'] : []);
    };
@endphp

<div class="archive-book-editor" dir="rtl">
    <header class="archive-book-heading">
        <div>
            <a class="archive-book-back" href="{{ route('archive.index') }}">
                <i class="fa fa-angle-right" aria-hidden="true"></i> {{ __('برگشت به فهرست آرشیف') }}
            </a>
            <h1>{{ $editing ? __('تصحیح کتاب') : __('ثبت کتاب جدید') }}</h1>
            <p>{{ $editing ? __('وابستگی تحصیلی، معلومات کتاب یا فایل اسکن را به‌روز کنید.') : __('وابستگی تحصیلی را مشخص کنید، معلومات کتاب را وارد کنید و فایل اسکن را بفرستید.') }}</p>
        </div>
    </header>

    @if ($editing)
        {!! Form::model($archive, ['route' => ['archive.update', $archive], 'method' => 'patch', 'files' => true, 'id' => 'archive-book-form']) !!}
    @else
        {!! Form::open(['route' => 'archive.store', 'method' => 'post', 'files' => true, 'id' => 'archive-book-form']) !!}
        <input type="hidden" name="submission_token" value="{{ $submissionToken }}">
    @endif

    @if ($errors->any())
        <div class="alert alert-danger archive-book-summary" id="archive-book-errors" role="alert" tabindex="-1">
            <strong>{{ __('ذخیره تکمیل نشد. موارد مشخص‌شده در فرم را بررسی کنید.') }}</strong>
            @error('submission_token')
                <p>{{ $message }}</p>
            @enderror
        </div>
    @endif

    <div class="archive-book-sections">
        <section class="archive-book-card" id="app" aria-labelledby="archive-book-affiliation">
            <header class="archive-book-card-title">
                <i class="fa fa-university" aria-hidden="true"></i>
                <h2 id="archive-book-affiliation">{{ __('وابستگی تحصیلی') }}</h2>
            </header>
            <div class="archive-book-fields archive-book-affiliation">
                <div class="archive-book-field {{ $fieldError('university_id') ? 'has-error' : '' }}">
                    <label id="university_id-label" for="university_id">{{ trans('general.university') }} <span aria-hidden="true">*</span></label>
                    {!! Form::select('university_id', $universities, null, $attributes('university_id', [
                        'class' => 'form-control select2',
                        'placeholder' => trans('general.select'),
                        'aria-required' => 'true',
                    ])) !!}
                    @if ($fieldError('university_id'))
                        <p class="archive-book-error" id="university_id-error">{{ $fieldError('university_id') }}</p>
                    @endif
                </div>
                <div class="archive-book-field {{ $fieldError('faculty_id') ? 'has-error' : '' }}">
                    <label id="faculty_id-label" for="faculty_id">{{ trans('general.faculty') }}</label>
                    {!! Form::select('faculty_id[]', $editing ? $faculties : ($faculty ?? []), old('faculty_id', $editing ? $archive->faculties : []), $attributes('faculty_id', [
                        'class' => 'form-control select2-faculty-archive',
                        'multiple' => true,
                        'data-remote-url' => route('api.faculties'),
                    ])) !!}
                    @if ($fieldError('faculty_id'))
                        <p class="archive-book-error" id="faculty_id-error">{{ $fieldError('faculty_id') }}</p>
                    @endif
                </div>
                <div class="archive-book-field {{ $fieldError('department_id') ? 'has-error' : '' }}">
                    <label id="department_id-label" for="department_id">{{ trans('general.department') }}</label>
                    {!! Form::select('department_id[]', $editing ? $departments : $department, old('department_id', $editing ? $archive->departments : []), $attributes('department_id', [
                        'class' => 'form-control select2-department-archive',
                        'multiple' => true,
                        'data-remote-url' => route('api.departmentByFacultyArchive'),
                    ])) !!}
                    @if ($fieldError('department_id'))
                        <p class="archive-book-error" id="department_id-error">{{ $fieldError('department_id') }}</p>
                    @endif
                </div>
            </div>
        </section>

        <section class="archive-book-card" aria-labelledby="archive-book-details">
            <header class="archive-book-card-title">
                <i class="fa fa-book" aria-hidden="true"></i>
                <h2 id="archive-book-details">{{ __('معلومات کتاب') }}</h2>
            </header>
            <div class="archive-book-fields">
                <div class="archive-book-field {{ $fieldError('book_name') ? 'has-error' : '' }}">
                    <label for="book_name">{{ trans('general.book_name') }} <span aria-hidden="true">*</span></label>
                    {!! Form::text('book_name', null, $attributes('book_name', ['class' => 'form-control', 'required' => true, 'dir' => 'auto'])) !!}
                    @if ($fieldError('book_name'))
                        <p class="archive-book-error" id="book_name-error">{{ $fieldError('book_name') }}</p>
                    @endif
                </div>
                <div class="archive-book-field {{ $fieldError('archive_year_id') ? 'has-error' : '' }}">
                    <label id="archive_year_id-label" for="archive_year_id">{{ trans('general.book_year') }} <span aria-hidden="true">*</span></label>
                    {!! Form::select('archive_year_id[]', $archiveyears, collect(old('archive_year_id', $editing ? $archive->archiveYears->modelKeys() : []))->first(), $attributes('archive_year_id', [
                        'class' => 'form-control select2',
                        'placeholder' => trans('general.select'),
                        'aria-required' => 'true',
                    ])) !!}
                    @if ($fieldError('archive_year_id'))
                        <p class="archive-book-error" id="archive_year_id-error">{{ $fieldError('archive_year_id') }}</p>
                    @endif
                </div>
                <div class="archive-book-field archive-book-wide {{ $fieldError('book_description') ? 'has-error' : '' }}">
                    <label for="book_description">{{ trans('general.book_description') }} <span aria-hidden="true">*</span></label>
                    {!! Form::textarea('book_description', null, $attributes('book_description', ['class' => 'form-control', 'rows' => 3, 'required' => true, 'dir' => 'auto'])) !!}
                    @if ($fieldError('book_description'))
                        <p class="archive-book-error" id="book_description-error">{{ $fieldError('book_description') }}</p>
                    @endif
                </div>
            </div>
        </section>

        <section class="archive-book-card archive-book-scan" aria-labelledby="archive-book-scan-title">
            <header class="archive-book-card-title">
                <i class="fa fa-file-text-o" aria-hidden="true"></i>
                <h2 id="archive-book-scan-title">{{ __('فایل اسکن') }}</h2>
            </header>
            <div class="archive-book-field {{ $fieldError('path') ? 'has-error' : '' }}">
                <label for="path">
                    {{ $editing ? __('فایل جایگزین') : __('فایل کتاب') }}
                    @unless ($editing)
                        <span aria-hidden="true">*</span>
                    @endunless
                </label>
                <p class="archive-book-hint" id="archive-book-file-hint">
                    {{ $editing ? __('برای تعویض اسکن، فایل PDF یا تصویر تازه انتخاب کنید. اگر فایلی انتخاب نکنید، اسکن فعلی حفظ می‌شود.') : __('یک فایل PDF یا تصویر انتخاب کنید. فایل‌های بزرگ ممکن است چند دقیقه برای بارگذاری و تبدیل زمان ببرند.') }}
                </p>
                <div class="archive-book-file">
                    <div class="archive-book-file-picker">
                        <span aria-hidden="true"><i class="fa fa-upload" aria-hidden="true"></i> {{ __('انتخاب فایل') }}</span>
                        {!! Form::file('path', $attributes('path', [
                            'accept' => '.pdf,.jpg,.jpeg,.png,.gif,.svg',
                            'required' => ! $editing,
                        ], 'archive-book-file-hint')) !!}
                    </div>
                    <p class="archive-book-file-details" id="archive-book-file-details" role="status" hidden></p>
                </div>
                @if ($fieldError('path'))
                    <p class="archive-book-error" id="path-error">{{ $fieldError('path') }}</p>
                @endif
            </div>
        </section>
    </div>

    <footer class="archive-book-actions">
        <p>{{ __('فیلدهای دارای * الزامی‌اند.') }}</p>
        <div class="archive-book-buttons">
            <a href="{{ route('archive.index') }}" class="btn btn-default">{{ trans('general.cancel') }}</a>
            <button type="submit" class="btn btn-primary" id="archive-book-submit">{{ $editing ? __('ذخیره تغییرات') : __('ثبت کتاب') }}</button>
        </div>
        <div class="archive-book-progress" id="archive-book-progress-status" role="status" hidden>
            <i class="fa fa-spinner fa-spin" aria-hidden="true"></i>
            <span>{{ __('در حال بارگذاری و تبدیل فایل. لطفاً این صفحه را باز نگه دارید.') }}</span>
        </div>
    </footer>
    {!! Form::close() !!}
</div>
@push('scripts')
<script>
    (function () {
        var form = document.getElementById('archive-book-form');
        var submit = document.getElementById('archive-book-submit');
        var progress = document.getElementById('archive-book-progress-status');
        var scan = document.getElementById('path');
        var details = document.getElementById('archive-book-file-details');
        var errors = document.getElementById('archive-book-errors');
        var statusText = progress.querySelector('span');
        var uploadStatus = statusText.textContent;

        if (errors) {
            errors.focus();
        }

        function showFileDetails() {
            var file = scan.files[0];
            details.hidden = !file;
            details.textContent = file ? file.name + ' · ' + (file.size / 1048576).toFixed(2) + ' MB' : '';
        }

        scan.addEventListener('change', showFileDetails);

        form.addEventListener('submit', function (event) {
            if (submit.disabled) {
                event.preventDefault();
                return;
            }
            submit.disabled = true;
            statusText.textContent = scan.files.length ? uploadStatus : @json(__('در حال ذخیره تغییرات…'));
            progress.hidden = false;
        });

        window.addEventListener('pageshow', function () {
            submit.disabled = false;
            progress.hidden = true;
            showFileDetails();
        });
    }());

    $(function () {
        var $university = $('select[name="university_id"]');
        var $faculty = $('select[name="faculty_id[]"]');
        var $department = $('select[name="department_id[]"]');

        function selectedValues($select) {
            return $select.val() || [];
        }

        function withoutSelectedResults(data, $select) {
            var selected = selectedValues($select).map(String);
            return (data || []).filter(function (item) {
                return selected.indexOf(String(item.id)) === -1;
            });
        }

        $faculty.select2({
            language: 'fa',
            multiple: true,
            allowClear: true,
            width: '100%',
            placeholder: $faculty.attr('placeholder') || 'انتخاب',
            ajax: {
                url: function () {
                    var base = $faculty.attr('data-remote-url');
                    var universityId = $university.val();
                    return base + (universityId ? '/' + universityId : '');
                },
                dataType: 'json',
                delay: 250,
                cache: false,
                data: function (params) {
                    return { q: params.term || '' };
                },
                processResults: function (data) {
                    return { results: withoutSelectedResults(data, $faculty) };
                }
            }
        });

        $department.select2({
            language: 'fa',
            multiple: true,
            allowClear: true,
            width: '100%',
            placeholder: $department.attr('placeholder') || 'انتخاب',
            ajax: {
                url: function () {
                    return $department.attr('data-remote-url');
                },
                dataType: 'json',
                delay: 250,
                cache: false,
                data: function (params) {
                    return {
                        q: params.term || '',
                        university_id: $university.val() || '',
                        faculty_id: selectedValues($faculty)
                    };
                },
                processResults: function (data) {
                    return { results: withoutSelectedResults(data, $department) };
                }
            }
        });

        $university.on('change', function () {
            $faculty.val(null).trigger('change');
        });

        $faculty.on('change', function () {
            $department.val(null).trigger('change');
        });

        $('#archive-book-form select').each(function () {
            var $select = $(this);
            var $widget = $select.next('.select2');
            var $controls = $widget.find('.select2-selection, .select2-search__field');

            $controls.attr('aria-labelledby', this.id + '-label');
            ['aria-invalid', 'aria-describedby', 'aria-required'].forEach(function (attribute) {
                if ($select.attr(attribute)) {
                    $controls.attr(attribute, $select.attr(attribute));
                }
            });
        });
    });
</script>
@endpush
