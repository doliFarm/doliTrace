<?php
/* Copyright (C) 2017       Laurent Destailleur     <eldy@users.sourceforge.net>
 * Copyright (C) 2024-2025  Frédéric France         <frederic.france@free.fr>
 * Copyright (C) 2026       Luigi Grillo - doliFarm.com	<info@dolifarm.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file       dolitraceharvest_card.php
 * \ingroup    dolitrace
 * \brief      Page to create/edit/view dolitraceharvest
 */

// Load Dolibarr environment
$res = 0;
if (! $res && ! empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) $res = @include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
if (! $res && file_exists("../main.inc.php")) $res = @include "../main.inc.php";
if (! $res && file_exists("../../main.inc.php")) $res = @include "../../main.inc.php";
if (! $res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";
if (! $res) die("Include of main fails");

include_once DOL_DOCUMENT_ROOT.'/core/class/html.formcompany.class.php';
include_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
include_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';

dol_include_once('/dolitrace/class/dolitraceharvest.class.php');
dol_include_once('/dolitrace/class/dolitracecropplan.class.php'); 
dol_include_once('/dolitrace/lib/dolitrace_harvest.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_state.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_notebook.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_access.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_destination.lib.php');
dol_include_once('/dolifarm/lib/dolifarm_help.lib.php'); // Help texts by role (doliFarm >= 1.5.9)

// Load translation files required by the page
$langs->loadLangs(array("dolitrace@dolitrace", "other"));

// Get parameters
$id = GETPOSTINT('id');
$ref = GETPOST('ref', 'alpha');
$lineid   = GETPOSTINT('lineid');

$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');
$cancel = GETPOST('cancel');
$contextpage = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : getDolDefaultContextPage(__FILE__); 
$backtopage = GETPOST('backtopage', 'alpha');                   
$backtopageforcancel = GETPOST('backtopageforcancel', 'alpha'); 
$optioncss = GETPOST('optioncss', 'aZ'); 
$dol_openinpopup = GETPOST('dol_openinpopup', 'aZ09');

// Initialize technical objects
$object = new DoliTraceHarvest($db);
$extrafields = new ExtraFields($db);
$diroutputmassaction = $conf->dolitrace->dir_output.'/temp/massgeneration/'.$user->id;
$hookmanager->initHooks(array($object->element.'card', 'globalcard')); 
$soc = null;

// Fetch optionals attributes and labels
$extrafields->fetch_name_optionals_label($object->table_element);
$search_array_options = $extrafields->getOptionalsFromPost($object->table_element, '', 'search_');

if (empty($action) && empty($id) && empty($ref)) {
    $action = 'view';
}

// Load object
include DOL_DOCUMENT_ROOT.'/core/actions_fetchobject.inc.php'; 

// ============================================================================
// [CRITICO] LOGICA DI PRE-CARICAMENTO E FORZATURA DATI
// Questa logica deve scattare sia in 'create' (visualizzazione form) 
// sia in 'add' (invio form) per garantire che i dati siano presenti.
// ============================================================================

// 1. Recuperiamo l'ID del Crop Plan (da GET o da POST)
$forced_cropplan_id = GETPOSTINT('fk_cropplan');

// Se stiamo creando una nuova raccolta collegata a un piano
if (($action == 'create' || $action == 'add') && $forced_cropplan_id > 0) {
    
    // Assegniamo subito l'ID al nostro oggetto Raccolta
    $object->fk_cropplan = $forced_cropplan_id;
    
    // Istanziamo il Crop Plan per leggere i dati
    $tmp_cropplan = new DoliTraceCropplan($db);
    $res_cp = $tmp_cropplan->fetch($forced_cropplan_id);
    
    if ($res_cp > 0) {
        // The UUID of the harvest is its own, made by create()
        
        // B. Mapping Prodotto (Il cuore della tua richiesta)
        // Prendiamo fk_output_product dal Piano e lo mettiamo in fk_product_out della Raccolta
        if (!empty($tmp_cropplan->fk_output_product)) {
            $object->fk_product_out = $tmp_cropplan->fk_output_product;
        } elseif ($action == 'create' && (int) $tmp_cropplan->fk_crop > 0) {
            // Plan without harvested product: the one of the latest plan of the farm with the same crop, still to choose
            $proposed = DoliTraceCropplan::outputProductForCrop($db, (int) $tmp_cropplan->fk_crop, (int) $tmp_cropplan->fk_soc);
            if ($proposed > 0 && !GETPOSTISSET('fk_product_out')) {
                $_GET['fk_product_out'] = $proposed;
            }
        }
    }
}
// ============================================================================


// Unit of the quantity: the unit of the product when known; a unit written before the list stays selectable
dol_include_once('/dolitrace/lib/dolitrace_units.lib.php');
if ($action == 'create' && !GETPOSTISSET('qty_unit') && $object->fk_product_out > 0) {
	$productunit = dolitraceProductUnit($db, (int) $object->fk_product_out);
	if ($productunit !== '') {
		$_GET['qty_unit'] = $productunit;
	}
}
if ((string) $object->qty_unit !== '' && !isset($object->fields['qty_unit']['arrayofkeyval'][$object->qty_unit])) {
	$object->fields['qty_unit']['arrayofkeyval'][$object->qty_unit] = $object->qty_unit;
}

$enablepermissioncheck = 1; // Always: the constant of ModuleBuilder, never set, left the pages open to every user
if ($enablepermissioncheck) {
    $permissiontoread = $user->hasRight('dolitrace', 'dolitraceharvest', 'read');
    $permissiontoadd = $user->hasRight('dolitrace', 'dolitraceharvest', 'write'); 
    $permissiontodelete = $user->hasRight('dolitrace', 'dolitraceharvest', 'delete') || ($permissiontoadd && isset($object->status) && $object->status == $object::STATUS_DRAFT);
    $permissionnote = $user->hasRight('dolitrace', 'dolitraceharvest', 'write'); 
    $permissiondellink = $user->hasRight('dolitrace', 'dolitraceharvest', 'write'); 
} else {
    $permissiontoread = 1;
    $permissiontoadd = 1; 
    $permissiontodelete = 1;
    $permissionnote = 1;
    $permissiondellink = 1;
}

// Root of the documents of the module: the delete link of the documents box passes the path from here (<element>/<ref>/<file>); with the folder of the element the path was doubled and the file not found
$upload_dir = $conf->dolitrace->multidir_output[isset($object->entity) ? $object->entity : 1];

if (!isModEnabled($object->module)) accessforbidden("Module ".$object->module." not enabled");
if (!$permissiontoread) accessforbidden();
dolitraceCheckAccess($user, $object);

// Registers frozen by a closed inspection of the organic control body: read only
dol_include_once('/dolitrace/lib/dolitrace_inspection.lib.php');
$frozenby = dolitraceFrozenBy($object);
if ($frozenby) {
	$permissiontoadd = 0;
	$permissiontodelete = 0;
}

$error = 0;


/*
 * Actions
 */

$parameters = array();
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action); 
if ($reshook < 0) setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');

