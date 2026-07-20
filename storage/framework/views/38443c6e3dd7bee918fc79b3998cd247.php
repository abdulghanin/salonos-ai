<div>
    <label class="block text-sm font-medium mb-1">Name</label>
    <input type="text" name="name" value="<?php echo e(old('name', $category->name ?? '')); ?>" required class="w-full rounded-md border-gray-300">
</div>
<div>
    <label class="block text-sm font-medium mb-1">Description</label>
    <textarea name="description" rows="3" class="w-full rounded-md border-gray-300"><?php echo e(old('description', $category->description ?? '')); ?></textarea>
</div>
<?php if($category ?? null): ?>
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_active" value="1" <?php echo e(old('is_active', $category->is_active) ? 'checked' : ''); ?>>
    Active
</label>
<?php endif; ?>
<?php /**PATH C:\salonos\resources\views/service_categories/_form.blade.php ENDPATH**/ ?>