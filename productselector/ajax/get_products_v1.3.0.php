<?php
/* Copyright (C) 2024 Patrick
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    productselector/ajax/get_products.php
 * \brief   Ajax file to get products by categories with price levels - ENHANCED VERSION v1.3.0
 * 
 * CORRECTIONS v1.3.0 :
 * - Gestion "aucun prix configuré" avec messages explicites
 * - Amélioration affichage des prix fournisseurs (nom, référence, délai)
 * - Priorisation du fournisseur du document
 * - Support produits sans prix (sélection quand même possible)
 */

// Error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set AJAX constants
define('NOTOKENRENEWAL', '1');
define('NOREQUIREMENU', '1');
define('NOREQUIREHTML', '1');
define('NOREQUIREAJAX', '1');

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../../main.inc.php")) $res = @include "../../main.inc.php";
if (!$res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";
if (!$res) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(array('success' => false, 'error' => 'Cannot include main.inc.php'));
    exit;
}

// Check if we have the basic objects
if (!isset($db) || !isset($user) || !isset($conf)) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(array('success' => false, 'error' => 'Dolibarr environment not properly loaded'));
    exit;
}

// Security checks
if (!function_exists('isModEnabled') || !isModEnabled('productselector')) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(array('success' => false, 'error' => 'Module not enabled'));
    exit;
}

if (!isset($user->rights->produit->lire) || !$user->rights->produit->lire) {
    if (!isset($user->rights->service->lire) || !$user->rights->service->lire) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(array('success' => false, 'error' => 'Insufficient permissions'));
        exit;
    }
}

