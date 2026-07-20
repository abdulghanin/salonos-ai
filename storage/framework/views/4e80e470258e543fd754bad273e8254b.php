<div>
    <label class="block text-sm font-medium mb-1">Name</label>
    <input type="text" name="name" value="<?php echo e(old('name', $branch->name ?? '')); ?>" required class="w-full rounded-md border-gray-300">
</div>
<div>
    <label class="block text-sm font-medium mb-1">Code</label>
    <input type="text" name="code" value="<?php echo e(old('code', $branch->code ?? '')); ?>" class="w-full rounded-md border-gray-300">
</div>
<div>
    <label class="block text-sm font-medium mb-1">Phone</label>
    <input type="text" name="phone" value="<?php echo e(old('phone', $branch->phone ?? '')); ?>" class="w-full rounded-md border-gray-300">
</div>
<div>
    <label class="block text-sm font-medium mb-1">Email</label>
    <input type="email" name="email" value="<?php echo e(old('email', $branch->email ?? '')); ?>" class="w-full rounded-md border-gray-300">
</div>
<div>
    <label class="block text-sm font-medium mb-1">Address</label>
    <input type="text" name="address" value="<?php echo e(old('address', $branch->address ?? '')); ?>" class="w-full rounded-md border-gray-300">
</div>
<div class="grid grid-cols-2 gap-3">
    <div>
        <label class="block text-sm font-medium mb-1">City</label>
        <input type="text" name="city" value="<?php echo e(old('city', $branch->city ?? '')); ?>" class="w-full rounded-md border-gray-300">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Country</label>
        <input type="text" name="country" value="<?php echo e(old('country', $branch->country ?? '')); ?>" class="w-full rounded-md border-gray-300">
    </div>
</div>
<?php if($branch ?? null): ?>
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_active" value="1" <?php echo e(old('is_active', $branch->is_active) ? 'checked' : ''); ?>>
    Active
</label>
<?php endif; ?>
<?php /**PATH C:\salonos\resources\views/branches/_form.blade.php ENDPATH**/ ?>