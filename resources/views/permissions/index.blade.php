@extends('layouts.app')
@section('header', 'Permissions')
@section('content')
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Permission</th>
                    <th class="px-4 py-3">Guard</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($permissions as $permission)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $permission->name }}</td>
                        <td class="px-4 py-3">{{ $permission->guard_name }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="text-sm text-gray-500 mt-4">To assign permissions to a role, edit the role directly from the Roles screen.</p>
@endsection
