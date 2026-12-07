<?php

declare(strict_types=1);

namespace app\utils;

use DateTimeImmutable;

/**
 * Validation des formulaires CÔTÉ SERVEUR [Besoin 6].
 *
 * La validation HTML (required, type="email"…) aide l'utilisateur, mais se contourne avec l'inspecteur :
 * c'est CETTE classe qui décide. Une seule erreur est gardée par champ (la première trouvée).
 *
 *     $v = (new Validator($donnees, ['prix' => 'Le prix', 'nom' => 'Le nom']))
 *         ->requis('nom')->max('nom', 120)
 *         ->requis('prix')->entier('prix')->positif('prix');
 *     if (!$v->estValide()) { ... $v->erreurs() ... }   // ['prix' => 'Le prix doit être un nombre entier.']
 *     $propre = $v->valeurs();                             // SEULEMENT les champs validés, nettoyés
 *
 * Règle commune : sauf requis(), une règle ne s'applique pas à un champ VIDE (champ facultatif).
 *
 * Phase 5.3 du TO-DO — responsable : A — ETU004169
 */
final class Validator
{
    /** @var array<string, mixed> */
    private array $donnees;
    /** @var array<string, string> libellés des champs pour les messages ('prix' => 'Le prix') */
    private array $libelles;
    /** @var array<string, string> */
    private array $erreurs = [];
    /** @var array<string, true> champs sur lesquels une règle a été appliquée */
    private array $champsValides = [];
    /** @var array<string, true> champs validés comme téléphone (pour le format dans valeurs()) */
    private array $estTelephone = [];

    /**
     * @param array<string, mixed>  $donnees  en général $app->request()->data->getData()
     * @param array<string, string> $libelles 'champ' => 'Le libellé' (sinon le nom du champ est utilisé)
     */
    public function __construct(array $donnees, array $libelles = [])
    {
        $this->donnees  = $donnees;
        $this->libelles = $libelles;
    }

    /* ------------------------------------------------------------------ règles */

    public function requis(string $champ, ?string $libelle = null): self
    {
        if ($libelle !== null) {
            $this->libelles[$champ] = $libelle;
        }
        if ($this->texte($champ) === '') {
            $this->erreur($champ, $this->libelle($champ) . ' est obligatoire.');
        }
        return $this;
    }

    public function email(string $champ): self
    {
        $v = $this->texte($champ);
        if ($v !== '' && (filter_var($v, FILTER_VALIDATE_EMAIL) === false || mb_strlen($v) > 190)) {
            $this->erreur($champ, $this->libelle($champ) . ' n\'est pas une adresse e-mail valide (exemple : nom@domaine.mg).');
        }
        return $this;
    }

    /** Longueur minimale du texte (en caractères, accents compris). */
    public function min(string $champ, int $n): self
    {
        $v = $this->texte($champ);
        if ($v !== '' && mb_strlen($v) < $n) {
            $this->erreur($champ, $this->libelle($champ) . " doit contenir au moins $n caractères.");
        }
        return $this;
    }

    /** Longueur maximale du texte. */
    public function max(string $champ, int $n): self
    {
        $v = $this->texte($champ);
        if ($v !== '' && mb_strlen($v) > $n) {
            $this->erreur($champ, $this->libelle($champ) . " doit contenir au plus $n caractères.");
        }
        return $this;
    }

    /** Nombre entier (les montants en Ariary sont des entiers). Refuse « 12.5 », « 1e3 », « 12abc ». */
    public function entier(string $champ): self
    {
        $v = $this->texte($champ);
        if ($v !== '' && preg_match('/^-?\d{1,15}$/', $v) !== 1) {
            $this->erreur($champ, $this->libelle($champ) . ' doit être un nombre entier.');
        }
        return $this;
    }

    /** Strictement supérieur à 0. À utiliser après entier(). */
    public function positif(string $champ): self
    {
        $v = $this->texte($champ);
        if ($v !== '' && is_numeric($v) && (float) $v <= 0) {
            $this->erreur($champ, $this->libelle($champ) . ' doit être supérieur à 0.');
        }
        return $this;
    }

    /** Valeur numérique comprise entre $min et $max (bornes incluses). */
    public function entre(string $champ, int|float $min, int|float $max): self
    {
        $v = $this->texte($champ);
        if ($v === '') {
            return $this;
        }
        if (!is_numeric($v) || (float) $v < $min || (float) $v > $max) {
            $this->erreur($champ, $this->libelle($champ) . " doit être compris entre $min et $max.");
        }
        return $this;
    }

    /**
     * Date réelle au format donné ('Y-m-d' pour <input type="date">, 'Y-m' pour <input type="month">).
     * On reformate la date lue et on compare : « 2026-02-31 » est donc refusé.
     * Le '!' remet à zéro les parties absentes du format (sinon 'Y-m' prendrait le jour d'aujourd'hui).
     */
    public function date(string $champ, string $format = 'Y-m-d'): self
    {
        $v = $this->texte($champ);
        if ($v === '') {
            return $this;
        }
        $d = DateTimeImmutable::createFromFormat('!' . $format, $v);
        if ($d === false || $d->format($format) !== $v) {
            $this->erreur($champ, $this->libelle($champ) . ' n\'est pas une date valide.');
        }
        return $this;
    }

