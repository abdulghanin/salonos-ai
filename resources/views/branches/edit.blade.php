@extends('layouts.app')
@section('header', 'Edit Branch')
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="{{ route('branches.update', $branch) }}" class="space-y-4">
            @csrf @method('PUT')
            @include('branches._form', ['branch' => $branch])
            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Save Changes</button>
        </form>
    </div>
@endsection
