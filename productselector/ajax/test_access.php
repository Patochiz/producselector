<?php
/**
 * Test très simple pour vérifier l'accès de base
 */

// Activer l'affichage des erreurs
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Essayer de charger Dolibarr
echo "=== Test d'accès ProductSelector ===\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n";
echo "Répertoire courant: " . getcwd() . "\n";
echo "URL demandée: " . $_SERVER['REQUEST_URI'] . "\n";

// Test 1: Vérifier l'existence des fichiers main.inc.php
echo "\n1. Vérification des fichiers main.inc.php:\n";
$mainFiles = array(
    "../../main.inc.php",
    "../../../main.inc.php"
);

foreach ($mainFiles as $file) {
    if (file_exists($file)) {
        echo "✓ TROUVÉ: $file\n";
        echo "  Taille: " . filesize($file) . " octets\n";
        echo "  Modifié: " . date('Y-m-d H:i:s', filemtime($file)) . "\n";
    } else {
        echo "✗ MANQUANT: $file\n";
    }
}

// Test 2: Essayer d'inclure main.inc.php
echo "\n2. Tentative d'inclusion de main.inc.php:\n";
$res = 0;
if (!$res && file_exists("../../main.inc.php")) {
    echo "Tentative d'inclusion de ../../main.inc.php...\n";
    $res = @include "../../main.inc.php";
    if ($res) {
        echo "✓ SUCCÈS: ../../main.inc.php inclus\n";
    } else {
        echo "✗ ÉCHEC: ../../main.inc.php\n";
    }
}

if (!$res && file_exists("../../../main.inc.php")) {
    echo "Tentative d'inclusion de ../../../main.inc.php...\n";
    $res = @include "../../../main.inc.php";
    if ($res) {
        echo "✓ SUCCÈS: ../../../main.inc.php inclus\n";
    } else {
        echo "✗ ÉCHEC: ../../../main.inc.php\n";
    }
}

if (!$res) {
    echo "✗ ÉCHEC TOTAL: Impossible d'inclure main.inc.php\n";
    echo "\nFichiers dans le répertoire courant:\n";
    $files = scandir('.');
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            echo "  - $file\n";
        }
    }
    echo "\nFichiers dans le répertoire parent:\n";
    $files = scandir('..');
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            echo "  - $file\n";
        }
    }
    exit;
}

// Test 3: Vérifier les variables Dolibarr
echo "\n3. Variables Dolibarr:\n";
echo "DOL_DOCUMENT_ROOT: " . (defined('DOL_DOCUMENT_ROOT') ? DOL_DOCUMENT_ROOT : 'NON DÉFINI') . "\n";
echo "Objet \$db: " . (isset($db) ? 'DISPONIBLE' : 'NON DISPONIBLE') . "\n";
echo "Objet \$user: " . (isset($user) ? 'DISPONIBLE' : 'NON DISPONIBLE') . "\n";
echo "Objet \$conf: " . (isset($conf) ? 'DISPONIBLE' : 'NON DISPONIBLE') . "\n";

if (isset($user)) {
    echo "User ID: " . $user->id . "\n";
    echo "User login: " . $user->login . "\n";
    echo "User connecté: " . ($user->id > 0 ? 'OUI' : 'NON') . "\n";
}

// Test 4: Vérifier les permissions
echo "\n4. Permissions:\n";
if (isset($user->rights->produit)) {
    echo "Droits produits lecture: " . ($user->rights->produit->lire ? 'OUI' : 'NON') . "\n";
} else {
    echo "Droits produits: NON DISPONIBLES\n";
}

if (isset($user->rights->service)) {
    echo "Droits services lecture: " . ($user->rights->service->lire ? 'OUI' : 'NON') . "\n";
} else {
    echo "Droits services: NON DISPONIBLES\n";
}

// Test 5: Module ProductSelector
echo "\n5. Module ProductSelector:\n";
if (function_exists('isModEnabled')) {
    $moduleEnabled = isModEnabled('productselector');
    echo "Module productselector activé: " . ($moduleEnabled ? 'OUI' : 'NON') . "\n";
} else {
    echo "Fonction isModEnabled non disponible\n";
}

// Test 6: Test de base de données
echo "\n6. Test base de données:\n";
if (isset($db)) {
    $sql = "SELECT COUNT(*) as nb FROM " . MAIN_DB_PREFIX . "product LIMIT 1";
    $resql = $db->query($sql);
    if ($resql) {
        $obj = $db->fetch_object($resql);
        echo "✓ Connexion DB OK. Produits en base: " . $obj->nb . "\n";
        $db->free($resql);
    } else {
        echo "✗ Erreur DB: " . $db->lasterror() . "\n";
    }
} else {
    echo "Objet base de données non disponible\n";
}

echo "\n=== Fin du test ===\n";
