@extends('layouts.app')
@section('header', 'Services')
@section('content')
    <div class="flex justify-end mb-4">
        @can('services.create')
            <a href="{{ route('services.create') }}" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Service</a>
        @endcan
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Category</th>
                    <th class="px-4 py-3">Duration</th>
                    <th class="px-4 py-3">Price</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($services as $service)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $service->name }}</td>
                        <td class="px-4 py-3">{{ $service->category?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $service->duration_minutes }} min</td>
                        <td class="px-4 py-3">{{ number_format($service->price, 2) }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 rounded-full text-xs {{ $service->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                {{ $service->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            @can('services.update')
                                <a href="{{ route('services.edit', $service) }}" class="text-blue-600">Edit</a>
                            @endcan
                            @can('services.delete')
                                <form method="POST" action="{{ route('services.destroy', $service) }}" class="inline" onsubmit="return confirm('Delete this service?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600">Delete</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $services->links() }}</div>
@endsection
