<?php
/**
 * Test file to verify buy/sell product filtering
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
function testProductFiltering()
{
    global $db;
    
    $results = array();
    
    // Test 1: Count products for sale
    $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."product";
    $sql .= " WHERE entity IN (".getEntity('product').")";
    $sql .= " AND tosell = 1";
    
    $resql = $db->query($sql);
    if ($resql) {
        $obj = $db->fetch_object($resql);
        $results['products_for_sale'] = $obj->nb;
        $db->free($resql);
    } else {
        $results['products_for_sale'] = 'Error: ' . $db->lasterror();
    }
    
    // Test 2: Count products for purchase
    $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."product";
    $sql .= " WHERE entity IN (".getEntity('product').")";
    $sql .= " AND tobuy = 1";
    
    $resql = $db->query($sql);
    if ($resql) {
        $obj = $db->fetch_object($resql);
        $results['products_for_purchase'] = $obj->nb;
        $db->free($resql);
    } else {
        $results['products_for_purchase'] = 'Error: ' . $db->lasterror();
    }
    
    // Test 3: Count uncategorized products for sale
    $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."product as p";
    $sql .= " WHERE p.entity IN (".getEntity('product').")";
    $sql .= " AND p.tosell = 1";
    $sql .= " AND p.rowid NOT IN (";
    $sql .= "   SELECT DISTINCT cp.fk_product";
    $sql .= "   FROM ".MAIN_DB_PREFIX."categorie_product as cp";
    $sql .= "   INNER JOIN ".MAIN_DB_PREFIX."categorie as c ON c.rowid = cp.fk_categorie";
    $sql .= "   WHERE c.type = 0";
    $sql .= " )";
    
    $resql = $db->query($sql);
    if ($resql) {
        $obj = $db->fetch_object($resql);
        $results['uncategorized_for_sale'] = $obj->nb;
        $db->free($resql);
    } else {
        $results['uncategorized_for_sale'] = 'Error: ' . $db->lasterror();
    }
    
    // Test 4: Count uncategorized products for purchase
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
        $results['uncategorized_for_purchase'] = $obj->nb;
        $db->free($resql);
    } else {
        $results['uncategorized_for_purchase'] = 'Error: ' . $db->lasterror();
    }
    
    // Test 5: Sample products with their buy/sell status
    $sql = "SELECT rowid, ref, label, tosell, tobuy FROM ".MAIN_DB_PREFIX."product";
    $sql .= " WHERE entity IN (".getEntity('product').")";
    $sql .= " ORDER BY ref ASC LIMIT 10";
    
    $resql = $db->query($sql);
    $sample_products = array();
    if ($resql) {
        while ($obj = $db->fetch_object($resql)) {
            $sample_products[] = array(
                'id' => $obj->rowid,
                'ref' => $obj->ref,
                'label' => $obj->label,
                'tosell' => $obj->tosell,
                'tobuy' => $obj->tobuy,
                'status' => 
                    ($obj->tosell && $obj->tobuy) ? 'Vente et Achat' :
                    ($obj->tosell ? 'Vente seulement' :
                    ($obj->tobuy ? 'Achat seulement' : 'Ni vente ni achat'))
            );
        }
        $db->free($resql);
    }
    $results['sample_products'] = $sample_products;
    
    return $results;
}

// Basic response
$response = array(
    'success' => true,
    'message' => 'Product filtering test',
    'results' => testProductFiltering(),
    'debug' => array(
        'php_version' => phpversion(),
        'dolibarr_loaded' => defined('DOL_DOCUMENT_ROOT'),
        'db_available' => isset($db),
        'user_available' => isset($user),
        'timestamp' => date('Y-m-d H:i:s')
    )
);

echo json_encode($response, JSON_PRETTY_PRINT);
exit;
