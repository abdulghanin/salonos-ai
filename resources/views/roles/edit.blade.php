@extends('layouts.app')
@section('header', 'Edit Role')
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="{{ route('roles.update', $role) }}" class="space-y-4">
            @csrf @method('PUT')
            @include('roles._form', ['role' => $role])
            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Save Changes</button>
        </form>
    </div>
@endsection
