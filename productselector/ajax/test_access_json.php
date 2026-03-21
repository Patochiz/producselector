<?php
/**
 * Test d'accès avec retour JSON garanti
 */

// Headers pour forcer JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Capturer toutes les erreurs
ob_start();
$response = array(
    'success' => false,
    'test' => 'access_json',
    'timestamp' => date('Y-m-d H:i:s'),
    'steps' => array()
);

try {
    // Étape 1: Vérifier l'environnement
    $response['steps']['environment'] = array(
        'php_version' => phpversion(),
        'current_dir' => getcwd(),
        'request_uri' => isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : 'N/A'
    );

    // Étape 2: Vérifier les fichiers main.inc.php
    $mainFiles = array("../../main.inc.php", "../../../main.inc.php");
    $response['steps']['main_files'] = array();
    
    foreach ($mainFiles as $file) {
        $response['steps']['main_files'][$file] = array(
            'exists' => file_exists($file),
            'readable' => file_exists($file) ? is_readable($file) : false,
            'size' => file_exists($file) ? filesize($file) : 0
        );
    }

    // Étape 3: Essayer d'inclure Dolibarr
    $res = 0;
    $include_result = array();
    
    if (!$res && file_exists("../../main.inc.php")) {
        $include_result['../../main.inc.php'] = 'attempted';
        $res = @include "../../main.inc.php";
        $include_result['../../main.inc.php'] = $res ? 'success' : 'failed';
    }
    
    if (!$res && file_exists("../../../main.inc.php")) {
        $include_result['../../../main.inc.php'] = 'attempted';
        $res = @include "../../../main.inc.php";
        $include_result['../../../main.inc.php'] = $res ? 'success' : 'failed';
    }
    
    $response['steps']['include_result'] = $include_result;
    $response['steps']['dolibarr_loaded'] = $res ? true : false;

    if (!$res) {
        $response['error'] = 'Cannot include main.inc.php';
        $response['steps']['directory_listing'] = array(
            'current' => scandir('.'),
            'parent' => file_exists('..') ? scandir('..') : 'not_accessible'
        );
    } else {
        // Étape 4: Vérifier les objets Dolibarr
        $response['steps']['dolibarr_objects'] = array(
            'DOL_DOCUMENT_ROOT' => defined('DOL_DOCUMENT_ROOT'),
            'db_object' => isset($db),
            'user_object' => isset($user),
            'conf_object' => isset($conf)
        );

        if (isset($user)) {
            $response['steps']['user_info'] = array(
                'id' => $user->id,
                'login' => $user->login,
                'connected' => $user->id > 0
            );
        }

        // Étape 5: Vérifier les permissions
        $response['steps']['permissions'] = array(
            'product_read' => isset($user->rights->produit->lire) ? $user->rights->produit->lire : false,
            'service_read' => isset($user->rights->service->lire) ? $user->rights->service->lire : false
        );

        // Étape 6: Module ProductSelector
        if (function_exists('isModEnabled')) {
            $response['steps']['module_status'] = array(
                'productselector_enabled' => isModEnabled('productselector'),
                'product_enabled' => isModEnabled('product'),
                'categorie_enabled' => isModEnabled('categorie')
            );
        }

        // Étape 7: Test base de données simple
        if (isset($db)) {
            try {
                $sql = "SELECT COUNT(*) as nb FROM " . MAIN_DB_PREFIX . "product LIMIT 1";
                $resql = $db->query($sql);
                if ($resql) {
                    $obj = $db->fetch_object($resql);
                    $response['steps']['database_test'] = array(
                        'connection' => 'ok',
                        'total_products' => (int)$obj->nb
                    );
                    $db->free($resql);
                } else {
                    $response['steps']['database_test'] = array(
                        'connection' => 'error',
                        'error' => $db->lasterror()
                    );
                }
            } catch (Exception $e) {
                $response['steps']['database_test'] = array(
                    'connection' => 'exception',
                    'error' => $e->getMessage()
                );
            }
        }

        $response['success'] = true;
    }

} catch (Exception $e) {
    $response['error'] = $e->getMessage();
    $response['trace'] = $e->getTraceAsString();
}

// Nettoyer le buffer de sortie
$output = ob_get_clean();
if (!empty($output)) {
    $response['unexpected_output'] = $output;
}

// Retourner toujours du JSON valide
echo json_encode($response, JSON_PRETTY_PRINT);
exit;
