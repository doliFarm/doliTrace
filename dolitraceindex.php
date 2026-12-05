<?php
/* Copyright (C) 2001-2005  Rodolphe Quiedeville    <rodolphe@quiedeville.org>
 * Copyright (C) 2004-2015  Laurent Destailleur     <eldy@users.sourceforge.net>
 * Copyright (C) 2005-2012  Regis Houssin           <regis.houssin@inodbox.com>
 * Copyright (C) 2015       Jean-François Ferry     <jfefe@aternatik.fr>
 * Copyright (C) 2024       Frédéric France         <frederic.france@free.fr>
 * Copyright (C) 2026		Luigi Grillo - doliFarm.com	<info@dolifarm.com>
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
 *	\file       dolitrace/dolitraceindex.php
 *	\ingroup    dolitrace
 *	\brief      Home page of dolitrace top menu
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
 */
include_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';

// Load translation files required by the page
$langs->loadLangs(array("dolitrace@dolitrace", "dolifarm@dolifarm"));

$action = GETPOST('action', 'aZ09');

$now = dol_now();
$max = getDolGlobalInt('MAIN_SIZE_SHORTLIST_LIMIT', 5);

// Security check - Protection if external user
$socid = GETPOSTINT('socid');
if (!empty($user->socid) && $user->socid > 0) {
	$action = '';
	$socid = $user->socid;
}

// Security check
if (!isModEnabled('dolitrace')) {
	accessforbidden('Module not enabled');
}
if (!$user->hasRight('dolitrace', 'dolitracecropplan', 'read') && !$user->hasRight('dolitrace', 'dolitraceharvest', 'read') && !$user->hasRight('dolitrace', 'dolitraceoperation', 'read')) {
	accessforbidden();
}


/*
 * Actions
 */

// None


/*
 * View
 */

$form = new Form($db);
$formfile = new FormFile($db);

// Title in the singular with one farm, in the plural with the affiliated farms (multi-farm mode of doliFarm)
$areatitle = $langs->trans(getDolGlobalInt('DOLIFARM_MULTIFARM') ? 'DolitraceArea' : 'DolitraceAreaSingle');
llxHeader("", $areatitle, '', '', 0, 0, '', '', '', 'mod-dolitrace page-index');

dol_include_once('/dolifarm/lib/dolifarm_icons.lib.php');
print load_fiche_titre($areatitle, '', dolifarm_get_fa_icon('dolitrace'));

print '<div class="fichecenter">';


dol_include_once('/dolitrace/class/dolitracecropplan.class.php');
dol_include_once('/dolitrace/class/dolitraceharvest.class.php');
dol_include_once('/dolitrace/class/dolitraceoperation.class.php');

/**
 * Print the start of a box of the home page: title, and on the right a small link to the full list
 *
 * @param	string	$title		Title, already translated
 * @param	string	$help		Short description, already translated
 * @param	string	$icon		Font Awesome class
 * @param	string	$color		Color of the border and of the icon
 * @param	string	$url		Url of the full list
 * @param	string	$linklabel	Label of the link, already translated
 * @return	void
 */
function dolitraceIndexBoxStart(string $title, string $help, string $icon, string $color, string $url, string $linklabel): void
{
	print '<div class="box" style="border: 1px solid #ddd; border-radius: 5px; padding: 15px; background: #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">';
	print '<div class="box-header" style="border-bottom: 2px solid '.$color.'; padding-bottom: 10px; margin-bottom: 15px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between;">';
	print '<h3 style="margin: 0; color: #222;"><i class="fa '.$icon.'" style="padding-right: 8px; color: '.$color.';"></i>'.$title.'</h3>';
	print '<a class="small nowraponall" href="'.dol_escape_htmltag($url).'" title="'.dol_escape_htmltag($title).'">'.img_picto('', 'fa-list', 'class="pictofixedwidth"').$linklabel.'</a>';
	print '</div>';
	print '<div class="box-content">';
	print '<p class="opacitymedium" style="font-size: 0.9em; margin-bottom: 15px;">'.$help.'</p>';
}

/**
 * Print the end of a box of the home page
 *
 * @return	void
 */
function dolitraceIndexBoxEnd(): void
{
	print '</div>';
	print '</div>';
}

