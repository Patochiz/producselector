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
 * \brief   Ajax file to get products by categories with price levels - VERSION TRIÉE PAR PRIX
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
    'timestamp' => date('Y-m-d H:i:s')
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
                $productsWithData = array();
                
                foreach ($products_list as $product_obj) {
                    // Le filtrage par type se fait ICI, sur les produits
                    $isValid = isProductValidForType($product_obj->id, $type);
                    if ($isValid) {
                        $validCount++;
                        $productData = getProductData($product_obj->id, $socid, $type);
                        if ($productData) {
                            $productsWithData[] = $productData;
                        }
                    }
                }
                
                // TRI PAR PRIX : Séparer les produits avec et sans prix
                $products = sortProductsByPrice($productsWithData);
                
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
        
        $productsWithData = array();
        if ($resql) {
            while ($obj = $db->fetch_object($resql)) {
                $productData = getProductDataFromObject($obj, $socid, $type);
                if ($productData) {
                    $productsWithData[] = $productData;
                }
            }
            $db->free($resql);
        } else {
            $debug['sql_error'] = $db->lasterror();
            throw new Exception('Database query failed: ' . $db->lasterror());
        }
        
        // TRI PAR PRIX : Appliquer le tri même pour la recherche
        $products = sortProductsByPrice($productsWithData);
        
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
 * NOUVELLE FONCTION : Trier les produits par prix (avec prix en premier)
 */
function sortProductsByPrice($products)
{
    $productsWithPrice = array();
    $productsWithoutPrice = array();
    
    foreach ($products as $product) {
        $hasValidPrice = false;
        
        if (isset($product['prices']) && is_array($product['prices'])) {
            foreach ($product['prices'] as $price) {
                if (isset($price['price']) && (float)$price['price'] > 0) {
                    $hasValidPrice = true;
                    break;
                }
            }
        }
        
        if ($hasValidPrice) {
            $productsWithPrice[] = $product;
        } else {
            $productsWithoutPrice[] = $product;
        }
    }
    
    // Trier chaque groupe par référence
    usort($productsWithPrice, function($a, $b) {
        return strcmp($a['ref'], $b['ref']);
    });
    
    usort($productsWithoutPrice, function($a, $b) {
        return strcmp($a['ref'], $b['ref']);
    });
    
    // Fusionner : produits avec prix d'abord, puis produits sans prix
    return array_merge($productsWithPrice, $productsWithoutPrice);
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
    
    $productsWithData = array();
    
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
                $productData = getProductDataFromObject($obj, $socid, $type);
                if ($productData) {
                    $productsWithData[] = $productData;
                }
            }
            $db->free($resql);
        }
    } catch (Exception $e) {
        // Return empty array on error
    }
    
    // TRI PAR PRIX : Appliquer le tri même pour les produits non catégorisés
    return sortProductsByPrice($productsWithData);
}

/**
 * Get product data from product ID
 */
function getProductData($productId, $socid, $type)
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
            'type' => $prod->type, // 0=product, 1=service
            'stock' => $stock,
            'unit' => '',
            'prices' => array(),
            'valid_for' => $type
        );
        
        // Get unit label
        if (!empty($prod->fk_unit)) {
            $product_data['unit'] = getUnitLabel($prod->fk_unit);
        }
        
        // Get prices
        if ($type == 'supplier' && !empty($socid)) {
            $product_data['prices'] = getSupplierPrices($prod->id, $socid);
        } else {
            $product_data['prices'] = getCustomerPrices($prod, $socid);
        }
        
        return $product_data;
        
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Get product data from database object
 */
function getProductDataFromObject($obj, $socid, $type)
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
            'valid_for' => $type
        );
        
        // Get unit label
        if (!empty($obj->fk_unit)) {
            $product_data['unit'] = getUnitLabel($obj->fk_unit);
        }
        
        // Get prices
        if ($type == 'supplier' && !empty($socid)) {
            $product_data['prices'] = getSupplierPrices($obj->rowid, $socid);
        } else {
            $product_data['prices'] = getCustomerPrices($prod, $socid);
        }
        
        return $product_data;
        
    } catch (Exception $e) {
        return null;
    }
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
 * Get customer prices including multiprices and quantity discounts
 */
