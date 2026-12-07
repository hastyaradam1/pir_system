<?php

namespace App\Models\Traits;

use App\Models\Scopes\DepartmentScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Trait HasDepartmentFilter
 *
 * Use this trait in models that have a 'department_id' column.
 * It provides a local scope `scopeForDepartment` that filters records
 * based on the department stored in the session.
 *
 * Usage in controller:
 *   Model::forDepartment()->get();
 *
 * The session value is set via the /set-department route.
 */
trait HasDepartmentFilter
{
    /**
     * Boot the global scope for the trait.
     */
    protected static function bootHasDepartmentFilter(): void
    {
        static::addGlobalScope(new DepartmentScope());
    }
    /**
     * Scope a query to only include records for the selected department.
     * If no department is selected in session, all records are returned.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeForDepartment(Builder $query): Builder
    {
        // The global DepartmentScope now handles this automatically.
        // We keep this method to ensure backward compatibility with controllers
        // that still explicitly call ->forDepartment().
        return $query;
    }

    /**
     * Get the selected department ID from session (for use in non-scope contexts).
     */
    public static function getSelectedDepartmentId(): ?int
    {
        $departmentId = Session::get('selected_department_id');
        return $departmentId ? (int) $departmentId : null;
    }
}
