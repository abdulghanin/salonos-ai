@extends('layouts.app')
@section('header', 'Staff')
@section('content')
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Title</th>
                    <th class="px-4 py-3">Branch</th>
                    <th class="px-4 py-3">Roles</th>
                    <th class="px-4 py-3">Bookable</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($staff as $member)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $member->name }}</td>
                        <td class="px-4 py-3">{{ $member->staffProfile?->title ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $member->branch?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $member->getRoleNames()->implode(', ') }}</td>
                        <td class="px-4 py-3">
                            @if($member->staffProfile)
                                <span class="px-2 py-1 rounded-full text-xs {{ $member->staffProfile->is_bookable ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' }}">
                                    {{ $member->staffProfile->is_bookable ? 'Yes' : 'No' }}
                                </span>
                            @else
                                <span class="text-gray-400 text-xs">No profile yet</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            @can('staff.update')
                                <a href="{{ route('staff.edit', $member) }}" class="text-blue-600">Profile</a>
                            @endcan
                            @can('schedules.view')
                                <a href="{{ route('schedules.edit', $member) }}" class="text-blue-600">Schedule</a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $staff->links() }}</div>
    <p class="text-sm text-gray-500 mt-4">To add a new staff member, create a user from the Users screen first, then set up their profile and schedule here.</p>
@endsection
