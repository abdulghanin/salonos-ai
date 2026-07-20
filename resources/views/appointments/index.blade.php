@extends('layouts.app')
@section('header', 'Appointments — ' . $date->format('l, M j, Y'))
@section('content')
    <div class="flex justify-between items-center mb-4">
        <form method="GET" action="{{ route('appointments.index') }}" class="flex items-center gap-2">
            <a href="{{ route('appointments.index', ['date' => $date->copy()->subDay()->toDateString()]) }}" class="px-2 py-1 text-sm border rounded-md">&larr;</a>
            <input type="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.submit()" class="rounded-md border-gray-300 text-sm">
            <a href="{{ route('appointments.index', ['date' => $date->copy()->addDay()->toDateString()]) }}" class="px-2 py-1 text-sm border rounded-md">&rarr;</a>
        </form>

        @can('appointments.create')
            <a href="{{ route('appointments.create') }}" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Appointment</a>
        @endcan
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Time</th>
                    <th class="px-4 py-3">Staff</th>
                    <th class="px-4 py-3">Service</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Branch</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($appointments as $appointment)
                    <tr>
                        <td class="px-4 py-3">{{ $appointment->starts_at->format('H:i') }}–{{ $appointment->ends_at->format('H:i') }}</td>
                        <td class="px-4 py-3">{{ $appointment->staff->name }}</td>
                        <td class="px-4 py-3">{{ $appointment->service->name }}</td>
                        <td class="px-4 py-3">{{ $appointment->customer_name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $appointment->branch->name }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'px-2 py-1 rounded-full text-xs',
                                'bg-blue-100 text-blue-700' => in_array($appointment->status, ['booked', 'confirmed']),
                                'bg-green-100 text-green-700' => $appointment->status === 'completed',
                                'bg-gray-100 text-gray-700' => in_array($appointment->status, ['cancelled', 'no_show']),
                            ])>{{ ucfirst(str_replace('_', ' ', $appointment->status)) }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('appointments.show', $appointment) }}" class="text-blue-600">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-gray-400">No appointments for this day.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
