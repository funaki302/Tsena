<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\{AuditLogModel, LoginAttemptModel, TokenModel, UserModel};
use app\utils\{Auth, Flash, Mail, Validator};

/**
 * Page /profil : UNE seule page, 4 sections (infos, e-mail, mot de passe, préférences) [Besoin 9].
 *
 * Phase 14.1 du TO-DO — responsable : A — ETU004169
 *
 * Sécurité :
 * - l'utilisateur modifié est TOUJOURS Auth::id() : aucun id ne vient du formulaire ;
 * - chaque section ne lit que SES champs (Validator::valeurs() = liste blanche) : un « role=admin » ajouté est ignoré ;
 * - changer l'e-mail ou le mot de passe exige le mot de passe actuel (une session laissée ouverte ne suffit pas),
 *   et ces essais comptent dans la limite de tentatives de connexion.
 */
class ProfilController extends BaseController
{
    use OutilsCompte;

    /** Langues proposées (la préférence est enregistrée ; l'interface est en français pour l'instant). */
    public const LANGUES = ['fr' => 'Français', 'mg' => 'Malagasy'];

    private const LIBELLES = [
        'nom'                       => 'Le nom',
        'prenom'                    => 'Le prénom',
        'telephone'                 => 'Le téléphone',
        'adresse_livraison'         => "L'adresse de livraison",
        'quartier'                  => 'Le quartier',
        'ville'                     => 'La ville',
        'email'                     => 'La nouvelle adresse e-mail',
        'mot_de_passe_actuel'       => 'Le mot de passe actuel',
        'nouveau_mot_de_passe'      => 'Le nouveau mot de passe',
        'confirmation'              => 'La confirmation',
        'langue'                    => 'La langue',
    ];

    /** GET /profil */
    public function index(): void
    {
        $this->afficherPage();
    }

    /** POST /profil/infos */
    public function modifierInfos(): void
    {
        $id     = (int) Auth::id();
        $fiche  = (new UserModel($this->app))->ficheClient($id);

        $v = (new Validator($this->donneesPost(), self::LIBELLES))
            ->requis('nom')->max('nom', 100)
            ->requis('prenom')->max('prenom', 100);
        if ($fiche !== null) { // un client a aussi sa fiche : téléphone et adresse de livraison par défaut
            $v->requis('telephone')->telephone('telephone')
              ->max('adresse_livraison', 255)
              ->max('quartier', 100)
              ->requis('ville')->max('ville', 100);
        }
        if (!$v->estValide()) {
            $this->afficherPage('infos', $v->erreurs(), $this->donneesPost());
            return;
        }

        $val = $v->valeurs();
        (new UserModel($this->app))->modifierInfos(
            $id,
            ['nom' => $val['nom'], 'prenom' => $val['prenom']],
            $fiche === null ? null : [
                'telephone'         => $val['telephone'],
                'adresse_livraison' => $val['adresse_livraison'],
                'quartier'          => $val['quartier'],
                'ville'             => $val['ville'],
            ]
        );
        Auth::oublierCache();
        Flash::ajouter('succes', 'Vos informations ont été enregistrées.');
        $this->app->redirect('/profil');
    }

    /** POST /profil/email */
    public function modifierEmail(): void
    {
        $users       = new UserModel($this->app);
        $utilisateur = Auth::utilisateur();
        $id          = (int) $utilisateur['id'];

        $v = (new Validator($this->donneesPost(), self::LIBELLES))
            ->requis('email')->email('email')
            ->requis('mot_de_passe_actuel');
        $nouvel = $this->champ('email');

        if ($v->erreurDe('email') === null) {
            if (mb_strtolower(trim($nouvel)) === mb_strtolower($utilisateur['email'])) {
                $v->ajouterErreur('email', "C'est déjà votre adresse e-mail.");
            } elseif ($users->emailExiste($nouvel, $id)) {
                $v->ajouterErreur('email', 'Cette adresse e-mail est déjà utilisée par un autre compte.');
            }
        }
        $this->verifierMotDePasseActuel($v, $utilisateur);

        if (!$v->estValide()) {
            $this->afficherPage('email', $v->erreurs(), ['email' => $nouvel]);
            return;
        }

        // La nouvelle adresse est seulement MISE EN ATTENTE : l'actuelle reste l'adresse de connexion jusqu'au clic
        // sur le lien envoyé à la nouvelle (qui prouve qu'elle appartient bien à l'utilisateur).
        $email = (string) $v->valeurs()['email'];
        $ancienneDemande = $utilisateur['email_en_attente'];
        $users->demanderChangementEmail($id, $email);
        if ($ancienneDemande !== null) {
            (new TokenModel($this->app))->invaliderVerification($id, (string) $ancienneDemande); // l'ancienne demande ne vaut plus
        }
        $this->envoyerLienVerification($id, $email, $utilisateur['prenom'], true);

        // L'adresse actuelle est prévenue de la demande : si ce n'est pas le titulaire du compte, il le saura.
        Mail::envoyer(
            $utilisateur['email'],
            'Tsena — demande de changement de votre adresse e-mail',
            "Bonjour {$utilisateur['prenom']},\n\nUne demande a été faite pour remplacer l'adresse e-mail de votre compte Tsena par : $email\n"
            . "Votre adresse actuelle reste valable tant que la nouvelle n'est pas confirmée.\n"
            . "Si vous n'êtes pas à l'origine de cette demande, changez votre mot de passe et contactez le magasin."
        );

        Auth::oublierCache();
        Flash::ajouter('succes', "Un lien de confirmation a été envoyé à $email.");
        Flash::ajouter('info', 'Votre adresse actuelle reste valable (connexion comprise) tant que vous n\'avez pas cliqué sur ce lien.');
        $this->app->redirect('/profil#email');
    }

