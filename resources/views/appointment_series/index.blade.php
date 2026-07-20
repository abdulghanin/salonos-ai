@extends('layouts.app')
@section('header', 'Recurring Appointments')
@section('content')
    <div class="flex justify-end mb-4">
        @can('appointments.create')
            <a href="{{ route('appointment-series.create') }}" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Recurring Series</a>
        @endcan
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Staff</th>
                    <th class="px-4 py-3">Service</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Frequency</th>
                    <th class="px-4 py-3">Time</th>
                    <th class="px-4 py-3">Upcoming</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($series as $s)
                    <tr>
                        <td class="px-4 py-3">{{ $s->staff->name }}</td>
                        <td class="px-4 py-3">{{ $s->service->name }}</td>
                        <td class="px-4 py-3">{{ $s->customer_name ?? '—' }}</td>
                        <td class="px-4 py-3 capitalize">{{ $s->frequency }}</td>
                        <td class="px-4 py-3">{{ \Illuminate\Support\Carbon::parse($s->time)->format('H:i') }}</td>
                        <td class="px-4 py-3">{{ $s->upcoming_count }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'px-2 py-1 rounded-full text-xs',
                                'bg-green-100 text-green-700' => $s->status === 'active',
                                'bg-yellow-100 text-yellow-700' => $s->status === 'paused',
                                'bg-gray-100 text-gray-700' => $s->status === 'cancelled',
                            ])>{{ ucfirst($s->status) }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('appointment-series.show', $s) }}" class="text-blue-600">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-6 text-center text-gray-400">No recurring series yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $series->links() }}</div>
@endsection
