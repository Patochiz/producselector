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
 * \brief   Ajax handler for product categories and products — optimized batch queries
 */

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

$isDebug = !empty($conf->global->PRODUCTSELECTOR_DEBUG);

$response = array();

try {
    switch ($action) {
        case 'getcategories':
            $response = handleGetCategories($type);
            break;

        case 'getproducts':
            $catid = GETPOST('catid', 'int');
            $response = handleGetProducts($catid, $socid, $type);
            break;

        case 'getproductsbytags':
            $catids = GETPOST('catids', 'alpha');
            $response = handleGetProductsByTags($catids, $socid, $type);
            break;

        case 'search':
            $response = handleSearch($search, $socid, $type);
            break;

        default:
            $response = array('success' => false, 'error' => 'Invalid action: ' . $action);
    }

} catch (Exception $e) {
    $response = array(
        'success' => false,
        'error' => $e->getMessage()
    );
    if ($isDebug) {
        $response['trace'] = $e->getTraceAsString();
    }
}

echo json_encode($response);
exit;

// ---------------------------------------------------------------------------
// Category product count cache (batch loaded once)
// ---------------------------------------------------------------------------

/**
 * Get a map of category_id => product_count for all product categories (single query)
 *
 * @return array Map of catid => count
 */
function getCategoryProductCounts()
{
    global $db;
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $cache = array();
    $sql = "SELECT cp.fk_categorie, COUNT(*) as nb";
    $sql .= " FROM ".MAIN_DB_PREFIX."categorie_product as cp";
    $sql .= " GROUP BY cp.fk_categorie";

    $resql = $db->query($sql);
    if ($resql) {
        while ($obj = $db->fetch_object($resql)) {
            $cache[(int)$obj->fk_categorie] = (int)$obj->nb;
        }
        $db->free($resql);
    }

    return $cache;
}

// ---------------------------------------------------------------------------
// Unit label cache (batch loaded once)
// ---------------------------------------------------------------------------

/**
 * Get a map of unit_id => label for all units (single query)
 *
 * @return array Map of unit_id => translated label
 */
function getUnitLabelsMap()
{
    global $db, $langs;
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $cache = array();
    $sql = "SELECT rowid, short_label FROM ".MAIN_DB_PREFIX."c_units";
    $resql = $db->query($sql);
    if ($resql) {
        while ($obj = $db->fetch_object($resql)) {
            $cache[(int)$obj->rowid] = $langs->trans($obj->short_label);
        }
        $db->free($resql);
    }

    return $cache;
}

// ---------------------------------------------------------------------------
// Handlers
// ---------------------------------------------------------------------------

/**
 * Handle get categories request — single batch query for product counts
 */
function handleGetCategories($type = 'customer')
{
    global $db, $langs, $isDebug;

    try {
        $categorie = new Categorie($db);
        $tree = $categorie->get_full_arbo('product', 0, 1);

        // Single query: product counts per category
        $countMap = getCategoryProductCounts();

        $categories = array();

        // Special category: uncategorized products
        $uncategorizedCount = getUncategorizedProductsCount($type);

        if ($uncategorizedCount > 0) {
            $label = $langs ? $langs->trans("UncategorizedProducts") : "Produits non catégorisés";
            if ($type == 'supplier') {
                $label = $langs ? $langs->trans("UncategorizedPurchaseProducts") : "Produits d'achat non catégorisés";
            }

            $categories[] = array(
                'id' => -1,
                'label' => $label,
                'parent_id' => 0,
                'level' => 0,
                'fullpath' => '',
                'has_products' => true,
                'is_special' => true,
                'product_count' => $uncategorizedCount
            );
        }

        // Regular categories — use cached counts instead of N queries
        if (is_array($tree)) {
            foreach ($tree as $cat) {
                $catId = (int)$cat['id'];
                $categories[] = array(
                    'id' => $catId,
                    'label' => $cat['label'],
                    'parent_id' => $cat['fk_parent'],
                    'level' => $cat['level'],
                    'fullpath' => $cat['fullpath'],
                    'has_products' => !empty($countMap[$catId]),
                    'is_special' => false
                );
            }
        }

        $result = array(
            'success' => true,
            'categories' => $categories,
            'type' => $type
        );

        if ($isDebug) {
            $result['debug_categories'] = array(
                'total_categories_found' => count($tree),
                'uncategorized_count' => $uncategorizedCount,
                'total_categories_returned' => count($categories)
            );
        }

        return $result;

    } catch (Exception $e) {
        return array(
            'success' => false,
            'error' => 'Error loading categories: ' . $e->getMessage()
        );
    }
}

