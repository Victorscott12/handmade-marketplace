@extends('layouts.app')

@section('title', 'Too many requests')

@section('content')
<div class="text-center py-5">
    <div class="display-3 fw-bold text-brand">429</div>
    <h1 class="h4 fw-bold">You've made too many requests</h1>
    <p class="text-muted">Please wait about a minute and try again.</p>
    <a href="{{ url()->previous() }}" class="btn btn-brand mt-2">Go back</a>
</div>
@endsection
