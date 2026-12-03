<?php

namespace App\Policies;

use App\Models\TaskRun;
use App\Models\User;

class TaskRunPolicy
{
    public function view(User $user, TaskRun $run): bool
    {
        return true;
    }

    public function rerun(User $user, TaskRun $run): bool
    {
        return $user->isAdmin() && $run->status->isFinished();
    }
}
