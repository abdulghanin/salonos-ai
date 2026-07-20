<div>
    <label class="block text-sm font-medium mb-1">Name</label>
    <input type="text" name="name" value="{{ old('name', $customer->name ?? '') }}" required class="w-full rounded-md border-gray-300">
</div>
<div class="grid grid-cols-2 gap-3">
    <div>
        <label class="block text-sm font-medium mb-1">Phone</label>
        <input type="text" name="phone" value="{{ old('phone', $customer->phone ?? '') }}" class="w-full rounded-md border-gray-300">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email', $customer->email ?? '') }}" class="w-full rounded-md border-gray-300">
    </div>
</div>
<div>
    <label class="block text-sm font-medium mb-1">Date of birth</label>
    <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $customer?->date_of_birth?->format('Y-m-d')) }}" class="w-full rounded-md border-gray-300">
</div>
<div>
    <label class="block text-sm font-medium mb-1">Notes</label>
    <textarea name="notes" rows="3" class="w-full rounded-md border-gray-300">{{ old('notes', $customer->notes ?? '') }}</textarea>
</div>
@if($customer ?? null)
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $customer->is_active) ? 'checked' : '' }}>
    Active
</label>
@endif
