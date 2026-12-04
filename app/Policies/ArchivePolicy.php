<?php

namespace App\Policies;

use App\Models\Archive;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ArchivePolicy
{
    use HandlesAuthorization;

    public function before(User $user, string $ability): ?bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return null;
    }

    // SÉCURITÉ : isAdmin() est vrai aussi pour les propriétaires de boutique.
    // Le super admin est déjà autorisé par before() ; ici on ne traite que les propriétaires.

    public function viewAny(User $user): bool
    {
        // Super admin voit tout, propriétaires voient leurs archives
        return $user->isOwner();
    }

    public function view(User $user, Archive $archive): bool
    {
        // Propriétaires : uniquement leurs propres archives
        return $user->isOwner() && (int) $archive->user_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        // Super admin et propriétaires de boutique peuvent créer des archives
        return $user->isOwner();
    }

    public function download(User $user, Archive $archive): bool
    {
        // Propriétaires : uniquement leurs propres archives
        return $user->isOwner() && (int) $archive->user_id === (int) $user->id;
    }

    public function delete(User $user, Archive $archive): bool
    {
        // Propriétaires : uniquement leurs propres archives
        return $user->isOwner() && (int) $archive->user_id === (int) $user->id;
    }

    public function import(User $user): bool
    {
        // SÉCURITÉ : l'import restaure la base complète (dump SQL / JSON de toutes les boutiques,
        // utilisateurs et rôles) et des fichiers dans public/ : réservé au super admin (before()).
        return false;
    }
}