// Include required classes
try {
    require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
    require_once DOL_DOCUMENT_ROOT.'/categories/class/categorie.class.php';
    if (file_exists(DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.product.class.php')) {
        require_once DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.product.class.php';
    }
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(array('success' => false, 'error' => 'Cannot load required classes: ' . $e->getMessage()));
    exit;
}

// Get parameters
$action = GETPOST('action', 'aZ09');
$socid = GETPOST('socid', 'int');
$type = GETPOST('type', 'alpha'); // 'customer' or 'supplier'
$search = GETPOST('search', 'alpha');

// Set JSON header
header('Content-Type: application/json');

$response = array();

// DEBUG: Add debug info
$debug_info = array(
    'action' => $action,
    'type' => $type,
    'socid' => $socid,
    'search' => $search,
    'timestamp' => date('Y-m-d H:i:s'),
    'version' => '1.3.0'
);

try {
    switch ($action) {
        case 'getcategories':
            $response = handleGetCategories($type);
            break;
            
        case 'getproducts':
            $catid = GETPOST('catid', 'int');
            $response = handleGetProducts($catid, $socid, $type);
            break;
            
        case 'search':
            $response = handleSearch($search, $socid, $type);
            break;
            
        default:
            $response = array('success' => false, 'error' => 'Invalid action: ' . $action);
    }
    
    // Add debug info to response
    $response['debug'] = $debug_info;
    
} catch (Exception $e) {
    $response = array(
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
        'debug' => $debug_info
    );
}

echo json_encode($response);
exit;

/**
 * Handle get categories request
 */
function handleGetCategories($type = 'customer')
{
    global $db, $langs;
    
    try {
        $debug = array(
            'function' => 'handleGetCategories',
            'type_received' => $type
        );
        
        $categorie = new Categorie($db);
        $tree = $categorie->get_full_arbo('product', 0, 1);
        
        $debug['total_categories_found'] = count($tree);
        
        $categories = array();
        
        // Add special category for uncategorized products first
        $uncategorizedCount = getUncategorizedProductsCount($type);
        $debug['uncategorized_count'] = $uncategorizedCount;
        
        if ($uncategorizedCount > 0) {
            $label = $langs ? $langs->trans("UncategorizedProducts") : "Produits non catégorisés";
            if ($type == 'supplier') {
                $label = $langs ? $langs->trans("UncategorizedPurchaseProducts") : "Produits d'achat non catégorisés";
            }
            
            $categories[] = array(
                'id' => -1, // Special ID for uncategorized
                'label' => $label,
                'parent_id' => 0,
                'level' => 0,
                'fullpath' => '',
                'has_products' => true,
                'is_special' => true,
                'product_count' => $uncategorizedCount
            );
        }
        
        // Add regular categories - TOUTES les catégories, le filtrage se fait sur les produits
        if (is_array($tree)) {
            foreach ($tree as $cat) {
                $categories[] = array(
                    'id' => $cat['id'],
                    'label' => $cat['label'],
                    'parent_id' => $cat['fk_parent'],
                    'level' => $cat['level'],
                    'fullpath' => $cat['fullpath'],
                    'has_products' => hasProducts($cat['id']), // Pas de filtrage par type ici
                    'is_special' => false
                );
            }
        }
        
        $debug['total_categories_returned'] = count($categories);
        
        return array(
            'success' => true,
            'categories' => $categories,
            'type' => $type,
            'debug_categories' => $debug
        );
        
    } catch (Exception $e) {
        return array(
            'success' => false,
            'error' => 'Error loading categories: ' . $e->getMessage(),
            'debug_categories' => isset($debug) ? $debug : array()
        );
    }
}

/**
 * Handle get products request
 */
function handleGetProducts($catid, $socid, $type)
{
    global $db;
    
    try {
        $debug = array(
            'function' => 'handleGetProducts',
            'catid' => $catid,
            'type_received' => $type,
            'socid' => $socid
        );
        
        $products = array();
        
        if ($catid == -1) {
            // Special case: uncategorized products
            $debug['handling'] = 'uncategorized_products';
            $products = getUncategorizedProducts($socid, $type);
        } else {
            // Regular category
            if ($catid <= 0) {
                return array('success' => false, 'error' => 'Invalid category ID');
            }
            
            $debug['handling'] = 'regular_category';
            
            $categorie = new Categorie($db);
            $result = $categorie->fetch($catid);
            if ($result <= 0) {
                return array('success' => false, 'error' => 'Category not found');
            }
            
            $debug['category_name'] = $categorie->label;
            
            // Get products in this category
            $products_list = $categorie->getObjectsInCateg('product', 0, 0, 0, '', 'ASC');
            $debug['raw_products_in_category'] = count($products_list);
            
            if (is_array($products_list)) {
                $validCount = 0;
                foreach ($products_list as $product_obj) {
                    // Le filtrage par type se fait ICI, sur les produits
                    $isValid = isProductValidForType($product_obj->id, $type);
                    if ($isValid) {
                        $validCount++;
                        $productData = getProductDataEnhanced($product_obj->id, $socid, $type);
                        if ($productData) {
                            $products[] = $productData;
                        }
                    }
                }
                $debug['valid_products_after_filter'] = $validCount;
                $debug['final_products_returned'] = count($products);
            }
        }
        
        return array(
            'success' => true,
            'products' => $products,
            'type' => $type,
            'debug_products' => $debug
        );
        
    } catch (Exception $e) {
        return array(
            'success' => false,
            'error' => 'Error loading products: ' . $e->getMessage(),
            'debug_products' => isset($debug) ? $debug : array()
        );
    }
}

/**
 * Handle search request
 */
function handleSearch($search, $socid, $type)
{
    global $db;
    
    if (strlen($search) < 2) {
        return array('success' => true, 'products' => array());
    }
    
    try {
        $debug = array(
            'function' => 'handleSearch',
            'search_term' => $search,
            'type_received' => $type
        );
        
        $search = $db->escape($search);
        
        // CORRECTION v1.3.0: Inclure TOUS les produits (même sans prix) dans la recherche
        $sql = "SELECT p.rowid, p.ref, p.label, p.description, p.fk_product_type, p.fk_unit";
        $sql .= " FROM ".MAIN_DB_PREFIX."product as p";
        $sql .= " WHERE p.entity IN (".getEntity('product').")";
        $sql .= " AND (p.ref LIKE '%".$search."%'";
        $sql .= " OR p.label LIKE '%".$search."%')";
        
        // Filter by type (buy/sell)
        if ($type == 'supplier') {
            $sql .= " AND p.tobuy = 1";
            $debug['sql_filter'] = 'tobuy = 1';
        } else {
            $sql .= " AND p.tosell = 1";
            $debug['sql_filter'] = 'tosell = 1';
        }
        
        $sql .= " ORDER BY p.ref ASC";
        $sql .= " LIMIT 50";
        
        $debug['final_sql'] = $sql;
        
        $resql = $db->query($sql);
        
        $products = array();
        if ($resql) {
            while ($obj = $db->fetch_object($resql)) {
                $productData = getProductDataFromObjectEnhanced($obj, $socid, $type);
                if ($productData) {
                    $products[] = $productData;
                }
            }
            $db->free($resql);
        } else {
            $debug['sql_error'] = $db->lasterror();
            throw new Exception('Database query failed: ' . $db->lasterror());
        }
        
        $debug['products_found'] = count($products);
        
        return array(
            'success' => true,
            'products' => $products,
            'type' => $type,
            'debug_search' => $debug
        );
        
    } catch (Exception $e) {
        return array(
            'success' => false,
            'error' => 'Search error: ' . $e->getMessage(),
            'debug_search' => isset($debug) ? $debug : array()
        );
    }
}

/**
 * Check if product is valid for the given type (customer/supplier)
 */
function isProductValidForType($productId, $type)
{
    global $db;
    
    try {
        $sql = "SELECT tosell, tobuy FROM ".MAIN_DB_PREFIX."product";
        $sql .= " WHERE rowid = ".(int)$productId;
        
        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            if ($obj) {
                $result = ($type == 'supplier') ? ($obj->tobuy == 1) : ($obj->tosell == 1);
                $db->free($resql);
                return $result;
            }
            $db->free($resql);
        }
    } catch (Exception $e) {
        // Return false on error
    }
    
    return false;
}

