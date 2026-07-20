<aside class="w-64 bg-gray-900 text-gray-200 flex flex-col">
    <div class="px-6 py-5 text-xl font-bold text-white border-b border-gray-800">
        SalonOS
    </div>

    <nav class="flex-1 px-3 py-4 space-y-1 text-sm">
        @can('dashboard.view')
            <a href="{{ route('dashboard') }}"
               class="block px-3 py-2 rounded-md {{ request()->routeIs('dashboard') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                Dashboard
            </a>
        @endcan

        @can('companies.view')
            <a href="{{ route('companies.index') }}"
               class="block px-3 py-2 rounded-md {{ request()->routeIs('companies.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                Companies
            </a>
        @endcan

        @can('branches.view')
            <a href="{{ route('branches.index') }}"
               class="block px-3 py-2 rounded-md {{ request()->routeIs('branches.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                Branches
            </a>
        @endcan

        @can('users.view')
            <a href="{{ route('users.index') }}"
               class="block px-3 py-2 rounded-md {{ request()->routeIs('users.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                Users
            </a>
        @endcan

        @can('service_categories.view')
            <a href="{{ route('service-categories.index') }}"
               class="block px-3 py-2 rounded-md {{ request()->routeIs('service-categories.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                Service Categories
            </a>
        @endcan

        @can('services.view')
            <a href="{{ route('services.index') }}"
               class="block px-3 py-2 rounded-md {{ request()->routeIs('services.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                Services
            </a>
        @endcan

        @can('customers.view')
            <a href="{{ route('customers.index') }}"
               class="block px-3 py-2 rounded-md {{ request()->routeIs('customers.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                Customers
            </a>
        @endcan

        @can('appointments.view')
            <a href="{{ route('appointments.index') }}"
               class="block px-3 py-2 rounded-md {{ request()->routeIs('appointments.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                Appointments
            </a>
            <a href="{{ route('appointment-series.index') }}"
               class="block px-3 py-2 rounded-md text-sm {{ request()->routeIs('appointment-series.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                Recurring Series
            </a>
        @endcan

        @can('pos.access')
            <a href="{{ route('pos.create') }}"
               class="block px-3 py-2 rounded-md {{ request()->routeIs('pos.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                POS
            </a>
        @endcan

        @can('sales.view')
            <a href="{{ route('sales.index') }}"
               class="block px-3 py-2 rounded-md {{ request()->routeIs('sales.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                Sales
            </a>
        @endcan

        @can('staff.view')
            <a href="{{ route('staff.index') }}"
               class="block px-3 py-2 rounded-md {{ request()->routeIs('staff.index') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                Staff
            </a>
        @endcan

        @can('schedules.view')
            @unless(auth()->user()->isSuperAdmin())
                <a href="{{ route('schedules.edit', auth()->user()) }}"
                   class="block px-3 py-2 rounded-md {{ request()->routeIs('schedules.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                    My Schedule
                </a>
            @endunless
        @endcan

        @can('roles.view')
            <a href="{{ route('roles.index') }}"
               class="block px-3 py-2 rounded-md {{ request()->routeIs('roles.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                Roles
            </a>
        @endcan

        @can('permissions.view')
            <a href="{{ route('permissions.index') }}"
               class="block px-3 py-2 rounded-md {{ request()->routeIs('permissions.*') ? 'bg-gray-800 text-white' : 'hover:bg-gray-800' }}">
                Permissions
            </a>
        @endcan
    </nav>

    <div class="px-6 py-4 border-t border-gray-800 text-xs text-gray-400">
        {{ auth()->user()->name }}<br>
        {{ auth()->user()->isSuperAdmin() ? 'Super Admin (Global)' : auth()->user()->company?->name }}
    </div>
</aside>
