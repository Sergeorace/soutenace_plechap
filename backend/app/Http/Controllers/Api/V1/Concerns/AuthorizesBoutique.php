<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Models\Boutique;
use App\Models\EmployeBoutique;
use Illuminate\Http\Request;

trait AuthorizesBoutique
{
    private function authorizeBoutique(Request $request, string $boutiqueId): Boutique
    {
        $boutique = Boutique::query()->findOrFail($boutiqueId);
        $user = $request->user();

        $isOwner = $boutique->utilisateur_id === $user->id;
        $isEmployee = EmployeBoutique::query()
            ->where('boutique_id', $boutique->id)
            ->where('utilisateur_id', $user->id)
            ->where('actif', true)
            ->exists();
        $isAdmin = $user->hasRole('administrateur') || $user->hasRole('gestionnaire');

        abort_unless($isOwner || $isEmployee || $isAdmin, 403, 'Accès refusé à cette boutique.');

        return $boutique;
    }
}
