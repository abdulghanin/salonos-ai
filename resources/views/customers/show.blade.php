@extends('layouts.app')
@section('header', $customer->name)
@section('content')
    <div class="grid grid-cols-3 gap-6">
        <div class="bg-white rounded-lg shadow p-6 space-y-2 text-sm">
            <p><strong>Phone:</strong> {{ $customer->phone ?? '—' }}</p>
            <p><strong>Email:</strong> {{ $customer->email ?? '—' }}</p>
            <p><strong>Date of birth:</strong> {{ $customer->date_of_birth?->format('M j, Y') ?? '—' }}</p>
            @if($customer->notes)
                <p><strong>Notes:</strong> {{ $customer->notes }}</p>
            @endif
            @can('customers.update')
                <a href="{{ route('customers.edit', $customer) }}" class="inline-block text-blue-600 mt-2">Edit</a>
            @endcan
        </div>

        <div class="col-span-2 space-y-6">
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold mb-3">Recent Sales</h3>
                @forelse ($customer->sales as $sale)
                    <div class="flex justify-between text-sm border-t py-2 first:border-t-0 first:pt-0">
                        <a href="{{ route('sales.show', $sale) }}" class="text-blue-600">{{ $sale->reference }}</a>
                        <span>{{ $sale->sold_at->format('M j, Y') }}</span>
                        <span>{{ number_format($sale->total_amount, 2) }}</span>
                    </div>
                @empty
                    <p class="text-gray-400 text-sm">No sales yet.</p>
                @endforelse
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold mb-3">Recent Appointments</h3>
                @forelse ($customer->appointments as $appointment)
                    <div class="flex justify-between text-sm border-t py-2 first:border-t-0 first:pt-0">
                        <a href="{{ route('appointments.show', $appointment) }}" class="text-blue-600">{{ $appointment->service->name }}</a>
                        <span>with {{ $appointment->staff->name }}</span>
                        <span>{{ $appointment->starts_at->format('M j, Y H:i') }}</span>
                        <span class="capitalize">{{ str_replace('_', ' ', $appointment->status) }}</span>
                    </div>
                @empty
                    <p class="text-gray-400 text-sm">No appointments yet.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
