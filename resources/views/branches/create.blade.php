@extends('layouts.app')
@section('header', 'New Branch')
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="{{ route('branches.store') }}" class="space-y-4">
            @csrf
            @include('branches._form', ['branch' => null])
            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Create Branch</button>
        </form>
    </div>
@endsection
