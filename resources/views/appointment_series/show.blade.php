@extends('layouts.app')
@section('header', 'Recurring Series')
@section('content')
    <div class="grid grid-cols-3 gap-6">
        <div class="bg-white rounded-lg shadow p-6 space-y-2 text-sm">
            <p><strong>Staff:</strong> {{ $series->staff->name }}</p>
            <p><strong>Service:</strong> {{ $series->service->name }}</p>
            <p><strong>Branch:</strong> {{ $series->branch->name }}</p>
            <p><strong>Customer:</strong> {{ $series->customer_name ?? '—' }}</p>
            <p><strong>Frequency:</strong> <span class="capitalize">{{ $series->frequency }}</span> at {{ \Illuminate\Support\Carbon::parse($series->time)->format('H:i') }}</p>
            <p><strong>Starts:</strong> {{ $series->starts_on->format('M j, Y') }}</p>
            <p><strong>Ends:</strong> {{ $series->ends_on?->format('M j, Y') ?? 'No end date' }}</p>
            <p>
                <strong>Status:</strong>
                <span @class([
                    'px-2 py-1 rounded-full text-xs',
                    'bg-green-100 text-green-700' => $series->status === 'active',
                    'bg-yellow-100 text-yellow-700' => $series->status === 'paused',
                    'bg-gray-100 text-gray-700' => $series->status === 'cancelled',
                ])>{{ ucfirst($series->status) }}</span>
            </p>
            @if($series->notes)
                <p><strong>Notes:</strong> {{ $series->notes }}</p>
            @endif

            @can('appointments.update')
                <div class="flex gap-2 pt-4 border-t">
                    @if($series->status !== 'active')
                        <form method="POST" action="{{ route('appointment-series.update-status', $series) }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="status" value="active">
                            <button class="bg-green-600 text-white px-3 py-2 rounded-md text-xs">Resume</button>
                        </form>
                    @endif
                    @if($series->status === 'active')
                        <form method="POST" action="{{ route('appointment-series.update-status', $series) }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="status" value="paused">
                            <button class="bg-yellow-500 text-white px-3 py-2 rounded-md text-xs">Pause</button>
                        </form>
                    @endif
                    @if($series->status !== 'cancelled')
                        <form method="POST" action="{{ route('appointment-series.update-status', $series) }}" onsubmit="return confirm('Cancel this series and all its upcoming appointments?')">
                            @csrf @method('PUT')
                            <input type="hidden" name="status" value="cancelled">
                            <button class="bg-red-600 text-white px-3 py-2 rounded-md text-xs">Cancel Series</button>
                        </form>
                    @endif
                </div>
            @endcan
        </div>

        <div class="col-span-2 bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold mb-3">Generated appointments</h3>
            <table class="w-full text-sm text-left">
                <thead class="text-gray-500 uppercase text-xs border-b">
                    <tr>
                        <th class="py-2">Date</th>
                        <th class="py-2">Time</th>
                        <th class="py-2">Status</th>
                        <th class="py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($series->appointments as $appointment)
                        <tr>
                            <td class="py-2">{{ $appointment->starts_at->format('M j, Y') }}</td>
                            <td class="py-2">{{ $appointment->starts_at->format('H:i') }}</td>
                            <td class="py-2 capitalize">{{ str_replace('_', ' ', $appointment->status) }}</td>
                            <td class="py-2 text-right"><a href="{{ route('appointments.show', $appointment) }}" class="text-blue-600">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-gray-400">No appointments generated yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
