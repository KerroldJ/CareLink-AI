<?php

namespace App\Policies;

use App\Models\ClassSchedule;
use App\Models\User;

class ClassSchedulePolicy
{
    /**
     * Determine whether the actor can view campus class timetables.
     */
    public function viewAny(User $actor): bool
    {
        return $this->canManageCampusSchedules($actor);
    }

    /**
     * Determine whether the actor can create a class timetable block.
     */
    public function create(User $actor): bool
    {
        return $this->canManageCampusSchedules($actor);
    }

    /**
     * Determine whether the actor can update a class timetable block.
     */
    public function update(User $actor, ClassSchedule $classSchedule): bool
    {
        return $this->canManageCampusSchedules($actor)
            && $classSchedule->tenant_id === $actor->tenant_id;
    }

    /**
     * Determine whether the actor can delete a class timetable block.
     */
    public function delete(User $actor, ClassSchedule $classSchedule): bool
    {
        return $this->canManageCampusSchedules($actor)
            && $classSchedule->tenant_id === $actor->tenant_id;
    }

    /**
     * Determine whether the actor is a principal or guidance associate with schedules.manage permission.
     */
    private function canManageCampusSchedules(User $actor): bool
    {
        return ($actor->isPrincipal() || $actor->isCounselor())
            && $actor->tenant_id !== null
            && $actor->can('schedules.manage');
    }
}
