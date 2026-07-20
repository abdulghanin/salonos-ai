<?php $__env->startSection('header', 'Sales'); ?>
<?php $__env->startSection('content'); ?>
    <div class="flex justify-end mb-4">
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('pos.access')): ?>
            <a href="<?php echo e(route('pos.create')); ?>" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Sale</a>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Reference</th>
                    <th class="px-4 py-3">Branch</th>
                    <th class="px-4 py-3">Cashier</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__currentLoopData = $sales; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sale): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="px-4 py-3 font-medium"><?php echo e($sale->reference); ?></td>
                        <td class="px-4 py-3"><?php echo e($sale->branch->name); ?></td>
                        <td class="px-4 py-3"><?php echo e($sale->cashier?->name ?? '—'); ?></td>
                        <td class="px-4 py-3"><?php echo e(number_format($sale->total_amount, 2)); ?></td>
                        <td class="px-4 py-3">
                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'px-2 py-1 rounded-full text-xs',
                                'bg-green-100 text-green-700' => $sale->status === 'paid',
                                'bg-yellow-100 text-yellow-700' => $sale->status === 'refunded',
                                'bg-gray-100 text-gray-700' => $sale->status === 'void',
                            ]); ?>"><?php echo e(ucfirst($sale->status)); ?></span>
                        </td>
                        <td class="px-4 py-3"><?php echo e($sale->sold_at->format('Y-m-d H:i')); ?></td>
                        <td class="px-4 py-3 text-right">
                            <a href="<?php echo e(route('sales.show', $sale)); ?>" class="text-blue-600">View</a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4"><?php echo e($sales->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/sales/index.blade.php ENDPATH**/ ?>