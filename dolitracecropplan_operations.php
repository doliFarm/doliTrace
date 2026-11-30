<?php
/* Copyright (C) 2026       Luigi Grillo - doliFarm.com	<info@dolifarm.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       dolitracecropplan_operations.php
 * \ingroup    dolitrace
 * \brief      Tab for Operations linked to a Crop Plan
 */

// --------------------------------------------------------------------
// BOOTSTRAP ROBUSTO
// --------------------------------------------------------------------
$res = 0;
if (! $res && ! empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) $res = @include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1; $j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) { $i--; $j--; }
if (! $res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) $res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
if (! $res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) $res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
if (! $res && file_exists("../main.inc.php")) $res = @include "../main.inc.php";
if (! $res && file_exists("../../main.inc.php")) $res = @include "../../main.inc.php";
if (! $res) die("Include of main fails");

require_once DOL_DOCUMENT_ROOT . '/core/class/html.formcompany.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/date.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';

// Caricamento Classi del Modulo
dol_include_once('/dolitrace/class/dolitracecropplan.class.php');
// Assumiamo che la classe per le operazioni si chiami DoliTraceOperation
dol_include_once('/dolitrace/class/dolitraceoperation.class.php'); 
dol_include_once('/dolitrace/lib/dolitrace_cropplan.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_access.lib.php');

// Langs
$langs->loadLangs(array("dolitrace@dolitrace", "products", "other", "dict"));

// Parametri
$id = GETPOSTINT('id');
$action = GETPOST('action', 'aZ09');

// Oggetti
$object = new DoliTraceCropplan($db);
$child = new DoliTraceOperation($db); // Oggetto Operazione
$product_static = new Product($db);

// Security check
if ($id > 0) {
    $object->fetch($id);
}

if (!isModEnabled('dolitrace')) accessforbidden('Module not enabled');

// Permessi specifici per leggere le Operazioni
// Nota: Verifica che 'dolitraceoperation' sia il nome corretto del diritto nel descrittore modulo
$permissiontoread = $user->hasRight('dolitrace', 'dolitraceoperation', 'read');
$permissiontowrite = $user->hasRight('dolitrace', 'dolitraceoperation', 'write');

if (!$permissiontoread) accessforbidden();
dolitraceCheckAccess($user, $object);


/*
 * View
 */
$form = new Form($db);
$title = $object->ref . " - " . $langs->trans('Operations');
$help_url = '';

llxHeader('', $title, $help_url);

