<?php $__env->startSection('header', 'New Customer'); ?>
<?php $__env->startSection('content'); ?>
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="<?php echo e(route('customers.store')); ?>" class="space-y-4">
            <?php echo csrf_field(); ?>
            <?php if(request('return_to')): ?>
                <input type="hidden" name="return_to" value="<?php echo e(request('return_to')); ?>">
            <?php endif; ?>
            <?php echo $__env->make('customers._form', ['customer' => null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Create Customer</button>
        </form>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/customers/create.blade.php ENDPATH**/ ?>