/**
 * Handle get products request — batch SQL instead of N+1 queries
 */
function handleGetProducts($catid, $socid, $type)
{
    global $db, $isDebug;

    try {
        $products = array();

        if ($catid == -1) {
            $products = getUncategorizedProducts($socid, $type);
        } else {
            if ($catid <= 0) {
                return array('success' => false, 'error' => 'Invalid category ID');
            }

            $products = getCategoryProducts($catid, $socid, $type);
        }

        $result = array(
            'success' => true,
            'products' => $products,
            'type' => $type
        );

        if ($isDebug) {
            $result['debug_products'] = array(
                'catid' => $catid,
                'type' => $type,
                'socid' => $socid,
                'count' => count($products)
            );
        }

        return $result;

    } catch (Exception $e) {
        return array(
            'success' => false,
            'error' => 'Error loading products: ' . $e->getMessage()
        );
    }
}

/**
 * Get products for a category using a single batch query
 */
function getCategoryProducts($catid, $socid, $type)
{
    global $db;

    $typeFilter = ($type == 'supplier') ? 'p.tobuy = 1' : 'p.tosell = 1';

    // Single query: products + type filter + join on category
    $sql = "SELECT p.rowid, p.ref, p.label, p.fk_product_type, p.fk_unit,";
    $sql .= " p.price, p.price_ttc, p.tva_tx, p.tosell, p.tobuy";
    if (isModEnabled('stock')) {
        $sql .= ", p.stock as stock_reel";
    }
    $sql .= " FROM ".MAIN_DB_PREFIX."product as p";
    $sql .= " INNER JOIN ".MAIN_DB_PREFIX."categorie_product as cp ON cp.fk_product = p.rowid";
    $sql .= " WHERE cp.fk_categorie = ".(int)$catid;
    $sql .= " AND ".$typeFilter;
    $sql .= " AND p.entity IN (".getEntity('product').")";
    $sql .= " ORDER BY p.ref ASC";

    $resql = $db->query($sql);
    if (!$resql) {
        throw new Exception('Database query failed: ' . $db->lasterror());
    }

    $rows = array();
    $productIds = array();
    while ($obj = $db->fetch_object($resql)) {
        $rows[] = $obj;
        $productIds[] = (int)$obj->rowid;
    }
    $db->free($resql);

    if (empty($productIds)) {
        return array();
    }

    // Batch load prices for all products
    $pricesMap = batchLoadPrices($productIds, $socid, $type);

    // Build product data
    $unitLabels = getUnitLabelsMap();
    $productsWithData = array();

    foreach ($rows as $obj) {
        $pid = (int)$obj->rowid;
        $product_data = array(
            'id' => $pid,
            'ref' => $obj->ref,
            'label' => $obj->label,
            'type' => (int)$obj->fk_product_type,
            'stock' => isModEnabled('stock') ? (isset($obj->stock_reel) ? (int)$obj->stock_reel : null) : null,
            'unit' => !empty($obj->fk_unit) && isset($unitLabels[(int)$obj->fk_unit]) ? $unitLabels[(int)$obj->fk_unit] : '',
            'prices' => isset($pricesMap[$pid]) ? $pricesMap[$pid] : array(),
            'valid_for' => $type
        );

        // If no batch prices available, build base price from product row
        if (empty($product_data['prices'])) {
            $product_data['prices'] = array(array(
                'type' => 'standard',
                'qty_min' => 1,
                'qty_max' => null,
                'price' => (float)$obj->price,
                'price_ttc' => (float)$obj->price_ttc,
                'tva_tx' => (float)$obj->tva_tx,
                'discount' => 0,
                'label' => 'Standard'
            ));
        }

        $productsWithData[] = $product_data;
    }

    return sortProductsByPrice($productsWithData);
}

/**
 * Handle get products by multiple tags (intersection)
 */
