<?php $__env->startSection('header', 'Services'); ?>
<?php $__env->startSection('content'); ?>
    <div class="flex justify-end mb-4">
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('services.create')): ?>
            <a href="<?php echo e(route('services.create')); ?>" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Service</a>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Category</th>
                    <th class="px-4 py-3">Duration</th>
                    <th class="px-4 py-3">Price</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $service): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="px-4 py-3 font-medium"><?php echo e($service->name); ?></td>
                        <td class="px-4 py-3"><?php echo e($service->category?->name ?? '—'); ?></td>
                        <td class="px-4 py-3"><?php echo e($service->duration_minutes); ?> min</td>
                        <td class="px-4 py-3"><?php echo e(number_format($service->price, 2)); ?></td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 rounded-full text-xs <?php echo e($service->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'); ?>">
                                <?php echo e($service->is_active ? 'Active' : 'Inactive'); ?>

                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('services.update')): ?>
                                <a href="<?php echo e(route('services.edit', $service)); ?>" class="text-blue-600">Edit</a>
                            <?php endif; ?>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('services.delete')): ?>
                                <form method="POST" action="<?php echo e(route('services.destroy', $service)); ?>" class="inline" onsubmit="return confirm('Delete this service?')">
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

    <div class="mt-4"><?php echo e($services->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/services/index.blade.php ENDPATH**/ ?>