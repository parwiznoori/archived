@props(['name', 'label', 'options', 'selected' => null])

<div class="archive-report-field">
    <label for="{{ $name }}">{{ $label }}</label>
    {!! Form::select($name, $options, $selected, $attributes->class(['form-control'])->merge([
        'id' => $name,
        'placeholder' => __('general.select'),
        ...($errors->has($name) ? ['aria-invalid' => 'true', 'aria-describedby' => $name.'-error'] : []),
    ])->getAttributes()) !!}
    @error($name)
        <p class="archive-report-error" id="{{ $name }}-error" role="alert">{{ $message }}</p>
    @enderror
</div>
