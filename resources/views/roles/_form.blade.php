<div>
    <label class="block text-sm font-medium mb-1">Role name</label>
    <input type="text" name="name" value="{{ old('name', $role->name ?? '') }}" required class="w-full rounded-md border-gray-300">
</div>
<div>
    <label class="block text-sm font-medium mb-2">Permissions</label>
    <div class="grid grid-cols-2 gap-2">
        @php $current = $role ? $role->permissions->pluck('name')->all() : []; @endphp
        @foreach ($permissions as $permission)
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                       {{ in_array($permission->name, old('permissions', $current)) ? 'checked' : '' }}>
                {{ $permission->name }}
            </label>
        @endforeach
    </div>
</div>
