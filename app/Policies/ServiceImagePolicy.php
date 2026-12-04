<?php

namespace App\Policies;

use App\Models\ServiceImage;
use App\Models\User;

class ServiceImagePolicy
{
    public function view(User $user, ServiceImage $image): bool
    {
        return $user->can('view', $image->serviceOrder);
    }
}
