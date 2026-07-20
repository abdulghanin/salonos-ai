<?php $__env->startSection('header', 'Roles'); ?>
<?php $__env->startSection('content'); ?>
    <div class="flex justify-end mb-4">
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('roles.create')): ?>
            <a href="<?php echo e(route('roles.create')); ?>" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Role</a>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Scope</th>
                    <th class="px-4 py-3">Permissions</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="px-4 py-3 font-medium"><?php echo e($role->name); ?></td>
                        <td class="px-4 py-3"><?php echo e($role->company_id ? 'Company' : 'Global'); ?></td>
                        <td class="px-4 py-3"><?php echo e($role->permissions->pluck('name')->implode(', ')); ?></td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('roles.update')): ?>
                                <a href="<?php echo e(route('roles.edit', $role)); ?>" class="text-blue-600">Edit</a>
                            <?php endif; ?>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('roles.delete')): ?>
                                <?php if($role->name !== 'Super Admin'): ?>
                                    <form method="POST" action="<?php echo e(route('roles.destroy', $role)); ?>" class="inline" onsubmit="return confirm('Delete this role?')">
                                        <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                        <button class="text-red-600">Delete</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/roles/index.blade.php ENDPATH**/ ?>