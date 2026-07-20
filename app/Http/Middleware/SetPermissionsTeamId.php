<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every request from an authenticated user must run through here before any
 * permission/role check happens. It tells Spatie's Teams feature which
 * "team" (company) the current user's roles live in:
 *
 *   - Super Admin  -> team id = null   (global role, company_id IS NULL)
 *   - Company user -> team id = user's company_id
 *
 * Without this, $user->can(...) / @can / the `permission:` route middleware
 * would not know which company's copy of a role (e.g. "Company Admin") to
 * check against, since role names are only unique per company_id.
 */
class SetPermissionsTeamId
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($user->company_id);
        }

        return $next($request);
    }
}
