<div>
    <label class="block text-sm font-medium mb-1">Name</label>
    <input type="text" name="name" value="{{ old('name', $service->name ?? '') }}" required class="w-full rounded-md border-gray-300">
</div>
<div>
    <label class="block text-sm font-medium mb-1">Category</label>
    <select name="service_category_id" class="w-full rounded-md border-gray-300">
        <option value="">— None —</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" {{ old('service_category_id', $service->service_category_id ?? null) == $category->id ? 'selected' : '' }}>
                {{ $category->name }}
            </option>
        @endforeach
    </select>
</div>
<div>
    <label class="block text-sm font-medium mb-1">Description</label>
    <textarea name="description" rows="3" class="w-full rounded-md border-gray-300">{{ old('description', $service->description ?? '') }}</textarea>
</div>
<div class="grid grid-cols-2 gap-3">
    <div>
        <label class="block text-sm font-medium mb-1">Duration (minutes)</label>
        <input type="number" name="duration_minutes" min="5" max="600" value="{{ old('duration_minutes', $service->duration_minutes ?? 30) }}" required class="w-full rounded-md border-gray-300">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Price</label>
        <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $service->price ?? 0) }}" required class="w-full rounded-md border-gray-300">
    </div>
</div>
<div>
    <label class="block text-sm font-medium mb-2">Available at branches</label>
    <div class="grid grid-cols-2 gap-2">
        @foreach ($branches as $branch)
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="branches[]" value="{{ $branch->id }}"
                       {{ in_array($branch->id, old('branches', $selectedBranches ?? [])) ? 'checked' : '' }}>
                {{ $branch->name }}
            </label>
        @endforeach
    </div>
</div>
@if($service ?? null)
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $service->is_active) ? 'checked' : '' }}>
    Active
</label>
@endif
