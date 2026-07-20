<aside class="w-64 bg-gray-900 text-gray-200 flex flex-col">
    <div class="px-6 py-5 text-xl font-bold text-white border-b border-gray-800">
        SalonOS
    </div>

    <nav class="flex-1 px-3 py-4 space-y-1 text-sm">
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('dashboard.view')): ?>
            <a href="<?php echo e(route('dashboard')); ?>"
               class="block px-3 py-2 rounded-md <?php echo e(request()->routeIs('dashboard') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                Dashboard
            </a>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('companies.view')): ?>
            <a href="<?php echo e(route('companies.index')); ?>"
               class="block px-3 py-2 rounded-md <?php echo e(request()->routeIs('companies.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                Companies
            </a>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('branches.view')): ?>
            <a href="<?php echo e(route('branches.index')); ?>"
               class="block px-3 py-2 rounded-md <?php echo e(request()->routeIs('branches.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                Branches
            </a>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('users.view')): ?>
            <a href="<?php echo e(route('users.index')); ?>"
               class="block px-3 py-2 rounded-md <?php echo e(request()->routeIs('users.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                Users
            </a>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('service_categories.view')): ?>
            <a href="<?php echo e(route('service-categories.index')); ?>"
               class="block px-3 py-2 rounded-md <?php echo e(request()->routeIs('service-categories.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                Service Categories
            </a>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('services.view')): ?>
            <a href="<?php echo e(route('services.index')); ?>"
               class="block px-3 py-2 rounded-md <?php echo e(request()->routeIs('services.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                Services
            </a>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('customers.view')): ?>
            <a href="<?php echo e(route('customers.index')); ?>"
               class="block px-3 py-2 rounded-md <?php echo e(request()->routeIs('customers.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                Customers
            </a>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('appointments.view')): ?>
            <a href="<?php echo e(route('appointments.index')); ?>"
               class="block px-3 py-2 rounded-md <?php echo e(request()->routeIs('appointments.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                Appointments
            </a>
            <a href="<?php echo e(route('appointment-series.index')); ?>"
               class="block px-3 py-2 rounded-md text-sm <?php echo e(request()->routeIs('appointment-series.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                Recurring Series
            </a>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('pos.access')): ?>
            <a href="<?php echo e(route('pos.create')); ?>"
               class="block px-3 py-2 rounded-md <?php echo e(request()->routeIs('pos.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                POS
            </a>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('sales.view')): ?>
            <a href="<?php echo e(route('sales.index')); ?>"
               class="block px-3 py-2 rounded-md <?php echo e(request()->routeIs('sales.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                Sales
            </a>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('staff.view')): ?>
            <a href="<?php echo e(route('staff.index')); ?>"
               class="block px-3 py-2 rounded-md <?php echo e(request()->routeIs('staff.index') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                Staff
            </a>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('schedules.view')): ?>
            <?php if (! (auth()->user()->isSuperAdmin())): ?>
                <a href="<?php echo e(route('schedules.edit', auth()->user())); ?>"
                   class="block px-3 py-2 rounded-md <?php echo e(request()->routeIs('schedules.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                    My Schedule
                </a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('roles.view')): ?>
            <a href="<?php echo e(route('roles.index')); ?>"
               class="block px-3 py-2 rounded-md <?php echo e(request()->routeIs('roles.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                Roles
            </a>
        <?php endif; ?>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('permissions.view')): ?>
            <a href="<?php echo e(route('permissions.index')); ?>"
               class="block px-3 py-2 rounded-md <?php echo e(request()->routeIs('permissions.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800'); ?>">
                Permissions
            </a>
        <?php endif; ?>
    </nav>

    <div class="px-6 py-4 border-t border-gray-800 text-xs text-gray-400">
        <?php echo e(auth()->user()->name); ?><br>
        <?php echo e(auth()->user()->isSuperAdmin() ? 'Super Admin (Global)' : auth()->user()->company?->name); ?>

    </div>
</aside>
<?php /**PATH C:\salonos\resources\views/layouts/navigation.blade.php ENDPATH**/ ?>