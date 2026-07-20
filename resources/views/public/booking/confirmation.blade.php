@extends('layouts.public')
@section('title', 'Booking Confirmation')
@section('content')
    <div class="bg-white rounded-lg shadow p-6 text-center">
        @if($appointment->status === 'cancelled')
            <div class="text-red-600 text-4xl mb-2">✕</div>
            <h2 class="text-lg font-semibold mb-1">Appointment Cancelled</h2>
        @else
            <div class="text-green-600 text-4xl mb-2">✓</div>
            <h2 class="text-lg font-semibold mb-1">You're booked!</h2>
        @endif

        <div class="mt-6 text-left inline-block text-sm space-y-2">
            <p><strong>Booked for:</strong> {{ $appointment->customer_name }}</p>
            <p><strong>Service:</strong> {{ $appointment->service->name }}</p>
            <p><strong>With:</strong> {{ $appointment->staff->name }}</p>
            <p><strong>Location:</strong> {{ $appointment->branch->name }}</p>
            <p><strong>When:</strong> {{ $appointment->starts_at->format('l, M j, Y \a\t H:i') }}</p>
            <p><strong>Status:</strong> <span class="capitalize">{{ str_replace('_', ' ', $appointment->status) }}</span></p>
        </div>

        @if($appointment->isCancellable() && $appointment->starts_at->isFuture())
            <form method="POST" action="{{ route('public-booking.cancel', [$company, $appointment->public_token]) }}"
                  class="mt-6" onsubmit="return confirm('Cancel this appointment?')">
                @csrf
                <button class="text-red-600 text-sm underline">Cancel this appointment</button>
            </form>
        @endif

        <p class="text-xs text-gray-400 mt-6">Bookmark this page, or save the link, to view or cancel this appointment later.</p>

        <a href="{{ route('public-booking.show', $company) }}" class="inline-block mt-4 text-sm text-blue-600">Book another appointment</a>
    </div>
@endsection
