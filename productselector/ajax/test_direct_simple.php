<?php
/**
 * Test direct simple de get_products.php avec gestion d'erreurs
 */

// Capturer toute erreur
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== Test Direct get_products.php ===\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n\n";

// Test des différents appels
$tests = array(
    array(
        'name' => 'Categories Customer',
        'params' => array('action' => 'getcategories', 'type' => 'customer', 'token' => '')
    ),
    array(
        'name' => 'Categories Supplier',  
        'params' => array('action' => 'getcategories', 'type' => 'supplier', 'token' => '')
    ),
    array(
        'name' => 'Products Category 1 Customer',
        'params' => array('action' => 'getproducts', 'catid' => '1', 'type' => 'customer', 'socid' => '0', 'token' => '')
    ),
    array(
        'name' => 'Products Category 1 Supplier',
        'params' => array('action' => 'getproducts', 'catid' => '1', 'type' => 'supplier', 'socid' => '0', 'token' => '')
    )
);

foreach ($tests as $test) {
    echo "--- Test: {$test['name']} ---\n";
    
    // Simuler les paramètres POST
    $_POST = $test['params'];
    
    // Capturer la sortie
    ob_start();
    
    try {
        // Capturer les erreurs aussi
        $error_output = '';
        set_error_handler(function($severity, $message, $file, $line) use (&$error_output) {
            $error_output .= "PHP Error: $message in $file at line $line\n";
        });
        
        // Inclure le script
        include 'get_products.php';
        
        restore_error_handler();
        
    } catch (Exception $e) {
        echo "EXCEPTION: " . $e->getMessage() . "\n";
        echo "TRACE: " . $e->getTraceAsString() . "\n";
    } catch (Error $e) {
        echo "FATAL ERROR: " . $e->getMessage() . "\n";
        echo "TRACE: " . $e->getTraceAsString() . "\n";
    }
    
    $output = ob_get_clean();
    
    if (!empty($error_output)) {
        echo "ERREURS PHP:\n$error_output\n";
    }
    
    echo "SORTIE:\n";
    if (!empty($output)) {
        // Vérifier si c'est du JSON valide
        $json_data = json_decode($output, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            echo "✓ JSON VALIDE\n";
            echo "Success: " . ($json_data['success'] ? 'true' : 'false') . "\n";
            if (isset($json_data['debug'])) {
                echo "Debug info disponible: Oui\n";
            }
            if (!$json_data['success'] && isset($json_data['error'])) {
                echo "Erreur: " . $json_data['error'] . "\n";
            }
        } else {
            echo "✗ JSON INVALIDE - Erreur: " . json_last_error_msg() . "\n";
            echo "Sortie brute (premiers 500 caractères):\n";
            echo substr($output, 0, 500) . "\n";
        }
    } else {
        echo "Aucune sortie\n";
    }
    
    echo "\n";
}

echo "=== Fin du test ===\n";
