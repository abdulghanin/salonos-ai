@extends('layouts.app')
@section('header', 'New Role')
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="{{ route('roles.store') }}" class="space-y-4">
            @csrf
            @include('roles._form', ['role' => null])
            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Create Role</button>
        </form>
    </div>
@endsection
