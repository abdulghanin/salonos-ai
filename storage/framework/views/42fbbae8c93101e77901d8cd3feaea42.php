<?php $__env->startSection('header', 'Staff'); ?>
<?php $__env->startSection('content'); ?>
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Title</th>
                    <th class="px-4 py-3">Branch</th>
                    <th class="px-4 py-3">Roles</th>
                    <th class="px-4 py-3">Bookable</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__currentLoopData = $staff; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $member): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="px-4 py-3 font-medium"><?php echo e($member->name); ?></td>
                        <td class="px-4 py-3"><?php echo e($member->staffProfile?->title ?? '—'); ?></td>
                        <td class="px-4 py-3"><?php echo e($member->branch?->name ?? '—'); ?></td>
                        <td class="px-4 py-3"><?php echo e($member->getRoleNames()->implode(', ')); ?></td>
                        <td class="px-4 py-3">
                            <?php if($member->staffProfile): ?>
                                <span class="px-2 py-1 rounded-full text-xs <?php echo e($member->staffProfile->is_bookable ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'); ?>">
                                    <?php echo e($member->staffProfile->is_bookable ? 'Yes' : 'No'); ?>

                                </span>
                            <?php else: ?>
                                <span class="text-gray-400 text-xs">No profile yet</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('staff.update')): ?>
                                <a href="<?php echo e(route('staff.edit', $member)); ?>" class="text-blue-600">Profile</a>
                            <?php endif; ?>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('schedules.view')): ?>
                                <a href="<?php echo e(route('schedules.edit', $member)); ?>" class="text-blue-600">Schedule</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4"><?php echo e($staff->links()); ?></div>
    <p class="text-sm text-gray-500 mt-4">To add a new staff member, create a user from the Users screen first, then set up their profile and schedule here.</p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/staff/index.blade.php ENDPATH**/ ?>