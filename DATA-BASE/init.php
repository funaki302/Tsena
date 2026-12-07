<?php

declare(strict_types=1);

/**
 * Crée (ou recrée) la base SQLite à partir de schema.sql puis seed.sql.
 *
 * Usage, depuis la racine du projet :
 *     php DATA-BASE/init.php            → base de démonstration
 *     php DATA-BASE/init.php --masse    → + 5 000 produits (seed_masse.php) pour tester la pagination
 *
 * ⚠️ L'ancienne base est SUPPRIMÉE : toutes les données saisies sont perdues.
 *
 * Phase 3.2 du TO-DO — responsable : A — ETU004169
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Ce script se lance uniquement en ligne de commande.');
}

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "Extension pdo_sqlite absente : activez-la dans php.ini (extension=pdo_sqlite).\n");
    exit(1);
}

$dossier = __DIR__;
$fichier = $dossier . DIRECTORY_SEPARATOR . 'supermarche.sqlite';

foreach (['schema.sql', 'seed.sql'] as $script) {
    if (!is_file($dossier . DIRECTORY_SEPARATOR . $script)) {
        fwrite(STDERR, "Fichier introuvable : DATA-BASE/$script\n");
        exit(1);
    }
}

if (is_file($fichier) && !unlink($fichier)) {
    fwrite(STDERR, "Impossible de supprimer l'ancienne base (est-elle ouverte dans un autre programme ?).\n");
    exit(1);
}

try {
    $pdo = new PDO('sqlite:' . $fichier, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    echo "→ schema.sql\n";
    $pdo->exec(file_get_contents($dossier . '/schema.sql'));

    echo "→ seed.sql\n";
    $pdo->exec(file_get_contents($dossier . '/seed.sql'));

    if (in_array('--masse', $argv, true)) {
        echo "→ seed_masse.php\n";
        require $dossier . '/seed_masse.php';
        inserer_produits_masse($pdo, 5000);
    }

    // Vérification : aucune clé étrangère cassée
    $pdo->exec('PRAGMA foreign_keys = ON');
    $erreursFk = $pdo->query('PRAGMA foreign_key_check')->fetchAll();
    if ($erreursFk) {
        throw new RuntimeException('Clés étrangères incohérentes : ' . json_encode($erreursFk));
    }
} catch (Throwable $e) {
    unset($pdo);
    @unlink($fichier);
    fwrite(STDERR, "\nÉchec : " . $e->getMessage() . "\nLa base n'a pas été créée.\n");
    exit(1);
}

echo "\nBase créée : DATA-BASE/supermarche.sqlite\n";
foreach (['users', 'customers', 'categories', 'products', 'orders', 'order_lines'] as $table) {
    $n = (int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    printf("  %-12s %6d\n", $table, $n);
}
echo "\nComptes : admin@supermarche.test / Admin123!  ·  gestion@supermarche.test / Gestion123!  ·  client1@supermarche.test / Client123!\n";
