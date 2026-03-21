<?php
/* Copyright (C) 2024 Patrick
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    productselector/admin/about.php
 * \brief   About page of ProductSelector module
 */

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../../main.inc.php")) $res = @include "../../main.inc.php";
if (!$res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";
if (!$res) die("Include of main fails");

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';

// Load translation files
$langs->loadLangs(array("admin", "productselector@productselector"));

// Access control
if (!$user->admin) {
    accessforbidden();
}

/*
 * View
 */

$page_name = "ProductSelectorAbout";
llxHeader('', $langs->trans($page_name));

// Subheader
$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans("BackToModuleList").'</a>';

print load_fiche_titre($langs->trans($page_name), $linkback, 'setup');

// Configuration header
$head = array();
$head[0][0] = DOL_URL_ROOT.'/custom/productselector/admin/setup.php';
$head[0][1] = $langs->trans("Settings");
$head[0][2] = 'settings';

$head[1][0] = DOL_URL_ROOT.'/custom/productselector/admin/about.php';
$head[1][1] = $langs->trans("About");
$head[1][2] = 'about';

print dol_get_fiche_head($head, 'about', '', -1, '');

// About content
print '<div class="about-content">';

print '<h2>'.$langs->trans("ProductSelector").' v1.2.0</h2>';

print '<div class="info">';
print '<p><strong>'.$langs->trans("Description").':</strong><br>';
print $langs->trans("ProductSelectorLongDesc").'</p>';
print '</div>';

print '<br>';

print '<h3>'.$langs->trans("Features").'</h3>';
print '<ul>';
print '<li>'.$langs->trans("Feature1").'</li>';
print '<li>'.$langs->trans("Feature2").'</li>';
print '<li>'.$langs->trans("Feature3").'</li>';
print '<li>'.$langs->trans("Feature4").'</li>';
print '<li>'.$langs->trans("Feature5").'</li>';
print '<li>'.$langs->trans("Feature6").'</li>';
print '<li>'.$langs->trans("Feature7").'</li>';
print '<li>'.$langs->trans("Feature8").'</li>';
print '</ul>';

// New features highlight
print '<div class="info">';
print '<h4>🔧 Corrections v1.2.0</h4>';
print '<ul>';
print '<li><strong>CORRIGÉ - Filtrage automatique</strong> : Les documents fournisseurs affichent maintenant correctement les produits en achat (tobuy=1)</li>';
print '<li><strong>CORRIGÉ - Produits non catégorisés</strong> : Distinction entre produits de vente et d\'achat non catégorisés</li>';
print '<li><strong>NOUVEAU - Test de filtrage</strong> : Outil de diagnostic pour vérifier le bon fonctionnement</li>';
print '<li><strong>AMÉLIORATION - Performance</strong> : Optimisation des requêtes SQL pour le filtrage</li>';
print '</ul>';
print '</div>';

print '<br>';

print '<div class="info">';
print '<h4>🆕 Fonctionnalités v1.1.0</h4>';
print '<ul>';
print '<li><strong>Produits non catégorisés</strong> : Accès direct aux produits sans catégorie</li>';
print '<li><strong>Interface améliorée</strong> : Distinction visuelle des sections spéciales</li>';
print '<li><strong>Performance optimisée</strong> : Chargement plus rapide des grandes listes</li>';
print '<li><strong>Tests de diagnostic</strong> : Outils de dépannage intégrés</li>';
print '</ul>';
print '</div>';

print '<br>';

print '<h3>'.$langs->trans("Author").'</h3>';
print '<p>Patrick - '.date('Y').'</p>';

print '<br>';

print '<h3>'.$langs->trans("License").'</h3>';
print '<p>GNU General Public License v3.0</p>';

print '<br>';

print '<h3>'.$langs->trans("Support").'</h3>';
print '<p>'.$langs->trans("SupportDesc").'</p>';

// Diagnostic tools
print '<br>';
print '<h3>🔧 Outils de diagnostic</h3>';
print '<div class="info">';
print '<p>En cas de problème, utilisez ces outils de diagnostic :</p>';
print '<ul>';
print '<li><a href="'.DOL_URL_ROOT.'/custom/productselector/ajax/test_minimal.php" target="_blank">Test minimal</a> - Vérification de base</li>';
print '<li><a href="'.DOL_URL_ROOT.'/custom/productselector/ajax/test_debug.php" target="_blank">Test complet</a> - Diagnostic détaillé</li>';
print '<li><a href="'.DOL_URL_ROOT.'/custom/productselector/ajax/test_filtering.php" target="_blank"><strong>Test de filtrage</strong></a> - <span style="color: #007bff;">NOUVEAU</span> Vérification du filtrage vente/achat</li>';
print '</ul>';
print '</div>';

print '<br>';

// Important notice
print '<div style="background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px;">';
print '<h4>⚠️ Important pour les documents fournisseurs</h4>';
print '<p>Si des produits n\'apparaissent pas dans vos commandes fournisseurs :</p>';
print '<ol>';
print '<li>Utilisez le <a href="'.DOL_URL_ROOT.'/custom/productselector/ajax/test_filtering.php" target="_blank">test de filtrage</a> pour diagnostiquer</li>';
print '<li>Vérifiez que vos produits sont configurés pour l\'achat : Fiche produit > Onglet "Achat" > Cochez "Ce produit est en achat"</li>';
print '<li>Les documents clients affichent les produits avec <code>tosell=1</code></li>';
print '<li>Les documents fournisseurs affichent les produits avec <code>tobuy=1</code></li>';
print '</ol>';
print '</div>';

print '<br>';

print '<h3>'.$langs->trans("Changelog").'</h3>';
print '<div class="info">';
print '<strong>Version 1.2.0</strong> - '.date('Y-m-d').'<br>';
print '<ul>';
print '<li>🔧 CORRIGÉ : Filtrage automatique par type de document (vente/achat)</li>';
print '<li>🔧 CORRIGÉ : Support des produits fournisseurs dans les commandes</li>';
print '<li>✅ NOUVEAU : Test de filtrage pour diagnostic</li>';
print '<li>✅ AMÉLIORATION : Optimisation des requêtes SQL</li>';
print '</ul>';
print '<br>';
print '<strong>Version 1.1.0</strong> - 2024<br>';
print '<ul>';
print '<li>✅ Ajout des produits non catégorisés</li>';
print '<li>✅ Interface utilisateur améliorée</li>';
print '<li>✅ Optimisation des performances</li>';
print '<li>✅ Outils de diagnostic intégrés</li>';
print '</ul>';
print '<br>';
print '<strong>Version 1.0.0</strong> - 2024<br>';
print '<ul>';
print '<li>'.$langs->trans("InitialRelease").'</li>';
print '</ul>';
print '</div>';

print '</div>';

// Module info
$modInfo = array(
    'Version' => '1.2.0',
    'Dolibarr min' => '14.0.0',
    'PHP min' => '7.0',
    'Database' => 'MySQL / MariaDB / PostgreSQL',
    'Dependencies' => 'Products, Categories'
);

print '<br>';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td>'.$langs->trans("TechnicalInfo").'</td>';
print '<td>'.$langs->trans("Value").'</td>';
print '</tr>';

foreach ($modInfo as $key => $value) {
    print '<tr class="oddeven">';
    print '<td>'.$langs->trans($key).'</td>';
    print '<td>'.$value.'</td>';
    print '</tr>';
}

print '</table>';

// Quick start guide
print '<br>';
print '<h3>🚀 Démarrage rapide</h3>';
print '<div class="info">';
print '<ol>';
print '<li>Allez sur une page de commande, facture ou devis</li>';
print '<li>Cherchez le bouton 📋 à côté du sélecteur de produits</li>';
print '<li>Cliquez pour ouvrir le sélecteur par catégories</li>';
print '<li>Naviguez dans vos catégories ou utilisez la recherche</li>';
print '<li>Les produits s\'affichent selon le type de document (vente/achat)</li>';
print '<li>Les produits non catégorisés apparaissent en haut de liste</li>';
print '<li>Cliquez "Sélectionner" pour ajouter un produit</li>';
print '</ol>';
print '</div>';

print dol_get_fiche_end();

llxFooter();
$db->close();
