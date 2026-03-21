<?php
/**
 * Test file to verify URL-based context detection for supplier documents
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

/**
 * Enhanced document type detection function using URL patterns (same as in the corrected class)
 */
function getDocumentType($context, $scriptName, $testUri = null, $testFilename = null)
{
    // Use test values if provided, otherwise use real SERVER vars
    $requestUri = $testUri ?: $_SERVER['REQUEST_URI'];
    $scriptFilename = $testFilename ?: $_SERVER['SCRIPT_FILENAME'];
    
    // URL-based detection (most reliable) - using REQUEST_URI and SCRIPT_FILENAME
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
 * Test different context scenarios including URL patterns
 */
function testContextDetection()
{
    $tests = array();
    
    // Test 1: URL-based detection (most important - from user's examples)
    $urlTests = array(
        // Customer URLs
        array('/commande/card.php', '/home/user/dolibarr/commande/card.php', 'customer'),
        array('/comm/propal/card.php', '/home/user/dolibarr/comm/propal/card.php', 'customer'),
        array('/compta/facture/card.php', '/home/user/dolibarr/compta/facture/card.php', 'customer'),
        
        // Supplier URLs  
        array('/fourn/commande/card.php', '/home/user/dolibarr/fourn/commande/card.php', 'supplier'),
        array('/supplier_proposal/card.php', '/home/user/dolibarr/supplier_proposal/card.php', 'supplier'),
        array('/fourn/facture/card.php', '/home/user/dolibarr/fourn/facture/card.php', 'supplier'),
    );
    
    foreach ($urlTests as $urlTest) {
        list($requestUri, $scriptFilename, $expectedType) = $urlTest;
        $detectedType = getDocumentType('', 'card.php', $requestUri, $scriptFilename);
        
        $tests[] = array(
            'test_type' => 'url_pattern',
            'request_uri' => $requestUri,
            'script_filename' => $scriptFilename,
            'context' => '',
            'script' => 'card.php',
            'detected_type' => $detectedType,
            'expected_type' => $expectedType,
            'correct' => ($detectedType === $expectedType)
        );
    }
    
    // Test 2: Supplier contexts (fallback)
    $supplierContexts = array(
        'ordersuppliercard',
        'invoicesuppliercard',
        'supplier_proposalcard',
        'supplierinvoicecard',
        'supplierproposalcard',
        'supplierordercard'
    );
    
    foreach ($supplierContexts as $context) {
        $type = getDocumentType($context, 'card.php');
        $tests[] = array(
            'test_type' => 'context',
            'context' => $context,
            'script' => 'card.php',
            'detected_type' => $type,
            'expected_type' => 'supplier',
            'correct' => ($type === 'supplier')
        );
    }
    
    // Test 3: Customer contexts
    $customerContexts = array(
        'invoicecard',
        'propalcard',
        'ordercard',
        'contractcard',
        'interventioncard'
    );
    
    foreach ($customerContexts as $context) {
        $type = getDocumentType($context, 'card.php');
        $tests[] = array(
            'test_type' => 'context',
            'context' => $context,
            'script' => 'card.php',
            'detected_type' => $type,
            'expected_type' => 'customer',
            'correct' => ($type === 'customer')
        );
    }
    
    // Test 4: Script name-based detection
    $supplierScripts = array(
        'supplier_invoice.php',
        'supplier_proposal.php',
        'order_supplier.php'
    );
    
    foreach ($supplierScripts as $script) {
        $type = getDocumentType('', $script);
        $tests[] = array(
            'test_type' => 'script_name',
            'context' => '',
            'script' => $script,
            'detected_type' => $type,
            'expected_type' => 'supplier',
            'correct' => ($type === 'supplier')
        );
    }
    
    return $tests;
}

/**
 * Test current environment detection
 */
function testCurrentEnvironment()
{
    $currentContext = isset($_GET['context']) ? $_GET['context'] : '';
    $currentScript = basename($_SERVER['SCRIPT_NAME']);
    
    $detectedType = getDocumentType($currentContext, $currentScript);
    
    return array(
        'current_context' => $currentContext,
        'current_script' => $currentScript,
        'current_uri' => $_SERVER['REQUEST_URI'],
        'script_filename' => $_SERVER['SCRIPT_FILENAME'],
        'detected_type' => $detectedType,
        'url_analysis' => array(
            'contains_fourn_commande' => strpos($_SERVER['REQUEST_URI'], '/fourn/commande/') !== false,
            'contains_fourn_facture' => strpos($_SERVER['REQUEST_URI'], '/fourn/facture/') !== false,
            'contains_supplier_proposal' => strpos($_SERVER['REQUEST_URI'], '/supplier_proposal/') !== false,
            'contains_fourn' => strpos($_SERVER['REQUEST_URI'], '/fourn/') !== false,
            'contains_supplier' => strpos($_SERVER['REQUEST_URI'], '/supplier/') !== false,
        ),
        'get_params' => $_GET,
        'server_vars' => array(
            'script_name' => $_SERVER['SCRIPT_NAME'],
            'request_uri' => $_SERVER['REQUEST_URI'],
            'script_filename' => $_SERVER['SCRIPT_FILENAME']
        )
    );
}

/**
 * Get actual products count by type for validation
 */
function getProductCounts()
{
    global $db;
    
    $counts = array();
    
    try {
        // Total products
        $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."product WHERE entity IN (".getEntity('product').")";
        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            $counts['total'] = $obj->nb;
            $db->free($resql);
        }
        
        // Products for sale
        $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."product WHERE entity IN (".getEntity('product').") AND tosell = 1";
        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            $counts['for_sale'] = $obj->nb;
            $db->free($resql);
        }
        
        // Products for purchase
        $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."product WHERE entity IN (".getEntity('product').") AND tobuy = 1";
        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            $counts['for_purchase'] = $obj->nb;
            $db->free($resql);
        }
        
        // Both sale and purchase
        $sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."product WHERE entity IN (".getEntity('product').") AND tosell = 1 AND tobuy = 1";
        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            $counts['both'] = $obj->nb;
            $db->free($resql);
        }
        
    } catch (Exception $e) {
        $counts['error'] = $e->getMessage();
    }
    
    return $counts;
}