function handleGetProductsByTags($catids, $socid, $type)
{
    global $db, $isDebug;

    try {
        $catIdArray = array_map('intval', array_filter(explode(',', $catids), 'strlen'));

        if (empty($catIdArray)) {
            return array('success' => false, 'error' => 'No category IDs provided');
        }

        $products = getProductsByMultipleCategories($catIdArray, $socid, $type);

        $result = array(
            'success' => true,
            'products' => $products,
            'type' => $type
        );

        if ($isDebug) {
            $result['debug_multitags'] = array(
                'catids' => $catIdArray,
                'type' => $type,
                'socid' => $socid,
                'count' => count($products)
            );
        }

        return $result;

    } catch (Exception $e) {
        return array(
            'success' => false,
            'error' => 'Error loading products by tags: ' . $e->getMessage()
        );
    }
}

/**
 * Get products belonging to ALL specified categories (intersection)
 */
function getProductsByMultipleCategories($catIdArray, $socid, $type)
{
    global $db;

    $typeFilter = ($type == 'supplier') ? 'p.tobuy = 1' : 'p.tosell = 1';
    $nbCats = count($catIdArray);
    $catIdList = implode(',', $catIdArray);

    // Products that appear in ALL specified categories
    $sql = "SELECT p.rowid, p.ref, p.label, p.fk_product_type, p.fk_unit,";
    $sql .= " p.price, p.price_ttc, p.tva_tx, p.tosell, p.tobuy";
    if (isModEnabled('stock')) {
        $sql .= ", p.stock as stock_reel";
    }
    $sql .= " FROM ".MAIN_DB_PREFIX."product as p";
    $sql .= " INNER JOIN (";
    $sql .= "   SELECT cp.fk_product FROM ".MAIN_DB_PREFIX."categorie_product as cp";
    $sql .= "   WHERE cp.fk_categorie IN (".$catIdList.")";
    $sql .= "   GROUP BY cp.fk_product";
    $sql .= "   HAVING COUNT(DISTINCT cp.fk_categorie) = ".$nbCats;
    $sql .= " ) as matched ON matched.fk_product = p.rowid";
    $sql .= " WHERE ".$typeFilter;
    $sql .= " AND p.entity IN (".getEntity('product').")";
    $sql .= " ORDER BY p.ref ASC";

    $resql = $db->query($sql);
    if (!$resql) {
        throw new Exception('Database query failed: ' . $db->lasterror());
    }

    $rows = array();
    $productIds = array();
    while ($obj = $db->fetch_object($resql)) {
        $rows[] = $obj;
        $productIds[] = (int)$obj->rowid;
    }
    $db->free($resql);

    if (empty($productIds)) {
        return array();
    }

    $pricesMap = batchLoadPrices($productIds, $socid, $type);
    $unitLabels = getUnitLabelsMap();

    $productsWithData = array();
    foreach ($rows as $obj) {
        $pid = (int)$obj->rowid;
        $product_data = array(
            'id' => $pid,
            'ref' => $obj->ref,
            'label' => $obj->label,
            'type' => (int)$obj->fk_product_type,
            'stock' => isModEnabled('stock') ? (isset($obj->stock_reel) ? (int)$obj->stock_reel : null) : null,
            'unit' => !empty($obj->fk_unit) && isset($unitLabels[(int)$obj->fk_unit]) ? $unitLabels[(int)$obj->fk_unit] : '',
            'prices' => isset($pricesMap[$pid]) ? $pricesMap[$pid] : array(),
            'valid_for' => $type
        );

        if (empty($product_data['prices'])) {
            $product_data['prices'] = array(array(
                'type' => 'standard',
                'qty_min' => 1,
                'qty_max' => null,
                'price' => (float)$obj->price,
                'price_ttc' => (float)$obj->price_ttc,
                'tva_tx' => (float)$obj->tva_tx,
                'discount' => 0,
                'label' => 'Standard'
            ));
        }

        $productsWithData[] = $product_data;
    }

    return sortProductsByPrice($productsWithData);
}

/**
 * Handle search request
 */
