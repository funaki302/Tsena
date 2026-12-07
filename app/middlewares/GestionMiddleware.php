<?php

declare(strict_types=1);

namespace app\middlewares;

use app\utils\Auth;

/**
 * Rôle gestionnaire ou admin obligatoire, sinon 403 (l'admin peut tout ce que peut le gestionnaire).
 * Toujours placé DANS un groupe protégé par AuthMiddleware (connexion vérifiée avant).
 * Le rôle est relu en base à chaque requête (Auth::utilisateur) : jamais depuis un champ du formulaire.
 *
 * Phase 8.1 du TO-DO — responsable : A — ETU004169
 */
class GestionMiddleware extends BaseMiddleware
{
    public function before(array $params): void
    {
        if (!Auth::estGestionnaire()) {
            $this->interdire("Cet espace est réservé au personnel du magasin.");
        }
    }
}
