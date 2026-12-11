<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\TokenModel;
use app\utils\{Flash, Mail, Validator};

/**
 * Outils communs à AuthController (phase 7) et ProfilController (phase 14) : règles du mot de passe et e-mails.
 * Un trait plutôt qu'un copier-coller : une règle changée ici change partout.
 *
 * Responsable : A — ETU004169. Utilisé dans une classe qui hérite de BaseController ($this->app, $this->config()).
 */
trait OutilsCompte
{
    /** bcrypt ne lit que les 72 premiers octets : au-delà, la fin du mot de passe serait ignorée. */
    protected static int $mdpMinCaracteres = 8;
    protected static int $mdpMaxOctets     = 72;
    /** Validité du lien de vérification d'e-mail, en minutes. */
    protected static int $dureeVerifEmailMin = 24 * 60;

    protected function verifierLongueurOctets(Validator $v, string $mdp, string $champ = 'mot_de_passe'): void
    {
        if (strlen($mdp) > self::$mdpMaxOctets) {
            $v->ajouterErreur($champ, 'Le mot de passe est trop long (72 caractères maximum, moins avec des accents).');
        }
    }

    /**
     * Envoie à $email un lien qui confirme CETTE adresse (l'adresse actuelle, ou la nouvelle adresse demandée).
     * Le lien précédent pour la même adresse est annulé : un seul lien valable à la fois par adresse.
     */
    protected function envoyerLienVerification(int $userId, string $email, string $prenom, bool $nouvelleAdresse = false): void
    {
        $tokens = new TokenModel($this->app);
        $tokens->invaliderVerification($userId, $email);
        $jeton = $tokens->creer($userId, TokenModel::VERIFICATION_EMAIL, self::$dureeVerifEmailMin, $email);
        $lien  = Mail::lienAbsolu('/verifier-email/' . $jeton);
        Mail::envoyer(
            $email,
            'Tsena — confirmez votre adresse e-mail',
            "Bonjour $prenom,\n\n"
            . ($nouvelleAdresse
                ? "Vous avez demandé à utiliser cette adresse pour votre compte Tsena. Elle ne remplacera l'ancienne qu'après confirmation.\n"
                : '')
            . "Confirmez votre adresse e-mail en ouvrant ce lien (valable 24 heures) :\n$lien"
        );
        $this->montrerLienEnDev($lien);
    }

    /** En développement seulement (config 'afficher_liens_mail') : pas de vrai serveur mail. */
    protected function montrerLienEnDev(string $lien): void
    {
        if ($this->config('afficher_liens_mail') === true) {
            Flash::lienDeveloppement($lien);
        }
    }
}
