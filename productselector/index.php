<?php
/* Copyright (C) 2024 Patrick
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    productselector/index.php
 * \brief   Main page of ProductSelector module
 */

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../main.inc.php")) $res = @include "../main.inc.php";
if (!$res && file_exists("../../main.inc.php")) $res = @include "../../main.inc.php";
if (!$res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";
if (!$res) die("Include of main fails");

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

// Load translation files
$langs->loadLangs(array("admin", "productselector@productselector"));

// Access control
if (!$user->rights->produit->lire && !$user->rights->service->lire) {
    accessforbidden();
}

// Check if module is enabled
if (!isModEnabled('productselector')) {
    accessforbidden('Module not enabled');
}

/*
 * View
 */

$page_name = "ProductSelector";
llxHeader('', $langs->trans($page_name));

// Page header
print load_fiche_titre($langs->trans("Module500500Name").' v1.2.0', '', 'product');

print '<div class="info">';
print '<p>'.$langs->trans("ProductSelectorLongDesc").'</p>';
print '</div>';

print '<br>';

// Important info about v1.2.0
print '<div style="background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin-bottom: 20px;">';
print '<h4>🔧 Version 1.2.0 - Corrections importantes</h4>';
print '<ul>';
print '<li><strong>CORRIGÉ</strong> : Les documents fournisseurs affichent maintenant correctement les produits en achat</li>';
print '<li><strong>NOUVEAU</strong> : Test de filtrage pour vérifier le bon fonctionnement</li>';
print '<li><strong>AMÉLIORATION</strong> : Filtrage automatique selon le type de document</li>';
print '</ul>';
print '<p><a href="'.DOL_URL_ROOT.'/custom/productselector/ajax/test_filtering.php" target="_blank" class="button">🔍 Tester le filtrage</a></p>';
print '</div>';

// Configuration link for admins
if ($user->admin) {
    print '<div class="center">';
    print '<a class="button" href="'.DOL_URL_ROOT.'/custom/productselector/admin/setup.php">';
    print $langs->trans("Setup");
    print '</a>';
    print ' ';
    print '<a class="button" href="'.DOL_URL_ROOT.'/custom/productselector/admin/about.php">';
    print $langs->trans("About");
    print '</a>';
    print '</div>';
    print '<br>';
}

// Usage instructions
print load_fiche_titre($langs->trans("HowToUse"), '', '');

print '<div class="info">';
print '<p>'.$langs->trans("HowToUseDesc").'</p>';
print '</div>';

print '<br>';

// Product types explanation
print load_fiche_titre('Types de produits', '', '');

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td>Type de document</td>';
print '<td>Produits affichés</td>';
print '<td>Configuration requise</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td><strong>Documents clients</strong><br>';
print '<small>Factures, devis, commandes clients, contrats, interventions</small></td>';
print '<td>Produits en <strong>vente</strong></td>';
print '<td>Fiche produit > Onglet "Vente" > ✅ "Ce produit est en vente"</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td><strong>Documents fournisseurs</strong><br>';
print '<small>Commandes, factures, propositions fournisseurs</small></td>';
print '<td>Produits en <strong>achat</strong></td>';
print '<td>Fiche produit > Onglet "Achat" > ✅ "Ce produit est en achat"</td>';
print '</tr>';

print '</table>';

print '<br>';

// Supported pages
print load_fiche_titre($langs->trans("SupportedPages"), '', '');

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td>'.$langs->trans("Page").'</td>';
print '<td>Type de produits</td>';
print '<td>'.$langs->trans("Status").'</td>';
print '</tr>';

$pages = array(
    'Invoices' => array('invoicecard', 'Vente (tosell=1)'),
    'Proposals' => array('propalcard', 'Vente (tosell=1)'),
    'Orders' => array('ordercard', 'Vente (tosell=1)'),
    'SupplierOrders' => array('ordersuppliercard', 'Achat (tobuy=1)'),
    'SupplierInvoices' => array('invoicesuppliercard', 'Achat (tobuy=1)'),
    'Contracts' => array('contractcard', 'Vente (tosell=1)'),
    'Interventions' => array('interventioncard', 'Vente (tosell=1)'),
    'SupplierProposals' => array('supplier_proposalcard', 'Achat (tobuy=1)')
);

foreach ($pages as $label => $info) {
    print '<tr class="oddeven">';
    print '<td>'.$langs->trans($label).'</td>';
    print '<td>'.$info[1].'</td>';
    print '<td><span class="badge badge-success">'.$langs->trans("Active").'</span></td>';
    print '</tr>';
}

print '</table>';

print '<br>';

// Diagnostic tools
print load_fiche_titre('Outils de diagnostic', '', '');

print '<div class="info">';
print '<p>Utilisez ces outils pour vérifier le bon fonctionnement du module :</p>';
print '<ul>';
print '<li><a href="'.DOL_URL_ROOT.'/custom/productselector/ajax/test_minimal.php" target="_blank">Test minimal</a> - Vérification de base</li>';
print '<li><a href="'.DOL_URL_ROOT.'/custom/productselector/ajax/test_debug.php" target="_blank">Test complet</a> - Diagnostic détaillé</li>';
print '<li><a href="'.DOL_URL_ROOT.'/custom/productselector/ajax/test_filtering.php" target="_blank"><strong>Test de filtrage</strong></a> - <span style="color: #007bff;">NOUVEAU</span> Vérification du filtrage vente/achat</li>';
print '</ul>';
print '</div>';

llxFooter();
$db->close();
