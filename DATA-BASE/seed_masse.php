<?php

declare(strict_types=1);

/**
 * Insère beaucoup de produits pour tester la pagination, le tri et la recherche [Besoin 4].
 *
 * Usage :
 *     php DATA-BASE/init.php --masse      (recrée la base + 5 000 produits)
 *     php DATA-BASE/seed_masse.php 20000  (ajoute 20 000 produits à la base existante)
 *
 * Les produits ont une référence MAS-00001, MAS-00002… : faciles à repérer et à supprimer
 *     DELETE FROM products WHERE reference LIKE 'MAS-%';
 *
 * Phase 3.3 du TO-DO — responsable : B — ETU004250
 */

function inserer_produits_masse(PDO $pdo, int $nombre): void
{
    mt_srand(2026); // toujours les mêmes produits : les tests sont reproductibles

    $noms = [
        1 => ['Riz', 'Haricots secs', 'Lentilles', 'Pâtes', 'Farine', 'Sucre roux', 'Biscuits', 'Confiture', 'Conserve de thon', 'Maïs en grains'],
        2 => ['Jus d\'ananas', 'Jus de goyave', 'Eau gazeuse', 'Soda orange', 'Thé glacé', 'Sirop de grenadine', 'Boisson énergisante', 'Lait chocolaté'],
        3 => ['Carottes', 'Pommes de terre', 'Bananes', 'Fromage râpé', 'Crème fraîche', 'Viande hachée', 'Filet de poisson', 'Saucisses'],
        4 => ['Gel douche', 'Crème hydratante', 'Coton-tiges', 'Rasoirs jetables', 'Mouchoirs', 'Bain de bouche', 'Lotion corporelle'],
        5 => ['Nettoyant sol', 'Désodorisant', 'Sacs poubelle', 'Gants ménagers', 'Serpillière', 'Insecticide', 'Bougies'],
        6 => ['Biberon', 'Céréales bébé', 'Crème pour le change', 'Compote bébé', 'Savon bébé', 'Tétine'],
    ];
    $marques  = ['Tsena', 'Vita', 'Malagasy', 'Soa', 'Lova', 'Mendrika', 'Tiana', 'Fanilo'];
    $formats  = ['250 g', '500 g', '1 kg', '33 cl', '1 L', '1,5 L', 'lot de 3', 'lot de 6', 'x10', 'format familial'];
    $unites   = ['piece', 'kg', 'litre', 'paquet', 'sachet'];

    $depart = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE reference LIKE 'MAS-%'")->fetchColumn();

    $stmt = $pdo->prepare(
        'INSERT INTO products (category_id, reference, nom, description, prix, unite, stock, seuil_alerte, en_vente, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, datetime(\'now\', ?))'
    );

    $pdo->beginTransaction(); // une seule transaction : 5 000 INSERT en moins d'une seconde
    try {
        for ($i = 1; $i <= $nombre; $i++) {
            $numero    = $depart + $i;
            $categorie = mt_rand(1, 6);
            $nom       = $noms[$categorie][array_rand($noms[$categorie])] . ' ' . $marques[array_rand($marques)]
                       . ' ' . $formats[array_rand($formats)];
            $stmt->execute([
                $categorie,
                sprintf('MAS-%05d', $numero),
                $nom,
                'Produit généré pour les tests de pagination.',
                mt_rand(5, 600) * 100,                 // 500 à 60 000 Ar, arrondi à 100 Ar
                $unites[array_rand($unites)],
                mt_rand(0, 20) === 0 ? 0 : mt_rand(1, 300), // ~5 % en rupture
                5,
                mt_rand(0, 30) === 0 ? 0 : 1,               // ~3 % retirés de la vente
                '-' . mt_rand(0, 365) . ' days',
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    echo "  $nombre produits ajoutés (MAS-" . sprintf('%05d', $depart + 1) . ' à MAS-' . sprintf('%05d', $depart + $nombre) . ")\n";
}

// Lancé directement : php DATA-BASE/seed_masse.php [nombre]
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $fichier = __DIR__ . DIRECTORY_SEPARATOR . 'supermarche.sqlite';
    if (!is_file($fichier)) {
        fwrite(STDERR, "Base introuvable : lancez d'abord php DATA-BASE/init.php\n");
        exit(1);
    }
    $pdo = new PDO('sqlite:' . $fichier, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    inserer_produits_masse($pdo, max(1, (int) ($argv[1] ?? 5000)));
}
