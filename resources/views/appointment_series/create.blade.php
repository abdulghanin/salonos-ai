@extends('layouts.app')
@section('header', 'New Recurring Series')
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="{{ route('appointment-series.store') }}" class="space-y-4">
            @csrf

            @if($branches->isNotEmpty())
                <div>
                    <label class="block text-sm font-medium mb-1">Branch</label>
                    <select name="branch_id" required class="w-full rounded-md border-gray-300">
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <input type="hidden" name="branch_id" value="{{ auth()->user()->branch_id }}">
            @endif

            <div>
                <label class="block text-sm font-medium mb-1">Service</label>
                <select name="service_id" required class="w-full rounded-md border-gray-300">
                    @foreach ($services as $s)
                        <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->duration_minutes }} min)</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Staff member</label>
                <select name="user_id" required class="w-full rounded-md border-gray-300">
                    @foreach ($staffOptions as $member)
                        <option value="{{ $member->id }}">{{ $member->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Customer</label>
                <select name="customer_id" class="w-full rounded-md border-gray-300">
                    <option value="">— One-off name below —</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} @if($c->phone) ({{ $c->phone }}) @endif</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium mb-1">Customer name (if not saved above)</label>
                    <input type="text" name="customer_name" class="w-full rounded-md border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Customer phone</label>
                    <input type="text" name="customer_phone" class="w-full rounded-md border-gray-300">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium mb-1">Frequency</label>
                    <select name="frequency" required class="w-full rounded-md border-gray-300">
                        <option value="weekly">Weekly</option>
                        <option value="biweekly">Every 2 weeks</option>
                        <option value="monthly">Monthly (same day of month)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Time</label>
                    <input type="time" name="time" required class="w-full rounded-md border-gray-300">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium mb-1">First occurrence</label>
                    <input type="date" name="starts_on" required min="{{ now()->toDateString() }}" class="w-full rounded-md border-gray-300">
                    <p class="text-xs text-gray-400 mt-1">Sets the recurring day of week / day of month.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Ends on (optional)</label>
                    <input type="date" name="ends_on" class="w-full rounded-md border-gray-300">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Notes</label>
                <textarea name="notes" rows="2" class="w-full rounded-md border-gray-300"></textarea>
            </div>

            <p class="text-xs text-gray-400">Appointments are generated for the next 8 weeks immediately, then kept topped up automatically as time passes. Any slot that conflicts with an existing booking or the staff member's schedule will be skipped — you'll see a summary after saving.</p>

            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Create Recurring Series</button>
        </form>
    </div>
@endsection
