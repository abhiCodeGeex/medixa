<?php

namespace App\Http\Middleware;

use App\Enums\UserType;
use App\Filament\Portal\Pages\ForcePasswordChange;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Support\LoginEntrance;

class EnsurePortalPasswordChanged
{
    /**
     * @var list<string>
     */
    protected array $except = [
        'filament.portal.auth.login',
        'filament.portal.auth.logout',
        'filament.portal.auth.password-reset.request',
        'filament.portal.auth.password-reset.reset',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Client door only: the flag belongs to the client membership, and a VOCC session signs in
        // with the card's own password, not the client login this would force them to change.
        if (! $user instanceof User || LoginEntrance::current($user) !== LoginEntrance::CLIENT) {
            return $next($request);
        }

        if ($this->shouldBypass($request)) {
            return $next($request);
        }

        $member = $user->clientMemberships()
            ->active()
            ->orderBy('is_sub_user')
            ->orderByDesc('role')
            ->first();

        // Legacy Mavira Health: is_password_change = 0/empty → must change before continuing.
        // After a successful change the flag is set to 1.
        if ($member && ! $member->is_password_change) {
            return redirect()->to(ForcePasswordChange::getUrl());
        }

        return $next($request);
    }

    protected function shouldBypass(Request $request): bool
    {
        $routeName = $request->route()?->getName();

        if ($routeName !== null && in_array($routeName, $this->except, true)) {
            return true;
        }

        $path = trim($request->path(), '/');

        if (str_starts_with($path, 'portal/login')
            || str_starts_with($path, 'portal/logout')
            || str_starts_with($path, 'portal/password-reset')
            || str_starts_with($path, 'portal/force-password-change')) {
            return true;
        }

        return false;
    }
}
