<?php
/* Copyright (C) 2024 Patrick
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    productselector/lib/productselector.lib.php
 * \brief   Library functions for ProductSelector module
 */

/**
 * Prepare admin pages header
 *
 * @return array Array of tabs
 */
function productSelectorAdminPrepareHead()
{
    global $langs, $conf;
    
    $langs->load("productselector@productselector");
    
    $h = 0;
    $head = array();
    
    $head[$h][0] = DOL_URL_ROOT.'/custom/productselector/admin/setup.php';
    $head[$h][1] = $langs->trans("Settings");
    $head[$h][2] = 'settings';
    $h++;
    
    $head[$h][0] = DOL_URL_ROOT.'/custom/productselector/admin/about.php';
    $head[$h][1] = $langs->trans("About");
    $head[$h][2] = 'about';
    $h++;
    
    return $head;
}

/**
 * Check if current page supports product selector
 *
 * @param string $context Current context
 * @return boolean True if supported
 */
function productSelectorIsPageSupported($context)
{
    $supportedContexts = array(
        'invoicecard',
        'propalcard',
        'ordercard',
        'ordersuppliercard',
        'invoicesuppliercard',
        'contractcard',
        'interventioncard',
        'supplier_proposalcard'
    );
    
    return in_array($context, $supportedContexts);
}

/**
 * Get the type of document from context
 *
 * @param string $context Current context
 * @return string 'customer' or 'supplier'
 */
function productSelectorGetDocumentType($context)
{
    $supplierContexts = array(
        'ordersuppliercard',
        'invoicesuppliercard',
        'supplier_proposalcard'
    );
    
    return in_array($context, $supplierContexts) ? 'supplier' : 'customer';
}

/**
 * Format price for display
 *
 * @param float $price Price to format
 * @param string $currency Currency code
 * @return string Formatted price
 */
function productSelectorFormatPrice($price, $currency = 'EUR')
{
    global $langs;
    
    return price($price, 0, $langs, 1, -1, -1, $currency);
}

/**
 * Get product categories tree
 *
 * @param DoliDB $db Database handler
 * @param int $parent_id Parent category ID
 * @return array Categories tree
 */
function productSelectorGetCategoriesTree($db, $parent_id = 0)
{
    require_once DOL_DOCUMENT_ROOT.'/categories/class/categorie.class.php';
    
    $categorie = new Categorie($db);
    $tree = $categorie->get_full_arbo('product', $parent_id, 1);
    
    $result = array();
    foreach ($tree as $cat) {
        $result[] = array(
            'id' => $cat['id'],
            'label' => $cat['label'],
            'parent_id' => $cat['fk_parent'],
            'level' => $cat['level'],
            'fullpath' => $cat['fullpath']
        );
    }
    
    return $result;
}

/**
 * Check if user has permission to use product selector
 *
 * @param User $user User object
 * @return boolean True if allowed
 */
function productSelectorCheckPermission($user)
{
    global $conf;
    
    // Check if module is enabled
    if (!isModEnabled('productselector')) {
        return false;
    }
    
    // Check product read permission
    if (!$user->rights->produit->lire && !$user->rights->service->lire) {
        return false;
    }
    
    // Check if user has specific permission (if defined)
    if (isset($user->rights->productselector->use)) {
        return $user->rights->productselector->use;
    }
    
    return true;
}

/**
 * Log module action
 *
 * @param DoliDB $db Database handler
 * @param string $action Action performed
 * @param int $product_id Product ID
 * @param int $user_id User ID
 * @return boolean True on success
 */
function productSelectorLogAction($db, $action, $product_id = 0, $user_id = 0)
{
    global $user;
    
    if (empty($user_id)) {
        $user_id = $user->id;
    }
    
    // You can implement logging here if needed
    // For now, we just return true
    return true;
}

/**
 * Get product price levels for a customer
 *
 * @param DoliDB $db Database handler
 * @param int $product_id Product ID
 * @param int $socid Third party ID
 * @return array Price levels
 */
function productSelectorGetPriceLevels($db, $product_id, $socid = 0)
{
    global $conf;
    
    require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
    require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
    
    $product = new Product($db);
    $product->fetch($product_id);
    
    $prices = array();
    
    // Get base price
    $base_price = array(
        'level' => 0,
        'price' => $product->price,
        'price_ttc' => $product->price_ttc,
        'tva_tx' => $product->tva_tx
    );
    
    // Check for multiprices
    if (!empty($conf->global->PRODUIT_MULTIPRICES) && !empty($socid)) {
        $soc = new Societe($db);
        $soc->fetch($socid);
        
        $price_level = $soc->price_level ? $soc->price_level : 1;
        
        if (isset($product->multiprices[$price_level])) {
            $base_price['price'] = $product->multiprices[$price_level];
            $base_price['price_ttc'] = $product->multiprices_ttc[$price_level];
            $base_price['tva_tx'] = $product->multiprices_tva_tx[$price_level];
        }
    }
    
    $prices[] = $base_price;
    
    return $prices;
}

/**
 * Clean and validate search input
 *
 * @param string $search Search string
 * @return string Cleaned search string
 */
function productSelectorCleanSearch($search)
{
    // Remove special characters that could break SQL
    $search = preg_replace('/[^\p{L}\p{N}\s\-_.]/u', '', $search);
    
    // Trim and limit length
    $search = trim($search);
    if (strlen($search) > 100) {
        $search = substr($search, 0, 100);
    }
    
    return $search;
}

/**
 * Get configuration value
 *
 * @param string $key Configuration key
 * @param mixed $default Default value
 * @return mixed Configuration value
 */
function productSelectorGetConf($key, $default = null)
{
    global $conf;
    
    $full_key = 'PRODUCTSELECTOR_'.$key;
    
    if (isset($conf->global->$full_key)) {
        return $conf->global->$full_key;
    }
    
    return $default;
}
