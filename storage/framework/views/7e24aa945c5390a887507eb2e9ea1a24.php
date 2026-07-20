<?php $__env->startSection('header', 'Appointments — ' . $date->format('l, M j, Y')); ?>
<?php $__env->startSection('content'); ?>
    <div class="flex justify-between items-center mb-4">
        <form method="GET" action="<?php echo e(route('appointments.index')); ?>" class="flex items-center gap-2">
            <a href="<?php echo e(route('appointments.index', ['date' => $date->copy()->subDay()->toDateString()])); ?>" class="px-2 py-1 text-sm border rounded-md">&larr;</a>
            <input type="date" name="date" value="<?php echo e($date->toDateString()); ?>" onchange="this.form.submit()" class="rounded-md border-gray-300 text-sm">
            <a href="<?php echo e(route('appointments.index', ['date' => $date->copy()->addDay()->toDateString()])); ?>" class="px-2 py-1 text-sm border rounded-md">&rarr;</a>
        </form>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('appointments.create')): ?>
            <a href="<?php echo e(route('appointments.create')); ?>" class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">+ New Appointment</a>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Time</th>
                    <th class="px-4 py-3">Staff</th>
                    <th class="px-4 py-3">Service</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Branch</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__empty_1 = true; $__currentLoopData = $appointments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $appointment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="px-4 py-3"><?php echo e($appointment->starts_at->format('H:i')); ?>–<?php echo e($appointment->ends_at->format('H:i')); ?></td>
                        <td class="px-4 py-3"><?php echo e($appointment->staff->name); ?></td>
                        <td class="px-4 py-3"><?php echo e($appointment->service->name); ?></td>
                        <td class="px-4 py-3"><?php echo e($appointment->customer_name ?? '—'); ?></td>
                        <td class="px-4 py-3"><?php echo e($appointment->branch->name); ?></td>
                        <td class="px-4 py-3">
                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'px-2 py-1 rounded-full text-xs',
                                'bg-blue-100 text-blue-700' => in_array($appointment->status, ['booked', 'confirmed']),
                                'bg-green-100 text-green-700' => $appointment->status === 'completed',
                                'bg-gray-100 text-gray-700' => in_array($appointment->status, ['cancelled', 'no_show']),
                            ]); ?>"><?php echo e(ucfirst(str_replace('_', ' ', $appointment->status))); ?></span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="<?php echo e(route('appointments.show', $appointment)); ?>" class="text-blue-600">View</a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="7" class="px-4 py-6 text-center text-gray-400">No appointments for this day.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/appointments/index.blade.php ENDPATH**/ ?>