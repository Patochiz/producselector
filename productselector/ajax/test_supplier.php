<?php
/**
 * Test spécifique pour les commandes fournisseurs
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../../main.inc.php")) $res = @include "../../main.inc.php";
if (!$res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";

// Set JSON header
header('Content-Type: application/json');

if (!$res) {
    echo json_encode(array(
        'success' => false,
        'error' => 'Cannot include main.inc.php'
    ));
    exit;
}

// Test function
function testSupplierProducts()
{
    global $db;
    
    $results = array();
    
    // Test 1: Count total products
    $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."product";
    $sql .= " WHERE entity IN (".getEntity('product').")";
    
    $resql = $db->query($sql);
    if ($resql) {
        $obj = $db->fetch_object($resql);
        $results['total_products'] = $obj->nb;
        $db->free($resql);
    }
    
    // Test 2: Count products for purchase (tobuy=1)
    $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."product";
    $sql .= " WHERE entity IN (".getEntity('product').")";
    $sql .= " AND tobuy = 1";
    
    $resql = $db->query($sql);
    if ($resql) {
        $obj = $db->fetch_object($resql);
        $results['products_for_purchase'] = $obj->nb;
        $db->free($resql);
    }
    
    // Test 3: Sample products with buy/sell status
    $sql = "SELECT rowid, ref, label, tosell, tobuy FROM ".MAIN_DB_PREFIX."product";
    $sql .= " WHERE entity IN (".getEntity('product').")";
    $sql .= " ORDER BY ref ASC LIMIT 5";
    
    $resql = $db->query($sql);
    $sample_products = array();
    if ($resql) {
        while ($obj = $db->fetch_object($resql)) {
            $sample_products[] = array(
                'id' => $obj->rowid,
                'ref' => $obj->ref,
                'label' => $obj->label,
                'tosell' => $obj->tosell,
                'tobuy' => $obj->tobuy
            );
        }
        $db->free($resql);
    }
    $results['sample_products'] = $sample_products;
    
    // Test 4: Test manual call with supplier type
    $action = 'getcategories';
    $type = 'supplier';
    
    // Simulate the AJAX call
    $_POST['action'] = $action;
    $_POST['type'] = $type;
    
    return $results;
}

// Get URL parameters to test different scenarios
$test_type = isset($_GET['type']) ? $_GET['type'] : 'customer';
$test_action = isset($_GET['action']) ? $_GET['action'] : 'info';

$response = array(
    'success' => true,
    'test_type' => $test_type,
    'test_action' => $test_action,
    'results' => testSupplierProducts(),
    'debug' => array(
        'php_version' => phpversion(),
        'dolibarr_loaded' => defined('DOL_DOCUMENT_ROOT'),
        'db_available' => isset($db),
        'user_available' => isset($user),
        'timestamp' => date('Y-m-d H:i:s'),
        'get_params' => $_GET,
        'post_params' => $_POST
    )
);

// Test specific actions
if ($test_action == 'supplier_categories') {
    // Test the actual AJAX call for supplier categories
    require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
    require_once DOL_DOCUMENT_ROOT.'/categories/class/categorie.class.php';
    
    try {
        $categorie = new Categorie($db);
        $tree = $categorie->get_full_arbo('product', 0, 1);
        
        $response['test_categories'] = array(
            'total_categories' => count($tree),
            'sample_categories' => array_slice($tree, 0, 3)
        );
        
        // Test uncategorized count for suppliers
        $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."product as p";
        $sql .= " WHERE p.entity IN (".getEntity('product').")";
        $sql .= " AND p.tobuy = 1";
        $sql .= " AND p.rowid NOT IN (";
        $sql .= "   SELECT DISTINCT cp.fk_product";
        $sql .= "   FROM ".MAIN_DB_PREFIX."categorie_product as cp";
        $sql .= "   INNER JOIN ".MAIN_DB_PREFIX."categorie as c ON c.rowid = cp.fk_categorie";
        $sql .= "   WHERE c.type = 0";
        $sql .= " )";
        
        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            $response['uncategorized_suppliers'] = $obj->nb;
            $db->free($resql);
        }
        
    } catch (Exception $e) {
        $response['error'] = $e->getMessage();
    }
}

echo json_encode($response, JSON_PRETTY_PRINT);
exit;
