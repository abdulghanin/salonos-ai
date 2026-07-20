@extends('layouts.app')
@section('header', 'Appointment')
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-xl space-y-4">
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div><p class="text-gray-500">Staff</p><p class="font-medium">{{ $appointment->staff->name }}</p></div>
            <div><p class="text-gray-500">Service</p><p class="font-medium">{{ $appointment->service->name }}</p></div>
            <div><p class="text-gray-500">Branch</p><p class="font-medium">{{ $appointment->branch->name }}</p></div>
            <div><p class="text-gray-500">When</p><p class="font-medium">{{ $appointment->starts_at->format('M j, Y H:i') }} – {{ $appointment->ends_at->format('H:i') }}</p></div>
            <div><p class="text-gray-500">Customer</p><p class="font-medium">{{ $appointment->customer_name ?? '—' }} {{ $appointment->customer_phone }}</p></div>
            <div>
                <p class="text-gray-500">Status</p>
                <span @class([
                    'px-2 py-1 rounded-full text-xs',
                    'bg-blue-100 text-blue-700' => in_array($appointment->status, ['booked', 'confirmed']),
                    'bg-green-100 text-green-700' => $appointment->status === 'completed',
                    'bg-gray-100 text-gray-700' => in_array($appointment->status, ['cancelled', 'no_show']),
                ])>{{ ucfirst(str_replace('_', ' ', $appointment->status)) }}</span>
            </div>
        </div>

        @if($appointment->notes)
            <p class="text-sm text-gray-600"><strong>Notes:</strong> {{ $appointment->notes }}</p>
        @endif

        @can('appointments.update')
            <form method="POST" action="{{ route('appointments.update-status', $appointment) }}" class="flex items-center gap-2 pt-4 border-t">
                @csrf @method('PUT')
                <select name="status" class="rounded-md border-gray-300 text-sm">
                    @foreach (\App\Models\Appointment::STATUSES as $status)
                        <option value="{{ $status }}" {{ $appointment->status === $status ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                    @endforeach
                </select>
                <button class="bg-gray-900 text-white px-3 py-2 rounded-md text-xs">Update Status</button>
            </form>
        @endcan

        @can('appointments.checkout')
            @if($appointment->sale)
                <a href="{{ route('sales.show', $appointment->sale) }}" class="inline-block bg-gray-200 text-gray-800 px-4 py-2 rounded-md text-sm">View Receipt</a>
            @elseif(in_array($appointment->status, ['booked', 'confirmed']))
                <form method="POST" action="{{ route('appointments.checkout', $appointment) }}" class="space-y-3 pt-4 border-t">
                    @csrf
                    <div class="grid grid-cols-3 gap-2">
                        <select name="payment_method" class="rounded-md border-gray-300 text-sm">
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="other">Other</option>
                        </select>
                        <input type="number" step="0.01" min="0" name="discount_amount" value="0" placeholder="Discount" class="rounded-md border-gray-300 text-sm">
                        <input type="number" step="0.01" min="0" name="tax_amount" value="0" placeholder="Tax" class="rounded-md border-gray-300 text-sm">
                    </div>
                    <button class="w-full bg-green-600 text-white px-4 py-2 rounded-md text-sm">
                        Checkout — {{ number_format($appointment->service->price, 2) }}
                    </button>
                </form>
            @endif
        @endcan
    </div>
@endsection
