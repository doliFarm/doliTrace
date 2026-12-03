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
 * \file       dolitraceoperation_card.php
 * \ingroup    dolitrace
 * \brief      Page to create/edit/view dolitraceoperation
 */

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
    $res = @include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
    $i--;
    $j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
    $res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
    $res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
// Try main.inc.php using relative path
if (!$res && file_exists("../main.inc.php")) {
    $res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
    $res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
    $res = @include "../../../main.inc.php";
}
if (!$res) {
    die("Include of main fails");
}
/**
 * The main.inc.php has been included so the following variable are now defined:
 * @var Conf $conf
 * @var DoliDB $db
 * @var HookManager $hookmanager
 * @var Translate $langs
 * @var User $user
 * @var Societe $mysoc
 */
include_once DOL_DOCUMENT_ROOT.'/core/class/html.formcompany.class.php';
include_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
include_once DOL_DOCUMENT_ROOT.'/core/class/html.formprojet.class.php';
dol_include_once('/dolitrace/class/dolitraceoperation.class.php');
dol_include_once('/dolitrace/lib/dolitrace_operation.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_state.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_notebook.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_access.lib.php');

// Load translation files required by the page
$langs->loadLangs(array("dolitrace@dolitrace", "other"));

// Get parameters
$id = GETPOSTINT('id');
$ref = GETPOST('ref', 'alpha');
$lineid   = GETPOSTINT('lineid');
$fk_cropplan = GETPOSTINT('fk_cropplan');

$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');
$cancel = GETPOST('cancel');
$contextpage = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : getDolDefaultContextPage(__FILE__); // To manage different context of search
$backtopage = GETPOST('backtopage', 'alpha');                   // if not set, a default page will be used
$backtopageforcancel = GETPOST('backtopageforcancel', 'alpha'); // if not set, $backtopage will be used
$optioncss = GETPOST('optioncss', 'aZ'); // Option for the css output (always '' except when 'print')
$dol_openinpopup = GETPOST('dol_openinpopup', 'aZ09');

// Initialize a technical objects
$object = new DoliTraceOperation($db);
$extrafields = new ExtraFields($db);
$diroutputmassaction = $conf->dolitrace->dir_output.'/temp/massgeneration/'.$user->id;
$hookmanager->initHooks(array($object->element.'card', 'globalcard')); // Note that conf->hooks_modules contains array
$soc = null;

// Fetch optionals attributes and labels
$extrafields->fetch_name_optionals_label($object->table_element);


$search_array_options = $extrafields->getOptionalsFromPost($object->table_element, '', 'search_');

// Initialize array of search criteria
$search_all = trim(GETPOST("search_all", 'alpha'));
$search = array();
foreach ($object->fields as $key => $val) {
    if (GETPOST('search_'.$key, 'alpha')) {
        $search[$key] = GETPOST('search_'.$key, 'alpha');
    }
}

if (empty($action) && empty($id) && empty($ref)) {
    $action = 'view';
}

// Load object
include DOL_DOCUMENT_ROOT.'/core/actions_fetchobject.inc.php'; // Must be 'include', not 'include_once'.

// Unit of the product next to the quantity and the dose per hectare
$productunit = $langs->transnoentitiesnoconv('OperationProductUnit');
$fk_productunit = (GETPOSTINT('fk_product') > 0 ? GETPOSTINT('fk_product') : (int) $object->fk_product);
if ($fk_productunit > 0) {
	require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
	$tmpproductunit = new Product($db);
	if ($tmpproductunit->fetch($fk_productunit) > 0 && $tmpproductunit->fk_unit > 0) {
		$unitlabel = $tmpproductunit->getLabelOfUnit('short', $langs, 1);
		if ($unitlabel !== '') {
			$productunit = $unitlabel;
		}
	}
}
$object->fields['qty_used']['label'] = $langs->transnoentitiesnoconv('Qtyused').' ('.$productunit.')';
$object->fields['water_vol_ha']['label'] = $langs->transnoentitiesnoconv('Watervolha').' ('.$productunit.'/ha)';
$object->fields['qty_used']['help'] = 'QtyusedHelp';
// Types of the register: the operation becomes a record of the register of treatments and fertilizations
foreach (DoliTraceOperation::$registerTypes as $registertype => $registerkind) {
	if (isset($object->fields['fk_operation_type']['arrayofkeyval'][$registertype]) && $object->fk_operation_type != $registertype) {
		$object->fields['fk_operation_type']['arrayofkeyval'][$registertype] .= ' → '.$langs->transnoentitiesnoconv('TreatmentRegisterTab');
	}
}
$object->fields['water_vol_ha']['help'] = 'WatervolhaHelp';

