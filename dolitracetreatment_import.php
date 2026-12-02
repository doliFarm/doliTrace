<?php
/* Copyright (C) 2026      Luigi Grillo - doliFarm.com	<info@dolifarm.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *    \file       htdocs/dolitrace/dolitracetreatment_import.php
 *    \ingroup    dolitrace
 *    \brief      Import from CSV of records of the register of treatments, of crop operations and of harvests: check first
 *                (preview with the records ready, to verify, duplicate, rejected), then creation of drafts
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
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
dol_include_once('/dolitrace/class/dolitracetreatmentimport.class.php');
dol_include_once('/dolitrace/class/dolitracerecordimport.class.php');
dol_include_once('/dolifarm/lib/dolifarm_access.lib.php');
dol_include_once('/dolifarm/lib/dolifarm_farm.lib.php');

$langs->loadLangs(array("dolitrace@dolitrace", "other"));

$action = GETPOST('action', 'aZ09');
$socid = dolifarmForcedSocid(GETPOSTINT('socid'));
// Kind of records: register of treatments, crop operations, harvests (audit 02, CAMPO-14)
$kinds = array(
	'treatment' => array('label' => 'ImportKindTreatment', 'right' => 'dolitracetreatment', 'picto' => 'fa-spray-can', 'template' => 'registro_trattamenti_modello.csv'),
	'operation' => array('label' => 'ImportKindOperation', 'right' => 'dolitraceoperation', 'picto' => 'fa-seedling', 'template' => 'operazioni_modello.csv'),
	'harvest' => array('label' => 'ImportKindHarvest', 'right' => 'dolitraceharvest', 'picto' => 'fa-tractor', 'template' => 'raccolte_modello.csv'),
);
$kind = GETPOST('kind', 'aZ09');
if (!isset($kinds[$kind])) {
	// Without a choice, the first kind the user can import (the menu is open to who can write any of them)
	$kind = 'treatment';
	foreach ($kinds as $code => $def) {
		if ($user->hasRight('dolitrace', $def['right'], 'write')) {
			$kind = $code;
			break;
		}
	}
}
// Import started from a crop plan: records on surfaces of that crop plan only, farm of the crop plan (register only)
$cropplanid = ($kind == 'treatment' ? GETPOSTINT('fk_cropplan') : 0);
$cropplan = null;
if ($cropplanid > 0) {
	$cropplan = dolitraceTreatmentCropPlan($db, $cropplanid);
	if (!$cropplan) {
		accessforbidden();
	}
	$socid = (int) $cropplan->fk_soc;
}

if (!isModEnabled('dolitrace') || !$user->hasRight('dolitrace', $kinds[$kind]['right'], 'write')) {
	accessforbidden();
}
if ($socid > 0 && !dolifarmUserCanSeeSoc($user, $socid)) {
	accessforbidden();
}

// The file checked is kept in the temporary directory of the module until the import, one per user and kind
$tempfile = $conf->dolitrace->dir_temp.'/'.$kind.'_import_'.((int) $user->id).'.csv';


/*
 * Actions
 */

if ($action == 'template') {
	$content = ($kind == 'treatment' ? DoliTraceTreatmentImport::getTemplate() : DoliTraceRecordImport::getTemplate($kind));
	top_httphead('text/csv; charset=UTF-8');
	header('Content-Disposition: attachment; filename="'.$kinds[$kind]['template'].'"');
	header('Content-Length: '.strlen($content));
	print $content;
	exit;
}

