<?php $__env->startSection('header', 'Customers'); ?>
<?php $__env->startSection('content'); ?>
    <div class="flex justify-between items-center mb-4">
        <form method="GET" action="<?php echo e(route('customers.index')); ?>">
            <input type="text" name="q" value="<?php echo e($search); ?>" placeholder="Search name, phone, or email…"
                   class="rounded-md border-gray-300 text-sm w-72">
        </form>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('customers.create')): ?>
            <a href="<?php echo e(route('customers.create')); ?>" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Customer</a>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Phone</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Sales</th>
                    <th class="px-4 py-3">Appointments</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__empty_1 = true; $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="px-4 py-3 font-medium"><?php echo e($customer->name); ?></td>
                        <td class="px-4 py-3"><?php echo e($customer->phone ?? '—'); ?></td>
                        <td class="px-4 py-3"><?php echo e($customer->email ?? '—'); ?></td>
                        <td class="px-4 py-3"><?php echo e($customer->sales_count); ?></td>
                        <td class="px-4 py-3"><?php echo e($customer->appointments_count); ?></td>
                        <td class="px-4 py-3 text-right">
                            <a href="<?php echo e(route('customers.show', $customer)); ?>" class="text-blue-600">View</a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">No customers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4"><?php echo e($customers->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/customers/index.blade.php ENDPATH**/ ?>