@extends('layouts.app')
@section('header', 'Roles')
@section('content')
    <div class="flex justify-end mb-4">
        @can('roles.create')
            <a href="{{ route('roles.create') }}" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Role</a>
        @endcan
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Scope</th>
                    <th class="px-4 py-3">Permissions</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($roles as $role)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $role->name }}</td>
                        <td class="px-4 py-3">{{ $role->company_id ? 'Company' : 'Global' }}</td>
                        <td class="px-4 py-3">{{ $role->permissions->pluck('name')->implode(', ') }}</td>
                        <td class="px-4 py-3 text-right space-x-2">
                            @can('roles.update')
                                <a href="{{ route('roles.edit', $role) }}" class="text-blue-600">Edit</a>
                            @endcan
                            @can('roles.delete')
                                @if($role->name !== 'Super Admin')
                                    <form method="POST" action="{{ route('roles.destroy', $role) }}" class="inline" onsubmit="return confirm('Delete this role?')">
                                        @csrf @method('DELETE')
                                        <button class="text-red-600">Delete</button>
                                    </form>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
