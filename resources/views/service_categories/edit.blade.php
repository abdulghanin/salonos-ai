@extends('layouts.app')
@section('header', 'Edit Service Category')
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="{{ route('service-categories.update', $category) }}" class="space-y-4">
            @csrf @method('PUT')
            @include('service_categories._form', ['category' => $category])
            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Save Changes</button>
        </form>
    </div>
@endsection
