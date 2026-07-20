<?php $__env->startSection('title', 'Book with ' . $company->name); ?>
<?php $__env->startSection('content'); ?>
    <div class="bg-white rounded-lg shadow p-6">
        <form method="GET" action="<?php echo e(route('public-booking.show', $company)); ?>" class="grid grid-cols-2 gap-4 mb-6 pb-6 border-b">
            <?php if($branchId): ?><input type="hidden" name="branch_id" value="<?php echo e($branchId); ?>"><?php endif; ?>
            <?php if($branches->count() > 1): ?>
                <div>
                    <label class="block text-sm font-medium mb-1">Location</label>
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
                    <p class="text-xs text-gray-400 mt-1">No staff currently offer this service — please check back later.</p>
                <?php endif; ?>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Date</label>
                <input type="date" name="date" value="<?php echo e($date->toDateString()); ?>" onchange="this.form.submit()" min="<?php echo e(now()->toDateString()); ?>" class="w-full rounded-md border-gray-300">
            </div>
        </form>

        <?php if($staff && $service): ?>
            <form method="POST" action="<?php echo e(route('public-booking.store', $company)); ?>" class="space-y-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="branch_id" value="<?php echo e($branchId); ?>">
                <input type="hidden" name="service_id" value="<?php echo e($service->id); ?>">
                <input type="hidden" name="user_id" value="<?php echo e($staff->id); ?>">
                <input type="hidden" name="date" value="<?php echo e($date->toDateString()); ?>">

                <div>
                    <label class="block text-sm font-medium mb-1">Available times on <?php echo e($date->format('l, M j')); ?></label>
                    <?php if(empty($slots)): ?>
                        <p class="text-sm text-gray-400">No open times with <?php echo e($staff->name); ?> on this day — try another date.</p>
                    <?php else: ?>
                        <div class="grid grid-cols-4 gap-2">
                            <?php $__currentLoopData = $slots; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slot): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <label class="text-center">
                                    <input type="radio" name="time" value="<?php echo e($slot); ?>" class="peer sr-only" <?php echo e($loop->first ? 'checked' : ''); ?> required>
                                    <span class="block border rounded-md py-2 text-sm cursor-pointer peer-checked:bg-gray-900 peer-checked:text-white"><?php echo e($slot); ?></span>
                                </label>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium mb-1">Your name</label>
                        <input type="text" name="name" required value="<?php echo e(old('name')); ?>" class="w-full rounded-md border-gray-300">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Phone</label>
                        <input type="text" name="phone" required value="<?php echo e(old('phone')); ?>" class="w-full rounded-md border-gray-300">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Email (optional)</label>
                    <input type="email" name="email" value="<?php echo e(old('email')); ?>" class="w-full rounded-md border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Notes (optional)</label>
                    <textarea name="notes" rows="2" class="w-full rounded-md border-gray-300"><?php echo e(old('notes')); ?></textarea>
                </div>

                <button class="w-full bg-gray-900 text-white px-4 py-2 rounded-md text-sm" <?php if(empty($slots)): echo 'disabled'; endif; ?>>
                    Confirm Booking
                </button>
            </form>
        <?php else: ?>
            <p class="text-sm text-gray-500 text-center py-6">Choose a service, staff member, and date above to see available times.</p>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.public', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/public/booking/show.blade.php ENDPATH**/ ?>