// There is several ways to check permission.
$enablepermissioncheck = 1; // Always: the constant of ModuleBuilder, never set, left the pages open to every user
if ($enablepermissioncheck) {
    $permissiontoread = $user->hasRight('dolitrace', 'dolitraceoperation', 'read');
    $permissiontoadd = $user->hasRight('dolitrace', 'dolitraceoperation', 'write'); // Used by the include of actions_addupdatedelete.inc.php and actions_lineupdown.inc.php
    $permissiontodelete = $user->hasRight('dolitrace', 'dolitraceoperation', 'delete') || ($permissiontoadd && isset($object->status) && $object->status == $object::STATUS_DRAFT);
    $permissionnote = $user->hasRight('dolitrace', 'dolitraceoperation', 'write'); // Used by the include of actions_setnotes.inc.php
    $permissiondellink = $user->hasRight('dolitrace', 'dolitraceoperation', 'write'); // Used by the include of actions_dellink.inc.php
} else {
    $permissiontoread = 1;
    $permissiontoadd = 1; // Used by the include of actions_addupdatedelete.inc.php and actions_lineupdown.inc.php
    $permissiontodelete = 1;
    $permissionnote = 1;
    $permissiondellink = 1;
}

// Root of the documents of the module: the delete link of the documents box passes the path from here (<element>/<ref>/<file>); with the folder of the element the path was doubled and the file not found
$upload_dir = $conf->dolitrace->multidir_output[isset($object->entity) ? $object->entity : 1];