    /** POST /profil/email/renvoyer — renvoyer le lien de confirmation à la nouvelle adresse en attente. */
    public function renvoyerConfirmationEmail(): void
    {
        $utilisateur = Auth::utilisateur();
        if ($utilisateur['email_en_attente'] === null) {
            Flash::ajouter('info', "Aucun changement d'adresse e-mail n'est en cours.");
        } else {
            $this->envoyerLienVerification((int) $utilisateur['id'], (string) $utilisateur['email_en_attente'], $utilisateur['prenom'], true);
            Flash::ajouter('succes', 'Un nouveau lien de confirmation a été envoyé à ' . $utilisateur['email_en_attente'] . '.');
        }
        $this->app->redirect('/profil#email');
    }

    /** POST /profil/email/annuler — abandonner le changement d'adresse en cours (le lien envoyé ne marchera plus). */
    public function annulerChangementEmail(): void
    {
        $utilisateur = Auth::utilisateur();
        if ($utilisateur['email_en_attente'] !== null) {
            (new TokenModel($this->app))->invaliderVerification((int) $utilisateur['id'], (string) $utilisateur['email_en_attente']);
            (new UserModel($this->app))->annulerChangementEmail((int) $utilisateur['id']);
            Auth::oublierCache();
            Flash::ajouter('succes', 'Le changement d\'adresse e-mail est annulé. Votre adresse reste ' . $utilisateur['email'] . '.');
        }
        $this->app->redirect('/profil#email');
    }

    /** POST /profil/verification — renvoyer le lien de vérification de l'e-mail. */
    public function renvoyerVerification(): void
    {
        $utilisateur = Auth::utilisateur();
        if ($utilisateur['email_verifie_at'] !== null) {
            Flash::ajouter('info', 'Votre adresse e-mail est déjà vérifiée.');
        } else {
            $this->envoyerLienVerification((int) $utilisateur['id'], $utilisateur['email'], $utilisateur['prenom']);
            Flash::ajouter('succes', 'Un nouveau lien de vérification a été envoyé à ' . $utilisateur['email'] . '.');
        }
        $this->app->redirect('/profil');
    }