if ($id > 0) {
    // 1. HEADER DEL PIANO COLTURALE
    // Assicurati di aver aggiunto il tab 'operations' nella lib (vedi istruzioni sotto)
    $head = dolitracecropplanPrepareHead($object);
    
    // Il secondo parametro 'operations' deve corrispondere alla chiave nell'array $head della lib
    print dol_get_fiche_head($head, 'operations', $langs->trans("DoliTraceCropplan"), -1, $object->picto);

    // Link al padre
    $linkback = '<a href="' . dol_buildpath('/dolitrace/dolitracecropplan_list.php', 1) . '">' . $langs->trans("BackToList") . '</a>';
    
    // Banner Principale
    dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref');

    print '<div class="fichecenter">';
    print '<div class="underbanner clearboth"></div>';
    print load_fiche_titre($langs->trans("CropPlanTimeline"), '', 'generic');
    
    // Operations and records of the register of treatments and fertilizations of the plan, by date
    $rows = array();
    $types = $child->fields['fk_operation_type']['arrayofkeyval'] ?? array();
    $sql = "SELECT t.rowid, t.ref, t.label, t.date_op, t.fk_operation_type, t.fk_product, t.qty_used, t.status";
    $sql .= " FROM ".$db->prefix()."dolitrace_operation as t";
    $sql .= " WHERE t.fk_cropplan = ".((int) $object->id)." AND t.entity IN (".getEntity('dolitraceoperation').")";
    $resql = $db->query($sql);
    if ($resql) {
        while ($obj = $db->fetch_object($resql)) {
            $rows[] = array('kind' => 'operation', 'date' => $db->jdate($obj->date_op), 'obj' => $obj);
        }
        $db->free($resql);
    } else {
        dol_print_error($db);
    }
    $canreadregister = $user->hasRight('dolitrace', 'dolitracetreatment', 'read');
    if ($canreadregister) {
        dol_include_once('/dolitrace/class/dolitracetreatment.class.php');
        $record = new DoliTraceTreatment($db);
        $sql = "SELECT DISTINCT t.rowid, t.ref, t.kind, t.date_start, t.status, t.version";
        $sql .= " FROM ".$db->prefix()."dolitrace_treatment as t";
        $sql .= " LEFT JOIN ".$db->prefix()."dolitrace_treatment_target as g ON g.fk_treatment = t.rowid AND g.fk_cropplan = ".((int) $object->id);
        $sql .= " WHERE t.entity IN (".getEntity('dolitracetreatment').") AND (t.fk_cropplan = ".((int) $object->id)." OR g.rowid IS NOT NULL)";
        $resql = $db->query($sql);
        if ($resql) {
            while ($obj = $db->fetch_object($resql)) {
                $obj->products = array();
                $rows[] = array('kind' => 'register', 'date' => $db->jdate($obj->date_start), 'obj' => $obj);
            }
            $db->free($resql);
        }
        // Products of the records
        $recordids = array();
        foreach ($rows as $k => $row) {
            if ($row['kind'] == 'register') {
                $recordids[(int) $row['obj']->rowid] = $k;
            }
        }
        if (count($recordids)) {
            $resql = $db->query("SELECT fk_treatment, product_label FROM ".$db->prefix()."dolitrace_treatment_product WHERE fk_treatment IN (".$db->sanitize(implode(',', array_keys($recordids))).") ORDER BY rang");
            if ($resql) {
                while ($obj = $db->fetch_object($resql)) {
                    $rows[$recordids[(int) $obj->fk_treatment]]['obj']->products[] = (string) $obj->product_label;
                }
                $db->free($resql);
            }
        }
    }
    usort($rows, static function ($a, $b) {
        return ((int) $b['date'] <=> (int) $a['date']);
    });

    // Buttons: new operation, new records of the register
    print '<div class="tabsAction">';
    if ($permissiontowrite) {
        print dolGetButtonAction('', $langs->trans('AddOperation'), 'default', dol_buildpath('/dolitrace/dolitraceoperation_card.php', 1).'?action=create&fk_cropplan='.$object->id);
    }
    if ($user->hasRight('dolitrace', 'dolitracetreatment', 'write')) {
        $back = urlencode(dol_buildpath('/dolitrace/dolitracecropplan_operations.php', 1).'?id='.$object->id);
        print dolGetButtonAction('', $langs->trans('TreatmentNewPlantProtection'), 'default', dol_buildpath('/dolitrace/dolitracetreatment_card.php', 1).'?action=create&kind=1&fk_cropplan='.$object->id.'&backtopage='.$back);
        print dolGetButtonAction('', $langs->trans('TreatmentNewFertilization'), 'default', dol_buildpath('/dolitrace/dolitracetreatment_card.php', 1).'?action=create&kind=2&fk_cropplan='.$object->id.'&backtopage='.$back);
    }
    print '</div>';

    print '<div class="div-table-responsive-no-min">';
    print '<table class="noborder centpercent">';
    print '<tr class="liste_titre">';
    print '<td>'.$langs->trans("Ref").'</td>';
    print '<td>'.$langs->trans("Date").'</td>';
    print '<td>'.$langs->trans("Type").'</td>';
    print '<td>'.$langs->trans("Label").'</td>';
    print '<td>'.$langs->trans("ProductInput").'</td>';
    print '<td class="right">'.$langs->trans("QtyUsed").'</td>';
    print '<td class="right">'.$langs->trans("Status").'</td>';
    print '</tr>';

    foreach ($rows as $row) {
        $obj = $row['obj'];
        print '<tr class="oddeven">';
        if ($row['kind'] == 'operation') {
            $child->id = $obj->rowid;
            $child->ref = $obj->ref;
            $child->label = $obj->label;
            $child->status = $obj->status;
            print '<td class="nowraponall">'.$child->getNomUrl(1).'</td>';
            print '<td class="nowraponall">'.dol_print_date($row['date'], 'dayhour').'</td>';
            print '<td>'.dol_escape_htmltag($types[$obj->fk_operation_type] ?? $langs->trans($obj->fk_operation_type)).'</td>';
            print '<td>'.dol_escape_htmltag($obj->label).'</td>';
            print '<td>';
            if ($obj->fk_product > 0 && $product_static->fetch($obj->fk_product) > 0) {
                print $product_static->getNomUrl(1, "", 0, -1, 0, "", 1);
            }
            print '</td>';
            print '<td class="right nowraponall">';
            if ($obj->qty_used > 0) {
                print price(price2num($obj->qty_used, 'MS'), 0, $langs, 0, 0, -1);
                if ($obj->fk_product > 0 && $product_static->id > 0 && $product_static->fk_unit > 0) {
                    print ' '.$product_static->getLabelOfUnit('short', $langs, 1);
                }
            }
            print '</td>';
            print '<td class="right">'.$child->getLibStatut(5).'</td>';
        } else {
            // Record of the register: data on its card (products with dose and area)
            $record->id = $obj->rowid;
            $record->ref = $obj->ref;
            $record->kind = $obj->kind;
            $record->status = $obj->status;
            $record->version = $obj->version;
            print '<td class="nowraponall">'.$record->getNomUrl(1).'</td>';
            print '<td class="nowraponall">'.dol_print_date($row['date'], 'dayhour').'</td>';
            print '<td>'.img_picto('', 'fa-book', 'class="pictofixedwidth opacitymedium"').$langs->trans((int) $obj->kind == 2 ? 'TreatmentKindFertilization' : 'TreatmentKindPlantProtection').'</td>';
            print '<td class="opacitymedium">'.$langs->trans('TreatmentRegisterTab').'</td>';
            print '<td>'.dol_escape_htmltag(implode(', ', $obj->products)).'</td>';
            print '<td></td>';
            print '<td class="right">'.$record->getLibStatut(5).'</td>';
        }
        print '</tr>';
    }
    if (!count($rows)) {
        print '<tr><td colspan="7"><span class="opacitymedium">'.$langs->trans("None").'</span></td></tr>';
    }
    print '</table>';
    print '</div>';

    print '</div>';
    print dol_get_fiche_end();
}

llxFooter();
$db->close();