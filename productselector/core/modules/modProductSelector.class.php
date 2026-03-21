<?php
/* Copyright (C) 2024 Patrick
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 */

/**
 * \defgroup productselector Module ProductSelector
 * \brief ProductSelector module descriptor.
 */

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Class modProductSelector
 * Description and activation class for module ProductSelector
 */
class modProductSelector extends DolibarrModules
{
    /**
     * Constructor. Define names, constants, directories, boxes, permissions
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        global $langs, $conf;
        
        $this->db = $db;
        
        // Id for module (must be unique)
        $this->numero = 500500;
        
        // Key text used to identify module (for permissions, menus, etc...)
        $this->rights_class = 'productselector';
        
        // Family can be 'base' (core modules), 'crm', 'financial', 'hr', 'projects', 'products', 'ecm', 'technic', 'interface', 'other'
        $this->family = "products";
        
        // Module position in the family
        $this->module_position = '90';
        
        // Module label (no space allowed)
        $this->name = preg_replace('/^mod/i', '', get_class($this));
        
        // Module description
        $this->description = "Module pour sélectionner facilement des produits par catégories dans les documents avec filtrage automatique par type (vente/achat)";
        
        // Possible values for version are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated' or version string like '1.0.0'
        $this->version = '1.2.0';
        
        // Minimum version of Dolibarr required
        $this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
        
        // Name of image file used for this module.
        $this->picto = 'product';
        
        // Define some features supported by module
        $this->module_parts = array(
            'hooks' => array(
                'data' => array(
                    'invoicecard',
                    'propalcard', 
                    'ordercard',
                    'ordersuppliercard',
                    'invoicesuppliercard',
                    'contractcard',
                    'interventioncard',
                    'supplier_proposalcard'
                ),
                'entity' => '1'
            ),
            'css' => array('/productselector/css/productselector.css'),
            'js' => array('/productselector/js/productselector.js')
        );
        
        // Data directories to create when module is enabled.
        $this->dirs = array();
        
        // Config pages
        $this->config_page_url = array("setup.php@productselector");
        
        // Dependencies
        $this->hidden = false;
        $this->depends = array('modProduct', 'modCategorie');
        $this->requiredby = array();
        $this->conflictwith = array();
        $this->langfiles = array("productselector@productselector");
        
        // Constants
        $this->const = array(
            1 => array('PRODUCTSELECTOR_SHOW_STOCK', 'chaine', '1', 'Show stock in product selector', 0, 'current', 1),
            2 => array('PRODUCTSELECTOR_SHOW_PRICES', 'chaine', '1', 'Show prices in product selector', 0, 'current', 1),
            3 => array('PRODUCTSELECTOR_EXPAND_FIRST_LEVEL', 'chaine', '0', 'Expand first level of categories by default', 0, 'current', 1)
        );
        
        // Permissions
        $this->rights = array();
        $r = 0;
        
        $this->rights[$r][0] = $this->numero + $r;
        $this->rights[$r][1] = 'Use product selector';
        $this->rights[$r][2] = 'r';
        $this->rights[$r][3] = 0;
        $this->rights[$r][4] = 'use';
        $r++;
    }
    
    /**
     * Function called when module is enabled.
     *
     * @param string $options Options when enabling module ('', 'noboxes')
     * @return int 1 if OK, 0 if KO
     */
    public function init($options = '')
    {
        $result = $this->_load_tables('/productselector/sql/');
        
        return $this->_init(array(), $options);
    }
    
    /**
     * Function called when module is disabled.
     *
     * @return int 1 if OK, 0 if KO
     */
    public function remove($options = '')
    {
        return $this->_remove(array(), $options);
    }
}
