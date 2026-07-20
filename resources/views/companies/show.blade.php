@extends('layouts.app')
@section('header', $company->name)
@section('content')
    <div class="bg-white rounded-lg shadow p-6">
        <p><strong>Email:</strong> {{ $company->email }}</p>
        <p><strong>Phone:</strong> {{ $company->phone }}</p>
        <p><strong>Branches:</strong> {{ $company->branches->count() }}</p>
        <p><strong>Users:</strong> {{ $company->users->count() }}</p>
    </div>
@endsection