if (empty($reshook)) {
    $backurlforlist = dol_buildpath('/dolitrace/dolitraceharvest_list.php', 1);

    if (empty($backtopage) || ($cancel && empty($id))) {
        if (empty($backtopage) || ($cancel && strpos($backtopage, '__ID__'))) {
            if (empty($id) && (($action != 'add' && $action != 'create') || $cancel)) {
                $backtopage = $backurlforlist;
            } else {
                $backtopage = dol_buildpath('/dolitrace/dolitraceharvest_card.php', 1).'?id='.((!empty($id) && $id > 0) ? $id : '__ID__');
            }
        }
    }

    $triggermodname = $object->TRIGGER_PREFIX.'_MODIFY';

    // Lot of the harvest: a new lot (code proposed, not used yet for the product) or an open lot of other harvests
    if (in_array($action, array('add', 'update')) && $permissiontoadd && GETPOSTISSET('lot_mode')) {
        $lotexisting = (GETPOST('lot_mode', 'aZ09') == 'existing');
        $lotcode = trim(GETPOST($lotexisting ? 'batch_existing' : 'batch_number', 'alphanohtml'));
        if ($lotcode == '-1') {
            $lotcode = '';
        }
        if (GETPOSTINT('fk_product_out') > 0) {
            $object->fk_product_out = GETPOSTINT('fk_product_out');
        }
        $loterror = '';
        if ($lotexisting && $lotcode === '') {
            $loterror = $langs->trans('ErrorFieldRequired', $langs->transnoentitiesnoconv('HarvestLotExisting'));
        } elseif (!$lotexisting && $lotcode !== '' && $object->isLotUsed($lotcode)) {
            $loterror = $langs->trans('ErrorHarvestLotUsed', $lotcode);
        }
        if ($loterror !== '') {
            setEventMessages($loterror, null, 'errors');
            $action = ($action == 'add' ? 'create' : 'edit');
        } else {
            $_POST['batch_number'] = $lotcode;
        }
    }

    // Destinations of the lot (audit 02, CAMPO-09): a harvest whose lot has destinations is not set back to draft or
    // deleted (the stock exits and the documents would lose their origin)
    if (in_array($action, array('confirm_setdraft', 'confirm_delete')) && $object->id > 0 && count(dolitraceHarvestDestinations($db, (int) $object->id))) {
        setEventMessages($langs->trans('DestErrorHasDestinations'), null, 'errors');
        $action = '';
    }
    if ($action == 'adddest' && $permissiontoadd && $object->id > 0) {
        $kind = GETPOST('kind', 'aZ09');
        $date = dol_mktime(12, 0, 0, GETPOSTINT('date_destmonth'), GETPOSTINT('date_destday'), GETPOSTINT('date_destyear'));
        $res = dolitraceHarvestAddDestination($db, $user, $object, array(
            'kind' => $kind, 'qty' => GETPOST('qty', 'alpha'), 'socid' => GETPOSTINT('socid'), 'bomid' => GETPOSTINT('bomid'),
            'doc_ref' => GETPOST('doc_ref', 'alphanohtml'), 'note' => GETPOST('note', 'alphanohtml'), 'date' => ($date ?: 0),
        ));
        if ($res[0] > 0) {
            setEventMessages($res[1], null, 'mesgs');
            header('Location: '.$_SERVER['PHP_SELF'].'?id='.$object->id.'#dolitrace-dest');
            exit;
        }
        setEventMessages($res[1], null, 'errors');
        $action = 'dest_'.$kind;
    }
    if ($action == 'confirm_deletedest' && $confirm == 'yes' && $permissiontoadd && $object->id > 0) {
        $res = dolitraceHarvestDeleteDestination($db, $user, $object, GETPOSTINT('destid'));
        setEventMessages($res[1], null, $res[0] > 0 ? 'mesgs' : 'errors');
        header('Location: '.$_SERVER['PHP_SELF'].'?id='.$object->id.'#dolitrace-dest');
        exit;
    }

    // Validation right after the creation, when chosen in the setup of doliTrace
    if ($action == 'add') {
        $object->autovalidate = getDolGlobalInt('DOLITRACE_AUTOVALIDATE_HARVEST');
    }
    include DOL_DOCUMENT_ROOT.'/core/actions_addupdatedelete.inc.php';
    include DOL_DOCUMENT_ROOT.'/core/actions_dellink.inc.php';
    include DOL_DOCUMENT_ROOT.'/core/actions_printing.inc.php';
    include DOL_DOCUMENT_ROOT.'/core/actions_builddoc.inc.php';
    
    // Actions send email
    $triggersendname = 'DOLITRACE_HARVEST_SENTBYMAIL';
    $autocopy = 'MAIN_MAIL_AUTOCOPY_HARVEST_TO';
    $trackid = 'dolitraceharvest'.$object->id;
    include DOL_DOCUMENT_ROOT.'/core/actions_sendmails.inc.php';
}


