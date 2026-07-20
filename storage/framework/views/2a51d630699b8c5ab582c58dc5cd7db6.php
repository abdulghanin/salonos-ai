<?php $__env->startSection('header', 'Dashboard'); ?>

<?php $__env->startSection('content'); ?>
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-semibold mb-2">Welcome, <?php echo e($user->name); ?></h2>

        <?php if($user->isSuperAdmin()): ?>
            <p class="text-gray-600">You are logged in as the global <strong>Super Admin</strong>. You have platform-wide access across every company.</p>
        <?php else: ?>
            <p class="text-gray-600">
                You are logged in under <strong><?php echo e($user->company?->name); ?></strong>
                <?php if($user->branch): ?> (<?php echo e($user->branch->name); ?>) <?php endif; ?>.
            </p>
            <p class="text-gray-600 mt-1">Your roles: <?php echo e($user->getRoleNames()->implode(', ')); ?></p>

            <div class="mt-4 pt-4 border-t">
                <p class="text-sm font-medium text-gray-700">Your public booking page</p>
                <p class="text-xs text-gray-500 mb-1">Share this link so customers can book themselves in — no login required.</p>
                <?php $bookingUrl = route('public-booking.show', $user->company); ?>
                <a href="<?php echo e($bookingUrl); ?>" target="_blank" class="text-sm text-blue-600 break-all"><?php echo e($bookingUrl); ?></a>
            </div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/dashboard.blade.php ENDPATH**/ ?>