/**
 * Get count of uncategorized products
 */
function getUncategorizedProductsCount($type = 'customer')
{
    global $db;
    
    try {
        $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."product as p";
        $sql .= " WHERE p.entity IN (".getEntity('product').")";
        
        // Filter by type (buy/sell)
        if ($type == 'supplier') {
            $sql .= " AND p.tobuy = 1";
        } else {
            $sql .= " AND p.tosell = 1";
        }
        
        $sql .= " AND p.rowid NOT IN (";
        $sql .= "   SELECT DISTINCT cp.fk_product";
        $sql .= "   FROM ".MAIN_DB_PREFIX."categorie_product as cp";
        $sql .= "   INNER JOIN ".MAIN_DB_PREFIX."categorie as c ON c.rowid = cp.fk_categorie";
        $sql .= "   WHERE c.type = 0"; // 0 = product category
        $sql .= " )";
        
        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            $result = $obj ? $obj->nb : 0;
            $db->free($resql);
            return $result;
        }
    } catch (Exception $e) {
        // Return 0 on error
    }
    
    return 0;
}

/**
 * Get uncategorized products
 */
function getUncategorizedProducts($socid, $type)
{
    global $db;
    
    $products = array();
    
    try {
        $sql = "SELECT p.rowid, p.ref, p.label, p.description, p.fk_product_type, p.fk_unit";
        $sql .= " FROM ".MAIN_DB_PREFIX."product as p";
        $sql .= " WHERE p.entity IN (".getEntity('product').")";
        
        // Filter by type (buy/sell)
        if ($type == 'supplier') {
            $sql .= " AND p.tobuy = 1";
        } else {
            $sql .= " AND p.tosell = 1";
        }
        
        $sql .= " AND p.rowid NOT IN (";
        $sql .= "   SELECT DISTINCT cp.fk_product";
        $sql .= "   FROM ".MAIN_DB_PREFIX."categorie_product as cp";
        $sql .= "   INNER JOIN ".MAIN_DB_PREFIX."categorie as c ON c.rowid = cp.fk_categorie";
        $sql .= "   WHERE c.type = 0"; // 0 = product category
        $sql .= " )";
        $sql .= " ORDER BY p.ref ASC";
        
        $resql = $db->query($sql);
        if ($resql) {
            while ($obj = $db->fetch_object($resql)) {
                $productData = getProductDataFromObjectEnhanced($obj, $socid, $type);
                if ($productData) {
                    $products[] = $productData;
                }
            }
            $db->free($resql);
        }
    } catch (Exception $e) {
        // Return empty array on error
    }
    
    return $products;
}

/**
 * FONCTION CORRIGÉE v1.3.0: Get product data avec gestion "aucun prix"
 */