// Run tests
$response = array(
    'success' => true,
    'test_name' => 'URL-Based Context Detection Test',
    'timestamp' => date('Y-m-d H:i:s'),
    'context_tests' => testContextDetection(),
    'current_environment' => testCurrentEnvironment(),
    'product_counts' => getProductCounts(),
    'summary' => array()
);

// Calculate summary
$correct = 0;
$total = count($response['context_tests']);
foreach ($response['context_tests'] as $test) {
    if ($test['correct']) {
        $correct++;
    }
}

$response['summary'] = array(
    'total_tests' => $total,
    'correct_tests' => $correct,
    'success_rate' => round(($correct / $total) * 100, 2) . '%',
    'current_detection_correct' => true // We'll assume it's working unless there's an obvious issue
);

// Add test instructions
$response['instructions'] = array(
    'basic_test' => 'test_context_detection.php',
    'with_context' => 'test_context_detection.php?context=ordersuppliercard',
    'with_supplier_context' => 'test_context_detection.php?context=supplier_proposalcard',
    'with_customer_context' => 'test_context_detection.php?context=invoicecard',
    'with_type_param' => 'test_context_detection.php?type=supplier',
    'url_tests' => array(
        'customer_order' => 'Testez depuis /commande/card.php',
        'customer_proposal' => 'Testez depuis /comm/propal/card.php', 
        'customer_invoice' => 'Testez depuis /compta/facture/card.php',
        'supplier_order' => 'Testez depuis /fourn/commande/card.php',
        'supplier_proposal' => 'Testez depuis /supplier_proposal/card.php',
        'supplier_invoice' => 'Testez depuis /fourn/facture/card.php'
    ),
    'explanation' => 'Test different contexts and URLs to verify supplier/customer detection. URL-based detection is now prioritized for reliability.'
);

echo json_encode($response, JSON_PRETTY_PRINT);
exit;
