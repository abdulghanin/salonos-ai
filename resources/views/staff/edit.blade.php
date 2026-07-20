@extends('layouts.app')
@section('header', 'Staff Profile — ' . $staffMember->name)
@section('content')
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="{{ route('staff.update', $staffMember) }}" class="space-y-4">
            @csrf @method('PUT')

            <div>
                <label class="block text-sm font-medium mb-1">Title / Position</label>
                <input type="text" name="title" value="{{ old('title', $profile->title ?? '') }}" class="w-full rounded-md border-gray-300" placeholder="e.g. Senior Stylist">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Bio</label>
                <textarea name="bio" rows="3" class="w-full rounded-md border-gray-300">{{ old('bio', $profile->bio ?? '') }}</textarea>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium mb-1">Calendar color</label>
                    <input type="color" name="color" value="{{ old('color', $profile->color ?? '#4f46e5') }}" class="w-full h-10 rounded-md border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Hire date</label>
                    <input type="date" name="hire_date" value="{{ old('hire_date', $profile?->hire_date?->format('Y-m-d')) }}" class="w-full rounded-md border-gray-300">
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_bookable" value="1" {{ old('is_bookable', $profile->is_bookable ?? true) ? 'checked' : '' }}>
                Bookable (can be assigned to appointments once that module exists)
            </label>

            <div>
                <label class="block text-sm font-medium mb-2">Qualified services</label>
                <div class="grid grid-cols-2 gap-2">
                    @forelse ($services as $service)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="services[]" value="{{ $service->id }}"
                                   {{ in_array($service->id, old('services', $qualifiedServiceIds)) ? 'checked' : '' }}>
                            {{ $service->name }}
                        </label>
                    @empty
                        <p class="text-gray-400 text-sm">No active services yet.</p>
                    @endforelse
                </div>
            </div>

            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Save Profile</button>
        </form>
    </div>
@endsection