function getProductDataEnhanced($productId, $socid, $type)
{
    global $db;
    
    try {
        $prod = new Product($db);
        $result = $prod->fetch($productId);
        if ($result <= 0) return null;
        
        // Double-check product type validity
        if (!isProductValidForType($productId, $type)) {
            return null;
        }
        
        // Get stock
        $stock = null;
        if (isModEnabled('stock')) {
            $prod->load_stock('warehouseopen');
            $stock = $prod->stock_reel;
        }
        
        $product_data = array(
            'id' => $prod->id,
            'ref' => $prod->ref,
            'label' => $prod->label,
            'description' => $prod->description,
            'type' => $prod->type,
            'stock' => $stock,
            'unit' => '',
            'prices' => array(),
            'valid_for' => $type,
            'has_price' => false  // NOUVEAU v1.3.0: Indicateur de prix disponible
        );
        
        // Get unit label
        if (!empty($prod->fk_unit)) {
            $product_data['unit'] = getUnitLabel($prod->fk_unit);
        }
        
        // CORRECTION v1.3.0: Get prices avec gestion "aucun prix"
        if ($type == 'supplier') {
            $product_data['prices'] = getSupplierPricesEnhanced($prod->id, $socid);
        } else {
            $product_data['prices'] = getCustomerPricesEnhanced($prod, $socid);
        }
        
        // NOUVEAU v1.3.0: Marquer si le produit a des prix valides
        $product_data['has_price'] = hasValidPrices($product_data['prices']);
        
        return $product_data;
        
    } catch (Exception $e) {
        return null;
    }
}

/**
 * FONCTION CORRIGÉE v1.3.0: Get product data from database object
 */
function getProductDataFromObjectEnhanced($obj, $socid, $type)
{
    global $db;
    
    try {
        $prod = new Product($db);
        $result = $prod->fetch($obj->rowid);
        if ($result <= 0) return null;
        
        // Get stock
        $stock = null;
        if (isModEnabled('stock')) {
            $prod->load_stock('warehouseopen');
            $stock = $prod->stock_reel;
        }
        
        $product_data = array(
            'id' => $obj->rowid,
            'ref' => $obj->ref,
            'label' => $obj->label,
            'description' => $obj->description,
            'type' => $obj->fk_product_type,
            'stock' => $stock,
            'unit' => '',
            'prices' => array(),
            'valid_for' => $type,
            'has_price' => false  // NOUVEAU v1.3.0
        );
        
        // Get unit label
        if (!empty($obj->fk_unit)) {
            $product_data['unit'] = getUnitLabel($obj->fk_unit);
        }
        
        // CORRECTION v1.3.0: Get prices avec gestion "aucun prix"
        if ($type == 'supplier') {
            $product_data['prices'] = getSupplierPricesEnhanced($obj->rowid, $socid);
        } else {
            $product_data['prices'] = getCustomerPricesEnhanced($prod, $socid);
        }
        
        // NOUVEAU v1.3.0: Marquer si le produit a des prix valides
        $product_data['has_price'] = hasValidPrices($product_data['prices']);
        
        return $product_data;
        
    } catch (Exception $e) {
        return null;
    }
}

/**
 * NOUVELLE FONCTION v1.3.0: Vérifier si le tableau de prix contient des prix valides
 */
function hasValidPrices($prices)
{
    if (empty($prices)) return false;
    
    foreach ($prices as $price) {
        if (!isset($price['is_no_price']) || !$price['is_no_price']) {
            return true;
        }
    }
    
    return false;
}

/**
 * Check if category has products (without type filtering for categories display)
 */
function hasProducts($catid)
{
    global $db;
    
    try {
        $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."categorie_product";
        $sql .= " WHERE fk_categorie = ".(int)$catid;
        
        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            $result = ($obj && $obj->nb > 0);
            $db->free($resql);
            return $result;
        }
    } catch (Exception $e) {
        // In case of error, assume no products
    }
    
    return false;
}

/**
 * Get unit label
 */
function getUnitLabel($unit_id)
{
    global $db, $langs;
    
    if (empty($unit_id)) return '';
    
    try {
        $sql = "SELECT short_label FROM ".MAIN_DB_PREFIX."c_units WHERE rowid = ".(int)$unit_id;
        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            if ($obj) {
                $result = $langs->trans($obj->short_label);
                $db->free($resql);
                return $result;
            }
            $db->free($resql);
        }
    } catch (Exception $e) {
        // Return empty string on error
    }
    
    return '';
}

