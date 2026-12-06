<?php

namespace App\Policies;

use App\Models\User;

/**
 * Admin Desa adalah satu-satunya peran yang boleh mengelola akun. Setiap
 * admin dapat melihat, menambah, mengubah, dan menghapus akun lain, termasuk
 * akun admin lain, tetapi tidak dapat menghapus akun sendiri atau menghabiskan
 * akun admin terakhir.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->adalahAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->adalahAdmin();
    }

    public function create(User $user): bool
    {
        return $user->adalahAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->adalahAdmin();
    }

    public function delete(User $user, User $model): bool
    {
        if (! $user->adalahAdmin() || $user->id === $model->id) {
            return false;
        }

        return ! ($model->adalahAdmin() && User::where('peran', 'ADMIN')->count() <= 1);
    }

    public function deleteAny(User $user): bool
    {
        return $user->adalahAdmin();
    }
}
