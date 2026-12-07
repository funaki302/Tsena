<?php

declare(strict_types=1);

namespace app\middlewares;

use app\utils\{Auth, Flash};

/**
 * Utilisateur connecté obligatoire ; session expirée → déconnexion.
 *
 * Phase 8.1 du TO-DO — responsable : A — ETU004169
 */
class AuthMiddleware extends BaseMiddleware
{
    public function before(array $params): void
    {
        $requete = $this->app->request();

        // Compte désactivé ou supprimé pendant la session : Auth::utilisateur() ne le trouve plus.
        if (Auth::id() !== null && !Auth::estConnecte()) {
            $this->recommencer('info', 'Votre session a pris fin. Reconnectez-vous.');
            return;
        }

        if (!Auth::estConnecte()) {
            // On retient la page demandée (GET seulement : on ne rejoue jamais un POST) pour y revenir après la connexion.
            if ($requete->method === 'GET') {
                $_SESSION['url_apres_connexion'] = $requete->url;
            }
            Flash::ajouter('info', 'Connectez-vous pour accéder à cette page.');
            $this->rediriger('/connexion');
            return;
        }

        $duree = (int) ($this->app->get('config')['app']['session_duree_inactivite'] ?? 1800);
        if (Auth::sessionExpiree($duree)) {
            $this->recommencer('alerte', 'Votre session a expiré après ' . intdiv($duree, 60) . ' minutes sans activité. Reconnectez-vous.');
            return;
        }

        Auth::noterActivite();
    }

    /** Déconnecte, ouvre une nouvelle session (pour le message) et renvoie vers la connexion. */
    private function recommencer(string $type, string $message): void
    {
        $url = $this->app->request()->method === 'GET' ? $this->app->request()->url : null;
        Auth::deconnecter();
        if (PHP_SAPI !== 'cli') {
            session_start();
        }
        if ($url !== null) {
            $_SESSION['url_apres_connexion'] = $url;
        }
        Flash::ajouter($type, $message);
        $this->rediriger('/connexion');
    }
}
