@extends('layouts.app')
@section('header', 'New Appointment')
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-2xl">
        <form method="GET" action="{{ route('appointments.create') }}" class="grid grid-cols-2 gap-4 mb-6 pb-6 border-b">
            @if($branches->isNotEmpty())
                <div>
                    <label class="block text-sm font-medium mb-1">Branch</label>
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
                    <p class="text-xs text-gray-400 mt-1">No bookable staff are qualified for this service yet — add them from the Staff screen.</p>
                @endif
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Date</label>
                <input type="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.submit()" min="{{ now()->toDateString() }}" class="w-full rounded-md border-gray-300">
            </div>
        </form>

        @if($staff && $service)
            <form method="POST" action="{{ route('appointments.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="branch_id" value="{{ $branchId }}">
                <input type="hidden" name="service_id" value="{{ $service->id }}">
                <input type="hidden" name="user_id" value="{{ $staff->id }}">
                <input type="hidden" name="date" value="{{ $date->toDateString() }}">

                <div>
                    <label class="block text-sm font-medium mb-1">Available times</label>
                    @if(empty($slots))
                        <p class="text-sm text-gray-400">No open slots for {{ $staff->name }} on {{ $date->format('M j, Y') }}.</p>
                    @else
                        <select name="time" required class="w-full rounded-md border-gray-300">
                            @foreach ($slots as $slot)
                                <option value="{{ $slot }}">{{ $slot }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Customer</label>
                    <select name="customer_id" id="customer-select" class="w-full rounded-md border-gray-300">
                        <option value="">Walk-in (type name/phone below)</option>
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}" {{ $selectedCustomerId == $c->id ? 'selected' : '' }}>
                                {{ $c->name }} @if($c->phone) ({{ $c->phone }}) @endif
                            </option>
                        @endforeach
                    </select>
                    @can('customers.create')
                        <a href="{{ route('customers.create') }}?return_to={{ urlencode(route('appointments.create')) }}" class="text-xs text-blue-600">+ New customer</a>
                    @endcan
                </div>
                <div class="grid grid-cols-2 gap-3" id="walkin-fields">
                    <div>
                        <label class="block text-sm font-medium mb-1">Customer name</label>
                        <input type="text" name="customer_name" class="w-full rounded-md border-gray-300">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Customer phone</label>
                        <input type="text" name="customer_phone" class="w-full rounded-md border-gray-300">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Notes</label>
                    <textarea name="notes" rows="2" class="w-full rounded-md border-gray-300"></textarea>
                </div>

                <script>
                    (function () {
                        const select = document.getElementById('customer-select');
                        const fields = document.getElementById('walkin-fields');
                        function toggle() { fields.style.display = select.value ? 'none' : ''; }
                        select?.addEventListener('change', toggle);
                        toggle();
                    })();
                </script>

                <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm" @disabled(empty($slots))>
                    Book Appointment
                </button>
            </form>
        @else
            <p class="text-sm text-gray-500">Choose a service, staff member, and date above to see available times.</p>
        @endif
    </div>
@endsection
