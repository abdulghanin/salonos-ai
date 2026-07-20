@extends('layouts.app')
@section('header', 'New Customer')
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="{{ route('customers.store') }}" class="space-y-4">
            @csrf
            @if(request('return_to'))
                <input type="hidden" name="return_to" value="{{ request('return_to') }}">
            @endif
            @include('customers._form', ['customer' => null])
            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Create Customer</button>
        </form>
    </div>
@endsection
