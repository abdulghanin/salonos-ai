@extends('layouts.app')
@section('header', 'Companies')
@section('content')
    <div class="flex justify-end mb-4">
        @can('companies.create')
            <a href="{{ route('companies.create') }}" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Company</a>
        @endcan
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Branches</th>
                    <th class="px-4 py-3">Users</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($companies as $company)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $company->name }}</td>
                        <td class="px-4 py-3">{{ $company->email }}</td>
                        <td class="px-4 py-3">{{ $company->branches_count }}</td>
                        <td class="px-4 py-3">{{ $company->users_count }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 rounded-full text-xs {{ $company->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                {{ $company->is_active ? 'Active' : 'Suspended' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            @can('companies.update')
                                <a href="{{ route('companies.edit', $company) }}" class="text-blue-600">Edit</a>
                            @endcan
                            @can('companies.delete')
                                <form method="POST" action="{{ route('companies.destroy', $company) }}" class="inline" onsubmit="return confirm('Delete this company?')">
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

    <div class="mt-4">{{ $companies->links() }}</div>
@endsection