dol_include_once('/dolifarm/lib/dolifarm_access.lib.php');
dol_include_once('/dolifarm/lib/dolifarm_farm.lib.php');
// Only the managed farms the user can see
$sqlsoc = dolifarmSqlSocFilter($user, 'cp.fk_soc').($socid > 0 ? " AND cp.fk_soc = ".((int) $socid) : "");
if (count(dolifarmManagedFarmIds()) == 0) {
	print '<div class="marginbottomonly">'.dolifarmNoManagedFarmWarning().'</div>';
}

// To do (audit 02, CAMPO-12): records to complete, to check or ready to validate, scheduled in the next 7 days,
// treatments validated with warnings; one click opens the page of the records to check with the same filter
dol_include_once('/dolitrace/lib/dolitrace_review.lib.php');
if ($user->hasRight('dolitrace', 'dolitraceoperation', 'read') || $user->hasRight('dolitrace', 'dolitraceharvest', 'read') || $user->hasRight('dolitrace', 'dolitracetreatment', 'read')) {
	$review = dolitraceReviewRecords($db, $user, array('socid' => $socid, 'state' => 'all'), 300);
	$week = dol_time_plus_duree($now, 7, 'd');
	$todo = array_values(array_filter($review['rows'], static function ($row) {
		return dolitraceReviewStateMatch($row['state']['code'], 'tocheck');
	}));
	$planned = count(array_filter($review['rows'], static function ($row) use ($week) {
		return $row['state']['code'] == 'planned' && $row['date'] <= $week;
	}));
	$reviewparams = array('socid' => $socid);
	print '<div class="box" style="border: 1px solid #ddd; border-radius: 5px; padding: 15px; background: #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-top: 20px;">';
	// Header: title, and on the right a small link to the page of the records to check
	print '<div class="box-header" style="border-bottom: 2px solid #c0392b; padding-bottom: 10px; margin-bottom: 15px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between;">';
	print '<h3 style="margin: 0; color: #222;"><i class="fa fa-clipboard-check" style="padding-right: 8px; color: #c0392b;"></i>'.$langs->trans('ReviewIndexTitle').'</h3>';
	print '<a class="small nowraponall" href="'.dol_escape_htmltag(dolitraceReviewUrl($reviewparams)).'" title="'.dol_escape_htmltag($langs->trans('ReviewIndexSeeAll')).'">'.img_picto('', 'fa-list', 'class="pictofixedwidth"').$langs->trans('ReviewIndexSeeAllShort').' ('.count($todo).')</a>';
	print '</div>';
	print '<p class="opacitymedium" style="font-size: 0.9em;">'.$langs->trans('ReviewIndexHelp').'</p>';
	print '<div class="marginbottomonly">';
	foreach (array('incomplete' => 'status8', 'toverify' => 'status1', 'ready' => 'status3', 'planned' => 'status0', 'validatedwarn' => 'status1') as $code => $badge) {
		$nb = ($code == 'planned' ? $planned : (int) ($review['counts'][$code] ?? 0));
		if (!$nb) {
			continue;
		}
		$label = $langs->trans($code == 'planned' ? 'ReviewIndexPlanned' : dolitraceReviewStateFilters()[$code]).': '.$nb;
		print '<a class="marginrightonly" href="'.dol_escape_htmltag(dolitraceReviewUrl(array_merge($reviewparams, array('state' => $code)))).'">'.dolGetBadge($label, '', $badge).'</a> ';
	}
	print '</div>';
	if (count($todo)) {
		// Column of the farm only with several farms (one farm chosen, or single-farm mode: always the same)
		$showfarm = ($socid <= 0 && getDolGlobalInt('DOLIFARM_MULTIFARM'));
		print '<table class="noborder centpercent">';
		print '<tr class="liste_titre"><th>'.$langs->trans('Ref').'</th>'.($showfarm ? '<th>'.$langs->trans('ReviewFarm').'</th>' : '').'<th class="center">'.$langs->trans('Date').'</th><th>'.$langs->trans('Description').'</th><th class="center">'.$langs->trans('RecordState').'</th><th class="center">'.$langs->trans('ReviewAction').'</th></tr>';
		$kinds = dolitraceReviewKinds();
		foreach (array_slice($todo, 0, $max) as $row) {
			// No column of the kind: the icon and the tooltip of the reference already tell it
			print '<tr class="oddeven"><td class="nowraponall" title="'.dol_escape_htmltag($langs->trans($kinds[$row['kind']]['label'])).'">'.dolitraceReviewNomUrl($db, $row).'</td>';
			print ($showfarm ? '<td class="tdoverflowmax150">'.dol_escape_htmltag($row['farm']).'</td>' : '');
			print '<td class="center nowraponall">'.dol_print_date($row['date'], 'day').'</td>';
			print '<td class="tdoverflowmax200">'.dol_escape_htmltag($row['description'] ?: $row['label']).'</td>';
			print '<td class="center nowraponall">'.dolitraceRecordStateBadge($row['state']).'</td>';
			// Ready: validated by the page of the records to check, which shows the result; otherwise the card
			print '<td class="center">';
			if ($row['state']['code'] == 'ready' && dolitraceReviewCanValidate($user, $row['kind'])) {
				print '<form method="POST" action="'.dol_escape_htmltag(dolitraceReviewUrl()).'" class="inline-block">';
				print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="validate">';
				print '<button type="submit" class="button smallpaddingimp" name="validateone" value="'.dol_escape_htmltag($row['kind'].'_'.$row['id']).'">'.$langs->trans('Validate').'</button></form>';
			} else {
				print '<a class="button smallpaddingimp" href="'.dol_escape_htmltag(dol_buildpath('/dolitrace/dolitrace'.$row['kind'].'_card.php', 1).'?id='.$row['id']).'">'.$langs->trans('ReviewOpen').'</a>';
			}
			print '</td></tr>';
		}
		print '</table>';
	} else {
		print '<div class="opacitymedium">'.$langs->trans('ReviewIndexNothing').'</div>';
	}
	print '</div>';
}

