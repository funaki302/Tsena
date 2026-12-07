<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\LoginAttemptModel;
use app\models\TokenModel;
use app\models\UserModel;
use app\utils\Auth;
use app\utils\Flash;
use app\utils\Mail;
use app\utils\Validator;
use PDOException;

/**
 * Connexion, inscription, déconnexion, vérification d'e-mail, mot de passe oublié [Besoin 1].
 *
 * Choix (comme dans le projet exemple) :
 * - Erreur dans un formulaire → on RÉ-AFFICHE le formulaire (sans redirection), avec la saisie et les erreurs.
 * - Succès → message flash puis REDIRECTION (PRG : F5 ne renvoie pas le formulaire).
 *
 * Phase 7.3 du TO-DO — responsable : A — ETU004169
 */
class AuthController extends BaseController
{
    /** bcrypt ne lit que les 72 premiers octets : au-delà, la fin du mot de passe serait ignorée. */
    private const MDP_MIN_CARACTERES = 8;
    private const MDP_MAX_OCTETS     = 72;

    /** Durée de validité des liens envoyés par e-mail. */
    private const DUREE_VERIF_EMAIL_MIN = 24 * 60;
    private const DUREE_RESET_MDP_MIN   = 60;

    /**
     * Hash d'un mot de passe aléatoire inconnu de tous. Quand l'e-mail n'existe pas, on vérifie
     * quand même le mot de passe contre ce hash : la réponse prend le même temps qu'avec un vrai compte,
     * on ne peut donc pas deviner les e-mails inscrits en chronométrant [piège « erreur trop précise »].
     */
    private const HASH_LEURRE = '$2y$10$Pn5i3aDKlVFeCAQNK6PBhuDqYUbuCTs6mSY3diMywir63oLmvAVTS';

    private const LIBELLES = [
        'nom'                       => 'Le nom',
        'prenom'                    => 'Le prénom',
        'telephone'                 => 'Le téléphone',
        'email'                     => "L'adresse e-mail",
        'mot_de_passe'              => 'Le mot de passe',
        'mot_de_passe_confirmation' => 'La confirmation',
    ];

    /* =================================================================== connexion */

    /** GET /connexion */
    public function formConnexion(): void
    {
        if (Auth::estConnecte()) {
            $this->redirigerVersEspace();
            return;
        }
        $this->afficherConnexion();
    }

    /** POST /connexion */
    public function connexion(): void
    {
        $email = trim($this->champ('email'));
        $mdp   = $this->champ('mot_de_passe');
        $ip    = $this->app->request()->ip;

        if ($email === '' || $mdp === '') {
            Flash::ajouter('erreur', 'Saisissez votre adresse e-mail et votre mot de passe.');
            $this->afficherConnexion($email);
            return;
        }

        // 1. Trop d'échecs récents pour cet e-mail → bloqué, même si le mot de passe est bon cette fois.
        $tentatives = new LoginAttemptModel($this->app);
        $fenetre    = (int) $this->config('tentatives_fenetre_min');
        if ($tentatives->nbEchecsRecents($email, $fenetre) >= (int) $this->config('tentatives_max')) {
            Flash::ajouter('erreur', "Trop de tentatives de connexion. Réessayez dans $fenetre minutes.");
            $this->afficherConnexion($email);
            return;
        }

        // 2. Vérification. password_verify() est TOUJOURS appelé (hash leurre si l'e-mail est inconnu).
        $users       = new UserModel($this->app);
        $utilisateur = $users->trouverParEmail($email);
        $mdpOk       = password_verify($mdp, $utilisateur['mot_de_passe'] ?? self::HASH_LEURRE);

        if ($utilisateur === null || !$mdpOk) {
            $tentatives->enregistrer($email, $ip, false);
            // MÊME message pour « e-mail inconnu » et « mauvais mot de passe » [piège besoin 1]
            Flash::ajouter('erreur', 'E-mail ou mot de passe incorrect.');
            $this->afficherConnexion($email);
            return;
        }

        // Le mot de passe est bon : on peut dire que le compte est désactivé sans rien révéler à un inconnu.
        if ((int) $utilisateur['actif'] !== 1) {
            Flash::ajouter('erreur', 'Ce compte a été désactivé. Contactez le magasin pour le réactiver.');
            $this->afficherConnexion($email);
            return;
        }

        $tentatives->enregistrer($email, $ip, true);

        // Si PHP recommande un hachage plus fort qu'à l'inscription, on en profite pour le mettre à jour.
        if (password_needs_rehash($utilisateur['mot_de_passe'], PASSWORD_DEFAULT)) {
            $users->changerMotDePasse((int) $utilisateur['id'], $mdp);
        }

        Auth::connecter($utilisateur);
        Flash::ajouter('succes', 'Bonjour ' . $utilisateur['prenom'] . ', vous êtes connecté(e).');
        if ($utilisateur['email_verifie_at'] === null) {
            Flash::ajouter('alerte', "Votre adresse e-mail n'est pas encore vérifiée : cliquez sur le lien reçu à l'inscription.");
        }
        $this->redirigerVersEspace();
    }