$import = ($kind == 'treatment' ? new DoliTraceTreatmentImport($db) : new DoliTraceRecordImport($db, $kind));
$checked = false;
if (in_array($action, array('check', 'import'))) {
	$error = 0;
	if ($socid <= 0) {
		$error++;
		setEventMessages($langs->trans('ErrorFieldRequired', $langs->transnoentitiesnoconv('TreatmentFarm')), null, 'errors');
	}
	if (!$error && $action == 'check') {
		if (empty($_FILES['importfile']['tmp_name']) || !is_uploaded_file($_FILES['importfile']['tmp_name'])) {
			$error++;
			setEventMessages($langs->trans('ErrorFieldRequired', $langs->transnoentitiesnoconv('File')), null, 'errors');
		} else {
			dol_mkdir($conf->dolitrace->dir_temp);
			if (dol_move_uploaded_file($_FILES['importfile']['tmp_name'], $tempfile, 1, 0, $_FILES['importfile']['error']) <= 0) {
				$error++;
				setEventMessages($langs->trans('ErrorFailedToSaveFile'), null, 'errors');
			}
		}
	}
	if (!$error && !dol_is_file($tempfile)) {
		$error++;
		setEventMessages($langs->trans('ErrorTreatmentImportNoFile'), null, 'errors');
	}
	if (!$error && $import->parse((string) file_get_contents($tempfile)) < 0) {
		$error++;
		setEventMessages($import->error, null, 'errors');
	}
	if (!$error) {
		$nb = ($kind == 'treatment' ? $import->import($user, $socid, $action == 'check', $cropplanid) : $import->import($user, $socid, $action == 'check'));
		if ($nb < 0) {
			setEventMessages($import->error, null, 'errors');
		} elseif ($action == 'import') {
			dol_delete_file($tempfile, 0, 0, 0, null, false, 0);
			setEventMessages($langs->trans('ImportDone', $nb), null, $nb ? 'mesgs' : 'warnings');
		} else {
			$checked = true;
		}
	}
}


/*
 * View
 */

$form = new Form($db);
$title = $langs->trans($kind == 'treatment' ? 'TreatmentImport' : 'ImportRecordsTitle');
llxHeader('', $title, '', '', 0, 0, '', '', '', 'mod-dolitrace page-import');

print load_fiche_titre($title, '', 'fa-file-import');

// Kind of records (not from a crop plan: the import of a crop plan is for the register only)
if (!$cropplan) {
	print '<div class="marginbottomonly">';
	foreach ($kinds as $code => $def) {
		if (!$user->hasRight('dolitrace', $def['right'], 'write')) {
			continue;
		}
		$url = $_SERVER['PHP_SELF'].'?kind='.$code.($socid > 0 ? '&socid='.$socid : '');
		print '<a class="button'.($code == $kind ? ' butActionRefused' : '').' smallpaddingimp" href="'.dol_escape_htmltag($url).'"'.($code == $kind ? ' aria-current="true"' : '').'>'.img_picto('', $def['picto'], 'class="pictofixedwidth"').$langs->trans($def['label']).'</a> ';
	}
	print '</div>';
}

print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'" enctype="multipart/form-data">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="check">';
print '<input type="hidden" name="kind" value="'.$kind.'">';
if ($cropplan) {
	print '<input type="hidden" name="fk_cropplan" value="'.((int) $cropplan->rowid).'">';
}
$help = ($kind == 'treatment' ? ($cropplan ? 'TreatmentImportCropPlanHelp' : 'TreatmentImportHelp') : 'ImportHelp'.ucfirst($kind));
print '<span class="opacitymedium">'.$langs->trans($help).'</span> ';
print '<a href="'.$_SERVER['PHP_SELF'].'?action=template&kind='.$kind.'&token='.newToken().'">'.img_picto('', 'download', 'class="pictofixedwidth"').$langs->trans('TreatmentImportTemplate').'</a><br><br>';
print '<table class="border centpercent tableforfield">';
print '<tr><td class="titlefieldcreate fieldrequired">'.$langs->trans('TreatmentFarm').'</td><td>';
if ($cropplan) {
	require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
	$farm = new Societe($db);
	$farm->fetch($socid);
	print $farm->getNomUrl(1).'<input type="hidden" name="socid" value="'.((int) $socid).'">';
	print '</td></tr>';
	print '<tr><td>'.$langs->trans('TreatmentCropPlan').'</td><td>';
	print img_picto('', 'fa-clipboard-list', 'class="pictofixedwidth"').'<a href="'.dol_buildpath('/dolitrace/dolitracecropplan_treatments.php', 1).'?id='.((int) $cropplan->rowid).'">'.dol_escape_htmltag($cropplan->ref).'</a>';
	print ' <span class="opacitymedium">'.dol_escape_htmltag($cropplan->plot_ref.' - '.$cropplan->plot_label.' / '.$langs->trans($cropplan->crop_label)).'</span>';
} else {
	print dolifarmFarmSelectHtml($form, $socid, 'socid', 1);
}
print '</td></tr>';
print '<tr><td class="fieldrequired">'.$langs->trans('File').'</td><td><input type="file" name="importfile" accept=".csv,text/csv"></td></tr>';
print '</table>';
print '<div class="center"><input type="submit" class="button" value="'.dol_escape_htmltag($langs->trans('TreatmentImportCheck')).'"></div>';
print '</form>';