function handleSearch($search, $socid, $type)
{
    global $db, $isDebug;

    if (strlen($search) < 2) {
        return array('success' => true, 'products' => array());
    }

    try {
        $searchEscaped = $db->escape($search);
        $typeFilter = ($type == 'supplier') ? 'p.tobuy = 1' : 'p.tosell = 1';

        $sql = "SELECT p.rowid, p.ref, p.label, p.fk_product_type, p.fk_unit,";
        $sql .= " p.price, p.price_ttc, p.tva_tx";
        if (isModEnabled('stock')) {
            $sql .= ", p.stock as stock_reel";
        }
        $sql .= " FROM ".MAIN_DB_PREFIX."product as p";
        $sql .= " WHERE p.entity IN (".getEntity('product').")";
        $sql .= " AND (p.ref LIKE '%".$searchEscaped."%'";
        $sql .= " OR p.label LIKE '%".$searchEscaped."%')";
        $sql .= " AND ".$typeFilter;
        $sql .= " ORDER BY p.ref ASC";
        $sql .= " LIMIT 50";

        $resql = $db->query($sql);
        if (!$resql) {
            throw new Exception('Database query failed: ' . $db->lasterror());
        }

        $rows = array();
        $productIds = array();
        while ($obj = $db->fetch_object($resql)) {
            $rows[] = $obj;
            $productIds[] = (int)$obj->rowid;
        }
        $db->free($resql);

        // Batch load prices
        $pricesMap = !empty($productIds) ? batchLoadPrices($productIds, $socid, $type) : array();
        $unitLabels = getUnitLabelsMap();

        $productsWithData = array();
        foreach ($rows as $obj) {
            $pid = (int)$obj->rowid;
            $product_data = array(
                'id' => $pid,
                'ref' => $obj->ref,
                'label' => $obj->label,
                'type' => (int)$obj->fk_product_type,
                'stock' => isModEnabled('stock') ? (isset($obj->stock_reel) ? (int)$obj->stock_reel : null) : null,
                'unit' => !empty($obj->fk_unit) && isset($unitLabels[(int)$obj->fk_unit]) ? $unitLabels[(int)$obj->fk_unit] : '',
                'prices' => isset($pricesMap[$pid]) ? $pricesMap[$pid] : array(),
                'valid_for' => $type
            );

            if (empty($product_data['prices'])) {
                $product_data['prices'] = array(array(
                    'type' => 'standard',
                    'qty_min' => 1,
                    'qty_max' => null,
                    'price' => (float)$obj->price,
                    'price_ttc' => (float)$obj->price_ttc,
                    'tva_tx' => (float)$obj->tva_tx,
                    'discount' => 0,
                    'label' => 'Standard'
                ));
            }

            $productsWithData[] = $product_data;
        }

        $products = sortProductsByPrice($productsWithData);

        $result = array(
            'success' => true,
            'products' => $products,
            'type' => $type
        );

        if ($isDebug) {
            $result['debug_search'] = array(
                'search_term' => $search,
                'type' => $type,
                'products_found' => count($products)
            );
        }

        return $result;

    } catch (Exception $e) {
        return array(
            'success' => false,
            'error' => 'Search error: ' . $e->getMessage()
        );
    }
}

// ---------------------------------------------------------------------------
// Batch price loading
// ---------------------------------------------------------------------------

/**
 * Load prices for multiple products in batch (2-3 queries total instead of N*3)
 *
 * @param array $productIds List of product IDs
 * @param int $socid Third party ID
 * @param string $type 'customer' or 'supplier'
 * @return array Map of product_id => array of price entries
 */
function batchLoadPrices($productIds, $socid, $type)
{
    if (empty($productIds)) {
        return array();
    }

    if ($type == 'supplier') {
        return batchLoadSupplierPrices($productIds, $socid);
    }

    return batchLoadCustomerPrices($productIds, $socid);
}

/**
 * Batch load customer prices: standard + quantity-based + customer-specific
 */