/**
 * NOUVELLE FONCTION v1.3.0: Get customer prices avec gestion "aucun prix"
 */
function getCustomerPricesEnhanced($product, $socid = 0)
{
    global $db, $conf, $langs;
    
    $prices = array();
    
    try {
        // Vérifier si le produit a un prix de base valide
        $hasValidPrice = ($product->price > 0 || $product->price_ttc > 0);
        
        if ($hasValidPrice) {
            // Prix standard
            $base_price = array(
                'type' => 'standard',
                'qty_min' => 1,
                'qty_max' => null,
                'price' => (float)$product->price,
                'price_ttc' => (float)$product->price_ttc,
                'tva_tx' => (float)$product->tva_tx,
                'discount' => 0,
                'label' => $langs ? $langs->trans("StandardPrice") : 'Standard',
                'is_no_price' => false
            );
            
            // Check for multiprices
            if (!empty($conf->global->PRODUIT_MULTIPRICES) && !empty($socid)) {
                try {
                    require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
                    $soc = new Societe($db);
                    $result = $soc->fetch($socid);
                    
                    if ($result > 0) {
                        $price_level = $soc->price_level ? $soc->price_level : 1;
                        
                        if (isset($product->multiprices[$price_level])) {
                            $base_price['price'] = (float)$product->multiprices[$price_level];
                            $base_price['price_ttc'] = (float)$product->multiprices_ttc[$price_level];
                            $base_price['tva_tx'] = (float)$product->multiprices_tva_tx[$price_level];
                        }
                    }
                } catch (Exception $e) {
                    // Continue with standard price
                }
            }
            
            $prices[] = $base_price;
            
            // Get quantity prices
            try {
                $sql = "SELECT rowid, quantity, price, price_ttc, remise_percent, price_base_type";
                $sql .= " FROM ".MAIN_DB_PREFIX."product_price_by_qty";
                $sql .= " WHERE fk_product_price = (";
                $sql .= " SELECT rowid FROM ".MAIN_DB_PREFIX."product_price";
                $sql .= " WHERE fk_product = ".(int)$product->id;
                $sql .= " ORDER BY date_price DESC LIMIT 1";
                $sql .= ")";
                $sql .= " ORDER BY quantity ASC";
                
                $resql = $db->query($sql);
                if ($resql) {
                    while ($obj = $db->fetch_object($resql)) {
                        $prices[] = array(
                            'type' => 'quantity',
                            'qty_min' => (int)$obj->quantity,
                            'qty_max' => null,
                            'price' => (float)$obj->price,
                            'price_ttc' => (float)$obj->price_ttc,
                            'tva_tx' => (float)$product->tva_tx,
                            'discount' => (float)$obj->remise_percent,
                            'label' => 'À partir de '.$obj->quantity.' unités',
                            'is_no_price' => false
                        );
                    }
                    $db->free($resql);
                }
            } catch (Exception $e) {
                // Continue without quantity prices
            }
            
            // Get customer specific prices if socid provided
            if (!empty($socid)) {
                try {
                    $sql = "SELECT pp.price, pp.price_ttc, pp.price_min, pp.price_min_ttc,";
                    $sql .= " pp.price_base_type, pp.tva_tx, pp.default_vat_code, pp.recuperableonly,";
                    $sql .= " pp.localtax1_tx, pp.localtax2_tx, pp.localtax1_type, pp.localtax2_type";
                    $sql .= " FROM ".MAIN_DB_PREFIX."product_customer_price as pp";
                    $sql .= " WHERE pp.fk_product = ".(int)$product->id;
                    $sql .= " AND pp.fk_soc = ".(int)$socid;
                    $sql .= " ORDER BY pp.rowid DESC LIMIT 1";
                    
                    $resql = $db->query($sql);
                    if ($resql) {
                        if ($obj = $db->fetch_object($resql)) {
                            // Add specific customer price at the beginning
                            array_unshift($prices, array(
                                'type' => 'customer',
                                'qty_min' => 1,
                                'qty_max' => null,
                                'price' => (float)$obj->price,
                                'price_ttc' => (float)$obj->price_ttc,
                                'tva_tx' => (float)$obj->tva_tx,
                                'discount' => 0,
                                'label' => 'Prix client spécifique',
                                'is_no_price' => false
                            ));
                        }
                        $db->free($resql);
                    }
                } catch (Exception $e) {
                    // Continue without customer specific prices
                }
            }
            
        } else {
            // NOUVEAU v1.3.0: Aucun prix configuré
            $noPriceLabel = $langs ? 
                $langs->trans("NoSalePriceConfigured") : 
                "Aucun prix de vente configuré";
            
            $prices[] = array(
                'type' => 'no_price',
                'qty_min' => 1,
                'qty_max' => null,
                'price' => 0,
                'price_ttc' => 0,
                'tva_tx' => 0,
                'discount' => 0,
                'label' => $noPriceLabel,
                'is_no_price' => true
            );
        }
        
    } catch (Exception $e) {
        // En cas d'erreur, retourner un message d'erreur
        $prices[] = array(
            'type' => 'error',
            'qty_min' => 1,
            'qty_max' => null,
            'price' => 0,
            'price_ttc' => 0,
            'tva_tx' => 0,
            'discount' => 0,
            'label' => 'Erreur : ' . $e->getMessage(),
            'is_no_price' => true
        );
    }
    
    return $prices;
}

