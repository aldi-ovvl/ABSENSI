<?php

namespace App\Services;

use App\Models\User;

class AuthRedirectService
{
    public function dashboardRouteFor(User $user): string
    {
        return $user->dashboardRoute();
    }

    public function dashboardUrlFor(User $user): string
    {
        return route($this->dashboardRouteFor($user));
    }
}
