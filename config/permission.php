<?php

return [

    'models' => [
        'permission' => Spatie\Permission\Models\Permission::class,
        'role' => Spatie\Permission\Models\Role::class,
    ],

    'table_names' => [
        'roles' => 'roles',
        'permissions' => 'permissions',
        'model_has_permissions' => 'model_has_permissions',
        'model_has_roles' => 'model_has_roles',
        'role_has_permissions' => 'role_has_permissions',
    ],

    'column_names' => [
        // Required by Spatie when teams are enabled. This is the FK on the
        // pivot tables that scopes a role/permission assignment to a company.
        'team_foreign_key' => 'company_id',
        'model_morph_key' => 'model_id',
        'team_foreign_key_alt' => null,
    ],

    // TEAMS MODE — this is what allows one Role named "Company Admin" to
    // exist independently, once per company, scoped by company_id. Without
    // this, role names would have to be globally unique across all tenants.
    'teams' => true,

    'display_permission_in_exception' => false,
    'display_role_in_exception' => false,
    'enable_wildcard_permission' => false,

    'cache' => [
        'expiration_time' => \DateInterval::createFromDateString('24 hours'),
        'key' => 'spatie.permission.cache',
        'store' => 'default',
    ],
];
