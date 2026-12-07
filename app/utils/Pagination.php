<?php

declare(strict_types=1);

namespace app\utils;

/**
 * Pagination CÔTÉ SERVEUR [Besoin 4] : on ne charge que la page affichée (LIMIT / OFFSET),
 * jamais toute la table.
 *
 *     $total = $model->compter($filtres);
 *     $pag   = new Pagination($total, (int) ($query['page'] ?? 1), $parPage);
 *     $lignes = $model->lister($filtres, $tri, $sens, $pag->parPage(), $pag->offset());
 *
 * Dans la vue :  <a href="<?= e($pag->lien(3, $query)) ?>">3</a>   → garde les filtres et le tri.
 *
 * Phase 5.5 du TO-DO — responsable : A — ETU004169
 */
final class Pagination
{
    private int $total;
    private int $parPage;
    private int $page;

    public function __construct(int $total, int $page, int $parPage)
    {
        $this->total   = max(0, $total);
        $this->parPage = max(1, $parPage);
        // Page bornée : ?page=-3 → 1, ?page=99999 → dernière page (jamais d'OFFSET absurde)
        $this->page    = min(max(1, $page), $this->nbPages());
    }

    public function page(): int
    {
        return $this->page;
    }

    public function parPage(): int
    {
        return $this->parPage;
    }

    public function total(): int
    {
        return $this->total;
    }

    /** Au moins 1 page, même pour une liste vide. */
    public function nbPages(): int
    {
        return max(1, (int) ceil($this->total / $this->parPage));
    }

    /** Valeur de OFFSET pour la requête SQL. */
    public function offset(): int
    {
        return ($this->page - 1) * $this->parPage;
    }

    /** N° du premier élément affiché, pour « 13–24 sur 5 041 produits » (0 si la liste est vide). */
    public function premier(): int
    {
        return $this->total === 0 ? 0 : $this->offset() + 1;
    }

    /** N° du dernier élément affiché. */
    public function dernier(): int
    {
        return min($this->offset() + $this->parPage, $this->total);
    }

    public function aPrecedente(): bool
    {
        return $this->page > 1;
    }

    public function aSuivante(): bool
    {
        return $this->page < $this->nbPages();
    }

    /**
     * Lien vers une page en GARDANT les filtres et le tri de l'URL actuelle.
     * Les paramètres vides sont retirés (URL plus lisible) ; la page 1 n'a pas de « page= ».
     *
     * @param array<string, mixed> $query en général $app->request()->query->getData()
     * @param string $chemin chemin de la liste (ex. '/gestion/clients') ; vide = page actuelle
     */
    public function lien(int $page, array $query, string $chemin = ''): string
    {
        $query = array_filter($query, static fn ($v) => $v !== '' && $v !== null && $v !== []);
        unset($query['page']);
        $page = min(max(1, $page), $this->nbPages());
        if ($page > 1) {
            $query['page'] = $page;
        }
        $qs = http_build_query($query);
        if ($qs !== '') {
            return $chemin . '?' . $qs;
        }
        // Aucun paramètre : « ? » seul ramène à la page actuelle sans ses paramètres.
        return $chemin === '' ? '?' : $chemin;
    }

    /**
     * Numéros à afficher autour de la page courante ; null = « … ».
     * Ex. page 7 sur 20 → [1, null, 5, 6, 7, 8, 9, null, 20]
     *
     * @return list<int|null>
     */
    public function pages(int $autour = 2): array
    {
        $n = $this->nbPages();
        $liste = [];
        $precedent = 0;
        for ($i = 1; $i <= $n; $i++) {
            if ($i === 1 || $i === $n || abs($i - $this->page) <= $autour) {
                if ($i - $precedent > 1) {
                    $liste[] = null;
                }
                $liste[] = $i;
                $precedent = $i;
            }
        }
        return $liste;
    }
}
