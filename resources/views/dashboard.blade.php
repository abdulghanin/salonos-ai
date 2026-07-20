@extends('layouts.app')

@section('header', 'Dashboard')

@section('content')
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold mb-2">Welcome, {{ $user->name }}</h2>

        @if ($user->isSuperAdmin())
            <p class="text-gray-600">You are logged in as the global <strong>Super Admin</strong>. You have platform-wide access across every company.</p>
        @else
            <p class="text-gray-600">
                You are logged in under <strong>{{ $user->company?->name }}</strong>
                @if ($user->branch) ({{ $user->branch->name }}) @endif.
            </p>
            <p class="text-gray-600 mt-1">Your roles: {{ $user->getRoleNames()->implode(', ') }}</p>

            <div class="mt-4 pt-4 border-t">
                <p class="text-sm font-medium text-gray-700">Your public booking page</p>
                <p class="text-xs text-gray-500 mb-1">Share this link so customers can book themselves in — no login required.</p>
                @php $bookingUrl = route('public-booking.show', $user->company); @endphp
                <a href="{{ $bookingUrl }}" target="_blank" class="text-sm text-blue-600 break-all">{{ $bookingUrl }}</a>
            </div>
        @endif
    </div>
@endsection
