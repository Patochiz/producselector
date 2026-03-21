<?php
/**
 * Debug file to test AJAX functionality
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== ProductSelector Debug Test ===\n";

// Test 1: Check if we can load main.inc.php
echo "1. Testing main.inc.php inclusion...\n";

$res = 0;
if (!$res && file_exists("../../main.inc.php")) {
    echo "Found ../../main.inc.php\n";
    $res = @include "../../main.inc.php";
    if ($res) echo "✓ Successfully included ../../main.inc.php\n";
    else echo "✗ Failed to include ../../main.inc.php\n";
}

if (!$res && file_exists("../../../main.inc.php")) {
    echo "Found ../../../main.inc.php\n";
    $res = @include "../../../main.inc.php";
    if ($res) echo "✓ Successfully included ../../../main.inc.php\n";
    else echo "✗ Failed to include ../../../main.inc.php\n";
}

if (!$res) {
    echo "✗ FATAL: Could not include main.inc.php\n";
    echo "Current directory: " . getcwd() . "\n";
    echo "Files in current dir: " . implode(", ", scandir(".")) . "\n";
    echo "Files in parent dir: " . implode(", ", scandir("..")) . "\n";
    echo "Files in grandparent dir: " . implode(", ", scandir("../..")) . "\n";
    die("Include of main fails");
}

// Test 2: Check basic Dolibarr variables
echo "2. Testing Dolibarr environment...\n";
echo "DOL_DOCUMENT_ROOT: " . (defined('DOL_DOCUMENT_ROOT') ? DOL_DOCUMENT_ROOT : 'NOT DEFINED') . "\n";
echo "Database object: " . (isset($db) ? 'Available' : 'NOT AVAILABLE') . "\n";
echo "User object: " . (isset($user) ? 'Available' : 'NOT AVAILABLE') . "\n";
echo "Conf object: " . (isset($conf) ? 'Available' : 'NOT AVAILABLE') . "\n";

// Test 3: Check module status
echo "3. Testing module status...\n";
if (function_exists('isModEnabled')) {
    $moduleEnabled = isModEnabled('productselector');
    echo "Module productselector enabled: " . ($moduleEnabled ? 'YES' : 'NO') . "\n";
} else {
    echo "isModEnabled function not available\n";
}

// Test 4: Check required classes
echo "4. Testing required classes...\n";
$classes_to_test = array(
    DOL_DOCUMENT_ROOT.'/product/class/product.class.php' => 'Product',
    DOL_DOCUMENT_ROOT.'/categories/class/categorie.class.php' => 'Categorie',
    DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.product.class.php' => 'ProductFournisseur'
);

foreach ($classes_to_test as $file => $class) {
    if (file_exists($file)) {
        require_once $file;
        echo "✓ $class class available\n";
    } else {
        echo "✗ $class class file not found: $file\n";
    }
}

// Test 5: Check user permissions
echo "5. Testing user permissions...\n";
if (isset($user)) {
    echo "User ID: " . $user->id . "\n";
    echo "User login: " . $user->login . "\n";
    if (isset($user->rights->produit)) {
        echo "Product read permission: " . ($user->rights->produit->lire ? 'YES' : 'NO') . "\n";
    } else {
        echo "Product rights not available\n";
    }
    if (isset($user->rights->service)) {
        echo "Service read permission: " . ($user->rights->service->lire ? 'YES' : 'NO') . "\n";
    } else {
        echo "Service rights not available\n";
    }
} else {
    echo "User object not available\n";
}

// Test 6: Test simple database query
echo "6. Testing database connection...\n";
if (isset($db)) {
    $sql = "SELECT COUNT(*) as nb FROM " . MAIN_DB_PREFIX . "product LIMIT 1";
    $resql = $db->query($sql);
    if ($resql) {
        $obj = $db->fetch_object($resql);
        echo "✓ Database query successful. Products count: " . $obj->nb . "\n";
        $db->free($resql);
    } else {
        echo "✗ Database query failed: " . $db->lasterror() . "\n";
    }
} else {
    echo "Database object not available\n";
}

// Test 7: Test GETPOST function
echo "7. Testing GETPOST function...\n";
if (function_exists('GETPOST')) {
    $test_action = GETPOST('action', 'aZ09');
    echo "✓ GETPOST function available. Action parameter: '" . $test_action . "'\n";
} else {
    echo "✗ GETPOST function not available\n";
}

// Test 8: Test basic JSON output
echo "8. Testing JSON output...\n";
$test_response = array(
    'success' => true,
    'message' => 'Debug test completed',
    'timestamp' => date('Y-m-d H:i:s')
);

echo "JSON test: " . json_encode($test_response) . "\n";

echo "=== Debug Test Completed ===\n";
