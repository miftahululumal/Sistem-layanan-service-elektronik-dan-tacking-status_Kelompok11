<?php

namespace App\Policies;

use App\Models\ServiceImage;
use App\Models\User;

class ServiceImagePolicy
{
    public function view(User $user, ServiceImage $image): bool
    {
        return $image->serviceOrder !== null && $user->can('view', $image->serviceOrder);
    }
}