/*
 * View
 */

$form = new Form($db);
$formfile = new FormFile($db);

$title = $langs->trans("DoliTraceHarvest")." - ".$langs->trans('Card');
if ($action == 'create') {
    $title = $langs->trans("NewObject", $langs->transnoentitiesnoconv("DoliTraceHarvest"));
}

llxHeader('', $title, '', '', 0, 0, '', '', '', 'mod-dolitrace page-card');

// Organic fields only when a managed farm is organic, or always by the setup of doliFarm (audit 02, CAMPO-18)
dol_include_once('/dolifarm/lib/dolifarm_bio.lib.php');
if (function_exists('dolifarmBioHideFields')) {
	dolifarmBioHideFields($object, array('bio_status'), ($action == 'create' ? 'create' : ($action == 'edit' ? 'edit' : 'view')));
}

// Part to create
if ($action == 'create') {
    if (empty($permissiontoadd)) {
        accessforbidden('NotEnoughPermissions', 0, 1);
    }

    print load_fiche_titre($title, '', $object->picto);

    print '<form method="POST" action="'.dolBuildUrl($_SERVER["PHP_SELF"]).'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="add">';
    if ($backtopage) print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';
    if ($backtopageforcancel) print '<input type="hidden" name="backtopageforcancel" value="'.$backtopageforcancel.'">';
    if ($dol_openinpopup) print '<input type="hidden" name="dol_openinpopup" value="'.$dol_openinpopup.'">';

    print dol_get_fiche_head(array(), '');

    print '<table class="border centpercent tableforfieldcreate">'."\n";

    // ------------------------------------------------------------------------
    // GESTIONE CAMPI AUTOMATICI / BLOCCATI
    // ------------------------------------------------------------------------
    
    // 1. REF (Automatico - mostriamo Draft)
    print '<tr>';
    print '<td class="titlefield create">' . $langs->trans("Ref") . '</td>';
    print '<td><span class="badge badge-status4 badge-status">' . $langs->trans("Draft") . '</span></td>';
    print '</tr>';
    // Rimuoviamo il campo ref standard per evitare duplicati
    if (isset($object->fields['ref'])) unset($object->fields['ref']); 

    // 2. CROP PLAN (Link sola lettura se presente)
    if ($object->fk_cropplan > 0) {
        $cp_static = new DoliTraceCropplan($db);
        $cp_static->fetch($object->fk_cropplan);
        print '<tr>';
        print '<td class="titlefield create">' . $langs->trans("LinkedCropPlan") . '</td>';
        print '<td>';
        print $cp_static->getNomUrl(3);
        print ' <span class="fa fa-lock" title="'.$langs->trans("LockedBySystem").'" style="color:#999; padding-left:5px;"></span>';
        // HIDDEN: Fondamentale per passare il valore al salvataggio
        print '<input type="hidden" name="fk_cropplan" value="'.$object->fk_cropplan.'">';
        print '</td></tr>';
        
        // Rimuoviamo il campo standard dalla lista, così Dolibarr non lo genera doppio
        unset($object->fields['fk_cropplan']); 
    }
    else {
        // Plan chosen in the form: the page is built again with the plan, so the product comes from it
        print '<script>jQuery(function() { jQuery("#fk_cropplan").on("change", function() { if (!(parseInt(jQuery(this).val(), 10) > 0)) { return; } var params = new URLSearchParams(); new FormData(this.form).forEach(function(v, k) { if (typeof v === "string" && v !== "" && ["token", "action", "fk_cropplan", "fk_product_out", "search_fk_product_out", "qty_unit"].indexOf(k) < 0) { params.append(k, v); } }); params.set("action", "create"); params.set("fk_cropplan", jQuery(this).val()); window.location.href = '.json_encode($_SERVER['PHP_SELF']).' + "?" + params.toString(); }); });</script>';
    }

    // 3. PRODUCT OUT (BLOCCATO SE EREDITATO DA CROP PLAN)
    // Verifichiamo se l'oggetto ha il prodotto impostato dalla logica iniziale
    if ($object->fk_cropplan > 0 && $object->fk_product_out > 0) {
        
        $prod_static = new Product($db);
        $prod_static->fetch($object->fk_product_out);
        
        print '<tr>';
        print '<td class="titlefield create">' . $langs->trans("ProductOut") . '</td>';
        print '<td>';
        // Mostriamo il prodotto con icona e label
        print $prod_static->getNomUrl(1) . ' - <strong>' . $prod_static->label . '</strong>';
	
        // HIDDEN: Fondamentale per passare il valore al salvataggio
        print '<input type="hidden" name="fk_product_out" value="'.$object->fk_product_out.'">';
        print '</td></tr>';
        
        // Rimuoviamo il campo standard dalla lista
        unset($object->fields['fk_product_out']);
    }


    // ------------------------------------------------------------------------
    // GENERAZIONE CAMPI STANDARD RIMANENTI
    // ------------------------------------------------------------------------

    // Lot: printed after the standard fields, below the product
    unset($object->fields['batch_number']);

    include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_add.tpl.php';
    print dolitraceHarvestLotRow($form, $object); // Lot: new (code proposed) or an open lot of other harvests of the product
    include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_add.tpl.php';

    print '</table>'."\n";

    print dol_get_fiche_end();

    print $form->buttonsSaveCancel("Create");

    print '</form>';
}

