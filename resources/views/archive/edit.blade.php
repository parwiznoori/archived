@extends('layouts.app')

@section('content')
    @include('archive.book-form', ['editing' => true])
@endsection
