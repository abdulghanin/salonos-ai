@extends('layouts.app')
@section('header', 'Schedule — ' . $staffMember->name)
@section('content')
    <div class="grid grid-cols-3 gap-6">
        <div class="col-span-2 bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold mb-4">Weekly working hours</h3>
            <form method="POST" action="{{ route('schedules.update-hours', $staffMember) }}" class="space-y-3">
                @csrf @method('PUT')

                @foreach ($days as $dayNumber => $row)
                    <div class="flex items-center gap-3">
                        <span class="w-24 text-sm font-medium">{{ \App\Models\StaffWorkingHour::DAYS[$dayNumber] }}</span>
                        <label class="flex items-center gap-1 text-xs text-gray-500">
                            <input type="checkbox" name="days[{{ $dayNumber }}][is_off]" value="1"
                                   class="day-off-toggle" data-day="{{ $dayNumber }}"
                                   {{ $row->is_off ? 'checked' : '' }}>
                            Day off
                        </label>
                        <input type="time" name="days[{{ $dayNumber }}][start_time]"
                               value="{{ $row->start_time ? \Illuminate\Support\Carbon::parse($row->start_time)->format('H:i') : '' }}"
                               class="time-input rounded-md border-gray-300 text-sm" data-day="{{ $dayNumber }}"
                               {{ $row->is_off ? 'disabled' : '' }}>
                        <span class="text-gray-400">to</span>
                        <input type="time" name="days[{{ $dayNumber }}][end_time]"
                               value="{{ $row->end_time ? \Illuminate\Support\Carbon::parse($row->end_time)->format('H:i') : '' }}"
                               class="time-input rounded-md border-gray-300 text-sm" data-day="{{ $dayNumber }}"
                               {{ $row->is_off ? 'disabled' : '' }}>
                    </div>
                @endforeach

                <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm mt-2">Save Working Hours</button>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold mb-4">Time off</h3>

            <form method="POST" action="{{ route('schedules.time-off.store', $staffMember) }}" class="space-y-2 mb-4">
                @csrf
                <label class="block text-xs font-medium">Starts</label>
                <input type="datetime-local" name="starts_at" required class="w-full rounded-md border-gray-300 text-sm">
                <label class="block text-xs font-medium">Ends</label>
                <input type="datetime-local" name="ends_at" required class="w-full rounded-md border-gray-300 text-sm">
                <label class="block text-xs font-medium">Reason</label>
                <input type="text" name="reason" class="w-full rounded-md border-gray-300 text-sm">
                <button class="w-full bg-gray-900 text-white px-3 py-2 rounded-md text-xs">+ Add Time Off</button>
            </form>

            <ul class="space-y-2 text-sm">
                @forelse ($timeOff as $entry)
                    <li class="flex justify-between items-start border-t pt-2">
                        <div>
                            <p>{{ $entry->starts_at->format('M j, Y H:i') }} — {{ $entry->ends_at->format('M j, Y H:i') }}</p>
                            @if($entry->reason)
                                <p class="text-gray-500 text-xs">{{ $entry->reason }}</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('schedules.time-off.destroy', [$staffMember, $entry]) }}" onsubmit="return confirm('Remove this time off?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 text-xs">Remove</button>
                        </form>
                    </li>
                @empty
                    <li class="text-gray-400">No time off scheduled.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <script>
        document.querySelectorAll('.day-off-toggle').forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                document.querySelectorAll('.time-input[data-day="' + this.dataset.day + '"]').forEach(function (input) {
                    input.disabled = checkbox.checked;
                });
            });
        });
    </script>
@endsection
