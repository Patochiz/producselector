<?php
/* Copyright (C) 2024 Patrick - Version Simplifiée pour Debug */

// Désactiver l'affichage des erreurs pour éviter de polluer le JSON
error_reporting(0);
ini_set('display_errors', 0);

// Capturer toute sortie indésirable
ob_start();

// Set AJAX constants AVANT tout le reste
if (!defined('NOTOKENRENEWAL')) define('NOTOKENRENEWAL', '1');
if (!defined('NOREQUIREMENU')) define('NOREQUIREMENU', '1');
if (!defined('NOREQUIREHTML')) define('NOREQUIREHTML', '1');
if (!defined('NOREQUIREAJAX')) define('NOREQUIREAJAX', '1');

try {
    // Load Dolibarr environment
    $res = 0;
    if (!$res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";
    
    if (!$res) {
        throw new Exception('Cannot include main.inc.php');
    }

    // Nettoyer le buffer avant de commencer
    $unexpected_output = ob_get_clean();

    // Maintenant on peut envoyer les headers JSON
    header('Content-Type: application/json');
    
    // Security checks
    if (!function_exists('isModEnabled') || !isModEnabled('productselector')) {
        echo json_encode(array('success' => false, 'error' => 'Module not enabled'));
        exit;
    }

    if (!isset($user->rights->produit->lire) || !$user->rights->produit->lire) {
        if (!isset($user->rights->service->lire) || !$user->rights->service->lire) {
            echo json_encode(array('success' => false, 'error' => 'Insufficient permissions'));
            exit;
        }
    }

    // Include required classes
    require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
    require_once DOL_DOCUMENT_ROOT.'/categories/class/categorie.class.php';

    // Get parameters
    $action = GETPOST('action', 'aZ09');
    $socid = GETPOST('socid', 'int');
    $type = GETPOST('type', 'alpha'); // 'customer' or 'supplier'
    $search = GETPOST('search', 'alpha');
    $catid = GETPOST('catid', 'int');

    $response = array(
        'success' => false,
        'debug_simple' => array(
            'action' => $action,
            'type' => $type,
            'socid' => $socid,
            'unexpected_output' => $unexpected_output
        )
    );

    if ($action == 'getcategories') {
        // Test simple : récupérer les catégories
        $categorie = new Categorie($db);
        $tree = $categorie->get_full_arbo('product', 0, 1);
        
        $categories = array();
        
        // Compter les produits non catégorisés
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
        
        $uncategorizedCount = 0;
        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            $uncategorizedCount = $obj ? $obj->nb : 0;
            $db->free($resql);
        }
        
        // Ajouter la catégorie spéciale si nécessaire
        if ($uncategorizedCount > 0) {
            $label = ($type == 'supplier') ? "Produits d'achat non catégorisés" : "Produits non catégorisés";
            $categories[] = array(
                'id' => -1,
                'label' => '📂 ' . $label,
                'parent_id' => 0,
                'level' => 0,
                'fullpath' => '',
                'has_products' => true,
                'is_special' => true,
                'product_count' => $uncategorizedCount
            );
        }
        
        // Ajouter les catégories normales
        if (is_array($tree)) {
            foreach ($tree as $cat) {
                $categories[] = array(
                    'id' => $cat['id'],
                    'label' => $cat['label'],
                    'parent_id' => $cat['fk_parent'],
                    'level' => $cat['level'],
                    'fullpath' => $cat['fullpath'],
                    'has_products' => true,
                    'is_special' => false
                );
            }
        }
        
        $response['success'] = true;
        $response['categories'] = $categories;
        $response['debug_simple']['total_categories'] = count($tree);
        $response['debug_simple']['uncategorized_count'] = $uncategorizedCount;
        
    } elseif ($action == 'getproducts') {
        
        $products = array();
        
        if ($catid == -1) {
            // Produits non catégorisés
            $sql = "SELECT p.rowid, p.ref, p.label";
            $sql .= " FROM ".MAIN_DB_PREFIX."product as p";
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
            $sql .= " ORDER BY p.ref ASC LIMIT 10";
            
            $resql = $db->query($sql);
            if ($resql) {
                while ($obj = $db->fetch_object($resql)) {
                    $products[] = array(
                        'id' => $obj->rowid,
                        'ref' => $obj->ref,
                        'label' => $obj->label,
                        'prices' => array(array('label' => 'Standard', 'price' => 0))
                    );
                }
                $db->free($resql);
            }
            
        } elseif ($catid > 0) {
            // Produits d'une catégorie
            $categorie = new Categorie($db);
            $result = $categorie->fetch($catid);
            
            if ($result > 0) {
                $products_list = $categorie->getObjectsInCateg('product', 0, 0, 0, '', 'ASC');
                
                if (is_array($products_list)) {
                    foreach ($products_list as $product_obj) {
                        // Vérifier le type de produit
                        $sql = "SELECT tosell, tobuy FROM ".MAIN_DB_PREFIX."product WHERE rowid = ".(int)$product_obj->id;
                        $resql = $db->query($sql);
                        if ($resql) {
                            $obj = $db->fetch_object($resql);
                            if ($obj) {
                                $isValid = ($type == 'supplier') ? ($obj->tobuy == 1) : ($obj->tosell == 1);
                                if ($isValid) {
                                    $products[] = array(
                                        'id' => $product_obj->id,
                                        'ref' => $product_obj->ref,
                                        'label' => $product_obj->label,
                                        'prices' => array(array('label' => 'Standard', 'price' => 0))
                                    );
                                }
                            }
                            $db->free($resql);
                        }
                    }
                }
            }
        }
        
        $response['success'] = true;
        $response['products'] = $products;
        $response['debug_simple']['catid'] = $catid;
        $response['debug_simple']['products_found'] = count($products);
        
    } elseif ($action == 'search') {
        
        if (strlen($search) >= 2) {
            $sql = "SELECT p.rowid, p.ref, p.label FROM ".MAIN_DB_PREFIX."product as p";
            $sql .= " WHERE p.entity IN (".getEntity('product').")";
            $sql .= " AND (p.ref LIKE '%".$db->escape($search)."%' OR p.label LIKE '%".$db->escape($search)."%')";
            if ($type == 'supplier') {
                $sql .= " AND p.tobuy = 1";
            } else {
                $sql .= " AND p.tosell = 1";
            }
            $sql .= " ORDER BY p.ref ASC LIMIT 10";
            
            $products = array();
            $resql = $db->query($sql);
            if ($resql) {
                while ($obj = $db->fetch_object($resql)) {
                    $products[] = array(
                        'id' => $obj->rowid,
                        'ref' => $obj->ref,
                        'label' => $obj->label,
                        'prices' => array(array('label' => 'Standard', 'price' => 0))
                    );
                }
                $db->free($resql);
            }
            
            $response['success'] = true;
            $response['products'] = $products;
        } else {
            $response['success'] = true;
            $response['products'] = array();
        }
        
        $response['debug_simple']['search_term'] = $search;
        
    } else {
        $response['error'] = 'Invalid action: ' . $action;
    }

} catch (Exception $e) {
    // Nettoyer le buffer en cas d'erreur
    ob_clean();
    header('Content-Type: application/json');
    
    $response = array(
        'success' => false,
        'error' => $e->getMessage(),
        'debug_simple' => array(
            'exception' => true,
            'file' => $e->getFile(),
            'line' => $e->getLine()
        )
    );
}

echo json_encode($response);
exit;
