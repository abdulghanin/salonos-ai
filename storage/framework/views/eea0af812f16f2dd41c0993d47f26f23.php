<div>
    <label class="block text-sm font-medium mb-1">Name</label>
    <input type="text" name="name" value="<?php echo e(old('name', $customer->name ?? '')); ?>" required class="w-full rounded-md border-gray-300">
</div>
<div class="grid grid-cols-2 gap-3">
    <div>
        <label class="block text-sm font-medium mb-1">Phone</label>
        <input type="text" name="phone" value="<?php echo e(old('phone', $customer->phone ?? '')); ?>" class="w-full rounded-md border-gray-300">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Email</label>
        <input type="email" name="email" value="<?php echo e(old('email', $customer->email ?? '')); ?>" class="w-full rounded-md border-gray-300">
    </div>
</div>
<div>
    <label class="block text-sm font-medium mb-1">Date of birth</label>
    <input type="date" name="date_of_birth" value="<?php echo e(old('date_of_birth', $customer?->date_of_birth?->format('Y-m-d'))); ?>" class="w-full rounded-md border-gray-300">
</div>
<div>
    <label class="block text-sm font-medium mb-1">Notes</label>
    <textarea name="notes" rows="3" class="w-full rounded-md border-gray-300"><?php echo e(old('notes', $customer->notes ?? '')); ?></textarea>
</div>
<?php if($customer ?? null): ?>
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_active" value="1" <?php echo e(old('is_active', $customer->is_active) ? 'checked' : ''); ?>>
    Active
</label>
<?php endif; ?>
<?php /**PATH C:\salonos\resources\views/customers/_form.blade.php ENDPATH**/ ?>