// Part to edit record
if (($id || $ref) && $action == 'edit') {
    print load_fiche_titre($langs->trans("DoliTraceHarvest"), '', $object->picto);

    print '<form method="POST" action="'.dolBuildUrl($_SERVER["PHP_SELF"]).'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="update">';
    print '<input type="hidden" name="id" value="'.$object->id.'">';
    if ($backtopage) print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';
    if ($backtopageforcancel) print '<input type="hidden" name="backtopageforcancel" value="'.$backtopageforcancel.'">';

    print dol_get_fiche_head();

    print '<table class="border centpercent tableforfieldedit">'."\n";

    // ------------------------------------------------------------------------
    // GESTIONE EDIT (Lock campi ereditati)
    // ------------------------------------------------------------------------
    
    if (isset($object->fields['ref'])) unset($object->fields['ref']); 

    // CROP PLAN (Lock)
    if ($object->fk_cropplan > 0) {
        $cp_static = new DoliTraceCropplan($db);
        $cp_static->fetch($object->fk_cropplan);
        print '<tr>';
        print '<td class="titlefield">' . $langs->trans("LinkedCropPlan") . '</td>';
        print '<td>';
        print $cp_static->getNomUrl(3);
        print ' <span class="fa fa-lock" style="color:#999;"></span>';
        print '<input type="hidden" name="fk_cropplan" value="'.$object->fk_cropplan.'">';
        print '</td></tr>';
        unset($object->fields['fk_cropplan']); 
    }

    // PRODUCT OUT (Lock se ereditato)
    if ($object->fk_cropplan > 0 && $object->fk_product_out > 0) {
        $prod_static = new Product($db);
        $prod_static->fetch($object->fk_product_out);
        print '<tr>';
        print '<td class="titlefield">' . $langs->trans("ProductOut") . '</td>';
        print '<td>';
        print $prod_static->getNomUrl(1) . ' - ' . $prod_static->label;
        print ' <span class="fa fa-lock" style="color:#999;"></span>';
        print '<input type="hidden" name="fk_product_out" value="'.$object->fk_product_out.'">';
        print '</td></tr>';
        unset($object->fields['fk_product_out']);
    }

    unset($object->fields['uuid']);

    // Lot: printed after the standard fields, below the product
    unset($object->fields['batch_number']);

    include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_edit.tpl.php';
    print dolitraceHarvestLotRow($form, $object); // Lot: new (code proposed) or an open lot of other harvests of the product
    include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_edit.tpl.php';

    print '</table>';

    print dol_get_fiche_end();

    print $form->buttonsSaveCancel();

    print '</form>';
}