// Weather of the plots of the production plans in progress (doliField), for the farm chosen
if (isModEnabled('dolifield') && $user->hasRight('dolifield', 'read') && $user->hasRight('dolitrace', 'dolitracecropplan', 'read')
	&& dol_include_once('/dolifield/lib/dolifield_plotweather.lib.php') && function_exists('dolifieldPlotsWeatherTable')) {
	$sql = "SELECT DISTINCT pl.rowid, pl.ref, pl.label FROM ".$db->prefix()."dolitrace_cropplan as cp";
	$sql .= " INNER JOIN ".$db->prefix()."dolifarm_plot as pl ON pl.rowid = cp.fk_plot";
	$sql .= " WHERE cp.entity IN (".getEntity('dolitracecropplan').") AND cp.status = ".DoliTraceCropplan::STATUS_VALIDATED.$sqlsoc;
	$sql .= " ORDER BY pl.ref".$db->plimit(31);
	$resql = $db->query($sql);
	$weatherplots = array();
	if ($resql) {
		while ($obj = $db->fetch_object($resql)) {
			$weatherplots[(int) $obj->rowid] = array('ref' => (string) $obj->ref, 'label' => (string) $obj->label);
		}
		$db->free($resql);
	} else {
		dol_print_error($db);
	}
	$more = (count($weatherplots) > 30);
	$weatherplots = array_slice($weatherplots, 0, 30, true);
	$weatherhtml = dolifieldPlotsWeatherTable($db, $user, $weatherplots, $langs->trans('NotebookWeatherTitle'), ($more ? $langs->trans('NotebookWeatherMore', 30) : ''));
	if ($weatherhtml !== '') {
		print '<div style="margin-top: 20px;">'.$weatherhtml.'</div>';
	}
}

print '<div class="div-table-responsive-no-minify">';
print '<div class="grid-container" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-top: 20px;">';

