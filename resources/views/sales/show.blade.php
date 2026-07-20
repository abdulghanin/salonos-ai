@extends('layouts.app')
@section('header', 'Sale ' . $sale->reference)
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-2xl">
        <div class="flex justify-between items-start mb-4">
            <div>
                <p class="text-sm text-gray-500">Branch</p>
                <p class="font-medium">{{ $sale->branch->name }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Cashier</p>
                <p class="font-medium">{{ $sale->cashier?->name ?? '—' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Status</p>
                <span @class([
                    'px-2 py-1 rounded-full text-xs',
                    'bg-green-100 text-green-700' => $sale->status === 'paid',
                    'bg-yellow-100 text-yellow-700' => $sale->status === 'refunded',
                    'bg-gray-100 text-gray-700' => $sale->status === 'void',
                ])>{{ ucfirst($sale->status) }}</span>
            </div>
        </div>

        @if($sale->customer_name || $sale->customer_phone)
            <p class="text-sm text-gray-600 mb-4">Customer: {{ $sale->customer_name }} {{ $sale->customer_phone }}</p>
        @endif

        <table class="w-full text-sm text-left mb-4">
            <thead class="text-gray-500 uppercase text-xs border-b">
                <tr>
                    <th class="py-2">Service</th>
                    <th class="py-2">Unit Price</th>
                    <th class="py-2">Qty</th>
                    <th class="py-2 text-right">Line Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($sale->items as $item)
                    <tr>
                        <td class="py-2">{{ $item->service_name }}</td>
                        <td class="py-2">{{ number_format($item->unit_price, 2) }}</td>
                        <td class="py-2">{{ $item->quantity }}</td>
                        <td class="py-2 text-right">{{ number_format($item->line_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="text-sm space-y-1 max-w-xs ml-auto">
            <div class="flex justify-between"><span>Subtotal</span><span>{{ number_format($sale->subtotal, 2) }}</span></div>
            <div class="flex justify-between"><span>Discount</span><span>-{{ number_format($sale->discount_amount, 2) }}</span></div>
            <div class="flex justify-between"><span>Tax</span><span>{{ number_format($sale->tax_amount, 2) }}</span></div>
            <div class="flex justify-between font-semibold text-base border-t pt-1"><span>Total</span><span>{{ number_format($sale->total_amount, 2) }}</span></div>
        </div>

        @can('sales.refund')
            @if($sale->status === 'paid')
                <form method="POST" action="{{ route('sales.refund', $sale) }}" class="mt-6" onsubmit="return confirm('Refund this sale?')">
                    @csrf
                    <button class="bg-red-600 text-white px-4 py-2 rounded-md text-sm">Refund Sale</button>
                </form>
            @endif
        @endcan
    </div>
@endsection
