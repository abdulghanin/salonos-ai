<?php $__env->startSection('header', 'New Appointment'); ?>
<?php $__env->startSection('content'); ?>
    <div class="bg-white rounded-lg shadow p-6 max-w-2xl">
        <form method="GET" action="<?php echo e(route('appointments.create')); ?>" class="grid grid-cols-2 gap-4 mb-6 pb-6 border-b">
            <?php if($branches->isNotEmpty()): ?>
                <div>
                    <label class="block text-sm font-medium mb-1">Branch</label>
                    <select name="branch_id" onchange="this.form.submit()" class="w-full rounded-md border-gray-300">
                        <option value="">— Choose —</option>
                        <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($b->id); ?>" <?php echo e($branchId == $b->id ? 'selected' : ''); ?>><?php echo e($b->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
            <?php endif; ?>
            <div>
                <label class="block text-sm font-medium mb-1">Service</label>
                <select name="service_id" onchange="this.form.submit()" class="w-full rounded-md border-gray-300">
                    <option value="">— Choose —</option>
                    <?php $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($s->id); ?>" <?php echo e($service && $service->id === $s->id ? 'selected' : ''); ?>>
                            <?php echo e($s->name); ?> (<?php echo e($s->duration_minutes); ?> min, <?php echo e(number_format($s->price, 2)); ?>)
                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Staff member</label>
                <select name="user_id" onchange="this.form.submit()" class="w-full rounded-md border-gray-300" <?php if(!$service): echo 'disabled'; endif; ?>>
                    <option value="">— Choose —</option>
                    <?php $__currentLoopData = $staffOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $member): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($member->id); ?>" <?php echo e($staff && $staff->id === $member->id ? 'selected' : ''); ?>><?php echo e($member->name); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <?php if($service && $staffOptions->isEmpty()): ?>
                    <p class="text-xs text-gray-400 mt-1">No bookable staff are qualified for this service yet — add them from the Staff screen.</p>
                <?php endif; ?>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Date</label>
                <input type="date" name="date" value="<?php echo e($date->toDateString()); ?>" onchange="this.form.submit()" min="<?php echo e(now()->toDateString()); ?>" class="w-full rounded-md border-gray-300">
            </div>
        </form>

        <?php if($staff && $service): ?>
            <form method="POST" action="<?php echo e(route('appointments.store')); ?>" class="space-y-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="branch_id" value="<?php echo e($branchId); ?>">
                <input type="hidden" name="service_id" value="<?php echo e($service->id); ?>">
                <input type="hidden" name="user_id" value="<?php echo e($staff->id); ?>">
                <input type="hidden" name="date" value="<?php echo e($date->toDateString()); ?>">

                <div>
                    <label class="block text-sm font-medium mb-1">Available times</label>
                    <?php if(empty($slots)): ?>
                        <p class="text-sm text-gray-400">No open slots for <?php echo e($staff->name); ?> on <?php echo e($date->format('M j, Y')); ?>.</p>
                    <?php else: ?>
                        <select name="time" required class="w-full rounded-md border-gray-300">
                            <?php $__currentLoopData = $slots; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slot): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($slot); ?>"><?php echo e($slot); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Customer</label>
                    <select name="customer_id" id="customer-select" class="w-full rounded-md border-gray-300">
                        <option value="">Walk-in (type name/phone below)</option>
                        <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($c->id); ?>" <?php echo e($selectedCustomerId == $c->id ? 'selected' : ''); ?>>
                                <?php echo e($c->name); ?> <?php if($c->phone): ?> (<?php echo e($c->phone); ?>) <?php endif; ?>
                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('customers.create')): ?>
                        <a href="<?php echo e(route('customers.create')); ?>?return_to=<?php echo e(urlencode(route('appointments.create'))); ?>" class="text-xs text-blue-600">+ New customer</a>
                    <?php endif; ?>
                </div>
                <div class="grid grid-cols-2 gap-3" id="walkin-fields">
                    <div>
                        <label class="block text-sm font-medium mb-1">Customer name</label>
                        <input type="text" name="customer_name" class="w-full rounded-md border-gray-300">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Customer phone</label>
                        <input type="text" name="customer_phone" class="w-full rounded-md border-gray-300">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Notes</label>
                    <textarea name="notes" rows="2" class="w-full rounded-md border-gray-300"></textarea>
                </div>

                <script>
                    (function () {
                        const select = document.getElementById('customer-select');
                        const fields = document.getElementById('walkin-fields');
                        function toggle() { fields.style.display = select.value ? 'none' : ''; }
                        select?.addEventListener('change', toggle);
                        toggle();
                    })();
                </script>

                <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm" <?php if(empty($slots)): echo 'disabled'; endif; ?>>
                    Book Appointment
                </button>
            </form>
        <?php else: ?>
            <p class="text-sm text-gray-500">Choose a service, staff member, and date above to see available times.</p>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/appointments/create.blade.php ENDPATH**/ ?>