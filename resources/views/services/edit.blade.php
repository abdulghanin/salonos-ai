@extends('layouts.app')
@section('header', 'Edit Service')
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="{{ route('services.update', $service) }}" class="space-y-4">
            @csrf @method('PUT')
            @include('services._form', ['service' => $service])
            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Save Changes</button>
        </form>
    </div>
@endsection
