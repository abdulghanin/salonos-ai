@extends('layouts.public')
@section('title', 'Book with ' . $company->name)
@section('content')
    <div class="bg-white rounded-lg shadow p-6">
        <form method="GET" action="{{ route('public-booking.show', $company) }}" class="grid grid-cols-2 gap-4 mb-6 pb-6 border-b">
            @if($branchId)<input type="hidden" name="branch_id" value="{{ $branchId }}">@endif
            @if($branches->count() > 1)
                <div>
                    <label class="block text-sm font-medium mb-1">Location</label>
                    <select name="branch_id" onchange="this.form.submit()" class="w-full rounded-md border-gray-300">
                        <option value="">— Choose —</option>
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}" {{ $branchId == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label class="block text-sm font-medium mb-1">Service</label>
                <select name="service_id" onchange="this.form.submit()" class="w-full rounded-md border-gray-300">
                    <option value="">— Choose —</option>
                    @foreach ($services as $s)
                        <option value="{{ $s->id }}" {{ $service && $service->id === $s->id ? 'selected' : '' }}>
                            {{ $s->name }} ({{ $s->duration_minutes }} min, {{ number_format($s->price, 2) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Staff member</label>
                <select name="user_id" onchange="this.form.submit()" class="w-full rounded-md border-gray-300" @disabled(!$service)>
                    <option value="">— Choose —</option>
                    @foreach ($staffOptions as $member)
                        <option value="{{ $member->id }}" {{ $staff && $staff->id === $member->id ? 'selected' : '' }}>{{ $member->name }}</option>
                    @endforeach
                </select>
                @if($service && $staffOptions->isEmpty())
                    <p class="text-xs text-gray-400 mt-1">No staff currently offer this service — please check back later.</p>
                @endif
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Date</label>
                <input type="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.submit()" min="{{ now()->toDateString() }}" class="w-full rounded-md border-gray-300">
            </div>
        </form>

        @if($staff && $service)
            <form method="POST" action="{{ route('public-booking.store', $company) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="branch_id" value="{{ $branchId }}">
                <input type="hidden" name="service_id" value="{{ $service->id }}">
                <input type="hidden" name="user_id" value="{{ $staff->id }}">
                <input type="hidden" name="date" value="{{ $date->toDateString() }}">

                <div>
                    <label class="block text-sm font-medium mb-1">Available times on {{ $date->format('l, M j') }}</label>
                    @if(empty($slots))
                        <p class="text-sm text-gray-400">No open times with {{ $staff->name }} on this day — try another date.</p>
                    @else
                        <div class="grid grid-cols-4 gap-2">
                            @foreach ($slots as $slot)
                                <label class="text-center">
                                    <input type="radio" name="time" value="{{ $slot }}" class="peer sr-only" {{ $loop->first ? 'checked' : '' }} required>
                                    <span class="block border rounded-md py-2 text-sm cursor-pointer peer-checked:bg-gray-900 peer-checked:text-white">{{ $slot }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium mb-1">Your name</label>
                        <input type="text" name="name" required value="{{ old('name') }}" class="w-full rounded-md border-gray-300">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Phone</label>
                        <input type="text" name="phone" required value="{{ old('phone') }}" class="w-full rounded-md border-gray-300">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Email (optional)</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-md border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Notes (optional)</label>
                    <textarea name="notes" rows="2" class="w-full rounded-md border-gray-300">{{ old('notes') }}</textarea>
                </div>

                <button class="w-full bg-gray-900 text-white px-4 py-2 rounded-md text-sm" @disabled(empty($slots))>
                    Confirm Booking
                </button>
            </form>
        @else
            <p class="text-sm text-gray-500 text-center py-6">Choose a service, staff member, and date above to see available times.</p>
        @endif
    </div>
@endsection
