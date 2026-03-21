<?php
/**
 * Test spécifique pour get_products.php
 */

// Headers pour forcer JSON et éviter les problèmes
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Capturer toute sortie non désirée
ob_start();

$response = array(
    'test' => 'get_products_debug',
    'timestamp' => date('Y-m-d H:i:s'),
    'results' => array()
);

try {
    // Test 1: Appel direct getcategories customer
    $response['results']['test1'] = testAjaxCall('getcategories', 'customer');
    
    // Test 2: Appel direct getcategories supplier  
    $response['results']['test2'] = testAjaxCall('getcategories', 'supplier');
    
    // Test 3: Appel direct getproducts catégorie 1
    $response['results']['test3'] = testAjaxCall('getproducts', 'customer', array('catid' => 1));
    
    // Test 4: Appel direct search
    $response['results']['test4'] = testAjaxCall('search', 'supplier', array('search' => 'test'));
    
    $response['success'] = true;
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
    $response['trace'] = $e->getTraceAsString();
}

// Vérifier s'il y a eu des sorties indésirables
$unexpected_output = ob_get_clean();
if (!empty($unexpected_output)) {
    $response['unexpected_output'] = $unexpected_output;
}

echo json_encode($response, JSON_PRETTY_PRINT);
exit;

function testAjaxCall($action, $type, $extra_params = array()) {
    $test_result = array(
        'action' => $action,
        'type' => $type,
        'params' => $extra_params
    );
    
    try {
        // Simuler les paramètres POST
        $_POST = array();
        $_POST['action'] = $action;
        $_POST['type'] = $type;
        $_POST['token'] = '';
        
        foreach ($extra_params as $key => $value) {
            $_POST[$key] = $value;
        }
        
        // Capturer la sortie du script get_products.php
        ob_start();
        
        // Inclure le script (mais ne pas l'exécuter directement pour éviter les conflits)
        $get_products_content = file_get_contents('get_products.php');
        
        // Exécuter juste la logique sans les headers
        $mockResult = executeMockAjax($action, $type, $extra_params);
        
        $output = ob_get_clean();
        
        $test_result['success'] = true;
        $test_result['mock_result'] = $mockResult;
        if (!empty($output)) {
            $test_result['unexpected_output'] = $output;
        }
        
    } catch (Exception $e) {
        $test_result['success'] = false;
        $test_result['error'] = $e->getMessage();
    }
    
    return $test_result;
}

function executeMockAjax($action, $type, $extra_params) {
    // Au lieu d'inclure directement get_products.php, on va reproduire la logique principale
    
    // Load Dolibarr environment
    $res = 0;
    if (!$res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";
    if (!$res) {
        throw new Exception('Cannot include main.inc.php');
    }
    
    require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
    require_once DOL_DOCUMENT_ROOT.'/categories/class/categorie.class.php';
    
    global $db, $user, $conf, $langs;
    
    // Simuler GETPOST
    $mock_getpost = function($param, $type_check = '') use ($action, $type, $extra_params) {
        if ($param == 'action') return $action;
        if ($param == 'type') return $type;
        if (isset($extra_params[$param])) return $extra_params[$param];
        return '';
    };
    
    $result = array('mock' => true, 'action' => $action, 'type' => $type);
    
    if ($action == 'getcategories') {
        // Test simple de récupération des catégories
        $categorie = new Categorie($db);
        $tree = $categorie->get_full_arbo('product', 0, 1);
        
        $result['categories_count'] = count($tree);
        $result['sample_categories'] = array_slice($tree, 0, 3);
        
        // Test produits non catégorisés
        $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."product as p";
        $sql .= " WHERE p.entity IN (".getEntity('product').")";
        if ($type == 'supplier') {
            $sql .= " AND p.tobuy = 1";
        } else {
            $sql .= " AND p.tosell = 1";
        }
        $sql .= " AND p.rowid NOT IN (";
        $sql .= "   SELECT DISTINCT cp.fk_product";
        $sql .= "   FROM ".MAIN_DB_PREFIX."categorie_product as cp";
        $sql .= "   INNER JOIN ".MAIN_DB_PREFIX."categorie as c ON c.rowid = cp.fk_categorie";
        $sql .= "   WHERE c.type = 0";
        $sql .= " )";
        
        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            $result['uncategorized_count'] = $obj->nb;
            $db->free($resql);
        }
        
    } elseif ($action == 'getproducts') {
        $catid = isset($extra_params['catid']) ? (int)$extra_params['catid'] : 1;
        
        if ($catid > 0) {
            $categorie = new Categorie($db);
            $categorie->fetch($catid);
            
            $products_list = $categorie->getObjectsInCateg('product', 0, 0, 0, '', 'ASC');
            $result['raw_products_count'] = count($products_list);
            
            // Compter les produits valides pour ce type
            $valid_count = 0;
            if (is_array($products_list)) {
                foreach ($products_list as $product_obj) {
                    // Vérifier si le produit est valide pour ce type
                    $sql = "SELECT tosell, tobuy FROM ".MAIN_DB_PREFIX."product WHERE rowid = ".(int)$product_obj->id;
                    $resql = $db->query($sql);
                    if ($resql) {
                        $obj = $db->fetch_object($resql);
                        if ($obj) {
                            $isValid = ($type == 'supplier') ? ($obj->tobuy == 1) : ($obj->tosell == 1);
                            if ($isValid) $valid_count++;
                        }
                        $db->free($resql);
                    }
                }
            }
            $result['valid_products_count'] = $valid_count;
        }
        
    } elseif ($action == 'search') {
        $search = isset($extra_params['search']) ? $extra_params['search'] : 'test';
        
        $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."product as p";
        $sql .= " WHERE p.entity IN (".getEntity('product').")";
        $sql .= " AND (p.ref LIKE '%".$db->escape($search)."%' OR p.label LIKE '%".$db->escape($search)."%')";
        if ($type == 'supplier') {
            $sql .= " AND p.tobuy = 1";
        } else {
            $sql .= " AND p.tosell = 1";
        }
        
        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            $result['search_results_count'] = $obj->nb;
            $db->free($resql);
        }
    }
    
    return $result;
}