// Preview of the check or result of the import: one line per record of the file, with its outcome
if (count($import->results)) {
	$outcomes = array(
		'ok' => array('ImportOutcomeOk', 'status4'),
		'toverify' => array('ImportOutcomeToVerify', 'status1'),
		'duplicate' => array('ImportOutcomeDuplicate', 'status6'),
		'rejected' => array('ImportOutcomeRejected', 'status8'),
	);
	$counts = array_fill_keys(array_keys($outcomes), 0);
	foreach ($import->results as $result) {
		$counts[dolitraceImportOutcome($result)]++;
	}
	print '<br><div class="marginbottomonly" id="dolitrace-import-chips">';
	print '<a href="#" class="dolitrace-import-chip button smallpaddingimp" data-outcome="">'.$langs->trans('All').' ('.count($import->results).')</a> ';
	foreach ($outcomes as $code => $def) {
		if ($counts[$code]) {
			print '<a href="#" class="dolitrace-import-chip" data-outcome="'.$code.'">'.dolGetStatus($langs->trans($def[0]).' ('.$counts[$code].')', '', '', $def[1], 5).'</a> ';
		}
	}
	print '</div>';
	print '<div class="div-table-responsive-no-min"><table class="noborder centpercent" id="dolitrace-import-preview">';
	print '<tr class="liste_titre"><th>'.$langs->trans('Line').'</th><th>'.$langs->trans('ImportRecordSummary').'</th><th>'.$langs->trans('Result').'</th><th>'.$langs->trans('TreatmentImportMessages').'</th></tr>';
	foreach ($import->results as $result) {
		$outcome = dolitraceImportOutcome($result);
		print '<tr class="oddeven" data-outcome="'.$outcome.'">';
		print '<td class="nowraponall">'.((int) $result['line']).($kind == 'treatment' ? ' <span class="opacitymedium small">('.dol_escape_htmltag($result['record']).')</span>' : '').'</td>';
		print '<td class="tdoverflowmax300" title="'.dol_escape_htmltag($result['summary'] ?? '').'">'.dol_escape_htmltag($result['summary'] ?? '').'</td>';
		print '<td class="nowraponall">';
		if (!$checked && $result['id'] > 0) {
			$object = ($kind == 'treatment' ? new DoliTraceTreatment($db) : ($kind == 'operation' ? new DoliTraceOperation($db) : new DoliTraceHarvest($db)));
			$object->fetch($result['id']);
			print $object->getNomUrl(1);
		} else {
			print dolGetStatus($langs->trans($outcomes[$outcome][0]), '', '', $outcomes[$outcome][1], 5);
		}
		print '</td><td>';
		foreach ($result['errors'] as $message) {
			print '<div class="'.($outcome == 'duplicate' ? 'opacitymedium' : 'error').'">'.dol_escape_htmltag(dol_string_nohtmltag($message, 0)).'</div>';
		}
		foreach ($result['warnings'] as $message) {
			print '<div class="warning">'.dol_escape_htmltag(dol_string_nohtmltag($message, 0)).'</div>';
		}
		print '</td></tr>';
	}
	print '</table></div>';
	print '<script>
jQuery(function($) {
	$(".dolitrace-import-chip").on("click", function(e) {
		e.preventDefault();
		var outcome = $(this).data("outcome");
		$("#dolitrace-import-preview tr[data-outcome]").each(function() {
			$(this).toggle(!outcome || $(this).data("outcome") === outcome);
		});
	});
});
</script>';

	if ($checked) {
		$nbok = $counts['ok'] + $counts['toverify'];
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="import">';
		print '<input type="hidden" name="kind" value="'.$kind.'">';
		print '<input type="hidden" name="socid" value="'.((int) $socid).'">';
		if ($cropplan) {
			print '<input type="hidden" name="fk_cropplan" value="'.((int) $cropplan->rowid).'">';
		}
		print '<div class="center">';
		print '<span class="opacitymedium">'.$langs->trans('ImportPreviewSummary', $counts['ok'], $counts['toverify'], $counts['duplicate'], $counts['rejected']).'</span><br>';
		if ($nbok) {
			print '<input type="submit" class="button" value="'.dol_escape_htmltag($langs->trans('TreatmentImportConfirm', $nbok)).'">';
		}
		print '</div>';
		print '</form>';
	}
}

llxFooter();
$db->close();
