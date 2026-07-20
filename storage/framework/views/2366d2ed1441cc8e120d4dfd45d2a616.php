<?php $__env->startSection('header', 'Staff Profile — ' . $staffMember->name); ?>
<?php $__env->startSection('content'); ?>
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="<?php echo e(route('staff.update', $staffMember)); ?>" class="space-y-4">
            <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>

            <div>
                <label class="block text-sm font-medium mb-1">Title / Position</label>
                <input type="text" name="title" value="<?php echo e(old('title', $profile->title ?? '')); ?>" class="w-full rounded-md border-gray-300" placeholder="e.g. Senior Stylist">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Bio</label>
                <textarea name="bio" rows="3" class="w-full rounded-md border-gray-300"><?php echo e(old('bio', $profile->bio ?? '')); ?></textarea>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium mb-1">Calendar color</label>
                    <input type="color" name="color" value="<?php echo e(old('color', $profile->color ?? '#4f46e5')); ?>" class="w-full h-10 rounded-md border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Hire date</label>
                    <input type="date" name="hire_date" value="<?php echo e(old('hire_date', $profile?->hire_date?->format('Y-m-d'))); ?>" class="w-full rounded-md border-gray-300">
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_bookable" value="1" <?php echo e(old('is_bookable', $profile->is_bookable ?? true) ? 'checked' : ''); ?>>
                Bookable (can be assigned to appointments once that module exists)
            </label>

            <div>
                <label class="block text-sm font-medium mb-2">Qualified services</label>
                <div class="grid grid-cols-2 gap-2">
                    <?php $__empty_1 = true; $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $service): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="services[]" value="<?php echo e($service->id); ?>"
                                   <?php echo e(in_array($service->id, old('services', $qualifiedServiceIds)) ? 'checked' : ''); ?>>
                            <?php echo e($service->name); ?>

                        </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p class="text-gray-400 text-sm">No active services yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Save Profile</button>
        </form>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/staff/edit.blade.php ENDPATH**/ ?>