<?php

namespace App\Policies;

use App\Models\TaskState;
use App\Models\User;

class TaskStatePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, TaskState $task): bool
    {
        return true;
    }

    public function run(User $user, TaskState $task): bool
    {
        return $user->isAdmin();
    }
}
