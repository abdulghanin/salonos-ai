<?php $__env->startSection('header', 'Recurring Appointments'); ?>
<?php $__env->startSection('content'); ?>
    <div class="flex justify-end mb-4">
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('appointments.create')): ?>
            <a href="<?php echo e(route('appointment-series.create')); ?>" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Recurring Series</a>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Staff</th>
                    <th class="px-4 py-3">Service</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Frequency</th>
                    <th class="px-4 py-3">Time</th>
                    <th class="px-4 py-3">Upcoming</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__empty_1 = true; $__currentLoopData = $series; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="px-4 py-3"><?php echo e($s->staff->name); ?></td>
                        <td class="px-4 py-3"><?php echo e($s->service->name); ?></td>
                        <td class="px-4 py-3"><?php echo e($s->customer_name ?? '—'); ?></td>
                        <td class="px-4 py-3 capitalize"><?php echo e($s->frequency); ?></td>
                        <td class="px-4 py-3"><?php echo e(\Illuminate\Support\Carbon::parse($s->time)->format('H:i')); ?></td>
                        <td class="px-4 py-3"><?php echo e($s->upcoming_count); ?></td>
                        <td class="px-4 py-3">
                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'px-2 py-1 rounded-full text-xs',
                                'bg-green-100 text-green-700' => $s->status === 'active',
                                'bg-yellow-100 text-yellow-700' => $s->status === 'paused',
                                'bg-gray-100 text-gray-700' => $s->status === 'cancelled',
                            ]); ?>"><?php echo e(ucfirst($s->status)); ?></span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="<?php echo e(route('appointment-series.show', $s)); ?>" class="text-blue-600">View</a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="8" class="px-4 py-6 text-center text-gray-400">No recurring series yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4"><?php echo e($series->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/appointment_series/index.blade.php ENDPATH**/ ?>