/**
 * NOUVELLE FONCTION v1.3.0: Get supplier prices avec gestion améliorée
 */
function getSupplierPricesEnhanced($product_id, $socid = 0)
{
    global $db, $langs;
    
    $prices = array();
    
    try {
        // CORRECTION v1.3.0: Requête améliorée avec plus d'infos fournisseur
        $sql = "SELECT pfp.rowid, pfp.ref_fourn, pfp.quantity, pfp.unitprice, pfp.price,";
        $sql .= " pfp.remise_percent, pfp.tva_tx, pfp.fk_soc, pfp.delivery_time_days,";
        $sql .= " s.nom as supplier_name, s.code_compta_fournisseur";
        $sql .= " FROM ".MAIN_DB_PREFIX."product_fournisseur_price as pfp";
        $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."societe as s ON s.rowid = pfp.fk_soc";
        $sql .= " WHERE pfp.fk_product = ".(int)$product_id;
        $sql .= " AND pfp.entity IN (".getEntity('product').")";
        
        // AMÉLIORATION v1.3.0: Prioriser le fournisseur du document
        $orderBy = "ORDER BY ";
        if (!empty($socid)) {
            $orderBy .= "(CASE WHEN pfp.fk_soc = ".(int)$socid." THEN 0 ELSE 1 END), ";
        }
        $orderBy .= "pfp.fk_soc, pfp.quantity ASC";
        
        $sql .= " " . $orderBy;
        
        $resql = $db->query($sql);
        if ($resql) {
            $last_supplier = 0;
            $supplier_prices = array();
            $document_supplier_found = false;
            
            while ($obj = $db->fetch_object($resql)) {
                if ($last_supplier != $obj->fk_soc && $last_supplier != 0) {
                    // Process previous supplier's prices
                    $processedPrices = processSupplierPricesEnhanced($supplier_prices, $socid);
                    $prices = array_merge($prices, $processedPrices);
                    $supplier_prices = array();
                }
                
                $supplier_prices[] = $obj;
                $last_supplier = $obj->fk_soc;
                
                // Marquer si on a trouvé le fournisseur du document
                if (!empty($socid) && $obj->fk_soc == $socid) {
                    $document_supplier_found = true;
                }
            }
            
            // Process last supplier's prices
            if (count($supplier_prices) > 0) {
                $processedPrices = processSupplierPricesEnhanced($supplier_prices, $socid);
                $prices = array_merge($prices, $processedPrices);
            }
            
            $db->free($resql);
            
            // NOUVEAU v1.3.0: Si aucun prix trouvé, ajouter un message explicite
            if (empty($prices)) {
                $noPriceLabel = $langs ? 
                    $langs->trans("NoSupplierPriceConfigured") : 
                    "Aucun prix d'achat configuré";
                
                $prices[] = array(
                    'type' => 'no_price',
                    'qty_min' => 1,
                    'qty_max' => null,
                    'price' => 0,
                    'price_ttc' => 0,
                    'tva_tx' => 0,
                    'discount' => 0,
                    'ref_fourn' => '',
                    'supplier_id' => 0,
                    'supplier_name' => '',
                    'label' => $noPriceLabel,
                    'is_no_price' => true,
                    'is_document_supplier' => false
                );
            }
        } else {
            // En cas d'erreur SQL, retourner un message d'erreur
            $prices[] = array(
                'type' => 'error',
                'qty_min' => 1,
                'qty_max' => null,
                'price' => 0,
                'price_ttc' => 0,
                'tva_tx' => 0,
                'discount' => 0,
                'ref_fourn' => '',
                'supplier_id' => 0,
                'supplier_name' => '',
                'label' => 'Erreur lors de la récupération des prix',
                'is_no_price' => true,
                'is_document_supplier' => false
            );
        }
        
    } catch (Exception $e) {
        // En cas d'exception, retourner un message d'erreur
        $prices[] = array(
            'type' => 'error',
            'qty_min' => 1,
            'qty_max' => null,
            'price' => 0,
            'price_ttc' => 0,
            'tva_tx' => 0,
            'discount' => 0,
            'ref_fourn' => '',
            'supplier_id' => 0,
            'supplier_name' => '',
            'label' => 'Erreur : ' . $e->getMessage(),
            'is_no_price' => true,
            'is_document_supplier' => false
        );
    }
    
    return $prices;
}