function batchLoadCustomerPrices($productIds, $socid)
{
    global $db, $conf;

    $pricesMap = array();
    $idList = implode(',', $productIds);

    // 1. Base prices from product table (already fetched in main query, but we need multiprices)
    // Build base prices map
    $sql = "SELECT p.rowid, p.price, p.price_ttc, p.tva_tx";
    // Check if multiprices are enabled — fetch them
    if (!empty($conf->global->PRODUIT_MULTIPRICES)) {
        // Multiprices are stored in the product object, we need to fetch via product_price table
        $sql = "SELECT pp.fk_product as rowid, pp.price, pp.price_ttc, pp.tva_tx, pp.price_level";
        $sql .= " FROM ".MAIN_DB_PREFIX."product_price as pp";
        $sql .= " WHERE pp.fk_product IN (".$idList.")";
        $sql .= " AND pp.rowid IN (";
        $sql .= "   SELECT MAX(pp2.rowid) FROM ".MAIN_DB_PREFIX."product_price as pp2";
        $sql .= "   WHERE pp2.fk_product = pp.fk_product AND pp2.price_level = pp.price_level";
        $sql .= "   GROUP BY pp2.fk_product, pp2.price_level";
        $sql .= " )";
        $sql .= " ORDER BY pp.fk_product, pp.price_level";

        $priceLevel = 1;
        if (!empty($socid)) {
            require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
            $soc = new Societe($db);
            if ($soc->fetch($socid) > 0 && !empty($soc->price_level)) {
                $priceLevel = (int)$soc->price_level;
            }
        }

        $multiPrices = array(); // pid => level => {price, price_ttc, tva_tx}
        $resql = $db->query($sql);
        if ($resql) {
            while ($obj = $db->fetch_object($resql)) {
                $pid = (int)$obj->rowid;
                $level = (int)$obj->price_level;
                $multiPrices[$pid][$level] = $obj;
            }
            $db->free($resql);
        }

        // Build base price per product using appropriate price level
        foreach ($productIds as $pid) {
            $priceObj = null;
            if (isset($multiPrices[$pid][$priceLevel])) {
                $priceObj = $multiPrices[$pid][$priceLevel];
            } elseif (isset($multiPrices[$pid][1])) {
                $priceObj = $multiPrices[$pid][1];
            }

            if ($priceObj) {
                $pricesMap[$pid][] = array(
                    'type' => 'standard',
                    'qty_min' => 1,
                    'qty_max' => null,
                    'price' => (float)$priceObj->price,
                    'price_ttc' => (float)$priceObj->price_ttc,
                    'tva_tx' => (float)$priceObj->tva_tx,
                    'discount' => 0,
                    'label' => 'Standard'
                );
            }
        }
    } else {
        // Simple prices — already available from main query, base prices set in caller
        $sql = "SELECT rowid, price, price_ttc, tva_tx FROM ".MAIN_DB_PREFIX."product WHERE rowid IN (".$idList.")";
        $resql = $db->query($sql);
        if ($resql) {
            while ($obj = $db->fetch_object($resql)) {
                $pid = (int)$obj->rowid;
                $pricesMap[$pid][] = array(
                    'type' => 'standard',
                    'qty_min' => 1,
                    'qty_max' => null,
                    'price' => (float)$obj->price,
                    'price_ttc' => (float)$obj->price_ttc,
                    'tva_tx' => (float)$obj->tva_tx,
                    'discount' => 0,
                    'label' => 'Standard'
                );
            }
            $db->free($resql);
        }
    }

    // 2. Quantity-based prices (single query for all products)
    $sql = "SELECT pbq.fk_product_price, pbq.quantity, pbq.price, pbq.price_ttc, pbq.remise_percent,";
    $sql .= " pp.fk_product";
    $sql .= " FROM ".MAIN_DB_PREFIX."product_price_by_qty as pbq";
    $sql .= " INNER JOIN ".MAIN_DB_PREFIX."product_price as pp ON pp.rowid = pbq.fk_product_price";
    $sql .= " WHERE pp.fk_product IN (".$idList.")";
    $sql .= " AND pp.rowid IN (";
    $sql .= "   SELECT MAX(pp2.rowid) FROM ".MAIN_DB_PREFIX."product_price as pp2";
    $sql .= "   WHERE pp2.fk_product IN (".$idList.")";
    $sql .= "   GROUP BY pp2.fk_product";
    $sql .= " )";
    $sql .= " ORDER BY pp.fk_product, pbq.quantity ASC";

    $resql = $db->query($sql);
    if ($resql) {
        while ($obj = $db->fetch_object($resql)) {
            $pid = (int)$obj->fk_product;
            $pricesMap[$pid][] = array(
                'type' => 'quantity',
                'qty_min' => (int)$obj->quantity,
                'qty_max' => null,
                'price' => (float)$obj->price,
                'price_ttc' => (float)$obj->price_ttc,
                'tva_tx' => 0,
                'discount' => (float)$obj->remise_percent,
                'label' => 'À partir de '.$obj->quantity.' unités'
            );
        }
        $db->free($resql);
    }

    // 3. Customer-specific prices (single query for all products)
    if (!empty($socid)) {
        $sql = "SELECT pp.fk_product, pp.price, pp.price_ttc, pp.tva_tx";
        $sql .= " FROM ".MAIN_DB_PREFIX."product_customer_price as pp";
        $sql .= " WHERE pp.fk_product IN (".$idList.")";
        $sql .= " AND pp.fk_soc = ".(int)$socid;
        $sql .= " AND pp.rowid IN (";
        $sql .= "   SELECT MAX(pp2.rowid) FROM ".MAIN_DB_PREFIX."product_customer_price as pp2";
        $sql .= "   WHERE pp2.fk_product IN (".$idList.") AND pp2.fk_soc = ".(int)$socid;
        $sql .= "   GROUP BY pp2.fk_product";
        $sql .= " )";

        $resql = $db->query($sql);
        if ($resql) {
            while ($obj = $db->fetch_object($resql)) {
                $pid = (int)$obj->fk_product;
                // Prepend customer price at the beginning
                if (!isset($pricesMap[$pid])) {
                    $pricesMap[$pid] = array();
                }
                array_unshift($pricesMap[$pid], array(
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
    }

    return $pricesMap;
}

/**
 * Batch load supplier prices for multiple products
 */
function batchLoadSupplierPrices($productIds, $socid)
{
    global $db;

    $pricesMap = array();
    $idList = implode(',', $productIds);

    $sql = "SELECT pfp.rowid, pfp.fk_product, pfp.ref_fourn, pfp.quantity, pfp.unitprice, pfp.price,";
    $sql .= " pfp.remise_percent, pfp.tva_tx, pfp.fk_soc, s.nom as supplier_name";
    $sql .= " FROM ".MAIN_DB_PREFIX."product_fournisseur_price as pfp";
    $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."societe as s ON s.rowid = pfp.fk_soc";
    $sql .= " WHERE pfp.fk_product IN (".$idList.")";
    $sql .= " AND pfp.entity IN (".getEntity('product').")";

    if (!empty($socid)) {
        $sql .= " AND pfp.fk_soc = ".(int)$socid;
    }

    $sql .= " ORDER BY pfp.fk_product, pfp.fk_soc, pfp.quantity ASC";

    $resql = $db->query($sql);
    if (!$resql) {
        return $pricesMap;
    }

    // Group by product, then by supplier
    $byProduct = array();
    while ($obj = $db->fetch_object($resql)) {
        $pid = (int)$obj->fk_product;
        $byProduct[$pid][] = $obj;
    }
    $db->free($resql);

    foreach ($byProduct as $pid => $rows) {
        $pricesMap[$pid] = array();
        $bySupplier = array();
        foreach ($rows as $row) {
            $bySupplier[(int)$row->fk_soc][] = $row;
        }

        foreach ($bySupplier as $supplierId => $supplierRows) {
            foreach ($supplierRows as $idx => $price) {
                $label = $price->quantity > 1 ? 'À partir de '.$price->quantity.' unités' : 'Prix unitaire';
                if (count($supplierRows) > 1 && empty($socid)) {
                    $label .= ' - '.$price->supplier_name;
                }

                $pricesMap[$pid][] = array(
                    'type' => 'supplier',
                    'qty_min' => (int)$price->quantity,
                    'qty_max' => isset($supplierRows[$idx + 1]) ? (int)$supplierRows[$idx + 1]->quantity - 1 : null,
                    'price' => (float)$price->unitprice,
                    'price_ttc' => (float)($price->unitprice * (1 + $price->tva_tx / 100)),
                    'tva_tx' => (float)$price->tva_tx,
                    'discount' => (float)$price->remise_percent,
                    'ref_fourn' => $price->ref_fourn,
                    'supplier_id' => (int)$price->fk_soc,
                    'supplier_name' => $price->supplier_name,
                    'label' => $label
                );
            }
        }
    }

    return $pricesMap;
}

// ---------------------------------------------------------------------------
// Uncategorized products
// ---------------------------------------------------------------------------

/**
 * Get count of uncategorized products
 */
function getUncategorizedProductsCount($type = 'customer')
{
    global $db;

    try {
        $typeFilter = ($type == 'supplier') ? 'p.tobuy = 1' : 'p.tosell = 1';

        $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."product as p";
        $sql .= " WHERE p.entity IN (".getEntity('product').")";
        $sql .= " AND ".$typeFilter;
        $sql .= " AND p.rowid NOT IN (";
        $sql .= "   SELECT DISTINCT cp.fk_product";
        $sql .= "   FROM ".MAIN_DB_PREFIX."categorie_product as cp";
        $sql .= "   INNER JOIN ".MAIN_DB_PREFIX."categorie as c ON c.rowid = cp.fk_categorie";
        $sql .= "   WHERE c.type = 0";
        $sql .= " )";

        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            $result = $obj ? (int)$obj->nb : 0;
            $db->free($resql);
            return $result;
        }
    } catch (Exception $e) {
        // Return 0 on error
    }

    return 0;
}

/**
 * Get uncategorized products with batch price loading
 */
function getUncategorizedProducts($socid, $type)
{
    global $db;

    $typeFilter = ($type == 'supplier') ? 'p.tobuy = 1' : 'p.tosell = 1';

    $sql = "SELECT p.rowid, p.ref, p.label, p.fk_product_type, p.fk_unit,";
    $sql .= " p.price, p.price_ttc, p.tva_tx";
    if (isModEnabled('stock')) {
        $sql .= ", p.stock as stock_reel";
    }
    $sql .= " FROM ".MAIN_DB_PREFIX."product as p";
    $sql .= " WHERE p.entity IN (".getEntity('product').")";
    $sql .= " AND ".$typeFilter;
    $sql .= " AND p.rowid NOT IN (";
    $sql .= "   SELECT DISTINCT cp.fk_product";
    $sql .= "   FROM ".MAIN_DB_PREFIX."categorie_product as cp";
    $sql .= "   INNER JOIN ".MAIN_DB_PREFIX."categorie as c ON c.rowid = cp.fk_categorie";
    $sql .= "   WHERE c.type = 0";
    $sql .= " )";
    $sql .= " ORDER BY p.ref ASC";

    $resql = $db->query($sql);
    if (!$resql) {
        return array();
    }

    $rows = array();
    $productIds = array();
    while ($obj = $db->fetch_object($resql)) {
        $rows[] = $obj;
        $productIds[] = (int)$obj->rowid;
    }
    $db->free($resql);

    if (empty($productIds)) {
        return array();
    }

    $pricesMap = batchLoadPrices($productIds, $socid, $type);
    $unitLabels = getUnitLabelsMap();

    $productsWithData = array();
    foreach ($rows as $obj) {
        $pid = (int)$obj->rowid;
        $product_data = array(
            'id' => $pid,
            'ref' => $obj->ref,
            'label' => $obj->label,
            'type' => (int)$obj->fk_product_type,
            'stock' => isModEnabled('stock') ? (isset($obj->stock_reel) ? (int)$obj->stock_reel : null) : null,
            'unit' => !empty($obj->fk_unit) && isset($unitLabels[(int)$obj->fk_unit]) ? $unitLabels[(int)$obj->fk_unit] : '',
            'prices' => isset($pricesMap[$pid]) ? $pricesMap[$pid] : array(),
            'valid_for' => $type
        );

        if (empty($product_data['prices'])) {
            $product_data['prices'] = array(array(
                'type' => 'standard',
                'qty_min' => 1,
                'qty_max' => null,
                'price' => (float)$obj->price,
                'price_ttc' => (float)$obj->price_ttc,
                'tva_tx' => (float)$obj->tva_tx,
                'discount' => 0,
                'label' => 'Standard'
            ));
        }

        $productsWithData[] = $product_data;
    }

    return sortProductsByPrice($productsWithData);
}

// ---------------------------------------------------------------------------
// Sort helper
// ---------------------------------------------------------------------------

/**
 * Sort products: those with a valid price first, then those without, each group sorted by ref
 */
function sortProductsByPrice($products)
{
    usort($products, function ($a, $b) {
        $aHasPrice = hasValidPriceInArray($a['prices']);
        $bHasPrice = hasValidPriceInArray($b['prices']);

        if ($aHasPrice !== $bHasPrice) {
            return $aHasPrice ? -1 : 1;
        }

        return strcmp($a['ref'], $b['ref']);
    });

    return $products;
}

/**
 * Check if a prices array contains at least one valid (>0) price
 */
function hasValidPriceInArray($prices)
{
    if (!is_array($prices)) {
        return false;
    }
    foreach ($prices as $price) {
        if (isset($price['price']) && (float)$price['price'] > 0) {
            return true;
        }
    }
    return false;
}
