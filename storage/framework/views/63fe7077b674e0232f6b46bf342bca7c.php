<?php $__env->startSection('header', 'Companies'); ?>
<?php $__env->startSection('content'); ?>
    <div class="flex justify-end mb-4">
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('companies.create')): ?>
            <a href="<?php echo e(route('companies.create')); ?>" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Company</a>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Branches</th>
                    <th class="px-4 py-3">Users</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__currentLoopData = $companies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $company): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="px-4 py-3 font-medium"><?php echo e($company->name); ?></td>
                        <td class="px-4 py-3"><?php echo e($company->email); ?></td>
                        <td class="px-4 py-3"><?php echo e($company->branches_count); ?></td>
                        <td class="px-4 py-3"><?php echo e($company->users_count); ?></td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 rounded-full text-xs <?php echo e($company->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'); ?>">
                                <?php echo e($company->is_active ? 'Active' : 'Suspended'); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('companies.update')): ?>
                                <a href="<?php echo e(route('companies.edit', $company)); ?>" class="text-blue-600">Edit</a>
                            <?php endif; ?>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('companies.delete')): ?>
                                <form method="POST" action="<?php echo e(route('companies.destroy', $company)); ?>" class="inline" onsubmit="return confirm('Delete this company?')">
                                    <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                    <button class="text-red-600">Delete</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4"><?php echo e($companies->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/companies/index.blade.php ENDPATH**/ ?>