// Part to show record
if ($object->id > 0 && (empty($action) || ($action != 'edit' && $action != 'create'))) {
    $head = dolitraceharvestPrepareHead($object);

    print dol_get_fiche_head($head, 'card', $langs->trans("DoliTraceHarvest"), -1, $object->picto, 0, '', '', 0, '', 1);

    $formconfirm = '';

    // Confirmation to delete
    if ($action == 'delete' || ($conf->use_javascript_ajax && empty($conf->dol_use_jmobile))) {
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('DeleteDoliTraceHarvest'), $langs->trans('ConfirmDeleteObject'), 'confirm_delete', '', 0, 'action-delete');
    }
    
    // Confirmation to validate and to set back to draft: both move the stock
    if ($action == 'validate') {
        // Pre-harvest intervals still running, treatments in draft (audit 02, CAMPO-08)
        $question = $langs->trans('HarvestConfirmValidate');
        $safetywarnings = dolitraceHarvestSafetyWarnings($db, $user, $object);
        if (count($safetywarnings)) {
            $question .= '<div class="warning margintoponly">'.img_warning('', '', 'pictofixedwidth').implode('<br>', array_map('dol_escape_htmltag', $safetywarnings)).'</div>';
        }
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('Validate'), $question, 'confirm_validate', '', 0, 1, (count($safetywarnings) ? 280 : 200), 600);
    }
    if ($action == 'deletedest') {
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id.'&destid='.GETPOSTINT('destid'), $langs->trans('DestRemove'), $langs->trans('DestConfirmRemove'), 'confirm_deletedest', '', 0, 1);
    }
    if ($action == 'setdraft') {
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('SetToDraft'), $langs->trans('HarvestConfirmSetDraft'), 'confirm_setdraft', '', 0, 1);
    }

    // Confirmation to delete line
    if ($action == 'deleteline') {
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id.'&lineid='.$lineid, $langs->trans('DeleteLine'), $langs->trans('ConfirmDeleteLine'), 'confirm_deleteline', '', 0, 1);
    }

    // Call Hook formConfirm
    $parameters = array('formConfirm' => $formconfirm, 'lineid' => $lineid);
    $reshook = $hookmanager->executeHooks('formConfirm', $parameters, $object, $action); 
    if (empty($reshook)) $formconfirm .= $hookmanager->resPrint;
    elseif ($reshook > 0) $formconfirm = $hookmanager->resPrint;

    print $formconfirm;

    // Object card
    $linkback = '<a href="'.dol_buildpath('/dolitrace/dolitraceharvest_list.php', 1).'?restore_lastsearch_values=1'.(!empty($socid) ? '&socid='.$socid : '').'">'.$langs->trans("BackToList").'</a>';
    $morehtmlref = '<div class="refidno"></div>';

    // A draft shows "Bozza" and its number instead of (PROVxx): the navigation still uses the reference (audit 02, CAMPO-01)
    $isdraftref = (dolitraceDraftNumber((string) $object->ref) !== null);
    dol_banner_tab($object, 'ref', $linkback, 1, 'ref', ($isdraftref ? 'none' : 'ref'), ($isdraftref ? '<span class="valignmiddle">'.dolitraceRefHtml((string) $object->ref).'</span>' : '').$morehtmlref);
    if (!empty($frozenby)) {
        print dolitraceFrozenBanner($frozenby);
    }
    // State of the record: to complete, to check, scheduled, ready, validated on ... by ... (audit 02, CAMPO-06)
    print dolitraceRecordStateLine(dolitraceRecordState($db, $object), true);
    print dolitraceRecordRulesLine($object);

    print '<div class="fichecenter">';
    print '<div class="fichehalfleft">';
    print '<div class="underbanner clearboth"></div>';
    print '<table class="border centpercent tableforfield">'."\n";

    include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_view.tpl.php';
    include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_view.tpl.php';

    print '</table>';
    print '</div>';
    
    // Traceability: UUID, short code and QR code of the harvest (address of the traceability page)
    print '<div class="fichehalfright">';
    if (!empty($object->uuid)) {
        dol_include_once('/dolitrace/class/dolitracetrace.class.php');
        $tracelink = dol_buildpath('/dolitrace/dolitrace_trace.php', 2).'?uuid='.urlencode($object->uuid);
        $qrlink = DoliTraceTrace::qrUrl($object->uuid);
        print '<div class="underbanner clearboth"></div>';
        print '<table class="border centpercent tableforfield" id="dolitrace-harvest-trace">';
        print '<tr><td class="titlefield">'.$langs->trans('TraceUuid').'</td><td class="wordbreak"><span class="fa fa-fingerprint opacitymedium paddingright"></span>'.dol_escape_htmltag($object->uuid).'</td></tr>';
        print '<tr><td>'.$langs->trans('TraceShortCode').'</td><td><strong>'.dol_escape_htmltag(DoliTraceTrace::shortCode($object->uuid)).'</strong></td></tr>';
        print '<tr><td>'.$langs->trans('TraceQrCode').'</td><td>';
        require_once DOL_DOCUMENT_ROOT.'/includes/tecnickcom/tcpdf/tcpdf_barcodes_2d.php';
        $barcodeobj = new TCPDF2DBarcode($qrlink, 'QRCODE,M');
        $pngdata = $barcodeobj->getBarcodePngData(3, 3, array(0, 0, 0));
        if ($pngdata) {
            print '<img src="data:image/png;base64,'.base64_encode($pngdata).'" alt="QR" title="'.dol_escape_htmltag($langs->trans('TraceQrCodeHelp')).'" style="border: 1px solid #eee; padding: 4px; background: white;">';
        }
        print '<br><a href="'.dol_escape_htmltag($tracelink).'"><span class="fa fa-route paddingright"></span>'.$langs->trans('TraceTitle').'</a>';
        if (getDolGlobalInt('DOLITRACE_PUBLIC_ENABLED')) {
            print ' &nbsp; <a href="'.dol_escape_htmltag($qrlink).'" target="_blank" rel="noopener"><span class="fa fa-globe paddingright"></span>'.$langs->trans('TracePublicLink').'</a>';
        } else {
            print '<br><span class="opacitymedium small">'.$langs->trans((function_exists('dolifarmHelpKey') ? dolifarmHelpKey('TracePublicDisabled') : 'TracePublicDisabled')).'</span>';
        }
        print '</td></tr>';
        print '</table>';
    }

    print '</div>'; // End halfright
    print '</div>'; // End fichecenter

    print '<div class="clearboth"></div>';

    // Pre-harvest intervals still running at the date of the harvest, treatments in draft (audit 02, CAMPO-08)
    if ($object->status == $object::STATUS_DRAFT || $object->status == $object::STATUS_VALIDATED) {
        $safetywarnings = dolitraceHarvestSafetyWarnings($db, $user, $object);
        if (count($safetywarnings)) {
            print '<div class="warning" id="dolitrace-harvest-safety">'.img_warning('', '', 'pictofixedwidth').implode('<br>', array_map('dol_escape_htmltag', $safetywarnings)).'</div>';
        }
    }

    // Separation of organic and non organic products in the warehouse of the harvest
    if ($object->status == $object::STATUS_VALIDATED) {
        $biowarnings = $object->getBioWarnings();
        if (count($biowarnings)) {
            print '<div class="warning">'.implode('<br>', array_map('dol_escape_htmltag', $biowarnings)).'</div>';
        }
    }

    print dol_get_fiche_end();

    /*
     * Buttons for actions
     */
    if ($action != 'presend') {
        print '<div class="tabsAction">'."\n";
        $parameters = array();
        $reshook = $hookmanager->executeHooks('addMoreActionsButtons', $parameters, $object, $action); 
        if ($reshook < 0) setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');

        if (empty($reshook)) {
            
            // Same order as the other records of the notebook (plan A+, step 4): modify and validate the draft; back to
            // draft the validated one; actions of the record; delete
            if ($object->status == $object::STATUS_DRAFT) {
                print dolGetButtonAction('', $langs->trans('Modify'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=edit&token='.newToken(), '', $permissiontoadd);
                if ($permissiontoadd) {
                    print dolGetButtonAction('', $langs->trans('Validate'), 'default', $_SERVER['PHP_SELF'].'?id='.$object->id.'&action=validate&token='.newToken(), '', $permissiontoadd);
                }
            }

            // Back to draft, to change it
            if ($object->status == $object::STATUS_VALIDATED && $permissiontoadd) {
                 print dolGetButtonAction('', $langs->trans('SetToDraft'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=setdraft&token='.newToken(), '', $permissiontoadd);
            }

            // Labels with the QR code of the harvest
            if (!empty($object->uuid) && $object->status == $object::STATUS_VALIDATED) {
                print dolGetButtonAction('', $langs->trans('TraceLabels'), 'default', dol_buildpath('/dolitrace/dolitraceharvest_labels.php', 1).'?id='.$object->id, '', $permissiontoread);
            }

            // Delete
            $deleteUrl = $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=delete&token='.newToken();
            $buttonId = 'action-delete-no-ajax';
            if ($conf->use_javascript_ajax && empty($conf->dol_use_jmobile)) {
                $deleteUrl = '';
                $buttonId = 'action-delete';
            }
            print dolGetButtonAction('', $langs->trans("Delete"), 'delete', $deleteUrl, $buttonId, $permissiontodelete, array());
        }
        print '</div>'."\n";
    }

    // Destination of the lot (audit 02, CAMPO-09)
    if ($object->status == $object::STATUS_VALIDATED && $action != 'presend') {
        print '<div id="dolitrace-dest">';
        print dolitraceHarvestDestinationHtml($db, $object, (bool) $permissiontoadd);
        if ($permissiontoadd && str_starts_with((string) $action, 'dest_')) {
            print dolitraceHarvestDestinationForm($db, $form, $object, substr($action, 5));
        }
        print '</div><br>';
    }

    // Documents
    print '<div class="fichecenter"><div class="fichehalfleft">';
    print '<a name="builddoc"></a>'; 
    $objref = dol_sanitizeFileName($object->ref);
    $filedir = $conf->dolitrace->dir_output.'/'.$object->element.'/'.$objref;
    $urlsource = $_SERVER["PHP_SELF"]."?id=".$object->id;
    print $formfile->showdocuments('dolitrace:DoliTraceHarvest', $object->element.'/'.$objref, $filedir, $urlsource, $permissiontoread, $permissiontoadd, ($object->model_pdf ? $object->model_pdf : getDolGlobalString('HARVEST_ADDON_PDF', 'scheda_dolitraceharvest')), 1, 0, 0, 28, 0, '', '', '', $langs->defaultlang);
    print '</div></div>';
}

llxFooter();
$db->close();