// Security check
if (!isModEnabled($object->module)) {
    accessforbidden("Module ".$object->module." not enabled");
}
if (!$permissiontoread) {
    accessforbidden();
}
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
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks
if ($reshook < 0) {
    setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

if (empty($reshook)) {
    $backurlforlist = dol_buildpath('/dolitrace/dolitraceoperation_list.php', 1);

    if (empty($backtopage) || ($cancel && empty($id))) {
        if (empty($backtopage) || ($cancel && strpos($backtopage, '__ID__'))) {
            if (empty($id) && (($action != 'add' && $action != 'create') || $cancel)) {
                $backtopage = $backurlforlist;
            } else {
                $backtopage = dol_buildpath('/dolitrace/dolitraceoperation_card.php', 1).'?id='.((!empty($id) && $id > 0) ? $id : '__ID__');
            }
        }
    }

    $triggermodname = $object->TRIGGER_PREFIX.'_MODIFY'; // Name of trigger action code to execute when we modify record. Used in actions_addupdatedelete.inc.php

    // A validated operation is changed after setting it back to draft, as the harvests (plan A+, step 4): its stock
    // movement and its place in the notebook stay coherent
    if (in_array($action, array('edit', 'update'), true) && $object->id > 0 && (int) $object->status != $object::STATUS_DRAFT) {
        setEventMessages($langs->trans('NotebookEditOnlyDraft'), null, 'warnings');
        header('Location: '.$_SERVER['PHP_SELF'].'?id='.$object->id);
        exit;
    }

    // Costs computed again from the standard costs of doliFarm and the average price of the product
    if ($action == 'recalccosts' && $permissiontoadd && $object->id > 0) {
        $object->fillCosts(true);
        if ($object->update($user) > 0) {
            // What the costs come from: estimate of the costs of doliFarm for the type, area, average price of the product
            $costsource = dolitraceOperationCostSource($db, $object);
            setEventMessages($langs->trans('OperationCostsRecomputed').' '.$costsource[0], null, $costsource[1]);
        } else {
            setEventMessages($object->error, $object->errors, 'errors');
        }
        header('Location: '.$_SERVER['PHP_SELF'].'?id='.$object->id);
        exit;
    }

    // Seed of a sowing or planting to regularize: the stock movement is tried again
    if ($action == 'confirm_movestock' && $permissiontoadd && $object->id > 0 && $object->status == $object::STATUS_VALIDATED) {
        if ($object->moveStock($user) < 0) {
            setEventMessages($langs->trans('OperationStockStillToRegularize'), null, 'warnings');
        } else {
            setEventMessages($langs->trans('TreatmentStockRegularized'), null, 'mesgs');
        }
        header('Location: '.$_SERVER['PHP_SELF'].'?id='.$object->id);
        exit;
    }

    // Actions cancel, add, update, update_extras, confirm_validate, confirm_delete, confirm_deleteline, confirm_clone, confirm_close, confirm_setdraft, confirm_reopen
    // Validation right after the creation, when chosen in the setup of doliTrace
    if ($action == 'add') {
        $object->autovalidate = getDolGlobalInt('DOLITRACE_AUTOVALIDATE_OPERATION');
    }
    include DOL_DOCUMENT_ROOT.'/core/actions_addupdatedelete.inc.php';

    // Actions when linking object each other
    include DOL_DOCUMENT_ROOT.'/core/actions_dellink.inc.php';

    // Actions when printing a doc from card
    include DOL_DOCUMENT_ROOT.'/core/actions_printing.inc.php';

    // Action to build doc
    include DOL_DOCUMENT_ROOT.'/core/actions_builddoc.inc.php';

    // Actions to send emails
    $triggersendname = 'DOLITRACE_MYOBJECT_SENTBYMAIL';
    $autocopy = 'MAIN_MAIL_AUTOCOPY_MYOBJECT_TO';
    $trackid = 'dolitraceoperation'.$object->id;
    include DOL_DOCUMENT_ROOT.'/core/actions_sendmails.inc.php';
}



/*
 * View
 */

$form = new Form($db);
$formfile = new FormFile($db);

$title = $langs->trans("DoliTraceOperation")." - ".$langs->trans('Card');
if ($action == 'create') {
    $title = $langs->trans("NewObject", $langs->transnoentitiesnoconv("DoliTraceOperation"));
}
$help_url = '';

llxHeader('', $title, $help_url, '', 0, 0, '', '', '', 'mod-dolitrace page-card');

// Organic fields only when a managed farm is organic, or always by the setup of doliFarm (audit 02, CAMPO-18)
dol_include_once('/dolifarm/lib/dolifarm_bio.lib.php');
if (function_exists('dolifarmBioHideFields')) {
	dolifarmBioHideFields($object, array('seed_status', 'bdsb_ref', 'bdsb_date'), ($action == 'create' ? 'create' : ($action == 'edit' ? 'edit' : 'view')));
}

// [FIX] REMOVED GLOBAL dol_get_fiche_head THAT WAS HERE CAUSING THE ISSUE
// The header is now handled correctly inside each block (create, edit, view)

// Part to create
if ($action == 'create') {
    if (empty($permissiontoadd)) {
        accessforbidden('NotEnoughPermissions', 0, 1);
    }

    print load_fiche_titre($title, '', $object->picto);
    
    print '<form method="POST" action="'.dolBuildUrl($_SERVER["PHP_SELF"]).'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="add">';
    if ($backtopage) {
        print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';
    }
    if ($backtopageforcancel) {
        print '<input type="hidden" name="backtopageforcancel" value="'.$backtopageforcancel.'">';
    }
    if ($dol_openinpopup) {
        print '<input type="hidden" name="dol_openinpopup" value="'.$dol_openinpopup.'">';
    }

    print dol_get_fiche_head(array(), '');


    print '<table class="border centpercent tableforfieldcreate">'."\n";

    // Proposed values (audit 02, CAMPO-03): date and time now, the current user as operator (the script proposes the
    // last operator of the plan and the last machine of the farm for the type)
    $prefill = !GETPOSTISSET('date_opday') && !GETPOSTISSET('fk_user_operator');
    if ($prefill) {
        // In the time zone of the user, as the field shows it
        foreach (array('day' => '%d', 'month' => '%m', 'year' => '%Y', 'hour' => '%H', 'min' => '%M') as $part => $format) {
            $_GET['date_op'.$part] = (int) dol_print_date(dol_now(), $format, 'tzuserrel');
        }
        $_GET['fk_user_operator'] = (int) $user->id;
    }

    // Sections (audit 02, CAMPO-02): the production plan passed in the url is shown as a fixed row in the first one
    $allfields = $object->fields;
    $sectionfields = dolitraceOperationSectionFields($object);
    $sectiondefs = dolitraceOperationFormSections();
    foreach ($sectionfields as $sectioncode => $fieldsofsection) {
        $sectionopen = (!$sectiondefs[$sectioncode]['collapsible'] || dolitraceOperationSectionFilled($object, $fieldsofsection));
        print dolitraceOperationSectionHead($sectioncode, $sectionopen);
        print dolitraceOperationSectionBody($sectioncode, $sectionopen);
        if ($sectioncode == 'what' && $fk_cropplan > 0) {

            // 1. Carichiamo l'oggetto per avere il Link carino
            if (!class_exists('DoliTraceCropplan')) {
                 dol_include_once('/dolitrace/class/dolitracecropplan.class.php');
            }
            $tmpCropplan = new DoliTraceCropplan($db);
            $tmpCropplan->fetch($fk_cropplan);

            // 2. Stampiamo la riga manualmente (rispettando le classi CSS di Dolibarr)
            print '<tr>';
            print '<td class="titlefieldcreate fieldrequired"><label>' . $langs->trans("CropPlan") . '</label></td>';
            print '<td>';
            print $tmpCropplan->getNomUrl(3); // Link col numero e icona

            // Input hidden fondamentale per il salvataggio
            print '<input type="hidden" name="fk_cropplan" value="' . $fk_cropplan . '">';
            print '</td>';
            print '</tr>';
            // Plot of the plan, read only
            if ((int) $tmpCropplan->fk_plot > 0 && dol_include_once('/dolifarm/class/dolifarmplot.class.php')) {
                $tmpplot = new DoliFarmPlot($db);
                if ($tmpplot->fetch((int) $tmpCropplan->fk_plot) > 0) {
                    print '<tr><td>'.$langs->trans('Fkplot').'</td><td>'.$tmpplot->getNomUrl(3).'</td></tr>';
                }
            }

            // 3. TRUCCO ROBUSTO:
            // Impostiamo la visibilità a 0 nell'array dei campi dell'oggetto.
            // In questo modo, quando includeremo 'commonfields_add.tpl.php' poco sotto,
            // lui SALTERÀ questo campo (evitando di stampare doppioni o editor indesiderati).
            $allfields['fk_cropplan']['visible'] = 0;
        }
        // Common attributes of the section, in the order of the section
        $object->fields = array();
        foreach ($fieldsofsection as $fieldkey) {
            if (isset($allfields[$fieldkey])) {
                $object->fields[$fieldkey] = $allfields[$fieldkey];
            }
        }
        include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_add.tpl.php';
        if ($sectioncode == 'what') {
            print '<tr id="dolitrace_step_hint"><td colspan="2" class="opacitymedium">'.img_picto('', 'fa-arrow-up', 'class="pictofixedwidth"').$langs->trans('OperationStepChooseType').'</td></tr>';
        }
        print '</tbody>';
    }
    $object->fields = $allfields;
    // Machines of the farm of the plan
    dolitraceOperationMachineFilter($db);
    // Fields of the type, time spent, lots
    print dolitraceOperationFormScript($db, true);
    // Sections, proposed values
    print dolitraceOperationSectionScript($db, $user, true, $prefill);

    // Other attributes
    include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_add.tpl.php';

    print '</table>'."\n";

    print dol_get_fiche_end();

    print $form->buttonsSaveCancel("Create");

    print '</form>';
}

// Part to edit record
if (($id || $ref) && $action == 'edit') {
    
    // [ROBUST] Use standard Tabs + Banner logic for Edit mode (Modern Dolibarr style)
    $head = dolitraceoperationPrepareHead($object);
    print dol_get_fiche_head($head, 'card', $langs->trans("DoliTraceOperation"), -1, $object->picto, 0, '', '', 0, '', 1);
    
    // Banner
    $linkback = '<a href="'.dol_buildpath('/dolitrace/dolitraceoperation_list.php', 1).'?restore_lastsearch_values=1'.(!empty($socid) ? '&socid='.$socid : '').'">'.$langs->trans("BackToList").'</a>';
    $morehtmlref = '<div class="refidno">';
    $morehtmlref .= dolitraceOperationPlanInfo($db, (int) $object->fk_cropplan);
    $morehtmlref .= '</div>';
    // A draft shows "Bozza" and its number instead of (PROVxx): the navigation still uses the reference (audit 02, CAMPO-01)
    $isdraftref = (dolitraceDraftNumber((string) $object->ref) !== null);
    dol_banner_tab($object, 'ref', $linkback, 1, 'ref', ($isdraftref ? 'none' : 'ref'), ($isdraftref ? '<span class="valignmiddle">'.dolitraceRefHtml((string) $object->ref).'</span>' : '').$morehtmlref);
    if (!empty($frozenby)) {
        print dolitraceFrozenBanner($frozenby);
    }

    print '<form method="POST" action="'.dolBuildUrl($_SERVER["PHP_SELF"]).'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="update">';
    print '<input type="hidden" name="id" value="'.$object->id.'">';
    if ($backtopage) {
        print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';
    }
    if ($backtopageforcancel) {
        print '<input type="hidden" name="backtopageforcancel" value="'.$backtopageforcancel.'">';
    }

    print '<table class="border centpercent tableforfieldedit">'."\n";

    // Code typed before the BBCH dictionary: kept in the list
    if ((string) $object->fk_pheno_stage !== '' && (string) $object->fk_pheno_stage !== '0' && !isset($object->fields['fk_pheno_stage']['arrayofkeyval'][(string) $object->fk_pheno_stage])) {
        $object->fields['fk_pheno_stage']['arrayofkeyval'][(string) $object->fk_pheno_stage] = (string) $object->fk_pheno_stage;
    }
    // Common attributes, by section (audit 02, CAMPO-02)
    $allfields = $object->fields;
    $sectiondefs = dolitraceOperationFormSections();
    foreach (dolitraceOperationSectionFields($object) as $sectioncode => $fieldsofsection) {
        $sectionopen = (!$sectiondefs[$sectioncode]['collapsible'] || dolitraceOperationSectionFilled($object, $fieldsofsection));
        print dolitraceOperationSectionHead($sectioncode, $sectionopen);
        print dolitraceOperationSectionBody($sectioncode, $sectionopen);
        $object->fields = array();
        foreach ($fieldsofsection as $fieldkey) {
            if (isset($allfields[$fieldkey])) {
                $object->fields[$fieldkey] = $allfields[$fieldkey];
            }
        }
        include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_edit.tpl.php';
        print '</tbody>';
    }
    $object->fields = $allfields;
    // Machines of the farm of the plan
    dolitraceOperationMachineFilter($db);
    // Fields of the type, time spent, lots
    print dolitraceOperationFormScript($db);
    // Collapsible sections
    print dolitraceOperationSectionScript($db, $user, false);

    // Other attributes
    include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_edit.tpl.php';

    print '</table>';

    print dol_get_fiche_end();

    print $form->buttonsSaveCancel();

    print '</form>';
}

// Part to show record
if ($object->id > 0 && (empty($action) || ($action != 'edit' && $action != 'create'))) {
    $head = dolitraceoperationPrepareHead($object);

    print dol_get_fiche_head($head, 'card', $langs->trans("DoliTraceOperation"), -1, $object->picto, 0, '', '', 0, '', 1);

    $formconfirm = '';

    // Confirmation to delete (using preloaded confirm popup)
    if ($action == 'delete' || ($conf->use_javascript_ajax && empty($conf->dol_use_jmobile))) {
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('DeleteDoliTraceOperation'), $langs->trans('ConfirmDeleteObject'), 'confirm_delete', '', 0, 'action-delete');
    }
    // Confirmation to delete line
    if ($action == 'deleteline') {
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id.'&lineid='.$lineid, $langs->trans('DeleteLine'), $langs->trans('ConfirmDeleteLine'), 'confirm_deleteline', '', 0, 1);
    }

    // Clone confirmation
    if ($action == 'clone') {
        // Create an array for form
        $formquestion = array();
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('ToClone'), $langs->trans('ConfirmCloneAsk', $object->ref), 'confirm_clone', $formquestion, 'yes', 1);
    }

    // Call Hook formConfirm
    $parameters = array('formConfirm' => $formconfirm, 'lineid' => $lineid);
    $reshook = $hookmanager->executeHooks('formConfirm', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
    if (empty($reshook)) {
        $formconfirm .= $hookmanager->resPrint;
    } elseif ($reshook > 0) {
        $formconfirm = $hookmanager->resPrint;
    }

    // Print form confirm
    print $formconfirm;


    // Object card
    // ------------------------------------------------------------
    $linkback = '<a href="'.dol_buildpath('/dolitrace/dolitraceoperation_list.php', 1).'?restore_lastsearch_values=1'.(!empty($socid) ? '&socid='.$socid : '').'">'.$langs->trans("BackToList").'</a>';

    $morehtmlref = '<div class="refidno">';
    $morehtmlref .= dolitraceOperationPlanInfo($db, (int) $object->fk_cropplan);
    $morehtmlref .= '</div>';


    // A draft shows "Bozza" and its number instead of (PROVxx): the navigation still uses the reference (audit 02, CAMPO-01)
    $isdraftref = (dolitraceDraftNumber((string) $object->ref) !== null);
    dol_banner_tab($object, 'ref', $linkback, 1, 'ref', ($isdraftref ? 'none' : 'ref'), ($isdraftref ? '<span class="valignmiddle">'.dolitraceRefHtml((string) $object->ref).'</span>' : '').$morehtmlref);
    if (!empty($frozenby)) {
        print dolitraceFrozenBanner($frozenby);
    }
    // State of the record: to complete, to check, scheduled, ready, validated on ... by ... (audit 02, CAMPO-06)
    print dolitraceRecordStateLine(dolitraceRecordState($db, $object), false);
    print dolitraceRecordRulesLine($object);


    print '<div class="fichecenter">';
    print '<div class="fichehalfleft">';
    print '<div class="underbanner clearboth"></div>';
    print '<table class="border centpercent tableforfield">'."\n";

    // Fields of other types of operation, empty: not shown
    dolitraceOperationHideViewFields($db, $object);
    // Common attributes
    include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_view.tpl.php';

    // Other attributes. Fields from hook formObjectOptions and Extrafields.
    include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_view.tpl.php';

    print '</table>';
    print '</div>';
    print '</div>';

    print '<div class="clearboth"></div>';

    // Organic production: status of the reproductive material and derogation on organic plots
    $organicwarnings = $object->getOrganicWarnings();
    if (count($organicwarnings)) {
        print info_admin(implode('<br>', array_map('dol_escape_htmltag', $organicwarnings)), 0, 0, 'warning');
    }

    // Seed of a sowing or planting: movement of the inputs warehouse of the farm
    if (in_array((string) $object->fk_operation_type, $object::$seedingTypes) && isModEnabled('stock')
        && ((int) $object->stock_status != $object::STOCK_NONE || ($object->fk_product > 0 && $object->status == $object::STATUS_VALIDATED))) {
        $stocklabels = array(
            $object::STOCK_NONE => array('TreatmentStockNone', 'status0'),
            $object::STOCK_MOVED => array('TreatmentStockMoved', 'status4'),
            $object::STOCK_TO_REGULARIZE => array('TreatmentStockToRegularize', 'status1'),
            $object::STOCK_REVERSED => array('TreatmentStockReversed', 'status6'),
        );
        $sl = $stocklabels[(int) $object->stock_status] ?? $stocklabels[$object::STOCK_NONE];
        $stockinfo = $langs->trans('OperationStockStatus').': '.dolGetStatus($langs->trans($sl[0]), '', '', $sl[1], 1);
        if ($object->fk_stock_movement > 0) {
            $stockinfo .= ' &nbsp; <a href="'.DOL_URL_ROOT.'/product/stock/movement_list.php?search_movement='.((int) $object->fk_stock_movement).'">'.img_picto('', 'movement', 'class="pictofixedwidth"').$langs->trans('OperationStockMovement').'</a>';
        }
        if ((string) $object->stock_error !== '') {
            $stockinfo .= '<br>'.$langs->trans('TreatmentStockError').': '.dol_escape_htmltag((string) $object->stock_error);
        }
        print info_admin($stockinfo, 0, 0, ((int) $object->stock_status == $object::STOCK_TO_REGULARIZE ? 'warning' : '1'));
    }

    print dol_get_fiche_end();


    /*
     * Lines
     */

    if (!empty($object->table_element_line)) {
        // Show object lines
        $result = $object->getLinesArray();

        print ' <form name="addproduct" id="addproduct" action="'.$_SERVER["PHP_SELF"].'?id='.$object->id.(($action != 'editline') ? '' : '#line_'.GETPOSTINT('lineid')).'" method="POST">
        <input type="hidden" name="token" value="' . newToken().'">
        <input type="hidden" name="action" value="' . (($action != 'editline') ? 'addline' : 'updateline').'">
        <input type="hidden" name="mode" value="">
        <input type="hidden" name="page_y" value="">
        <input type="hidden" name="id" value="' . $object->id.'">
        ';

        if (!empty($conf->use_javascript_ajax) && $object->status == 0) {
            include DOL_DOCUMENT_ROOT.'/core/tpl/ajaxrow.tpl.php';
        }

        print '<div class="div-table-responsive-no-min">';
        if (!empty($object->lines) || ($object->status == $object::STATUS_DRAFT && $permissiontoadd && $action != 'selectlines' && $action != 'editline')) {
            print '<table id="tablelines" class="noborder noshadow" width="100%">';
        }

        if (!empty($object->lines)) {
            $object->printObjectLines($action, $mysoc, null, GETPOSTINT('lineid'), 1);
        }

        // Form to add new line
        if ($object->status == 0 && $permissiontoadd && $action != 'selectlines') {
            if ($action != 'editline') {
                // Add products/services form

                $parameters = array();
                $reshook = $hookmanager->executeHooks('formAddObjectLine', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
                if ($reshook < 0) {
                    setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
                }
                if (empty($reshook)) {
                    $object->formAddObjectLine(1, $mysoc, $soc);
                }
            }
        }

        if (!empty($object->lines) || ($object->status == $object::STATUS_DRAFT && $permissiontoadd && $action != 'selectlines' && $action != 'editline')) {
            print '</table>';
        }
        print '</div>';

        print "</form>\n";
    }


    // Buttons for actions

    if ($action != 'presend' && $action != 'editline') {
        print '<div class="tabsAction">'."\n";
        $parameters = array();
        $reshook = $hookmanager->executeHooks('addMoreActionsButtons', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
        if ($reshook < 0) {
            setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
        }

        if (empty($reshook)) {
            // Same order as the other records of the notebook (plan A+, step 4): modify and validate the draft; back to
            // draft the validated one; actions of the record; send, clone, delete
            if ($object->status == $object::STATUS_DRAFT) {
                print dolGetButtonAction('', $langs->trans('Modify'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=edit&token='.newToken(), '', $permissiontoadd);
                if (empty($object->table_element_line) || (is_array($object->lines) && count($object->lines) > 0)) {
                    print dolGetButtonAction('', $langs->trans('Validate'), 'default', $_SERVER['PHP_SELF'].'?id='.$object->id.'&action=confirm_validate&confirm=yes&token='.newToken(), '', $permissiontoadd);
                } else {
                    $langs->load("errors");
                    print dolGetButtonAction($langs->trans("ErrorAddAtLeastOneLineFirst"), $langs->trans("Validate"), 'default', '#', '', 0);
                }
            }

            // Back to draft, to change it
            if ($object->status == $object::STATUS_VALIDATED) {
                print dolGetButtonAction('', $langs->trans('SetToDraft'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=confirm_setdraft&confirm=yes&token='.newToken(), '', $permissiontoadd);
            }

            // Seed to regularize: try again the stock movement
            if ($object->status == $object::STATUS_VALIDATED && (int) $object->stock_status == $object::STOCK_TO_REGULARIZE && isModEnabled('stock')) {
                print dolGetButtonAction('', $langs->trans('TreatmentStockRegularize'), 'default', $_SERVER['PHP_SELF'].'?id='.$object->id.'&action=confirm_movestock&token='.newToken(), '', $permissiontoadd);
            }

            // Costs from the standard costs per hectare
            if (isModEnabled('dolifarm')) {
                print dolGetButtonAction($langs->trans('OperationRecomputeCostsHelp'), $langs->trans('OperationRecomputeCosts'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=recalccosts&token='.newToken(), '', $permissiontoadd);
            }

            // Send
            if (empty($user->socid)) {
                print dolGetButtonAction('', $langs->trans('SendMail'), 'email', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=presend&token='.newToken().'&mode=init#formmailbeforetitle');
            }

            // Clone
            if ($permissiontoadd) {
                print dolGetButtonAction('', $langs->trans('ToClone'), 'default', $_SERVER['PHP_SELF'].'?id='.$object->id.(!empty($object->socid) ? '&socid='.$object->socid : '').'&action=clone&token='.newToken(), '', $permissiontoadd);
            }

            // Delete (with preloaded confirm popup)
            $deleteUrl = $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=delete&token='.newToken();
            $buttonId = 'action-delete-no-ajax';
            if ($conf->use_javascript_ajax && empty($conf->dol_use_jmobile)) {  // We can use preloaded confirm if not jmobile
                $deleteUrl = '';
                $buttonId = 'action-delete';
            }
            $params = array();
            print dolGetButtonAction('', $langs->trans("Delete"), 'delete', $deleteUrl, $buttonId, $permissiontodelete, $params);
        }
        print '</div>'."\n";
    }


    // Select mail models is same action as presend
    if (GETPOST('modelselected')) {
        $action = 'presend';
    }

    if ($action != 'presend') {
        print '<div class="fichecenter"><div class="fichehalfleft">';
        print '<a name="builddoc"></a>'; // ancre

        $includedocgeneration = 1;

        // Documents
        if ($includedocgeneration) {
            $objref = dol_sanitizeFileName($object->ref);
            $relativepath = $objref.'/'.$objref.'.pdf';
            $filedir = $conf->dolitrace->dir_output.'/'.$object->element.'/'.$objref;
            $urlsource = $_SERVER["PHP_SELF"]."?id=".$object->id;
            $genallowed = $permissiontoread; // If you can read, you can build the PDF to read content
            $delallowed = $permissiontoadd; // If you can create/edit, you can remove a file on card
            print $formfile->showdocuments('dolitrace:DoliTraceOperation', $object->element.'/'.$objref, $filedir, $urlsource, $genallowed, $delallowed, ($object->model_pdf ? $object->model_pdf : getDolGlobalString('OPERATION_ADDON_PDF', 'scheda_dolitraceoperation')), 1, 0, 0, 28, 0, '', '', '', $langs->defaultlang);
        }

        // Linked objects: only when there are some (plan, plot and fertigation record are in the card; the generic
        // menu "Link to" of Dolibarr offered unrelated objects)
        $object->fetchObjectLinked();
        if (!empty($object->linkedObjects)) {
            $somethingshown = $form->showLinkedObjectBlock($object, '');
        }

        print '</div><div class="fichehalfright">';

        $MAXEVENT = 10;

        $morehtmlcenter = dolGetButtonTitle($langs->trans('SeeAll'), '', 'fa fa-bars imgforviewmode', dol_buildpath('/dolitrace/dolitraceoperation_agenda.php', 1).'?id='.$object->id);

        $includeeventlist = 0;

        // List of actions on element
        if ($includeeventlist) {
            include_once DOL_DOCUMENT_ROOT.'/core/class/html.formactions.class.php';
            $formactions = new FormActions($db);
            $somethingshown = $formactions->showactions($object, $object->element.'@'.$object->module, (is_object($object->thirdparty) ? $object->thirdparty->id : 0), 1, '', $MAXEVENT, '', $morehtmlcenter);
        }

        print '</div></div>';
    }

    //Select mail models is same action as presend
    if (GETPOST('modelselected')) {
        $action = 'presend';
    }

    // Presend form
    $modelmail = 'dolitraceoperation';
    $defaulttopic = 'InformationMessage';
    $diroutput = $conf->dolitrace->dir_output;
    $trackid = 'dolitraceoperation'.$object->id;

    include DOL_DOCUMENT_ROOT.'/core/tpl/card_presend.tpl.php';
}

// End of page
llxFooter();
$db->close();