    /**
     * La valeur fait partie d'une liste autorisée (un <select> se modifie avec l'inspecteur !).
     * @param list<string|int> $valeurs
     */
    public function dansListe(string $champ, array $valeurs): self
    {
        $v = $this->texte($champ);
        if ($v !== '' && !in_array($v, array_map('strval', $valeurs), true)) {
            $this->erreur($champ, $this->libelle($champ) . ' : choix non autorisé.');
        }
        return $this;
    }

    /** Deux champs identiques (confirmation du mot de passe). */
    public function identique(string $champ, string $autreChamp, ?string $message = null): self
    {
        $this->champsValides[$champ] = true;
        if ($this->brut($champ) !== $this->brut($autreChamp)) {
            $this->erreur($champ, $message ?? $this->libelle($champ) . ' ne correspond pas.');
        }
        return $this;
    }

    /**
     * Numéro de mobile malgache : 10 chiffres commençant par 032 à 039 (ou +261 3X…).
     * Espaces, points et tirets acceptés. valeurs() renvoie le numéro au format « 034 12 345 67 ».
     */
    public function telephone(string $champ): self
    {
        $this->estTelephone[$champ] = true;
        $v = $this->texte($champ);
        if ($v !== '' && self::normaliserTelephone($v) === null) {
            $this->erreur($champ, $this->libelle($champ) . ' doit être un numéro malgache valide (exemple : 034 12 345 67).');
        }
        return $this;
    }

    /** Erreur venant d'une règle métier (ex. « Cet e-mail est déjà utilisé »), vérifiée hors de cette classe. */
    public function ajouterErreur(string $champ, string $message): self
    {
        $this->erreur($champ, $message);
        return $this;
    }

    /* ------------------------------------------------------------------ résultats */

    public function estValide(): bool
    {
        return $this->erreurs === [];
    }

    /** @return array<string, string> 'champ' => 'message' */
    public function erreurs(): array
    {
        return $this->erreurs;
    }

    public function erreurDe(string $champ): ?string
    {
        return $this->erreurs[$champ] ?? null;
    }

    /**
     * Les valeurs nettoyées des SEULS champs validés (liste blanche) :
     * un champ « role=admin » ajouté avec l'inspecteur n'en fait jamais partie.
     * Texte : espaces retirés au début et à la fin ; chaîne vide → null ; téléphone au format « 034 12 345 67 ».
     *
     * ⚠️ Mots de passe : NE PAS les prendre ici (les espaces y sont retirés). Les lire tels quels dans la requête.
     *
     * @return array<string, string|null>
     */
    public function valeurs(): array
    {
        $propres = [];
        foreach (array_keys($this->champsValides) as $champ) {
            $v = $this->texte($champ);
            if ($v === '') {
                $propres[$champ] = null;
            } elseif (isset($this->estTelephone[$champ])) {
                $propres[$champ] = self::normaliserTelephone($v) ?? $v;
            } else {
                $propres[$champ] = $v;
            }
        }
        return $propres;
    }

    /** Valeur à ré-afficher dans le formulaire après une erreur (saisie jamais perdue). */
    public function ancienne(string $champ): string
    {
        return $this->texte($champ);
    }

    /* ------------------------------------------------------------------ outils */

    /** « 0341234567 », « +261 34 12 345 67 », « 034.12.345.67 » → « 034 12 345 67 » ; sinon null. */
    public static function normaliserTelephone(string $numero): ?string
    {
        $chiffres = preg_replace('/[\s.\-]/', '', $numero) ?? '';
        if (str_starts_with($chiffres, '+261')) {
            $chiffres = '0' . substr($chiffres, 4);
        } elseif (str_starts_with($chiffres, '00261')) {
            $chiffres = '0' . substr($chiffres, 5);
        }
        if (preg_match('/^03[2-9]\d{7}$/', $chiffres) !== 1) {
            return null;
        }
        return substr($chiffres, 0, 3) . ' ' . substr($chiffres, 3, 2) . ' '
             . substr($chiffres, 5, 3) . ' ' . substr($chiffres, 8, 2);
    }

    private function texte(string $champ): string
    {
        $this->champsValides[$champ] = true;
        $v = $this->donnees[$champ] ?? null;
        // Un tableau (name="prix[]") ou un objet n'est jamais une valeur attendue : traité comme vide.
        return is_scalar($v) ? trim((string) $v) : '';
    }

    /** Valeur sans trim (mots de passe : les espaces comptent). */
    private function brut(string $champ): string
    {
        $v = $this->donnees[$champ] ?? null;
        return is_scalar($v) ? (string) $v : '';
    }

    private function libelle(string $champ): string
    {
        return $this->libelles[$champ] ?? ucfirst(str_replace('_', ' ', $champ));
    }

    private function erreur(string $champ, string $message): void
    {
        $this->erreurs[$champ] ??= $message; // on garde la PREMIÈRE erreur du champ
    }
}
