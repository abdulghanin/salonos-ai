<?php $__env->startSection('header', 'New Company'); ?>
<?php $__env->startSection('content'); ?>
    <div class="bg-white rounded-lg shadow p-6 max-w-xl">
        <form method="POST" action="<?php echo e(route('companies.store')); ?>" class="space-y-4">
            <?php echo csrf_field(); ?>
            <?php echo $__env->make('companies._form', ['company' => null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <button class="bg-gray-900 text-white px-4 py-2 rounded-md text-sm">Create Company</button>
        </form>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/companies/create.blade.php ENDPATH**/ ?>