    /** POST /profil/mot-de-passe */
    public function modifierMotDePasse(): void
    {
        $utilisateur = Auth::utilisateur();
        $id          = (int) $utilisateur['id'];
        $nouveau     = $this->champ('nouveau_mot_de_passe'); // tel quel : les espaces d'un mot de passe comptent

        $v = (new Validator($this->donneesPost(), self::LIBELLES))
            ->requis('mot_de_passe_actuel')
            ->requis('nouveau_mot_de_passe')->min('nouveau_mot_de_passe', self::$mdpMinCaracteres)
            ->requis('confirmation')
            ->identique('confirmation', 'nouveau_mot_de_passe', 'Les deux mots de passe ne correspondent pas.');
        $this->verifierLongueurOctets($v, $nouveau, 'nouveau_mot_de_passe');
        $this->verifierMotDePasseActuel($v, $utilisateur);
        if ($v->estValide() && hash_equals($this->champ('mot_de_passe_actuel'), $nouveau)) {
            $v->ajouterErreur('nouveau_mot_de_passe', "Le nouveau mot de passe doit être différent de l'actuel.");
        }

        if (!$v->estValide()) {
            $this->afficherPage('mot_de_passe', $v->erreurs()); // les mots de passe ne sont jamais ré-affichés
            return;
        }

        (new UserModel($this->app))->changerMotDePasse($id, $nouveau);
        // Un lien « mot de passe oublié » demandé avant ne doit plus permettre de le changer.
        (new TokenModel($this->app))->invaliderTous($id, TokenModel::RESET_MDP);
        // Nouvel identifiant de session : une session volée avant le changement ne sert plus.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        Mail::envoyer(
            $utilisateur['email'],
            'Tsena — votre mot de passe a été changé',
            "Bonjour {$utilisateur['prenom']},\n\nLe mot de passe de votre compte Tsena vient d'être changé.\n"
            . "Si vous n'êtes pas à l'origine de ce changement, utilisez « Mot de passe oublié » et contactez le magasin."
        );
        Flash::ajouter('succes', 'Votre mot de passe a été changé.');
        $this->app->redirect('/profil');
    }

    /** POST /profil/preferences */
    public function modifierPreferences(): void
    {
        $v = (new Validator($this->donneesPost(), self::LIBELLES))
            ->requis('langue')->dansListe('langue', array_keys(self::LANGUES));
        if (!$v->estValide()) {
            $this->afficherPage('preferences', $v->erreurs());
            return;
        }
        // Case à cocher : absente du POST quand elle est décochée.
        $notif = $this->champ('notif_email') === '1';
        (new UserModel($this->app))->modifierPreferences((int) Auth::id(), (string) $v->valeurs()['langue'], $notif);
        Auth::oublierCache();
        Flash::ajouter('succes', 'Vos préférences ont été enregistrées.');
        $this->app->redirect('/profil');
    }

    /* ------------------------------------------------------------------ outils */

    /**
     * Vérifie le mot de passe actuel, avec la même limite de tentatives que la connexion
     * (sinon cette page permettrait de deviner le mot de passe d'une session laissée ouverte).
     */
    private function verifierMotDePasseActuel(Validator $v, array $utilisateur): void
    {
        $saisi = $this->champ('mot_de_passe_actuel');
        if ($saisi === '') {
            return; // déjà signalé par requis()
        }
        $tentatives = new LoginAttemptModel($this->app);
        $max        = (int) $this->config('tentatives_max');
        $fenetre    = (int) $this->config('tentatives_fenetre_min');
        if ($tentatives->nbEchecsRecents($utilisateur['email'], $fenetre) >= $max) {
            $v->ajouterErreur('mot_de_passe_actuel', "Trop d'essais. Réessayez dans $fenetre minutes.");
            return;
        }
        $hash = (new UserModel($this->app))->motDePasseHash((int) $utilisateur['id']);
        if ($hash === null || !password_verify($saisi, $hash)) {
            $ip = (string) $this->app->request()->ip;
            $tentatives->enregistrer($utilisateur['email'], $ip, false);
            (new AuditLogModel($this->app))->connexionEchouee(
                (int) $utilisateur['id'], (int) $utilisateur['id'], $utilisateur['email'], $ip, 'Mot de passe actuel incorrect (page profil)'
            );
            $v->ajouterErreur('mot_de_passe_actuel', 'Le mot de passe actuel est incorrect.');
        }
    }

    /**
     * @param string|null $section section dont le formulaire a été refusé (ses erreurs et sa saisie sont ré-affichées)
     */
    private function afficherPage(?string $section = null, array $erreurs = [], array $saisie = []): void
    {
        if ($erreurs !== []) {
            $this->app->response()->status(422);
        }
        $utilisateur = Auth::utilisateur();
        $fiche       = (new UserModel($this->app))->ficheClient((int) $utilisateur['id']);

        // Valeurs affichées : celles de la base, sauf pour la section refusée (la saisie n'est jamais perdue).
        $infos = [
            'nom'               => $utilisateur['nom'],
            'prenom'            => $utilisateur['prenom'],
            'telephone'         => $fiche['telephone'] ?? '',
            'adresse_livraison' => $fiche['adresse_livraison'] ?? '',
            'quartier'          => $fiche['quartier'] ?? '',
            'ville'             => $fiche['ville'] ?? '',
        ];
        if ($section === 'infos') {
            foreach (array_keys($infos) as $champ) {
                $infos[$champ] = is_scalar($saisie[$champ] ?? null) ? (string) $saisie[$champ] : '';
            }
        }

        $espace = Auth::estGestionnaire() ? ['Gestion', '/gestion'] : ['Accueil', '/'];
        $this->afficher('profil/index', [
            'utilisateur' => $utilisateur,
            'estClient'   => $fiche !== null,
            'infos'       => $infos,
            'nouvelEmail' => $section === 'email' && is_scalar($saisie['email'] ?? null) ? (string) $saisie['email'] : '',
            'section'     => $section,
            'erreurs'     => $erreurs,
            'langues'     => self::LANGUES,
        ], 'Mon profil', [$espace, ['Mon profil', null]]);
    }
}
