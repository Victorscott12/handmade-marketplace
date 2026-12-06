@extends('layouts.app')

@section('title', 'Access denied')

@section('content')
<div class="text-center py-5">
    <div class="display-3 fw-bold text-brand">403</div>
    <h1 class="h4 fw-bold">You don't have permission to view this page</h1>
    <p class="text-muted">{{ $exception->getMessage() ?: 'This page is for a different role.' }}</p>
    <a href="{{ route('home') }}" class="btn btn-brand mt-2">Back to home</a>
</div>
@endsection
