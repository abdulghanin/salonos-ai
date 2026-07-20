@extends('layouts.app')
@section('header', 'Sales')
@section('content')
    <div class="flex justify-end mb-4">
        @can('pos.access')
            <a href="{{ route('pos.create') }}" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Sale</a>
        @endcan
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Reference</th>
                    <th class="px-4 py-3">Branch</th>
                    <th class="px-4 py-3">Cashier</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($sales as $sale)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $sale->reference }}</td>
                        <td class="px-4 py-3">{{ $sale->branch->name }}</td>
                        <td class="px-4 py-3">{{ $sale->cashier?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ number_format($sale->total_amount, 2) }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'px-2 py-1 rounded-full text-xs',
                                'bg-green-100 text-green-700' => $sale->status === 'paid',
                                'bg-yellow-100 text-yellow-700' => $sale->status === 'refunded',
                                'bg-gray-100 text-gray-700' => $sale->status === 'void',
                            ])>{{ ucfirst($sale->status) }}</span>
                        </td>
                        <td class="px-4 py-3">{{ $sale->sold_at->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('sales.show', $sale) }}" class="text-blue-600">View</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $sales->links() }}</div>
@endsection
