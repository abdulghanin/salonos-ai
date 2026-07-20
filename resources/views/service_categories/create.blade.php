@extends('layouts.app')
@section('header', 'New Service Category')
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="{{ route('service-categories.store') }}" class="space-y-4">
            @csrf
            @include('service_categories._form', ['category' => null])
            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Create Category</button>
        </form>
    </div>
@endsection
