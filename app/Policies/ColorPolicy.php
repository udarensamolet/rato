<?php

namespace App\Policies;

use App\Models\Color;
use App\Models\User;

/**
 * Guards the colours resource.
 *
 * Every ability is defined deliberately: once a policy class exists, Laravel's
 * Gate DENIES any ability whose method is missing, so a partial policy would
 * lock the owner out of the whole resource rather than just restricting deletes.
 */
class ColorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    public function view(User $user, Color $color): bool
    {
        return $user->is_admin;
    }

    public function create(User $user): bool
    {
        return $user->is_admin;
    }

    public function update(User $user, Color $color): bool
    {
        return $user->is_admin;
    }

    /**
     * Imported shades are owned by the importer and are never deleted — use
     * the active toggle (or `colors:import-vitex --prune`) to hide them.
     *
     * A colour referenced by an order is also protected: orders.color_id is
     * nullOnDelete, so deleting would silently blank historical orders.
     */
    public function delete(User $user, Color $color): bool
    {
        if (! $user->is_admin) {
            return false;
        }

        if ($color->isImported()) {
            return false;
        }

        // Prefers the count already loaded by the table query; only falls back
        // to a query outside that context.
        $orderCount = $color->orders_count ?? $color->orders()->count();

        return $orderCount === 0;
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_admin;
    }

    public function restore(User $user, Color $color): bool
    {
        return $user->is_admin;
    }

    public function forceDelete(User $user, Color $color): bool
    {
        return false;
    }
}
