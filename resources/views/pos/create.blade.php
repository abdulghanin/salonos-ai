@extends('layouts.app')
@section('header', 'Point of Sale')
@section('content')
<div class="grid grid-cols-3 gap-6">
    @if($branches->isNotEmpty())
        <form method="GET" action="{{ route('pos.create') }}" class="col-span-3 -mb-2">
            <label class="block text-sm font-medium mb-1">Branch</label>
            <select name="branch_id" class="w-full max-w-sm rounded-md border-gray-300" onchange="this.form.submit()">
                <option value="">Choose a branch to load its services…</option>
                @foreach ($branches as $b)
                    <option value="{{ $b->id }}" {{ $branch && $branch->id === $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
            </select>
        </form>
    @endif

    <form method="POST" action="{{ route('sales.store') }}" id="pos-form" class="col-span-3 grid grid-cols-3 gap-6">
        @csrf
        <input type="hidden" name="branch_id" value="{{ $branch?->id }}">

        <div class="col-span-2 bg-white rounded-lg shadow p-6">

            @if(!$branch)
                <p class="text-gray-500 text-sm">Select a branch above to see its available services.</p>
            @elseif($services->isEmpty())
                <p class="text-gray-500 text-sm">No active services are assigned to this branch yet.</p>
            @else
                <table class="w-full text-sm text-left">
                    <thead class="text-gray-500 uppercase text-xs border-b">
                        <tr>
                            <th class="py-2">Service</th>
                            <th class="py-2">Price</th>
                            <th class="py-2 w-24">Qty</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($services as $service)
                            <tr data-price="{{ $service->price }}">
                                <td class="py-2">{{ $service->name }} <span class="text-gray-400">({{ $service->duration_minutes }} min)</span></td>
                                <td class="py-2">{{ number_format($service->price, 2) }}</td>
                                <td class="py-2">
                                    <input type="number" min="0" max="99" value="0"
                                           name="services[{{ $loop->index }}][quantity]"
                                           class="qty-input w-16 rounded-md border-gray-300"
                                           data-idx="{{ $loop->index }}">
                                    <input type="hidden" name="services[{{ $loop->index }}][id]" value="{{ $service->id }}">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="bg-white rounded-lg shadow p-6 space-y-4 h-fit">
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
                    <a href="{{ route('customers.create') }}?return_to={{ urlencode(route('pos.create', ['branch_id' => $branch?->id])) }}"
                       class="text-xs text-blue-600">+ New customer</a>
                @endcan
            </div>
            <div id="walkin-fields">
                <label class="block text-sm font-medium mb-1">Customer name</label>
                <input type="text" name="customer_name" class="w-full rounded-md border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Customer phone</label>
                <input type="text" name="customer_phone" class="w-full rounded-md border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Payment method</label>
                <select name="payment_method" class="w-full rounded-md border-gray-300">
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-sm font-medium mb-1">Discount</label>
                    <input type="number" step="0.01" min="0" name="discount_amount" value="0" id="discount-input" class="w-full rounded-md border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Tax</label>
                    <input type="number" step="0.01" min="0" name="tax_amount" value="0" id="tax-input" class="w-full rounded-md border-gray-300">
                </div>
            </div>

            <div class="border-t pt-4 text-sm space-y-1">
                <div class="flex justify-between"><span>Subtotal</span><span id="subtotal-display">0.00</span></div>
                <div class="flex justify-between font-semibold text-base"><span>Total</span><span id="total-display">0.00</span></div>
            </div>

            <button type="submit" class="w-full bg-gray-900 text-white px-4 py-2 rounded-md text-sm" @disabled(!$branch)>
                Complete Sale
            </button>
        </div>
    </form>

    <script>
        function recalc() {
            let subtotal = 0;
            document.querySelectorAll('.qty-input').forEach(function (input) {
                const row = input.closest('tr');
                const price = parseFloat(row.dataset.price || 0);
                const qty = parseInt(input.value || 0, 10);
                subtotal += price * qty;
            });
            const discount = parseFloat(document.getElementById('discount-input')?.value || 0);
            const tax = parseFloat(document.getElementById('tax-input')?.value || 0);
            document.getElementById('subtotal-display').textContent = subtotal.toFixed(2);
            document.getElementById('total-display').textContent = (subtotal - discount + tax).toFixed(2);
        }
        document.querySelectorAll('.qty-input, #discount-input, #tax-input').forEach(function (el) {
            el.addEventListener('input', recalc);
        });
        recalc();

        const customerSelect = document.getElementById('customer-select');
        const walkinFields = document.getElementById('walkin-fields');
        function toggleWalkin() {
            walkinFields.style.display = customerSelect.value ? 'none' : '';
        }
        customerSelect?.addEventListener('change', toggleWalkin);
        toggleWalkin();
    </script>
</div>
@endsection