// Production plans in progress
if ($user->hasRight('dolitrace', 'dolitracecropplan', 'read')) {
	dolitraceIndexBoxStart($langs->trans("DoliTraceCropplans"), $langs->trans('DoliTraceIndexCropPlansHelp'), 'fa-calendar-check-o', '#0073aa', dol_buildpath('/dolitrace/dolitracecropplan_list.php', 1), $langs->trans('ReviewIndexSeeAllMasc'));
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre"><th>'.$langs->trans("Ref").'</th><th>'.$langs->trans("CropPlanCrop").'</th><th class="center">'.$langs->trans("Status").'</th></tr>';
	$sql = "SELECT cp.rowid, cp.ref, cp.label, cp.status, c.label as crop_label";
	$sql .= " FROM ".$db->prefix()."dolitrace_cropplan as cp";
	$sql .= " LEFT JOIN ".$db->prefix()."dolifarm_crops as c ON c.rowid = cp.fk_crop";
	$sql .= " WHERE cp.entity IN (".getEntity('dolitracecropplan').")";
	$sql .= " AND cp.status IN (".DoliTraceCropplan::STATUS_DRAFT.", ".DoliTraceCropplan::STATUS_VALIDATED.")".$sqlsoc;
	$sql .= " ORDER BY cp.date_start DESC, cp.rowid DESC";
	$sql .= $db->plimit($max, 0);
	$resql = $db->query($sql);
	$num = 0;
	if ($resql) {
		$static = new DoliTraceCropplan($db);
		while ($obj = $db->fetch_object($resql)) {
			$num++;
			$static->id = $obj->rowid;
			$static->ref = $obj->ref;
			$static->label = $obj->label;
			$static->status = $obj->status;
			print '<tr class="oddeven"><td class="nowraponall">'.$static->getNomUrl(1).'</td>';
			print '<td class="tdoverflowmax150">'.dol_escape_htmltag($langs->trans((string) $obj->crop_label)).'</td>';
			print '<td class="center">'.$static->getLibStatut(5).'</td></tr>';
		}
		$db->free($resql);
	} else {
		dol_print_error($db);
	}
	if (!$num) {
		print '<tr class="oddeven"><td colspan="3"><span class="opacitymedium">'.$langs->trans("None").'</span></td></tr>';
	}
	print '</table>';
	dolitraceIndexBoxEnd();
}

// Latest harvests
if ($user->hasRight('dolitrace', 'dolitraceharvest', 'read')) {
	dolitraceIndexBoxStart($langs->trans("DoliTraceHarvests"), $langs->trans('DoliTraceIndexHarvestsHelp'), 'fa-shopping-basket', '#27ae60', dol_buildpath('/dolitrace/dolitraceharvest_list.php', 1), $langs->trans('ReviewIndexSeeAllShort'));
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre"><th>'.$langs->trans("Ref").'</th><th class="right">'.$langs->trans("Qty").'</th><th class="right">'.$langs->trans("Date").'</th></tr>';
	$sql = "SELECT h.rowid, h.ref, h.label, h.status, h.date_harvest, h.qty_harvested, h.qty_unit";
	$sql .= " FROM ".$db->prefix()."dolitrace_harvest as h";
	$sql .= " INNER JOIN ".$db->prefix()."dolitrace_cropplan as cp ON cp.rowid = h.fk_cropplan";
	$sql .= " WHERE cp.entity IN (".getEntity('dolitracecropplan').")";
	$sql .= " AND h.status <> ".DoliTraceHarvest::STATUS_CANCELED.$sqlsoc;
	$sql .= " ORDER BY h.date_harvest DESC, h.rowid DESC";
	$sql .= $db->plimit($max, 0);
	$resql = $db->query($sql);
	$num = 0;
	if ($resql) {
		$static = new DoliTraceHarvest($db);
		$units = $static->fields['qty_unit']['arrayofkeyval'] ?? array();
		while ($obj = $db->fetch_object($resql)) {
			$num++;
			$static->id = $obj->rowid;
			$static->ref = $obj->ref;
			$static->label = $obj->label;
			$static->status = $obj->status;
			$unit = (string) $obj->qty_unit;
			print '<tr class="oddeven"><td class="nowraponall">'.$static->getNomUrl(1).'</td>';
			print '<td class="right nowraponall">'.price2num((float) $obj->qty_harvested, 'MS').' '.dol_escape_htmltag($units[$unit] ?? $unit).'</td>';
			print '<td class="right nowraponall">'.dol_print_date($db->jdate($obj->date_harvest), 'day').'</td></tr>';
		}
		$db->free($resql);
	} else {
		dol_print_error($db);
	}
	if (!$num) {
		print '<tr class="oddeven"><td colspan="3"><span class="opacitymedium">'.$langs->trans("None").'</span></td></tr>';
	}
	print '</table>';
	dolitraceIndexBoxEnd();
}

