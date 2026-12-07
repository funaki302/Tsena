<?php

declare(strict_types=1);

namespace app\controllers\admin;

use app\controllers\BaseController;
use app\models\{AuditLogModel, TokenModel, UserModel};
use app\utils\{Auth, Flash, Mail, Pagination, Validator};
use PDOException;

/**
 * Comptes et rôles (admin seul) — maquette design/Comptes.dc.html.
 *
 * Phase 16 du TO-DO — responsable : A — ETU004169
 *
 * Règles (vérifiées ICI, côté serveur, quel que soit le formulaire envoyé) :
 * - l'admin ne change jamais SON propre rôle, ne se désactive pas, ne se supprime pas ;
 * - le DERNIER administrateur actif ne peut être ni rétrogradé, ni désactivé, ni supprimé ;
 * - chaque changement est inscrit au journal.
 * Effet immédiat : Auth::utilisateur() relit le rôle et l'état en base à chaque page.
 */
class UserController extends BaseController
{
    /** Validité du lien « choisir mon mot de passe » d'un nouveau gestionnaire : 7 jours. */
    private const DUREE_LIEN_GESTIONNAIRE_MIN = 7 * 24 * 60;

    private const LIBELLES = ['nom' => 'Le nom', 'prenom' => 'Le prénom', 'email' => "L'adresse e-mail"];

    private UserModel $users;

    public function __construct(\flight\Engine $app)
    {
        parent::__construct($app);
        $this->users = new UserModel($app);
    }

    /** GET /admin/comptes */
    public function index(): void
    {
        $this->afficherListe();
    }

    /** POST /admin/comptes — crée un compte gestionnaire et lui envoie le lien pour choisir son mot de passe. */
    public function enregistrer(): void
    {
        $v = (new Validator($this->donneesPost(), self::LIBELLES))
            ->requis('nom')->max('nom', 100)
            ->requis('prenom')->max('prenom', 100)
            ->requis('email')->email('email');
        if ($v->erreurDe('email') === null && $this->users->emailExiste($this->champ('email'))) {
            $v->ajouterErreur('email', 'Un compte existe déjà avec cette adresse e-mail.');
        }
        if (!$v->estValide()) {
            $this->afficherListe($v->valeurs(), $v->erreurs());
            return;
        }

        $val = $v->valeurs();
        try {
            $id = $this->users->creerGestionnaire($val['nom'], $val['prenom'], $val['email']);
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $v->ajouterErreur('email', 'Un compte existe déjà avec cette adresse e-mail.');
            $this->afficherListe($val, $v->erreurs());
            return;
        }

        $jeton = (new TokenModel($this->app))->creer($id, TokenModel::RESET_MDP, self::DUREE_LIEN_GESTIONNAIRE_MIN);
        $lien  = Mail::lienAbsolu('/reinitialiser/' . $jeton);
        Mail::envoyer(
            $val['email'],
            'Tsena — votre compte gestionnaire',
            "Bonjour {$val['prenom']},\n\nUn compte gestionnaire Tsena a été créé pour vous.\n"
            . "Choisissez votre mot de passe avec ce lien (valable 7 jours) :\n$lien"
        );
        (new AuditLogModel($this->app))->ajouter(
            (int) Auth::id(), AuditLogModel::CREATION_COMPTE, 'users', $id, "Compte gestionnaire créé pour {$val['prenom']} {$val['nom']}"
        );
        Flash::ajouter('succes', "Le compte de {$val['prenom']} {$val['nom']} est créé. Un lien pour choisir son mot de passe a été envoyé à {$val['email']}.");
        if ($this->config('afficher_liens_mail') === true) {
            Flash::ajouter('info', '[Développement] Lien envoyé par e-mail (voir aussi app/log/mails.log) : ' . $lien);
        }
        $this->app->redirect('/admin/comptes');
    }

