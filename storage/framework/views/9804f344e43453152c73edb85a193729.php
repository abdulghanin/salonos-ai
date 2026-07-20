<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $__env->yieldContent('title', 'Book an appointment'); ?></title>
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-900 antialiased min-h-screen">
    <div class="max-w-2xl mx-auto px-4 py-10">
        <header class="mb-8 text-center">
            <h1 class="text-2xl font-bold"><?php echo e($company->name ?? config('app.name')); ?></h1>
            <p class="text-gray-500 text-sm">Book an appointment online</p>
        </header>

        <?php if(session('status')): ?>
            <div class="mb-4 rounded-md bg-green-50 border border-green-200 text-green-800 px-4 py-3 text-sm">
                <?php echo e(session('status')); ?>

            </div>
        <?php endif; ?>

        <?php if($errors->any()): ?>
            <div class="mb-4 rounded-md bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm">
                <ul class="list-disc list-inside">
                    <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php echo $__env->yieldContent('content'); ?>

        <footer class="text-center text-xs text-gray-400 mt-10">Powered by SalonOS</footer>
    </div>
</body>
</html>
<?php /**PATH C:\salonos\resources\views/layouts/public.blade.php ENDPATH**/ ?>