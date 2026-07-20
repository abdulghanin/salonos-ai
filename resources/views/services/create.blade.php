@extends('layouts.app')
@section('header', 'New Service')
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="{{ route('services.store') }}" class="space-y-4">
            @csrf
            @include('services._form', ['service' => null, 'selectedBranches' => []])
            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Create Service</button>
        </form>
    </div>
@endsection
