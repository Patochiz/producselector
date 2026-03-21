<?php
/* Copyright (C) 2024 Patrick
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    productselector/admin/setup.php
 * \brief   ProductSelector setup page
 */

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../../main.inc.php")) $res = @include "../../main.inc.php";
if (!$res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";
if (!$res) die("Include of main fails");

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

// Load translation files
$langs->loadLangs(array("admin", "productselector@productselector"));

// Access control
if (!$user->admin) {
    accessforbidden();
}

// Parameters
$action = GETPOST('action', 'aZ09');
$value = GETPOST('value', 'alpha');

/*
 * Actions
 */

if ($action == 'set') {
    $result = dolibarr_set_const($db, "PRODUCTSELECTOR_SHOW_STOCK", GETPOST('PRODUCTSELECTOR_SHOW_STOCK', 'alpha'), 'chaine', 0, '', $conf->entity);
    if (!$result > 0) $error++;
    
    $result = dolibarr_set_const($db, "PRODUCTSELECTOR_SHOW_PRICES", GETPOST('PRODUCTSELECTOR_SHOW_PRICES', 'alpha'), 'chaine', 0, '', $conf->entity);
    if (!$result > 0) $error++;
    
    $result = dolibarr_set_const($db, "PRODUCTSELECTOR_EXPAND_FIRST_LEVEL", GETPOST('PRODUCTSELECTOR_EXPAND_FIRST_LEVEL', 'alpha'), 'chaine', 0, '', $conf->entity);
    if (!$result > 0) $error++;
    
    if (!$error) {
        setEventMessages($langs->trans("SetupSaved"), null, 'mesgs');
    } else {
        setEventMessages($langs->trans("Error"), null, 'errors');
    }
}

/*
 * View
 */

$page_name = "ProductSelectorSetup";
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

print dol_get_fiche_head($head, 'settings', '', -1, '');

// Setup page content
print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="set">';

print '<table class="noborder centpercent">';

// Title
print '<tr class="liste_titre">';
print '<td>'.$langs->trans("Parameter").'</td>';
print '<td>'.$langs->trans("Value").'</td>';
print '<td>'.$langs->trans("Description").'</td>';
print '</tr>';

// Show stock
print '<tr class="oddeven">';
print '<td>'.$langs->trans("ShowStock").'</td>';
print '<td>';
print '<input type="checkbox" name="PRODUCTSELECTOR_SHOW_STOCK" value="1"';
if (!empty($conf->global->PRODUCTSELECTOR_SHOW_STOCK)) print ' checked';
print '>';
print '</td>';
print '<td>'.$langs->trans("ShowStockDesc").'</td>';
print '</tr>';

// Show prices
print '<tr class="oddeven">';
print '<td>'.$langs->trans("ShowPrices").'</td>';
print '<td>';
print '<input type="checkbox" name="PRODUCTSELECTOR_SHOW_PRICES" value="1"';
if (!empty($conf->global->PRODUCTSELECTOR_SHOW_PRICES)) print ' checked';
print '>';
print '</td>';
print '<td>'.$langs->trans("ShowPricesDesc").'</td>';
print '</tr>';

// Expand first level
print '<tr class="oddeven">';
print '<td>'.$langs->trans("ExpandFirstLevel").'</td>';
print '<td>';
print '<input type="checkbox" name="PRODUCTSELECTOR_EXPAND_FIRST_LEVEL" value="1"';
if (!empty($conf->global->PRODUCTSELECTOR_EXPAND_FIRST_LEVEL)) print ' checked';
print '>';
print '</td>';
print '<td>'.$langs->trans("ExpandFirstLevelDesc").'</td>';
print '</tr>';

print '</table>';

print '<br>';
print '<div class="center">';
print '<input type="submit" class="button button-save" value="'.$langs->trans("Save").'">';
print '</div>';

print '</form>';

// Page info
print '<br>';
print '<div class="info">';
print '<strong>'.$langs->trans("HowToUse").':</strong><br>';
print $langs->trans("HowToUseDesc");
print '</div>';

// Supported pages
print '<br>';
print load_fiche_titre($langs->trans("SupportedPages"), '', '');

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td>'.$langs->trans("Page").'</td>';
print '<td>'.$langs->trans("Status").'</td>';
print '</tr>';

$pages = array(
    'Invoices' => 'invoicecard',
    'Proposals' => 'propalcard',
    'Orders' => 'ordercard',
    'SupplierOrders' => 'ordersuppliercard',
    'SupplierInvoices' => 'invoicesuppliercard',
    'Contracts' => 'contractcard',
    'Interventions' => 'interventioncard',
    'SupplierProposals' => 'supplier_proposalcard'
);

foreach ($pages as $label => $context) {
    print '<tr class="oddeven">';
    print '<td>'.$langs->trans($label).'</td>';
    print '<td><span class="badge badge-success">'.$langs->trans("Active").'</span></td>';
    print '</tr>';
}

print '</table>';

print dol_get_fiche_end();

// JavaScript to add configuration
print '<script type="text/javascript">
window.PRODUCTSELECTOR_CONFIG = {
    showStock: '.(!empty($conf->global->PRODUCTSELECTOR_SHOW_STOCK) ? 'true' : 'false').',
    showPrices: '.(!empty($conf->global->PRODUCTSELECTOR_SHOW_PRICES) ? 'true' : 'false').',
    expandFirstLevel: '.(!empty($conf->global->PRODUCTSELECTOR_EXPAND_FIRST_LEVEL) ? 'true' : 'false').'
};
</script>';

llxFooter();
$db->close();