    /* =================================================================== déconnexion */

    /** POST /deconnexion (jamais en GET : une simple image <img src="/deconnexion"> sur un autre site suffirait) */
    public function deconnexion(): void
    {
        Auth::deconnecter();
        // Nouvelle session vide, juste pour le message de confirmation. Le panier est perdu : choix assumé.
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        Flash::ajouter('info', 'Vous êtes déconnecté(e). À bientôt !');
        $this->app->redirect('/connexion');
    }

    /* =================================================================== inscription */

    /** GET /inscription */
    public function formInscription(): void
    {
        if (Auth::estConnecte()) {
            $this->redirigerVersEspace();
            return;
        }
        $this->afficherInscription();
    }

    /** POST /inscription */
    public function inscription(): void
    {
        $donnees = $this->donneesPost();
        $mdp     = $this->champ('mot_de_passe');

        $v = (new Validator($donnees, self::LIBELLES))
            ->requis('nom')->max('nom', 100)
            ->requis('prenom')->max('prenom', 100)
            ->requis('telephone')->telephone('telephone')
            ->requis('email')->email('email')
            ->requis('mot_de_passe')->min('mot_de_passe', self::MDP_MIN_CARACTERES)
            ->identique('mot_de_passe_confirmation', 'mot_de_passe', 'Les deux mots de passe ne correspondent pas.');
        $this->verifierLongueurOctets($v, $mdp);

        $users = new UserModel($this->app);
        if ($v->erreurDe('email') === null && $users->emailExiste($this->champ('email'))) {
            $v->ajouterErreur('email', 'Un compte existe déjà avec cette adresse e-mail. Connectez-vous ou utilisez « Mot de passe oublié ».');
        }

        if (!$v->estValide()) {
            $this->afficherInscription($v->valeurs(), $v->erreurs());
            return;
        }

        $valeurs = $v->valeurs(); // liste blanche : un champ « role » ajouté au formulaire n'y est jamais
        try {
            $id = $users->creerClient([
                'nom'          => $valeurs['nom'],
                'prenom'       => $valeurs['prenom'],
                'telephone'    => $valeurs['telephone'],
                'email'        => $valeurs['email'],
                'mot_de_passe' => $mdp, // tel quel : les espaces d'un mot de passe comptent
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e; // erreur inattendue : gérée par la page 500
            }
            // Deux inscriptions simultanées avec le même e-mail : la contrainte UNIQUE a tranché.
            $v->ajouterErreur('email', 'Un compte existe déjà avec cette adresse e-mail.');
            $this->afficherInscription($valeurs, $v->erreurs());
            return;
        }

        $this->envoyerLienVerification($id, $valeurs['email'], $valeurs['prenom']);

        // Connecté directement : le panier rempli avant l'inscription est conservé.
        Auth::connecter(['id' => $id]);
        Flash::ajouter('succes', 'Bienvenue chez Tsena, ' . $valeurs['prenom'] . ' ! Votre compte est créé.');
        Flash::ajouter('alerte', 'Un lien de vérification a été envoyé à ' . $valeurs['email'] . '.');
        $this->redirigerVersEspace();
    }

    /** GET /verifier-email/@token — modifie une donnée en GET, acceptable car le jeton est à usage unique. */
    public function verifierEmail(string $token): void
    {
        $tokens = new TokenModel($this->app);
        $jeton  = $tokens->valider($token, TokenModel::VERIFICATION_EMAIL);

        if ($jeton === null || !$tokens->marquerUtilise($jeton['id'])) {
            Flash::ajouter('erreur', 'Ce lien de vérification est invalide ou a expiré.');
        } else {
            (new UserModel($this->app))->marquerEmailVerifie($jeton['user_id']);
            Auth::oublierCache();
            Flash::ajouter('succes', 'Merci, votre adresse e-mail est vérifiée.');
        }
        Auth::estConnecte() ? $this->redirigerVersEspace() : $this->app->redirect('/connexion');
    }

    /* =================================================================== mot de passe oublié (niveau 3) */

    /** GET /mot-de-passe-oublie */
    public function formMdpOublie(): void
    {
        $this->afficher('auth/mdp_oublie', ['valeurs' => [], 'erreurs' => []], 'Mot de passe oublié', [
            ['Accueil', '/'], ['Connexion', '/connexion'], ['Mot de passe oublié', null],
        ]);
    }

    /** POST /mot-de-passe-oublie */
    public function mdpOublie(): void
    {
        $v = (new Validator($this->donneesPost(), self::LIBELLES))->requis('email')->email('email');
        if (!$v->estValide()) {
            $this->afficher('auth/mdp_oublie', ['valeurs' => $v->valeurs(), 'erreurs' => $v->erreurs()], 'Mot de passe oublié');
            return;
        }

        $email       = (string) $v->valeurs()['email'];
        $utilisateur = (new UserModel($this->app))->trouverParEmail($email);

        if ($utilisateur !== null && (int) $utilisateur['actif'] === 1) {
            $tokens = new TokenModel($this->app);
            $tokens->invaliderTous((int) $utilisateur['id'], TokenModel::RESET_MDP); // un seul lien valable à la fois
            $jeton = $tokens->creer((int) $utilisateur['id'], TokenModel::RESET_MDP, self::DUREE_RESET_MDP_MIN);
            $lien  = Mail::lienAbsolu('/reinitialiser/' . $jeton);
            Mail::envoyer(
                $email,
                'Tsena — choisir un nouveau mot de passe',
                "Bonjour {$utilisateur['prenom']},\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable 1 heure) :\n$lien\n\n"
                . "Si vous n'avez rien demandé, ignorez ce message : votre mot de passe actuel reste valable."
            );
            $this->montrerLienEnDev($lien);
        }

        // TOUJOURS le même message : on ne révèle pas si un compte existe avec cet e-mail.
        Flash::ajouter('info', 'Si un compte existe avec cette adresse, un lien pour choisir un nouveau mot de passe vient d\'être envoyé.');
        $this->app->redirect('/connexion');
    }

    /** GET /reinitialiser/@token */
    public function formReinitialiser(string $token): void
    {
        if ((new TokenModel($this->app))->valider($token, TokenModel::RESET_MDP) === null) {
            Flash::ajouter('erreur', 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.');
            $this->app->redirect('/mot-de-passe-oublie');
            return;
        }
        $this->afficherReinitialiser($token);
    }

    /** POST /reinitialiser/@token */
    public function reinitialiser(string $token): void
    {
        $tokens = new TokenModel($this->app);
        $jeton  = $tokens->valider($token, TokenModel::RESET_MDP);
        if ($jeton === null) {
            Flash::ajouter('erreur', 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.');
            $this->app->redirect('/mot-de-passe-oublie');
            return;
        }

        $mdp = $this->champ('mot_de_passe');
        $v   = (new Validator($this->donneesPost(), self::LIBELLES))
            ->requis('mot_de_passe')->min('mot_de_passe', self::MDP_MIN_CARACTERES)
            ->identique('mot_de_passe_confirmation', 'mot_de_passe', 'Les deux mots de passe ne correspondent pas.');
        $this->verifierLongueurOctets($v, $mdp);
        if (!$v->estValide()) {
            $this->afficherReinitialiser($token, $v->erreurs());
            return;
        }

        // marquerUtilise() en PREMIER : si le lien est envoyé deux fois en même temps, un seul passe.
        if (!$tokens->marquerUtilise($jeton['id'])) {
            Flash::ajouter('erreur', 'Ce lien a déjà été utilisé.');
            $this->app->redirect('/connexion');
            return;
        }
        (new UserModel($this->app))->changerMotDePasse($jeton['user_id'], $mdp);
        $tokens->invaliderTous($jeton['user_id'], TokenModel::RESET_MDP);

        Flash::ajouter('succes', 'Votre mot de passe a été changé. Vous pouvez vous connecter.');
        $this->app->redirect('/connexion');
    }

    /* =================================================================== outils */

    private function afficherConnexion(string $email = ''): void
    {
        $this->afficher('auth/connexion', ['email' => $email], 'Connexion', [['Accueil', '/'], ['Connexion', null]]);
    }

    /**
     * @param array<string, ?string> $valeurs
     * @param array<string, string>  $erreurs
     */
    private function afficherInscription(array $valeurs = [], array $erreurs = []): void
    {
        unset($valeurs['mot_de_passe'], $valeurs['mot_de_passe_confirmation']); // jamais ré-affichés
        $this->afficher('auth/inscription', ['valeurs' => $valeurs, 'erreurs' => $erreurs], 'Créer un compte', [
            ['Accueil', '/'], ['Créer un compte', null],
        ]);
    }

    /** @param array<string, string> $erreurs */
    private function afficherReinitialiser(string $token, array $erreurs = []): void
    {
        $this->afficher('auth/mdp_reinitialiser', ['token' => $token, 'erreurs' => $erreurs], 'Nouveau mot de passe', [
            ['Accueil', '/'], ['Connexion', '/connexion'], ['Nouveau mot de passe', null],
        ]);
    }

    private function verifierLongueurOctets(Validator $v, string $mdp): void
    {
        if (strlen($mdp) > self::MDP_MAX_OCTETS) {
            $v->ajouterErreur('mot_de_passe', 'Le mot de passe est trop long (72 caractères maximum, moins avec des accents).');
        }
    }

    private function envoyerLienVerification(int $userId, string $email, string $prenom): void
    {
        $jeton = (new TokenModel($this->app))->creer($userId, TokenModel::VERIFICATION_EMAIL, self::DUREE_VERIF_EMAIL_MIN);
        $lien  = Mail::lienAbsolu('/verifier-email/' . $jeton);
        Mail::envoyer(
            $email,
            'Tsena — confirmez votre adresse e-mail',
            "Bonjour $prenom,\n\nBienvenue chez Tsena ! Confirmez votre adresse e-mail en ouvrant ce lien (valable 24 heures) :\n$lien"
        );
        $this->montrerLienEnDev($lien);
    }

    /** En développement seulement (config 'afficher_liens_mail') : pas de vrai serveur mail. */
    private function montrerLienEnDev(string $lien): void
    {
        if ($this->config('afficher_liens_mail') === true) {
            Flash::ajouter('info', '[Développement] Lien envoyé par e-mail (voir aussi app/log/mails.log) : ' . $lien);
        }
    }

    /**
     * Après la connexion : la page demandée avant (si AuthMiddleware l'a retenue, phase 8),
     * sinon l'espace du rôle. Seul un CHEMIN du site est accepté (« /… », pas « //site-pirate.com »).
     */
    private function redirigerVersEspace(): void
    {
        $url = $_SESSION['url_apres_connexion'] ?? null;
        unset($_SESSION['url_apres_connexion']);
        if (is_string($url) && preg_match('#^/(?![/\\\\])#', $url) === 1) {
            $this->app->redirect($url);
            return;
        }
        $this->app->redirect(Auth::estGestionnaire() ? '/gestion' : '/');
    }
}
