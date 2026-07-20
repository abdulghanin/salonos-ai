@extends('layouts.app')
@section('header', 'Branches')
@section('content')
    <div class="flex justify-end mb-4">
        @can('branches.create')
            <a href="{{ route('branches.create') }}" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Branch</a>
        @endcan
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Code</th>
                    <th class="px-4 py-3">City</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($branches as $branch)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $branch->name }}</td>
                        <td class="px-4 py-3">{{ $branch->code }}</td>
                        <td class="px-4 py-3">{{ $branch->city }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 rounded-full text-xs {{ $branch->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                {{ $branch->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            @can('branches.update')
                                <a href="{{ route('branches.edit', $branch) }}" class="text-blue-600">Edit</a>
                            @endcan
                            @can('branches.delete')
                                <form method="POST" action="{{ route('branches.destroy', $branch) }}" class="inline" onsubmit="return confirm('Delete this branch?')">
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

    <div class="mt-4">{{ $branches->links() }}</div>
@endsection