function getCustomerPrices($product, $socid = 0)
{
    global $db, $conf;
    
    $prices = array();
    
    try {
        // Standard price
        $base_price = array(
            'type' => 'standard',
            'qty_min' => 1,
            'qty_max' => null,
            'price' => (float)$product->price,
            'price_ttc' => (float)$product->price_ttc,
            'tva_tx' => (float)$product->tva_tx,
            'discount' => 0,
            'label' => 'Standard'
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
                        'label' => 'À partir de '.$obj->quantity.' unités'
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
                            'label' => 'Prix client spécifique'
                        ));
                    }
                    $db->free($resql);
                }
            } catch (Exception $e) {
                // Continue without customer specific prices
            }
        }
        
    } catch (Exception $e) {
        // Return at least a basic price structure
        $prices = array(array(
            'type' => 'standard',
            'qty_min' => 1,
            'qty_max' => null,
            'price' => 0,
            'price_ttc' => 0,
            'tva_tx' => 0,
            'discount' => 0,
            'label' => 'Price unavailable'
        ));
    }
    
    return $prices;
}

/**
 * Get supplier prices
 */
function getSupplierPrices($product_id, $socid = 0)
{
    global $db;
    
    $prices = array();
    
    try {
        $sql = "SELECT pfp.rowid, pfp.ref_fourn, pfp.quantity, pfp.unitprice, pfp.price,";
        $sql .= " pfp.remise_percent, pfp.tva_tx, pfp.fk_soc, s.nom as supplier_name";
        $sql .= " FROM ".MAIN_DB_PREFIX."product_fournisseur_price as pfp";
        $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."societe as s ON s.rowid = pfp.fk_soc";
        $sql .= " WHERE pfp.fk_product = ".(int)$product_id;
        $sql .= " AND pfp.entity IN (".getEntity('product').")";
        
        if (!empty($socid)) {
            $sql .= " AND pfp.fk_soc = ".(int)$socid;
        }
        
        $sql .= " ORDER BY pfp.fk_soc, pfp.quantity ASC";
        
        $resql = $db->query($sql);
        if ($resql) {
            $last_supplier = 0;
            $supplier_prices = array();
            
            while ($obj = $db->fetch_object($resql)) {
                if ($last_supplier != $obj->fk_soc && $last_supplier != 0) {
                    // Process previous supplier's prices
                    $prices = array_merge($prices, processSupplierPrices($supplier_prices, $socid));
                    $supplier_prices = array();
                }
                
                $supplier_prices[] = $obj;
                $last_supplier = $obj->fk_soc;
            }
            
            // Process last supplier's prices
            if (count($supplier_prices) > 0) {
                $prices = array_merge($prices, processSupplierPrices($supplier_prices, $socid));
            }
            
            $db->free($resql);
        }
        
    } catch (Exception $e) {
        // Return empty array on error
        $prices = array();
    }
    
    return $prices;
}

/**
 * Process supplier prices to format them correctly
 */
function processSupplierPrices($supplier_prices, $socid = 0)
{
    $prices = array();
    
    try {
        foreach ($supplier_prices as $idx => $price) {
            $label = '';
            if ($price->quantity > 1) {
                $label = 'À partir de '.$price->quantity.' unités';
            } else {
                $label = 'Prix unitaire';
            }
            
            if (count($supplier_prices) > 1 && empty($socid)) {
                $label .= ' - '.$price->supplier_name;
            }
            
            $prices[] = array(
                'type' => 'supplier',
                'qty_min' => (int)$price->quantity,
                'qty_max' => isset($supplier_prices[$idx + 1]) ? (int)$supplier_prices[$idx + 1]->quantity - 1 : null,
                'price' => (float)$price->unitprice,
                'price_ttc' => (float)($price->unitprice * (1 + $price->tva_tx/100)),
                'tva_tx' => (float)$price->tva_tx,
                'discount' => (float)$price->remise_percent,
                'ref_fourn' => $price->ref_fourn,
                'supplier_id' => (int)$price->fk_soc,
                'supplier_name' => $price->supplier_name,
                'label' => $label
            );
        }
    } catch (Exception $e) {
        // Return empty array on error
    }
    
    return $prices;
}
