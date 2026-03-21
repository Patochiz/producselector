<?php
/**
 * Debug configuration script for ProductSelector
 * This script helps enable/disable debug mode and test the module
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../../main.inc.php")) $res = @include "../../main.inc.php";
if (!$res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";

if (!$res) {
    die("Cannot include main.inc.php");
}

// Check permissions
if (!$user->admin) {
    die("Access denied - admin rights required");
}

$action = GETPOST('action', 'alpha');

// Process actions
if ($action == 'enable_debug') {
    $sql = "INSERT INTO ".MAIN_DB_PREFIX."const (name, value, type, note, visible, entity) VALUES ('PRODUCTSELECTOR_DEBUG', '1', 'chaine', 'ProductSelector debug mode', '0', ".$conf->entity.")";
    $sql .= " ON DUPLICATE KEY UPDATE value = '1'";
    $db->query($sql);
    $message = "Mode debug activé";
}

if ($action == 'disable_debug') {
    $sql = "UPDATE ".MAIN_DB_PREFIX."const SET value = '0' WHERE name = 'PRODUCTSELECTOR_DEBUG' AND entity = ".$conf->entity;
    $db->query($sql);
    $message = "Mode debug désactivé";
}

// Get current status
$sql = "SELECT value FROM ".MAIN_DB_PREFIX."const WHERE name = 'PRODUCTSELECTOR_DEBUG' AND entity = ".$conf->entity;
$resql = $db->query($sql);
$debug_enabled = false;
if ($resql) {
    $obj = $db->fetch_object($resql);
    if ($obj && $obj->value == '1') {
        $debug_enabled = true;
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>ProductSelector - Configuration Debug</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .status { padding: 10px; margin: 10px 0; border-radius: 5px; }
        .status.enabled { background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .status.disabled { background-color: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        .button { padding: 8px 16px; margin: 5px; background-color: #007cba; color: white; text-decoration: none; border-radius: 3px; }
        .button:hover { background-color: #005a8c; }
        .button.danger { background-color: #dc3545; }
        .button.danger:hover { background-color: #c82333; }
        .section { border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .code { background-color: #f8f9fa; padding: 10px; border-radius: 3px; font-family: monospace; }
        .message { padding: 10px; margin: 10px 0; background-color: #d1ecf1; border: 1px solid #bee5eb; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>ProductSelector - Configuration Debug</h1>
    
    <?php if (!empty($message)): ?>
        <div class="message"><?php echo $message; ?></div>
    <?php endif; ?>
    
    <div class="section">
        <h2>Statut Debug</h2>
        <div class="status <?php echo $debug_enabled ? 'enabled' : 'disabled'; ?>">
            Mode debug : <?php echo $debug_enabled ? 'ACTIVÉ' : 'DÉSACTIVÉ'; ?>
        </div>
        
        <?php if ($debug_enabled): ?>
            <a href="?action=disable_debug" class="button danger">Désactiver le debug</a>
        <?php else: ?>
            <a href="?action=enable_debug" class="button">Activer le debug</a>
        <?php endif; ?>
    </div>
    
    <div class="section">
        <h2>Tests Disponibles</h2>
        <p>Une fois le debug activé, vous pouvez utiliser ces tests :</p>
        
        <h3>1. Test de filtrage des produits</h3>
        <div class="code">
            <a href="test_filtering.php" target="_blank">test_filtering.php</a>
        </div>
        <p>Vérifie le nombre de produits en vente vs en achat</p>
        
        <h3>2. Test de détection des contextes</h3>
        <div class="code">
            <a href="test_context_detection.php" target="_blank">test_context_detection.php</a>
        </div>
        <p>Teste la détection des documents fournisseurs vs clients</p>
        
        <h3>3. Test spécifique fournisseurs</h3>
        <div class="code">
            <a href="test_supplier.php" target="_blank">test_supplier.php</a>
        </div>
        <p>Test spécialisé pour les documents fournisseurs</p>
        
        <h3>4. Test avec contexte simulé</h3>
        <div class="code">
            <a href="test_context_detection.php?context=ordersuppliercard" target="_blank">test_context_detection.php?context=ordersuppliercard</a>
        </div>
        <p>Simule le contexte d'une commande fournisseur</p>
        
        <h3>5. Test AJAX direct</h3>
        <div class="code">
            <a href="get_products.php?action=getcategories&type=supplier" target="_blank">get_products.php?action=getcategories&type=supplier</a>
        </div>
        <p>Test direct de l'API AJAX pour les fournisseurs</p>
    </div>
    
    <div class="section">
        <h2>Installation des Corrections</h2>
        
        <h3>Étapes :</h3>
        <ol>
            <li><strong>Sauvegardez</strong> le fichier original :
                <div class="code">class/actions_productselector.class.php</div>
            </li>
            <li><strong>Remplacez</strong> le fichier par la version corrigée</li>
            <li><strong>Activez le debug</strong> (bouton ci-dessus)</li>
            <li><strong>Testez</strong> sur une commande fournisseur ou proposition fournisseur</li>
            <li><strong>Lancez les tests</strong> avec les liens ci-dessus</li>
        </ol>
        
        <h3>Vérifications :</h3>
        <ul>
            <li>✅ Le bouton ProductSelector apparaît sur les documents fournisseurs</li>
            <li>✅ Seuls les produits en achat (tobuy=1) sont affichés</li>
            <li>✅ La console du navigateur affiche les logs de debug</li>
            <li>✅ Les tests retournent des résultats cohérents</li>
        </ul>
    </div>
    
    <div class="section">
        <h2>Logs de Debug</h2>
        <p>Avec le debug activé, vérifiez :</p>
        <ul>
            <li><strong>Console navigateur :</strong> F12 → Console</li>
            <li><strong>Logs PHP :</strong> Voir error_log de votre serveur</li>
            <li><strong>Logs Dolibarr :</strong> documents/dolibarr.log</li>
        </ul>
        
        <p>Recherchez les messages contenant "ProductSelector Debug"</p>
    </div>
    
    <div class="section">
        <h2>Diagnostic Rapide</h2>
        
        <?php
        // Quick diagnostic
        $moduleEnabled = isModEnabled('productselector');
        $hasPermissions = $user->rights->produit->lire || $user->rights->service->lire;
        
        echo "<h3>État du module :</h3>";
        echo "<ul>";
        echo "<li>Module activé : " . ($moduleEnabled ? "✅ OUI" : "❌ NON") . "</li>";
        echo "<li>Permissions produits : " . ($hasPermissions ? "✅ OUI" : "❌ NON") . "</li>";
        echo "<li>Debug activé : " . ($debug_enabled ? "✅ OUI" : "❌ NON") . "</li>";
        echo "</ul>";
        
        // Count products
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(tosell) as for_sale,
                    SUM(tobuy) as for_purchase
                FROM ".MAIN_DB_PREFIX."product 
                WHERE entity IN (".getEntity('product').")";
        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            echo "<h3>Produits dans la base :</h3>";
            echo "<ul>";
            echo "<li>Total : " . $obj->total . "</li>";
            echo "<li>En vente (tosell=1) : " . $obj->for_sale . "</li>";
            echo "<li>En achat (tobuy=1) : " . $obj->for_purchase . "</li>";
            echo "</ul>";
        }
        ?>
    </div>
    
    <div class="section">
        <h2>Aide</h2>
        <p>Si le problème persiste :</p>
        <ol>
            <li>Vérifiez que les fichiers sont bien remplacés</li>
            <li>Videz le cache du navigateur</li>
            <li>Vérifiez les permissions des fichiers</li>
            <li>Consultez les logs d'erreurs</li>
            <li>Testez avec un autre utilisateur admin</li>
        </ol>
    </div>
    
</body>
</html>
