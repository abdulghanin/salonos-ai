<div>
    <label class="block text-sm font-medium mb-1">Name</label>
    <input type="text" name="name" value="{{ old('name', $company->name ?? '') }}" required
           class="w-full rounded-md border-gray-300">
</div>
<div>
    <label class="block text-sm font-medium mb-1">Email</label>
    <input type="email" name="email" value="{{ old('email', $company->email ?? '') }}" required
           class="w-full rounded-md border-gray-300">
</div>
<div>
    <label class="block text-sm font-medium mb-1">Phone</label>
    <input type="text" name="phone" value="{{ old('phone', $company->phone ?? '') }}"
           class="w-full rounded-md border-gray-300">
</div>
<div class="grid grid-cols-3 gap-3">
    <div>
        <label class="block text-sm font-medium mb-1">Currency</label>
        <input type="text" name="currency" value="{{ old('currency', $company->currency ?? 'USD') }}"
               class="w-full rounded-md border-gray-300">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Timezone</label>
        <input type="text" name="timezone" value="{{ old('timezone', $company->timezone ?? 'UTC') }}"
               class="w-full rounded-md border-gray-300">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Language</label>
        <input type="text" name="language" value="{{ old('language', $company->language ?? 'en') }}"
               class="w-full rounded-md border-gray-300">
    </div>
</div>
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $company->is_active ?? true) ? 'checked' : '' }}>
    Active
</label>
