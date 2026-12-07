<?php

declare(strict_types=1);

namespace app\middlewares;

use app\utils\Auth;

/**
 * Rôle admin obligatoire, sinon 403.
 * Toujours placé DANS un groupe protégé par AuthMiddleware (connexion vérifiée avant).
 * Le rôle est relu en base à chaque requête (Auth::utilisateur) : jamais depuis un champ du formulaire.
 *
 * Phase 8.1 du TO-DO — responsable : A — ETU004169
 */
class AdminMiddleware extends BaseMiddleware
{
    public function before(array $params): void
    {
        if (!Auth::estAdmin()) {
            $this->interdire("Cet espace est réservé à l'administrateur.");
        }
    }
}
