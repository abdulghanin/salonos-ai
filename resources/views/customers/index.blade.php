@extends('layouts.app')
@section('header', 'Customers')
@section('content')
    <div class="flex justify-between items-center mb-4">
        <form method="GET" action="{{ route('customers.index') }}">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search name, phone, or email…"
                   class="rounded-md border-gray-300 text-sm w-72">
        </form>
        @can('customers.create')
            <a href="{{ route('customers.create') }}" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Customer</a>
        @endcan
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Phone</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Sales</th>
                    <th class="px-4 py-3">Appointments</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($customers as $customer)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $customer->name }}</td>
                        <td class="px-4 py-3">{{ $customer->phone ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $customer->email ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $customer->sales_count }}</td>
                        <td class="px-4 py-3">{{ $customer->appointments_count }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('customers.show', $customer) }}" class="text-blue-600">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">No customers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $customers->links() }}</div>
@endsection