// Latest crop operations
if ($user->hasRight('dolitrace', 'dolitraceoperation', 'read')) {
	dolitraceIndexBoxStart($langs->trans("DoliTraceOperations"), $langs->trans('DoliTraceIndexOperationsHelp'), 'fa-wrench', '#e67e22', dol_buildpath('/dolitrace/dolitraceoperation_list.php', 1), $langs->trans('ReviewIndexSeeAllShort'));
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre"><th>'.$langs->trans("ReviewKindOperation").'</th><th>'.$langs->trans("CropPlan").'</th><th class="right">'.$langs->trans("Date").'</th></tr>';
	$sql = "SELECT o.rowid, o.ref, o.label, o.status, o.date_op, o.fk_operation_type, cp.rowid as cp_id, cp.ref as cp_ref, cp.label as cp_label, cp.status as cp_status";
	$sql .= " FROM ".$db->prefix()."dolitrace_operation as o";
	$sql .= " LEFT JOIN ".$db->prefix()."dolitrace_cropplan as cp ON cp.rowid = o.fk_cropplan";
	$sql .= " WHERE o.entity IN (".getEntity('dolitraceoperation').")";
	$sql .= " AND o.status <> ".DoliTraceOperation::STATUS_CANCELED.$sqlsoc;
	$sql .= " ORDER BY o.date_op DESC, o.rowid DESC";
	$sql .= $db->plimit($max, 0);
	$resql = $db->query($sql);
	$num = 0;
	if ($resql) {
		$static = new DoliTraceOperation($db);
		$cpstatic = new DoliTraceCropplan($db);
		$types = DoliTraceOperation::typeLabels($db);
		while ($obj = $db->fetch_object($resql)) {
			$num++;
			$static->id = $obj->rowid;
			$static->ref = $obj->ref;
			$static->label = $obj->label;
			$static->status = $obj->status;
			$type = (string) $obj->fk_operation_type;
			$typelabel = $types[$type] ?? $type;
			// Reference, and the type below it, so that the table stays in the half box
			print '<tr class="oddeven"><td><span class="nowraponall">'.$static->getNomUrl(1, '', 0, '', -1).'</span><br><span class="opacitymedium small">'.dol_escape_htmltag($typelabel).'</span></td>';
			print '<td class="tdoverflowmax80">';
			if ($obj->cp_id > 0) {
				$cpstatic->id = $obj->cp_id;
				$cpstatic->ref = $obj->cp_ref;
				$cpstatic->label = $obj->cp_label;
				$cpstatic->status = $obj->cp_status;
				print $cpstatic->getNomUrl(0);
			}
			print '</td>';
			print '<td class="right nowraponall">'.dol_print_date($db->jdate($obj->date_op), 'day').'</td></tr>';
		}
		$db->free($resql);
	} else {
		dol_print_error($db);
	}
	if (!$num) {
		print '<tr class="oddeven"><td colspan="3"><span class="opacitymedium">'.$langs->trans("None").'</span></td></tr>';
	}
	print '</table>';
	dolitraceIndexBoxEnd();
}