    /** GET /admin/comptes/@id — fiche du compte (voir() : afficher() est la méthode de rendu de BaseController). */
    public function voir(string $id): void
    {
        $compte = $this->trouverOu404((int) $id);
        if ($compte === null) {
            return;
        }
        $nom = $compte['prenom'] . ' ' . $compte['nom'];
        $this->afficher('admin/utilisateurs/afficher', [
            'compte'  => $compte,
            'roles'   => UserModel::ROLES,
            'verrou'  => $this->raisonVerrou($compte),
        ], $nom, [['Administration', '/admin/corbeille'], ['Comptes et rôles', '/admin/comptes'], [$nom, null]]);
    }

    /** POST /admin/comptes/@id/role */
    public function changerRole(string $id): void
    {
        $compte = $this->trouverOu404((int) $id);
        if ($compte === null) {
            return;
        }
        $nouveau = $this->champ('role');
        $nom     = $compte['prenom'] . ' ' . $compte['nom'];

        if (!isset(UserModel::ROLES[$nouveau])) {
            Flash::ajouter('erreur', 'Rôle inconnu : choisissez Client, Gestionnaire ou Administrateur.');
        } elseif (($verrou = $this->raisonVerrou($compte, $nouveau !== 'admin')) !== null) {
            Flash::ajouter('erreur', "Rôle non modifié : $verrou");
        } elseif ($nouveau === $compte['role']) {
            Flash::ajouter('info', "$nom est déjà " . mb_strtolower(UserModel::ROLES[$nouveau]) . '.');
        } else {
            $this->users->changerRole((int) $compte['id'], $nouveau);
            $avant = UserModel::ROLES[$compte['role']];
            $apres = UserModel::ROLES[$nouveau];
            (new AuditLogModel($this->app))->ajouter(
                (int) Auth::id(), AuditLogModel::CHANGEMENT_ROLE, 'users', (int) $compte['id'], "$nom : $avant → $apres"
            );
            $effet = match (true) {
                $nouveau === 'client'                                  => "L'accès à la gestion est retiré dès sa prochaine page.",
                $compte['role'] === 'client'                           => "Il accède à la gestion dès sa prochaine page.",
                default                                                => 'Le changement prend effet dès sa prochaine page.',
            };
            Flash::ajouter('succes', "Rôle modifié : $nom est maintenant " . mb_strtolower($apres) . ". $effet Action inscrite au journal.");
        }
        $this->app->redirect($this->retour());
    }

    /** POST /admin/comptes/@id/desactiver */
    public function desactiver(string $id): void
    {
        $this->changerEtat((int) $id, false);
    }

    /** POST /admin/comptes/@id/reactiver */
    public function reactiver(string $id): void
    {
        $this->changerEtat((int) $id, true);
    }

    /** POST /admin/comptes/@id/supprimer — suppression LOGIQUE (corbeille, onglet Comptes). */
    public function supprimer(string $id): void
    {
        $compte = $this->trouverOu404((int) $id);
        if ($compte === null) {
            return;
        }
        $nom = $compte['prenom'] . ' ' . $compte['nom'];
        if (($verrou = $this->raisonVerrou($compte)) !== null) {
            Flash::ajouter('erreur', "Compte non supprimé : $verrou");
            $this->app->redirect('/admin/comptes/' . $compte['id']);
            return;
        }
        $this->users->supprimer((int) $compte['id']);
        (new AuditLogModel($this->app))->ajouter(
            (int) Auth::id(), AuditLogModel::SUPPRESSION, 'users', (int) $compte['id'], "Compte de $nom placé dans la corbeille"
        );
        Flash::ajouter('succes', "Le compte de $nom a été placé dans la corbeille : il ne peut plus se connecter.", [
            'url' => '/admin/corbeille/comptes/' . $compte['id'] . '/restaurer', 'libelle' => 'Annuler',
        ]);
        $this->app->redirect('/admin/comptes');
    }

    /* ------------------------------------------------------------------ outils */

