<?php
/**
 * Minimal test file to check basic AJAX functionality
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
        'error' => 'Cannot include main.inc.php',
        'debug' => array(
            'current_dir' => getcwd(),
            'files_current' => scandir('.'),
            'files_parent' => file_exists('..') ? scandir('..') : 'parent not accessible',
            'files_grandparent' => file_exists('../..') ? scandir('../..') : 'grandparent not accessible'
        )
    ));
    exit;
}

// Basic response
$response = array(
    'success' => true,
    'message' => 'AJAX test successful',
    'debug' => array(
        'php_version' => phpversion(),
        'dolibarr_loaded' => defined('DOL_DOCUMENT_ROOT'),
        'db_available' => isset($db),
        'user_available' => isset($user),
        'conf_available' => isset($conf),
        'timestamp' => date('Y-m-d H:i:s')
    )
);

// Add more debug info if objects are available
if (isset($user)) {
    $response['debug']['user_id'] = $user->id;
    $response['debug']['user_login'] = $user->login;
}

if (isset($conf)) {
    $response['debug']['dolibarr_main_db_prefix'] = MAIN_DB_PREFIX;
}

echo json_encode($response);
exit;
