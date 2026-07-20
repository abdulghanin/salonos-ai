@extends('layouts.app')
@section('header', 'New Company')
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="{{ route('companies.store') }}" class="space-y-4">
            @csrf
            @include('companies._form', ['company' => null])
            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Create Company</button>
        </form>
    </div>
@endsection