    private function changerEtat(int $id, bool $actif): void
    {
        $compte = $this->trouverOu404($id);
        if ($compte === null) {
            return;
        }
        $nom = $compte['prenom'] . ' ' . $compte['nom'];
        if (!$actif && ($verrou = $this->raisonVerrou($compte)) !== null) {
            Flash::ajouter('erreur', "Compte non désactivé : $verrou");
        } elseif ($this->users->changerActif($id, $actif)) {
            (new AuditLogModel($this->app))->ajouter(
                (int) Auth::id(), $actif ? AuditLogModel::REACTIVATION : AuditLogModel::DESACTIVATION, 'users', $id,
                $actif ? "Compte de $nom réactivé" : "Compte de $nom désactivé"
            );
            Flash::ajouter('succes', $actif
                ? "Le compte de $nom est réactivé : il peut de nouveau se connecter."
                : "Le compte de $nom est désactivé : il est déconnecté dès sa prochaine page. Action inscrite au journal.");
        } else {
            Flash::ajouter('info', "Le compte de $nom était déjà " . ($actif ? 'actif.' : 'désactivé.'));
        }
        $this->app->redirect($this->retour());
    }

    /**
     * Pourquoi ce compte ne peut pas perdre ses droits (rétrogradation, désactivation, suppression), ou null.
     * @param bool $perdAdmin l'opération retire-t-elle le rôle admin ? (false pour « rester admin »)
     */
    private function raisonVerrou(array $compte, bool $perdAdmin = true): ?string
    {
        if ((int) $compte['id'] === Auth::id()) {
            return "il s'agit de votre propre compte.";
        }
        if ($perdAdmin && $compte['role'] === 'admin' && (int) $compte['actif'] === 1 && $this->users->nbAdminsActifs() <= 1) {
            return "c'est le dernier administrateur actif.";
        }
        return null;
    }

    private function trouverOu404(int $id): ?array
    {
        $compte = $this->users->trouverPourAdmin($id);
        if ($compte === null) {
            $this->app->notFound();
        }
        return $compte;
    }

    /** Après une action : la liste (avec ses filtres) ou la fiche, selon d'où vient le formulaire. */
    private function retour(): string
    {
        $retour = $this->champ('retour');
        return preg_match('#^/admin/comptes(/[0-9]+)?(\?[^\s]*)?$#', $retour) === 1 ? $retour : '/admin/comptes';
    }

    /** Liste des comptes + formulaire « Créer un compte gestionnaire » (saisie et erreurs conservées). */
    private function afficherListe(array $valeurs = [], array $erreurs = []): void
    {
        if ($erreurs !== []) {
            $this->app->response()->status(422);
        }
        $get = $this->app->request()->query;
        $filtres = [
            'q'    => mb_substr(trim(is_string($get['q'] ?? null) ? $get['q'] : ''), 0, 100),
            'role' => in_array($get['role'] ?? '', ['equipe', 'client', 'gestionnaire', 'admin'], true) ? $get['role'] : '',
            'etat' => in_array($get['etat'] ?? '', ['actif', 'desactive'], true) ? $get['etat'] : '',
        ];
        $page       = filter_var($get['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $pagination = new Pagination($this->users->compterComptes($filtres), $page, 20);
        $comptes    = $this->users->listerComptes($filtres, $pagination->parPage(), $pagination->offset());
        foreach ($comptes as &$c) {
            $c['verrou'] = $this->raisonVerrou($c);
        }
        unset($c);

        $query = array_filter($filtres, static fn ($v) => $v !== '');
        $this->afficher('admin/utilisateurs/index', [
            'comptes'    => $comptes,
            'filtres'    => $filtres,
            'query'      => $query,
            'pagination' => $pagination,
            'roles'      => UserModel::ROLES,
            'retour'     => $pagination->lien($pagination->page(), $query, '/admin/comptes'),
            'valeurs'    => $valeurs,
            'erreurs'    => $erreurs,
        ], 'Comptes et rôles', [['Administration', '/admin/corbeille'], ['Comptes et rôles', null]]);
    }
}
