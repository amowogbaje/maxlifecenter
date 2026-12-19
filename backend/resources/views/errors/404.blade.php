@extends('errors.layout')

@section('code', '404')
@section('title', 'Page not found')
@section('message', "We couldn't find the page you were looking for. It may have been moved, or the link might be mistyped.")

@section('actions')
    {{-- Unmatched URLs never go through the session middleware, so guard against it. --}}
    @if (rescue(fn () => auth('admin')->check(), false, false))
        <a class="btn" href="{{ route('admin.dashboard') }}">Back to dashboard</a>
    @elseif (request()->is('admin') || request()->is('admin/*'))
        <a class="btn" href="{{ route('admin.login') }}">Admin login</a>
    @else
        <a class="btn" href="{{ config('app.frontend_url') }}">Visit MaxLife</a>
    @endif
    <a class="btn secondary" href="javascript:history.back()">Go back</a>
@endsection
