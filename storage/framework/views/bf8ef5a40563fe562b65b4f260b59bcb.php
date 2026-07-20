<?php $__env->startSection('header', 'Schedule — ' . $staffMember->name); ?>
<?php $__env->startSection('content'); ?>
    <div class="grid grid-cols-3 gap-6">
        <div class="col-span-2 bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold mb-4">Weekly working hours</h3>
            <form method="POST" action="<?php echo e(route('schedules.update-hours', $staffMember)); ?>" class="space-y-3">
                <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>

                <?php $__currentLoopData = $days; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dayNumber => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="flex items-center gap-3">
                        <span class="w-24 text-sm font-medium"><?php echo e(\App\Models\StaffWorkingHour::DAYS[$dayNumber]); ?></span>
                        <label class="flex items-center gap-1 text-xs text-gray-500">
                            <input type="checkbox" name="days[<?php echo e($dayNumber); ?>][is_off]" value="1"
                                   class="day-off-toggle" data-day="<?php echo e($dayNumber); ?>"
                                   <?php echo e($row->is_off ? 'checked' : ''); ?>>
                            Day off
                        </label>
                        <input type="time" name="days[<?php echo e($dayNumber); ?>][start_time]"
                               value="<?php echo e($row->start_time ? \Illuminate\Support\Carbon::parse($row->start_time)->format('H:i') : ''); ?>"
                               class="time-input rounded-md border-gray-300 text-sm" data-day="<?php echo e($dayNumber); ?>"
                               <?php echo e($row->is_off ? 'disabled' : ''); ?>>
                        <span class="text-gray-400">to</span>
                        <input type="time" name="days[<?php echo e($dayNumber); ?>][end_time]"
                               value="<?php echo e($row->end_time ? \Illuminate\Support\Carbon::parse($row->end_time)->format('H:i') : ''); ?>"
                               class="time-input rounded-md border-gray-300 text-sm" data-day="<?php echo e($dayNumber); ?>"
                               <?php echo e($row->is_off ? 'disabled' : ''); ?>>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm mt-2">Save Working Hours</button>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold mb-4">Time off</h3>

            <form method="POST" action="<?php echo e(route('schedules.time-off.store', $staffMember)); ?>" class="space-y-2 mb-4">
                <?php echo csrf_field(); ?>
                <label class="block text-xs font-medium">Starts</label>
                <input type="datetime-local" name="starts_at" required class="w-full rounded-md border-gray-300 text-sm">
                <label class="block text-xs font-medium">Ends</label>
                <input type="datetime-local" name="ends_at" required class="w-full rounded-md border-gray-300 text-sm">
                <label class="block text-xs font-medium">Reason</label>
                <input type="text" name="reason" class="w-full rounded-md border-gray-300 text-sm">
                <button class="w-full bg-gray-900 text-white px-3 py-2 rounded-md text-xs">+ Add Time Off</button>
            </form>

            <ul class="space-y-2 text-sm">
                <?php $__empty_1 = true; $__currentLoopData = $timeOff; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $entry): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <li class="flex justify-between items-start border-t pt-2">
                        <div>
                            <p><?php echo e($entry->starts_at->format('M j, Y H:i')); ?> — <?php echo e($entry->ends_at->format('M j, Y H:i')); ?></p>
                            <?php if($entry->reason): ?>
                                <p class="text-gray-500 text-xs"><?php echo e($entry->reason); ?></p>
                            <?php endif; ?>
                        </div>
                        <form method="POST" action="<?php echo e(route('schedules.time-off.destroy', [$staffMember, $entry])); ?>" onsubmit="return confirm('Remove this time off?')">
                            <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                            <button class="text-red-600 text-xs">Remove</button>
                        </form>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <li class="text-gray-400">No time off scheduled.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <script>
        document.querySelectorAll('.day-off-toggle').forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                document.querySelectorAll('.time-input[data-day="' + this.dataset.day + '"]').forEach(function (input) {
                    input.disabled = checkbox.checked;
                });
            });
        });
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/schedules/edit.blade.php ENDPATH**/ ?>