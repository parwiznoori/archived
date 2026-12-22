@extends('layouts.app')

@section('content')


    <div class="portlet box">
        <div class="portlet-body">
            <!-- BEGIN FORM-->
{{--            convert-pdf-to-jpg--}}
            {!! Form::open(['route' => 'archive.store', 'method' => 'post', 'enctype' => 'multipart/form-data', 'class' => 'form-horizontal', 'id' => 'archive-create-form']) !!}
            <input type="hidden" name="submission_token" value="{{ $submissionToken }}">
            @if ($errors->has('submission_token'))
                <div class="alert alert-danger" role="alert">{{ $errors->first('submission_token') }}</div>
            @endif
            <div class="form-body" id="app">

                <!-- University Selection -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group {{ $errors->has('university_id') ? ' has-error' : '' }}">
                            {!! Form::label('university_id', trans('general.university'), ['class' => 'control-label col-sm-3']) !!}
                            <div class="col-sm-8">
                                {!! Form::select('university_id', $universities, null, [
                                    'class' => 'form-control select2',
                                    'placeholder' => trans('general.select')
                                ]) !!}
                                @if ($errors->has('university_id'))
                                    <span class="help-block">
                            <strong>{{ $errors->first('university_id') }}</strong>
                        </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Faculty Selection -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group {{ $errors->has('faculty_id') ? ' has-error' : '' }}">
                            {!! Form::label('faculty_id', trans('general.faculty'), ['class' => 'control-label col-sm-3']) !!}
                            <div class="col-sm-8">
                                {!! Form::select('faculty_id[]', $faculty ?? [], (array) old('faculty_id', []), [
                                    'class' => 'form-control select2-faculty-archive',
                                    'multiple' => 'multiple',
                                    'data-remote-url' => route('api.faculties'),
                                    'data-university-id' => '[name="university_id"]',
                                ]) !!}
                                @if ($errors->has('faculty_id'))
                                    <span class="help-block">
                                        <strong>{{ $errors->first('faculty_id') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Department Selection -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group {{ $errors->has('department_id') ? ' has-error' : '' }}">
                            {!! Form::label('department_id', trans('general.department'), ['class' => 'control-label col-sm-3']) !!}
                            <div class="col-sm-8">
                                {!! Form::select('department_id[]', $department, (array) old('department_id', []), [
                                    'class' => 'form-control select2-department-archive',
                                    'multiple'=>'multiple',
                                    'data-remote-url' => route('api.departmentByFacultyArchive'),
                                    'data-university-id' => '[name="university_id"]',
                                    'data-faculty-id' => '[name="faculty_id[]"]',
                                ]) !!}
                                @if ($errors->has('department_id'))
                                    <span class="help-block">
                            <strong>{{ $errors->first('department_id') }}</strong>
                        </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Book Name -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group {{ $errors->has('book_name') ? ' has-error' : '' }}">
                            {!! Form::label('book_name', trans('general.book_name'), ['class' => 'control-label col-sm-3']) !!}
                            <div class="col-sm-8">
                                {!! Form::text('book_name', null, ['class' => 'form-control ']) !!}
                                @if ($errors->has('book_name'))
                                    <span class="help-block">
                            <strong>{{ $errors->first('book_name') }}</strong>
                        </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>


                {{-- <div class="row">
                    <div class="col-md-8">
                        <div class="form-group {{ $errors->has('archive_year_id') ? ' has-error' : '' }}">
                            {!! Form::label('archive_year_id', trans('general.book_year'), ['class' => 'control-label
                            col-sm-3']) !!}
                            <div class="col-sm-8">
                                {!! Form::select('archive_year_id', $archiveyears, null, ['class' => 'form-control select2',
                                'placeholder' => trans('general.select')]) !!}
                                @if ($errors->has('archive_year_id'))
                                    <span class="help-block">
                        <strong>{{ $errors->first('archive_year_id') }}</strong></span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div> --}}



                  <div class="row">
                    <div class="col-md-8">
                        <div class="form-group {{ $errors->has('archive_year_id') ? ' has-error' : '' }}">
                            {!! Form::label('archive_year_id', trans('general.book_year'), ['class' => 'control-label
                            col-sm-3']) !!}
                            <div class="col-sm-8">
                                {!! Form::select('archive_year_id[]', $archiveyears, null, [
                                'class' => 'form-control select2',
                                // 'multiple'=>'multiple',
                               ]) !!}
                                @if ($errors->has('archive_year_id'))
                                    <span class="help-block">
                        <strong>{{ $errors->first('archive_year_id') }}</strong></span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>


            </div>




            <div class="row">
                        <div class="col-md-8">
                            <div class="form-group {{ $errors->has('book_description') ? 'has-error' : '' }}">
                                {!! Form::label('book_description', trans('general.book_description'), ['class' => 'control-label col-sm-3']) !!}
                                <div class="col-sm-8">
                                    {!! Form::textarea('book_description', null, ['class' => 'form-control']) !!}
                                    @if ($errors->has('book_description'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('book_description') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>


                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group {{ $errors->has('path') ? 'has-error' : '' }}">
                                    {!! Form::label('path', trans('general.pdf'), ['class' => 'control-label col-sm-3']) !!}
                                    <div class="col-sm-8">
                                        {!! Form::file('path', ['class' => 'form-control']) !!}
                                        @if ($errors->has('path'))
                                            <span class="help-block">
                                            <strong>{{ $errors->first('path') }}</strong>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>





        </div>
                <br>
                    <div class="form-actions fluid">
                        <div class="row">
                            <div class="col-md-offset-2 col-md-8">
                                <button type="submit" class="btn green" id="archive-create-submit">{{ trans('general.save') }}</button>
                                <span id="archive-create-progress" role="status" hidden>{{ trans('archiveqc.registering_book') }}</span>
                                <a href="{{ route('archive.index') }}"
                                   class="btn default">{{ trans('general.cancel') }}</a>
                            </div>
                        </div>
                    </div>

        <hr>
                {!! Form::close() !!}
            </div>








    </div>

@endsection('content')

@push('scripts')
    <script>
        (function () {
            var form = document.getElementById('archive-create-form');
            var submit = document.getElementById('archive-create-submit');
            var progress = document.getElementById('archive-create-progress');

            form.addEventListener('submit', function (event) {
                if (submit.disabled) {
                    event.preventDefault();
                    return;
                }
                submit.disabled = true;
                progress.hidden = false;
            });

            window.addEventListener('pageshow', function () {
                submit.disabled = false;
                progress.hidden = true;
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
        });
    </script>
@endpush
