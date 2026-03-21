<?php
/* Copyright (C) 2024 Patrick
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * Class ActionsProductSelector v1.3.0
 * Hook actions for ProductSelector module - ENHANCED VERSION
 * 
 * CORRECTIONS v1.3.0 :
 * - Bouton apparaît même sans prix configuré (détection élargie des sélecteurs)
 * - Gestion des champs texte en plus des select
 * - Placement intelligent du bouton selon le contexte
 */
class ActionsProductSelector
{
    /**
     * @var DoliDB Database handler
     */
    public $db;
    
    /**
     * @var string Error message
     */
    public $error = '';
    
    /**
     * @var array Errors
     */
    public $errors = array();
    
    /**
     * @var array Hook results
     */
    public $results = array();
    
    /**
     * @var string Returned value
     */
    public $resprints;
    
    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        $this->db = $db;
    }
    
    /**
     * Execute action on all supported pages
     * This is called on every page load
     *
     * @param array $parameters Hook parameters
     * @param object $object Object
     * @param string $action Current action
     * @return int < 0 on error, 0 on success, 1 to replace standard code
     */
    public function doActions($parameters, &$object, &$action)
    {
        global $conf, $user, $langs;
        
        // Safety checks
        if (!function_exists('isModEnabled') || !isModEnabled('productselector')) {
            return 0;
        }
        
        if (!isset($user) || !is_object($user)) {
            return 0;
        }
        
        // Check permissions safely
        $hasProductPermission = false;
        if (isset($user->rights->produit->lire)) {
            $hasProductPermission = $user->rights->produit->lire;
        }
        if (!$hasProductPermission && isset($user->rights->service->lire)) {
            $hasProductPermission = $user->rights->service->lire;
        }
        
        if (!$hasProductPermission) {
            return 0;
        }
        
        // Enhanced context detection - check both context and script name
        $context = isset($parameters['currentcontext']) ? $parameters['currentcontext'] : '';
        $scriptName = basename($_SERVER['SCRIPT_NAME']);
        
        // Only inject assets on supported pages
        if (!$this->isSupportedPage($context, $scriptName)) {
            return 0;
        }
        
        // Inject CSS and JS only once per page
        if (!defined('PRODUCTSELECTOR_ASSETS_LOADED')) {
            define('PRODUCTSELECTOR_ASSETS_LOADED', 1);
            try {
                $this->injectAssets();
            } catch (Exception $e) {
                // Don't break the page if asset injection fails
                error_log('ProductSelector asset injection failed: ' . $e->getMessage());
            }
        }
        
        return 0;
    }
    
    /**
     * Add product selector button on forms
     * This hook is specifically for adding content to the product line form
     *
     * @param array $parameters Hook parameters
     * @param object $object Object
     * @param string $action Current action
     * @return int < 0 on error, 0 on success, 1 to replace standard code
     */
    public function formAddObjectLine($parameters, &$object, &$action)
    {
        global $conf, $langs, $user;
        
        // Safety checks
        if (!function_exists('isModEnabled') || !isModEnabled('productselector')) {
            return 0;
        }
        
        if (!isset($user) || !is_object($user)) {
            return 0;
        }
        
        // Check permissions safely
        $hasProductPermission = false;
        if (isset($user->rights->produit->lire)) {
            $hasProductPermission = $user->rights->produit->lire;
        }
        if (!$hasProductPermission && isset($user->rights->service->lire)) {
            $hasProductPermission = $user->rights->service->lire;
        }
        
        if (!$hasProductPermission) {
            return 0;
        }
        
        // Enhanced context detection
        $context = isset($parameters['currentcontext']) ? $parameters['currentcontext'] : '';
        $scriptName = basename($_SERVER['SCRIPT_NAME']);
        
        // Check if we are on a supported page
        if (!$this->isSupportedPage($context, $scriptName)) {
            return 0;
        }
        
        // Check if object is in editable state
        if (!$this->isObjectEditable($object, $context)) {
            return 0;
        }
        
        try {
            if (isset($langs) && is_object($langs)) {
                $langs->load("productselector@productselector");
            }
            
            // Enhanced document type detection using URLs
            $documentType = $this->getDocumentType($context, $scriptName);
            
            // Prepare data for JavaScript
            $jsData = array(
                'context' => $context,
                'scriptName' => $scriptName,
                'objectId' => isset($object->id) ? (int)$object->id : 0,
                'socid' => $this->getThirdPartyId($object),
                'type' => $documentType,
                'buttonTitle' => isset($langs) ? $langs->trans("ProductSelectorButton") : "Product Selector",
                'moduleUrl' => DOL_URL_ROOT.'/custom/productselector',
                'token' => function_exists('newToken') ? newToken() : ''
            );
            
            // Debug information for troubleshooting
            if (!empty($conf->global->PRODUCTSELECTOR_DEBUG)) {
                error_log('ProductSelector Debug - Context: '.$context.', Script: '.$scriptName.', URL: '.$_SERVER['REQUEST_URI'].', Type: '.$documentType);
            }
            
            // Inject the button via JavaScript
            $this->injectButton($jsData);
            
        } catch (Exception $e) {
            // Don't break the page if button injection fails
            error_log('ProductSelector button injection failed: ' . $e->getMessage());
        }
        
        return 0;
    }
    
    /**
     * Add more content to pages
     * Alternative hook for injecting content
     *
     * @param array $parameters Hook parameters
     * @param object $object Object
     * @param string $action Current action
     * @return int < 0 on error, 0 on success, 1 to replace standard code
     */
    public function addMoreActionsButtons($parameters, &$object, &$action)
    {
        global $conf;
        
        if (!function_exists('isModEnabled') || !isModEnabled('productselector')) {
            return 0;
        }
        
        // This hook ensures assets are loaded even if formAddObjectLine is not called
        if (!defined('PRODUCTSELECTOR_ASSETS_LOADED')) {
            define('PRODUCTSELECTOR_ASSETS_LOADED', 1);
            try {
                $this->injectAssets();
            } catch (Exception $e) {
                error_log('ProductSelector asset injection failed: ' . $e->getMessage());
            }
        }
        
        return 0;
    }
    
    /**
     * Hook called before body close tag
     * Ensures JavaScript is loaded at the end of page
     *
     * @param array $parameters Hook parameters
     * @param object $object Object
     * @param string $action Current action
     * @return int
     */
    public function printCommonFooter($parameters, &$object, &$action)
    {
        global $conf;
        
        if (!function_exists('isModEnabled') || !isModEnabled('productselector')) {
            return 0;
        }
        
        // Additional JavaScript initialization if needed
        if (defined('PRODUCTSELECTOR_ASSETS_LOADED') && defined('PRODUCTSELECTOR_INIT_NEEDED')) {
            try {
                echo '<script type="text/javascript">
                $(document).ready(function() {
                    if (typeof ProductSelector !== "undefined" && typeof ProductSelector.initPage === "function") {
                        ProductSelector.initPage();
                    }
                });
                </script>';
            } catch (Exception $e) {
                error_log('ProductSelector footer script failed: ' . $e->getMessage());
            }
        }
        
        return 0;
    }
    
    /**
     * Enhanced check if we are on a supported page using URL patterns
     *
     * @param string $context Current context
     * @param string $scriptName Script name
     * @return boolean True if supported
     */
    private function isSupportedPage($context, $scriptName)
    {
        // URL-based detection (most reliable method)
        $requestUri = $_SERVER['REQUEST_URI'];
        
        $supportedUrlPatterns = array(
            '/commande/',           // Customer orders
            '/comm/propal/',        // Customer proposals  
            '/compta/facture/',     // Customer invoices
            '/fourn/commande/',     // Supplier orders
            '/supplier_proposal/',  // Supplier proposals
            '/fourn/facture/',      // Supplier invoices
            '/contrat/',            // Contracts
            '/fichinter/',          // Interventions
        );
        
        foreach ($supportedUrlPatterns as $pattern) {
            if (strpos($requestUri, $pattern) !== false) {
                return true;
            }
        }
        
        // Context-based detection (fallback)
        $supportedContexts = array(
            'invoicecard',
            'propalcard',
            'ordercard',
            'ordersuppliercard',
            'invoicesuppliercard',
            'contractcard',
            'interventioncard',
            'supplier_proposalcard',
            'supplierinvoicecard',  // Alternative context name
            'supplierproposalcard', // Alternative context name
            'supplierordercard'     // Alternative context name
        );
        
        if (!empty($context) && in_array($context, $supportedContexts)) {
            return true;
        }
        
        // Script name-based detection (additional fallback)
        $supportedScripts = array(
            'card.php',           // Generic card script
            'fiche.php',          // Alternative card script
            'facture.php',        // Invoice
            'propal.php',         // Proposal
            'commande.php',       // Order
            'contrat.php',        // Contract
            'fichinter.php',      // Intervention
        );
        
        return in_array($scriptName, $supportedScripts);
    }
    
    /**
     * Check if object is editable
     *
     * @param object $object Object to check
     * @param string $context Current context
     * @return boolean True if editable
     */
    private function isObjectEditable($object, $context)
    {
        if (!is_object($object)) {
            return false;
        }
        
        try {
            // Check different status properties based on object type
            if (property_exists($object, 'statut')) {
                // For invoices, proposals, orders
                if ($object->statut != 0) {
                    return false;
                }
            }
            
            if (property_exists($object, 'status')) {
                // For newer versions or different objects
                if ($object->status != 0) {
                    return false;
                }
            }
            
            // Special cases
            switch ($context) {
                case 'invoicecard':
                case 'invoicesuppliercard':
                case 'supplierinvoicecard':
                    // Invoices: check if validated
                    if (isset($object->statut) && $object->statut != 0) {
                        return false;
                    }
                    break;
                    
                case 'propalcard':
                case 'supplier_proposalcard':
                case 'supplierproposalcard':
                    // Proposals: check if signed
                    if (isset($object->statut) && $object->statut >= 2) {
                        return false;
                    }
                    break;
                    
                case 'ordercard':
                case 'ordersuppliercard':
                case 'supplierordercard':
                    // Orders: check if validated
                    if (isset($object->statut) && $object->statut > 0) {
                        return false;
                    }
                    break;
            }
            
        } catch (Exception $e) {
            error_log('ProductSelector isObjectEditable error: ' . $e->getMessage());
            return false;
        }
        
        return true;
    }
    
    /**
     * Get third party ID from object
     *
     * @param object $object Object
     * @return int Third party ID
     */
    private function getThirdPartyId($object)
    {
        if (!is_object($object)) {
            return 0;
        }
        
        try {
            // Try different property names
            if (isset($object->socid)) {
                return (int)$object->socid;
            }
            
            if (isset($object->fk_soc)) {
                return (int)$object->fk_soc;
            }
            
            if (isset($object->thirdparty) && is_object($object->thirdparty)) {
                return (int)$object->thirdparty->id;
            }
            
        } catch (Exception $e) {
            error_log('ProductSelector getThirdPartyId error: ' . $e->getMessage());
        }
        
        return 0;
    }
    
    /**
     * Enhanced document type detection using URL patterns (most reliable method)
     *
     * @param string $context Current context
     * @param string $scriptName Script name
     * @return string 'customer' or 'supplier'
     */
    private function getDocumentType($context, $scriptName)
    {
        // URL-based detection (most reliable) - using REQUEST_URI and SCRIPT_FILENAME
        $requestUri = $_SERVER['REQUEST_URI'];
        $scriptFilename = $_SERVER['SCRIPT_FILENAME'];
        
        // Supplier URL patterns (from user's examples)
        $supplierUrlPatterns = array(
            '/fourn/commande/',        // Commandes fournisseurs: /fourn/commande/card.php
            '/fourn/facture/',         // Factures fournisseurs: /fourn/facture/card.php
            '/supplier_proposal/',     // Devis fournisseurs: /supplier_proposal/card.php
            '/fourn/',                 // Generic fourn directory
            '/supplier/',              // Generic supplier directory
        );
        
        // Check URL patterns first (most reliable)
        foreach ($supplierUrlPatterns as $pattern) {
            if (strpos($requestUri, $pattern) !== false || strpos($scriptFilename, $pattern) !== false) {
                return 'supplier';
            }
        }
        
        // Context-based detection (fallback)
        $supplierContexts = array(
            'ordersuppliercard',
            'invoicesuppliercard',
            'supplier_proposalcard',
            'supplierinvoicecard',    // Alternative
            'supplierproposalcard',   // Alternative
            'supplierordercard'       // Alternative
        );
        
        if (!empty($context) && in_array($context, $supplierContexts)) {
            return 'supplier';
        }
        
        // Script name-based detection (additional fallback)
        $supplierScripts = array(
            'supplier_invoice.php',
            'supplier_proposal.php',
            'order_supplier.php'
        );
        
        if (in_array($scriptName, $supplierScripts)) {
            return 'supplier';
        }
        
        // URL parameter-based detection (last fallback)
        if (!empty($_GET['origin']) && $_GET['origin'] == 'supplier') {
            return 'supplier';
        }
        
        if (!empty($_GET['type']) && in_array($_GET['type'], array('supplier', 'fourn'))) {
            return 'supplier';
        }
        
        // Default to customer
        return 'customer';
    }
    
    /**
     * Inject CSS and JS assets
     */
    private function injectAssets()
    {
        global $conf;
        
        try {
            $version = function_exists('dol_version') ? urlencode(dol_version()) : time();
            
            echo '<!-- ProductSelector Assets v1.3.0 -->'."\n";
            echo '<link rel="stylesheet" type="text/css" href="'.DOL_URL_ROOT.'/custom/productselector/css/productselector.css?v='.$version.'">'."\n";
            echo '<script type="text/javascript" src="'.DOL_URL_ROOT.'/custom/productselector/js/productselector.js?v='.$version.'"></script>'."\n";
            
            // Add configuration
            echo '<script type="text/javascript">'."\n";
            echo 'window.PRODUCTSELECTOR_CONFIG = {'."\n";
            echo '    showStock: '.(!empty($conf->global->PRODUCTSELECTOR_SHOW_STOCK) ? 'true' : 'false').','."\n";
            echo '    showPrices: '.(!empty($conf->global->PRODUCTSELECTOR_SHOW_PRICES) ? 'true' : 'false').','."\n";
            echo '    expandFirstLevel: '.(!empty($conf->global->PRODUCTSELECTOR_EXPAND_FIRST_LEVEL) ? 'true' : 'false').','."\n";
            echo '    debug: '.(!empty($conf->global->PRODUCTSELECTOR_DEBUG) ? 'true' : 'false').','."\n";
            echo '    moduleUrl: "'.DOL_URL_ROOT.'/custom/productselector'.'",'."\n";
            echo '    ajaxUrl: "'.DOL_URL_ROOT.'/custom/productselector/ajax/get_products.php"'."\n";
            echo '};'."\n";
            echo '</script>'."\n";
            echo '<!-- /ProductSelector Assets -->'."\n";
            
        } catch (Exception $e) {
            error_log('ProductSelector injectAssets error: ' . $e->getMessage());
        }
    }
    
    /**
     * FONCTION CORRIGÉE v1.3.0: Inject button via JavaScript
     * CORRECTION : Détection élargie des sélecteurs (select + input text)
     *
     * @param array $data Data for JavaScript
     */
    private function injectButton($data)
    {
        global $langs;
        
        try {
            define('PRODUCTSELECTOR_INIT_NEEDED', 1);
            
            $buttonTitle = isset($langs) ? $langs->trans("ProductSelectorButton") : "Product Selector";
            $escapedTitle = function_exists('dol_escape_js') ? dol_escape_js($buttonTitle) : addslashes($buttonTitle);
            
            // Debug information
            $debugInfo = '';
            if (!empty($data['debug'])) {
                $debugInfo = 'console.log("ProductSelector Debug:", '.json_encode($data).');';
            }
            
            ?>
            <script type="text/javascript">
            $(document).ready(function() {
                <?php echo $debugInfo; ?>
                
                // FONCTION CORRIGÉE v1.3.0: Recherche élargie des sélecteurs produit
                function addProductSelectorButton() {
                    var selectors = [
                        // Sélecteurs classiques (select) - priorité haute
                        '#idprod',           
                        '#productid',        
                        '[name="idprod"]',   
                        '[name="productid"]',
                        '.prod_entry_mode_predef select',
                        'select.minwidth200.maxwidth500',
                        'select[onchange*="pbq"]',
                        'select[name*="prod"]',
                        
                        // NOUVEAU v1.3.0: Sélecteurs texte (quand pas de prix configuré)
                        'input[name="idprod"]',
                        'input[name="productid"]', 
                        'input[name="product_ref"]',
                        'input[name="product_label"]',
                        'input.product_ref',
                        'input.product_label',
                        
                        // NOUVEAU v1.3.0: Sélecteurs génériques dans la zone produit
                        '.prod_entry_mode_free input[type="text"]',
                        'td.linecoldescription input[type="text"]',
                        'td.linecolproduct input[type="text"]',
                        'input[name="np_desc"]',  // Nouvelle ligne produit
                        'textarea[name="np_desc"]' // Description en textarea
                    ];
                    
                    var productSelector = null;
                    var selectorType = 'unknown';
                    var foundPattern = '';
                    
                    for (var i = 0; i < selectors.length; i++) {
                        var elem = $(selectors[i]).first();
                        if (elem.length > 0) {
                            // CORRECTION v1.3.0: Accepter SELECT, INPUT et TEXTAREA
                            if (elem.is('select') || elem.is('input[type="text"]') || elem.is('textarea')) {
                                productSelector = elem;
                                selectorType = elem.prop('tagName').toLowerCase();
                                foundPattern = selectors[i];
                                
                                if (window.PRODUCTSELECTOR_CONFIG && window.PRODUCTSELECTOR_CONFIG.debug) {
                                    console.log('ProductSelector v1.3.0: Found', selectorType, 'with pattern:', selectors[i]);
                                }
                                break;
                            }
                        }
                    }
                    
                    // NOUVEAU v1.3.0: Si aucun sélecteur trouvé, chercher une zone produit générique
                    if (!productSelector || productSelector.length === 0) {
                        // Chercher dans les lignes de tableau (pour ajout de ligne)
                        var productCells = [
                            'td.linecoldescription', 
                            'td.linecolproduct', 
                            '.fieldrequired:contains("Produit")',
                            'label:contains("Produit")'
                        ];
                        
                        for (var j = 0; j < productCells.length; j++) {
                            var productCell = $(productCells[j]).first();
                            if (productCell.length > 0) {
                                // Créer un placeholder invisible pour attacher le bouton
                                var placeholder = $('<span class="productselector-placeholder" style="display:inline-block; width:0; height:0;"></span>');
                                productCell.prepend(placeholder);
                                productSelector = placeholder;
                                selectorType = 'placeholder';
                                foundPattern = productCells[j];
                                
                                if (window.PRODUCTSELECTOR_CONFIG && window.PRODUCTSELECTOR_CONFIG.debug) {
                                    console.log('ProductSelector v1.3.0: Created placeholder in:', productCells[j]);
                                }
                                break;
                            }
                        }
                    }
                    
                    if (!productSelector || productSelector.length === 0) {
                        // Retry after delay
                        setTimeout(addProductSelectorButton, 1000);
                        return;
                    }
                    
                    // Check if button already exists
                    if (productSelector.next().hasClass('productselector-btn') || 
                        productSelector.prev().hasClass('productselector-btn') ||
                        productSelector.siblings('.productselector-btn').length > 0) {
                        return;
                    }
                    
                    // Create and add the button
                    var button = $('<button type="button" class="button productselector-btn" title="<?php echo $escapedTitle; ?>">');
                    button.html('<i class="fa fa-th-list"></i>');
                    
                    // CORRECTION v1.3.0: Gestionnaire de clic adapté au type de sélecteur
                    button.on('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        
                        if (typeof ProductSelector !== 'undefined' && typeof ProductSelector.open === 'function') {
                            var targetSelector = selectorType === 'placeholder' ? null : productSelector;
                            
                            ProductSelector.open({
                                context: <?php echo json_encode($data['context']); ?>,
                                objectId: <?php echo (int)$data['objectId']; ?>,
                                targetSelector: targetSelector,
                                socid: <?php echo (int)$data['socid']; ?>,
                                type: <?php echo json_encode($data['type']); ?>,
                                token: <?php echo json_encode($data['token']); ?>,
                                selectorType: selectorType,
                                foundPattern: foundPattern
                            });
                        } else {
                            console.error('ProductSelector module not loaded');
                        }
                    });
                    
                    // CORRECTION v1.3.0: Positionnement adapté selon le type
                    if (selectorType === 'placeholder') {
                        // Pour placeholder, insérer au début de la cellule avec style visible
                        button.css({'margin-right': '5px', 'vertical-align': 'middle'});
                        productSelector.after(button);
                    } else {
                        // Pour input/select/textarea, insérer après avec espacement
                        productSelector.after(' ').after(button);
                    }
                    
                    // Handle Select2 if present
                    if (productSelector.hasClass('select2-hidden-accessible')) {
                        var select2Container = productSelector.next('.select2-container');
                        if (select2Container.length > 0) {
                            select2Container.after(' ').after(button);
                        }
                    }
                    
                    if (window.PRODUCTSELECTOR_CONFIG && window.PRODUCTSELECTOR_CONFIG.debug) {
                        console.log('ProductSelector v1.3.0: Button added successfully');
                        console.log('- Type:', <?php echo json_encode($data['type']); ?>);
                        console.log('- Selector type:', selectorType);
                        console.log('- Found pattern:', foundPattern);
                        console.log('- URL:', window.location.href);
                    }
                }
                
                // Initial attempt to add button
                addProductSelectorButton();
                
                // AMÉLIORATION v1.3.0: Observateur plus robuste pour les changements DOM
                if (window.MutationObserver) {
                    var observer = new MutationObserver(function(mutations) {
                        var shouldRetry = false;
                        mutations.forEach(function(mutation) {
                            if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
                                for (var i = 0; i < mutation.addedNodes.length; i++) {
                                    var node = mutation.addedNodes[i];
                                    if (node.nodeType === 1) { // Element node
                                        var $node = $(node);
                                        if ($node.is('tr, td, table, form') || 
                                            $node.find('input, select, textarea').length > 0) {
                                            shouldRetry = true;
                                            break;
                                        }
                                    }
                                }
                            }
                        });
                        
                        if (shouldRetry) {
                            setTimeout(addProductSelectorButton, 100);
                        }
                    });
                    
                    observer.observe(document.body, {
                        childList: true,
                        subtree: true
                    });
                }
                
                // Fallback pour les anciens navigateurs
                $(document).on('DOMNodeInserted', '.div-table-responsive-no-min, .liste, .fiche', function(e) {
                    setTimeout(addProductSelectorButton, 100);
                });
                
                // Handle AJAX form updates
                if (typeof $.fn.ajaxComplete === 'function') {
                    $(document).ajaxComplete(function() {
                        setTimeout(addProductSelectorButton, 100);
                    });
                }
            });
            </script>
            <?php
            
        } catch (Exception $e) {
            error_log('ProductSelector injectButton error: ' . $e->getMessage());
        }
    }
}
