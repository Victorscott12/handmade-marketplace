@extends('layouts.app')

@section('title', 'Page not found')

@section('content')
<div class="text-center py-5">
    <div class="display-3 fw-bold text-brand">404</div>
    <h1 class="h4 fw-bold">Page not found</h1>
    <p class="text-muted">The page you're looking for may have been removed or never existed.</p>
    <a href="{{ route('home') }}" class="btn btn-brand mt-2">Back to home</a>
</div>
@endsection