// Stock of the season: harvests still to come, technical inputs missing, plans to complete (whole width of the grid)
if ($user->hasRight('dolitrace', 'dolitracecropplan', 'read')) {
	dol_include_once('/dolitrace/lib/dolitrace_need.lib.php');
	$season = dolitraceSeasonStock($db, $socid);
	$multi = (getDolGlobalInt('DOLIFARM_MULTIFARM') && $socid <= 0);
	print '<div style="grid-column: 1 / -1;">';
	$stockurl = (isModEnabled('dolidesk') && $user->hasRight('stock', 'lire') ? dol_buildpath('/dolidesk/stock.php', 1).'?view=product' : dol_buildpath('/dolitrace/dolitracecropplan_list.php', 1));
	dolitraceIndexBoxStart($langs->trans('DoliTraceSeasonStock'), $langs->trans('DoliTraceSeasonStockHelp'), 'fa-warehouse', '#8e44ad', $stockurl, $langs->trans(isModEnabled('dolidesk') ? 'DoliTraceSeasonStockLink' : 'ReviewIndexSeeAllMasc'));
	$productstatic = new Product($db);
	$socstatic = new Societe($db);
	$productlink = static function ($productid) use ($productstatic) {
		if ($productstatic->id != $productid) {
			$productstatic->fetch($productid);
		}
		return $productstatic->getNomUrl(1).' <span class="opacitymedium">'.dol_escape_htmltag((string) $productstatic->label).'</span>';
	};
	$qty = static function ($value, $unit) use ($langs) {
		return price(price2num($value, 'MS'), 0, $langs, 1, -1, 2).($unit !== '' ? ' '.dol_escape_htmltag($unit) : '');
	};
	print '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px;">';

	// Technical inputs missing
	print '<div style="min-width: 0;"><h4 style="margin: 0 0 8px;">'.img_picto('', 'fa-exclamation-triangle', 'class="pictofixedwidth"').$langs->trans('DoliTraceSeasonMissing').'</h4>';
	print '<table class="noborder centpercent"><tr class="liste_titre"><th>'.$langs->trans('Product').'</th><th class="right">'.$langs->trans('CropPlanNeedMissing').'</th><th></th></tr>';
	$canreorder = (isModEnabled('supplier_order') && $user->hasRight('fournisseur', 'commande', 'creer'));
	foreach ($season['missing'] as $row) {
		print '<tr class="oddeven"><td>'.$productlink($row['product']);
		$planlinks = array();
		foreach ($row['plans'] as $planid => $ref) {
			$planlinks[] = '<a href="'.dol_buildpath('/dolitrace/dolitracecropplan_needs.php', 1).'?id='.((int) $planid).'">'.dol_escape_htmltag($ref).'</a>';
		}
		print '<br><span class="opacitymedium small">'.($multi && $socstatic->fetch($row['soc']) > 0 ? dol_escape_htmltag($socstatic->name).' &middot; ' : '').implode(', ', $planlinks).'</span></td>';
		print '<td class="right"><span class="error nowraponall"><b>'.$qty($row['missing'], $row['unit']).'</b></span><br><span class="opacitymedium small">'.$langs->trans('DoliTraceSeasonNeedStock', $qty($row['need'], $row['unit']), $qty($row['stock'], $row['unit'])).'</span></td>';
		print '<td class="right">'.($canreorder ? '<a class="small" href="'.DOL_URL_ROOT.'/product/stock/replenish.php?search_ref='.urlencode((string) $productstatic->ref).'">'.$langs->trans('CropPlanNeedReorder').'</a>' : '').'</td></tr>';
	}
	if (empty($season['missing'])) {
		print '<tr class="oddeven"><td colspan="3"><span class="opacitymedium">'.$langs->trans('DoliTraceSeasonNothingMissing').'</span></td></tr>';
	}
	print '</table></div>';

	// Harvests still to come
	print '<div style="min-width: 0;"><h4 style="margin: 0 0 8px;">'.img_picto('', 'fa-shopping-basket', 'class="pictofixedwidth"').$langs->trans('DoliTraceSeasonHarvests').'</h4>';
	print '<table class="noborder centpercent"><tr class="liste_titre"><th>'.$langs->trans('Product').'</th><th class="right">'.$langs->trans('CropPlanStillToHarvest').'</th><th class="right">'.$langs->trans('DateEnd').'</th></tr>';
	foreach (array_slice($season['harvests'], 0, 10) as $row) {
		print '<tr class="oddeven"><td>'.$productlink($row['product']).'<br><a class="small" href="'.dol_escape_htmltag($row['url']).'">'.dol_escape_htmltag($row['ref']).'</a></td>';
		print '<td class="right nowraponall">'.$qty($row['qty'], $row['unit']).'</td><td class="right nowraponall">'.dol_print_date($row['date'], 'day').'</td></tr>';
	}
	if (empty($season['harvests'])) {
		print '<tr class="oddeven"><td colspan="3"><span class="opacitymedium">'.$langs->trans('None').'</span></td></tr>';
	}
	print '</table>';
	// Plans whose harvest does not enter the expected stock
	if ($season['noproduct']) {
		$links = array();
		foreach ($season['noproduct'] as $planid => $ref) {
			$links[] = '<a href="'.dol_buildpath('/dolitrace/dolitracecropplan_card.php', 1).'?id='.((int) $planid).'">'.dol_escape_htmltag($ref).'</a>';
		}
		print '<div class="small" style="margin-top: 8px;">'.img_warning('', '', 'paddingright').$langs->trans('DoliTraceSeasonNoProduct').' '.implode(', ', $links).'</div>';
	}
	print '</div>';

	print '</div>';
	dolitraceIndexBoxEnd();
	print '</div>';
}

print '</div>';
print '</div>';

print '</div>';

// End of page
llxFooter();
$db->close();