/**
 * NOUVELLE FONCTION v1.3.0: Process supplier prices avec affichage amélioré
 */
function processSupplierPricesEnhanced($supplier_prices, $socid = 0)
{
    global $langs;
    
    $prices = array();
    
    try {
        foreach ($supplier_prices as $idx => $price) {
            // AMÉLIORATION v1.3.0: Labels plus explicites
            $label = '';
            $isDocumentSupplier = (!empty($socid) && $price->fk_soc == $socid);
            
            // Construire le label de base
            if ($price->quantity > 1) {
                $label = $langs ? 
                    $langs->trans("FromQuantity", $price->quantity) :
                    'À partir de '.$price->quantity.' unités';
            } else {
                $label = $langs ? 
                    $langs->trans("UnitPrice") :
                    'Prix unitaire';
            }
            
            // NOUVEAU v1.3.0: Ajouter le nom du fournisseur de façon claire
            if (!empty($price->supplier_name)) {
                if ($isDocumentSupplier) {
                    $label .= ' - ' . $price->supplier_name . ' ★';  // Étoile pour le fournisseur du document
                } else {
                    $label .= ' - ' . $price->supplier_name;
                }
            }
            
            // NOUVEAU v1.3.0: Ajouter la référence fournisseur si disponible
            $supplierRef = '';
            if (!empty($price->ref_fourn)) {
                $supplierRef = $price->ref_fourn;
            }
            
            $prices[] = array(
                'type' => 'supplier',
                'qty_min' => (int)$price->quantity,
                'qty_max' => isset($supplier_prices[$idx + 1]) ? (int)$supplier_prices[$idx + 1]->quantity - 1 : null,
                'price' => (float)$price->unitprice,
                'price_ttc' => (float)($price->unitprice * (1 + $price->tva_tx/100)),
                'tva_tx' => (float)$price->tva_tx,
                'discount' => (float)$price->remise_percent,
                'ref_fourn' => $supplierRef,
                'supplier_id' => (int)$price->fk_soc,
                'supplier_name' => $price->supplier_name,
                'label' => $label,
                'is_document_supplier' => $isDocumentSupplier,  // NOUVEAU v1.3.0
                'delivery_time_days' => isset($price->delivery_time_days) ? (int)$price->delivery_time_days : null,  // NOUVEAU v1.3.0
                'is_no_price' => false
            );
        }
    } catch (Exception $e) {
        // En cas d'erreur, retourner un prix d'erreur
        $prices[] = array(
            'type' => 'error',
            'qty_min' => 1,
            'qty_max' => null,
            'price' => 0,
            'price_ttc' => 0,
            'tva_tx' => 0,
            'discount' => 0,
            'ref_fourn' => '',
            'supplier_id' => 0,
            'supplier_name' => '',
            'label' => 'Erreur de traitement des prix',
            'is_no_price' => true,
            'is_document_supplier' => false
        );
    }
    
    return $prices;
}
