<?php
/* Copyright (C) 2026      Luigi Grillo - doliFarm.com	<info@dolifarm.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *  \file       dolitracecropplan_needs.php
 *  \ingroup    dolitrace
 *  \brief      Tab "Need" of a production plan: technical inputs needed (product, dose per hectare, passes), used and still to use
 */

// Load Dolibarr environment
$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
}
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

dol_include_once('/dolitrace/class/dolitracecropplan.class.php');
dol_include_once('/dolitrace/lib/dolitrace_cropplan.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_access.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_need.lib.php');
require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */

$langs->loadLangs(array('dolitrace@dolitrace', 'dolifarm@dolifarm', 'products', 'other'));

$id = GETPOSTINT('id');
$action = GETPOST('action', 'aZ09');
$lineid = GETPOSTINT('lineid');

$object = new DoliTraceCropplan($db);
if ($id <= 0 || $object->fetch($id) <= 0) {
	accessforbidden('NotFound');
}
if (!isModEnabled('dolitrace')) {
	accessforbidden('Module not enabled');
}
$permissiontoread = $user->hasRight('dolitrace', 'dolitracecropplan', 'read');
$permissiontoadd = $user->hasRight('dolitrace', 'dolitracecropplan', 'write') && !in_array((int) $object->status, array($object::STATUS_CANCELED, $object::STATUS_CLOSED), true);
if (!$permissiontoread) {
	accessforbidden();
}
dolitraceCheckAccess($user, $object);

$planarea = dolitraceNeedPlanArea($db, (int) $object->id);
$units = dolitraceUnitOptions($db);
$prefix = $db->prefix();

/*
 * Actions
 */

if (in_array($action, array('addline', 'updateline', 'confirm_deleteline', 'confirm_copy'), true) && $permissiontoadd) {
	$error = 0;
	if ($action == 'confirm_copy') {
		$fromid = GETPOSTINT('fromid');
		$from = new DoliTraceCropplan($db);
		if ($fromid <= 0 || $fromid == $object->id || $from->fetch($fromid) <= 0 || !in_array((int) $from->entity, explode(',', getEntity('dolitracecropplan')))) {
			setEventMessages($langs->trans('ErrorFieldRequired', $langs->transnoentitiesnoconv('CropPlanNeedCopyFrom')), null, 'errors');
			$error = 1;
		} else {
			$nb = dolitraceNeedCopy($db, $user, $fromid, (int) $object->id, GETPOST('confirm', 'alpha') == 'yes');
			if ($nb < 0) {
				setEventMessages($db->lasterror(), null, 'errors');
				$error = 1;
			} else {
				setEventMessages($langs->trans('CropPlanNeedCopied', $from->ref), null, 'mesgs');
			}
		}
	} else {
		$exists = 0;
		if ($action != 'addline') {
			$resql = $db->query("SELECT rowid FROM ".$prefix."dolitrace_cropplan_need WHERE rowid = ".((int) $lineid)." AND fk_cropplan = ".((int) $object->id));
			$exists = ($resql && $db->num_rows($resql) > 0);
			if (!$exists) {
				accessforbidden('NotFound');
			}
		}
		if ($action == 'confirm_deleteline') {
			$error = !$db->query("DELETE FROM ".$prefix."dolitrace_cropplan_need WHERE rowid = ".((int) $lineid)." AND fk_cropplan = ".((int) $object->id));
		} else {
			$productid = GETPOSTINT('fk_product');
			$dose = price2num(GETPOST('dose_ha', 'alpha'));
			$unit = GETPOST('dose_unit', 'alphanohtml');
			$unit = (isset($units[$unit]) ? $unit : '');
			$passes = (GETPOST('passes', 'alpha') === '' ? 1 : (float) price2num(GETPOST('passes', 'alpha')));
			$area = (GETPOST('area_ha', 'alpha') === '' ? null : (float) price2num(GETPOST('area_ha', 'alpha')));
			$note = GETPOST('note', 'alphanohtml');
			if ($productid <= 0) {
				setEventMessages($langs->trans('ErrorFieldRequired', $langs->transnoentitiesnoconv('Product')), null, 'errors');
				$error = 1;
			} elseif (!((float) $dose > 0) || !($passes > 0)) {
				setEventMessages($langs->trans('ErrorFieldRequired', $langs->transnoentitiesnoconv('CropPlanNeedDoseHa')), null, 'errors');
				$error = 1;
			} elseif ($action == 'addline') {
				$rang = 0;
				$resql = $db->query("SELECT MAX(rang) as rang FROM ".$prefix."dolitrace_cropplan_need WHERE fk_cropplan = ".((int) $object->id));
				if ($resql && ($obj = $db->fetch_object($resql))) {
					$rang = (int) $obj->rang;
				}
				$sql = "INSERT INTO ".$prefix."dolitrace_cropplan_need (entity, fk_cropplan, rang, fk_product, dose_ha, dose_unit, passes, area_ha, note, date_creation, fk_user_creat)";
				$sql .= " VALUES (".((int) ($object->entity ?: $conf->entity)).", ".((int) $object->id).", ".($rang + 1).", ".((int) $productid).", ".((float) $dose).", '".$db->escape($unit)."', ".((float) $passes).", ".($area === null ? "NULL" : ((float) $area)).", '".$db->escape($note)."', '".$db->idate(dol_now())."', ".((int) $user->id).")";
				$error = !$db->query($sql);
			} else {
				$sql = "UPDATE ".$prefix."dolitrace_cropplan_need SET fk_product = ".((int) $productid).", dose_ha = ".((float) $dose).", dose_unit = '".$db->escape($unit)."', passes = ".((float) $passes);
				$sql .= ", area_ha = ".($area === null ? "NULL" : ((float) $area)).", note = '".$db->escape($note)."', fk_user_modif = ".((int) $user->id);
				$sql .= " WHERE rowid = ".((int) $lineid)." AND fk_cropplan = ".((int) $object->id);
				$error = !$db->query($sql);
			}
			if ($error && $db->lasterror()) {
				setEventMessages($db->lasterror(), null, 'errors');
			}
		}
	}
	if (!$error) {
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$object->id);
		exit;
	}
}

/*
 * View
 */

$form = new Form($db);
$lines = dolitraceNeedLines($db, (int) $object->id);
$availability = dolitraceNeedAvailability($db, $object);
$byproduct = $availability['rows'];
$warnings = dolitraceNeedProductWarnings($db, array_keys($byproduct), dol_now());

$title = $object->ref.' - '.$langs->trans('CropPlanNeeds');
llxHeader('', $title, '', '', 0, 0, '', '', '', 'mod-dolitrace page-card-needs');

$head = dolitracecropplanPrepareHead($object);
print dol_get_fiche_head($head, 'needs', $langs->trans('DoliTraceCropplan'), -1, $object->picto);
$linkback = '<a href="'.dol_buildpath('/dolitrace/dolitracecropplan_list.php', 1).'">'.$langs->trans('BackToList').'</a>';
dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref');

if ($action == 'deleteline' && $permissiontoadd) {
	print $form->formconfirm($_SERVER['PHP_SELF'].'?id='.$object->id.'&lineid='.$lineid, $langs->trans('CropPlanNeedDeleteLine'), $langs->trans('CropPlanNeedConfirmDeleteLine'), 'confirm_deleteline', '', 0, 1);
}
// Copy from another plan: other plans with lines, the same crop and farm first
if ($action == 'copy' && $permissiontoadd) {
	$plans = array();
	$sql = "SELECT c.rowid, c.ref, c.label, c.season FROM ".$prefix."dolitrace_cropplan as c";
	$sql .= " WHERE c.entity IN (".getEntity('dolitracecropplan').") AND c.rowid <> ".((int) $object->id);
	$sql .= " AND EXISTS (SELECT 1 FROM ".$prefix."dolitrace_cropplan_need as n WHERE n.fk_cropplan = c.rowid)".dolitraceForecastRestrict($db, 'c.fk_soc');
	$sql .= " ORDER BY CASE WHEN c.fk_crop = ".((int) $object->fk_crop)." THEN 0 ELSE 1 END, CASE WHEN c.fk_soc = ".((int) $object->fk_soc)." THEN 0 ELSE 1 END, c.date_start DESC";
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$plans[(int) $obj->rowid] = $obj->ref.((string) $obj->label !== '' ? ' - '.$obj->label : '').' ('.$obj->season.')';
	}
	if ($plans) {
		$formquestion = array(array('type' => 'select', 'name' => 'fromid', 'label' => $langs->trans('CropPlanNeedCopyFrom'), 'values' => $plans, 'default' => (string) key($plans)));
		$question = ($lines ? $langs->trans('CropPlanNeedConfirmReplace') : $langs->trans('CropPlanNeedConfirmCopy'));
		print $form->formconfirm($_SERVER['PHP_SELF'].'?id='.$object->id, $langs->trans('CropPlanNeedCopy'), $question, 'confirm_copy', $formquestion, 'yes', 1, 250, 600);
	} else {
		setEventMessages($langs->trans('CropPlanNeedNoPlanToCopy'), null, 'warnings');
	}
}

print '<div class="fichecenter"><div class="underbanner clearboth"></div>';

// Lines: product, dose per hectare, passes, area, total
$buttons = '';
if ($permissiontoadd) {
	$buttons = dolGetButtonTitle($langs->trans('CropPlanNeedCopy'), '', 'fa fa-copy', $_SERVER['PHP_SELF'].'?id='.$object->id.'&action=copy&token='.newToken(), '', 1);
}
print load_fiche_titre($langs->trans('CropPlanNeeds'), $buttons, 'fa-flask');
print '<div class="opacitymedium marginbottomonly">'.$langs->trans('CropPlanNeedsHelp').' '.$langs->trans('CropPlanArea').': <b>'.($planarea > 0 ? price($planarea, 0, $langs, 1, -1, 4).' ha' : $langs->trans('Unknown')).'</b></div>';
print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$object->id.'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="'.($action == 'editline' ? 'updateline' : 'addline').'">';
if ($action == 'editline') {
	print '<input type="hidden" name="lineid" value="'.$lineid.'">';
}
print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
print '<tr class="liste_titre"><td>'.$langs->trans('Product').'</td><td class="right">'.$langs->trans('CropPlanNeedDoseHa').'</td>';
print '<td class="right">'.$form->textwithpicto($langs->trans('BudgetPasses'), $langs->trans('CropPlanNeedPassesHelp')).'</td><td class="right">'.$langs->trans('OperationAreaHa').'</td>';
print '<td class="right">'.$langs->trans('Total').'</td><td>'.$langs->trans('Note').'</td><td></td></tr>';

$inputs = static function ($line) use ($form, $units, $langs) {
	$select = $form->select_produits($line ? $line['product'] : GETPOSTINT('fk_product'), 'fk_product', '0', 0, 0, -1, 2, '', 0, array(), 0, '1', 0, 'minwidth150 maxwidth200', 0, '', null, 1);
	$out = '<td>'.$select.'</td>';
	$out .= '<td class="right nowraponall"><input type="text" name="dose_ha" class="width50 right" value="'.($line ? price($line['dose']) : '').'"> ';
	$out .= $form->selectarray('dose_unit', $units, $line ? $line['dose_unit'] : '', $langs->trans('CropPlanNeedUnitOfProduct'), 0, 0, '', 0, 0, 0, '', 'maxwidth75', 1).'</td>';
	$out .= '<td class="right"><input type="text" name="passes" class="width40 right" value="'.($line ? price($line['passes']) : '1').'"></td>';
	$out .= '<td class="right"><input type="text" name="area_ha" class="width50 right" value="'.($line && $line['area_set'] ? price($line['area']) : '').'" placeholder="'.dol_escape_htmltag($langs->trans('BudgetAreaAuto')).'"></td>';
	$out .= '<td></td><td><input type="text" name="note" class="maxwidth100" maxlength="255" value="'.dol_escape_htmltag($line ? $line['note'] : '').'"></td>';
	return $out;
};

$productstatic = new Product($db);
foreach ($lines as $line) {
	if ($action == 'editline' && $lineid == $line['id']) {
		print '<tr class="oddeven">'.$inputs($line);
		print '<td class="center nowraponall"><input type="submit" class="button smallpaddingimp" value="'.dol_escape_htmltag($langs->trans('Save')).'"> <a class="button button-cancel smallpaddingimp" href="'.$_SERVER['PHP_SELF'].'?id='.$object->id.'">'.$langs->trans('Cancel').'</a></td></tr>';
		continue;
	}
	$productstatic->id = $line['product'];
	$productstatic->ref = $line['ref'];
	$productstatic->label = $line['label'];
	$productstatic->type = 0;
	print '<tr class="oddeven"><td>'.($line['product'] > 0 && $line['ref'] !== '' ? $productstatic->getNomUrl(1).' <span class="opacitymedium">'.dol_escape_htmltag($line['label']).'</span>' : '<span class="opacitymedium">'.$langs->trans('Unknown').'</span>');
	if (isset($warnings[$line['product']])) {
		print '<br>'.img_warning('', '', 'paddingright').'<span class="warning small">'.dol_escape_htmltag($warnings[$line['product']]).'</span>';
	}
	print '</td>';
	print '<td class="right nowraponall">'.price($line['dose'], 0, $langs, 1, -1, 4).' '.dol_escape_htmltag($line['unit']).'/ha</td>';
	print '<td class="right">'.price($line['passes']).'</td>';
	print '<td class="right">'.price($line['area'], 0, $langs, 1, -1, 4).($line['area_set'] ? '' : ' <span class="opacitymedium small">('.$langs->trans('CropPlanNeedPlotArea').')</span>').'</td>';
	print '<td class="right nowraponall"><b>'.price(price2num($line['total'], 'MS'), 0, $langs, 1, -1, 2).' '.dol_escape_htmltag($line['unit']).'</b></td>';
	print '<td>'.dol_escape_htmltag($line['note']).'</td>';
	print '<td class="center nowraponall">';
	if ($permissiontoadd && $action != 'editline') {
		print '<a class="editfielda reposition marginrightonly" href="'.$_SERVER['PHP_SELF'].'?id='.$object->id.'&action=editline&lineid='.$line['id'].'&token='.newToken().'">'.img_edit().'</a>';
		print '<a class="reposition" href="'.$_SERVER['PHP_SELF'].'?id='.$object->id.'&action=deleteline&lineid='.$line['id'].'&token='.newToken().'">'.img_delete().'</a>';
	}
	print '</td></tr>';
}
if (empty($lines) && !$permissiontoadd) {
	print '<tr class="oddeven"><td colspan="7" class="opacitymedium">'.$langs->trans('None').'</td></tr>';
}
if ($permissiontoadd && $action != 'editline') {
	print '<tr class="oddeven nohover">'.$inputs(null).'<td class="center"><input type="submit" class="button smallpaddingimp" value="'.dol_escape_htmltag($langs->trans('Add')).'"></td></tr>';
}
print '</table></div></form>';

// By product: need, used by the records and operations of the plan, still to use (it enters the expected stock),
// stock of the farm and what is missing for all the plans in progress of the farm
if ($byproduct) {
	$canreorder = (isModEnabled('supplier_order') && $user->hasRight('fournisseur', 'commande', 'creer'));
	$stockhelp = $langs->trans($availability['warehouses'] ? 'CropPlanNeedStockFarmHelp' : 'CropPlanNeedStockAllHelp');
	print load_fiche_titre($langs->trans('CropPlanNeedByProduct'), '', 'fa-balance-scale');
	print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
	print '<tr class="liste_titre"><td>'.$langs->trans('Product').'</td><td class="right">'.$langs->trans('CropPlanNeedTotal').'</td><td class="right">'.$langs->trans('CropPlanNeedDone').'</td>';
	print '<td class="right">'.$langs->trans('CropPlanNeedDraft').'</td><td class="right">'.$form->textwithpicto($langs->trans('CropPlanNeedLeft'), $langs->trans('CropPlanNeedLeftHelp')).'</td>';
	print '<td class="right">'.$form->textwithpicto($langs->trans('CropPlanNeedStock'), $stockhelp).'</td>';
	print '<td class="right">'.$form->textwithpicto($langs->trans('CropPlanNeedMissing'), $langs->trans('CropPlanNeedMissingHelp')).'</td></tr>';
	foreach ($byproduct as $productid => $row) {
		$productstatic->fetch($productid);
		$unit = ' '.dol_escape_htmltag($row['unit']);
		print '<tr class="oddeven"><td>'.$productstatic->getNomUrl(1).' <span class="opacitymedium">'.dol_escape_htmltag((string) $productstatic->label).'</span>';
		if ($row['unconverted']) {
			print '<br><span class="opacitymedium small">'.$langs->trans('CropPlanNeedUnconverted').'</span>';
		}
		print '</td>';
		print '<td class="right nowraponall">'.price(price2num($row['need'], 'MS'), 0, $langs, 1, -1, 2).$unit.'</td>';
		print '<td class="right nowraponall">'.price(price2num($row['done'], 'MS'), 0, $langs, 1, -1, 2).$unit.'</td>';
		print '<td class="right nowraponall">'.($row['draft'] > 0 ? price(price2num($row['draft'], 'MS'), 0, $langs, 1, -1, 2).$unit : '').'</td>';
		print '<td class="right nowraponall"><b>'.price(price2num($row['left'], 'MS'), 0, $langs, 1, -1, 2).$unit.'</b></td>';
		print '<td class="right nowraponall">'.price(price2num($row['stock'], 'MS'), 0, $langs, 1, -1, 2).$unit;
		if ($row['left_farm'] > $row['left'] + 1e-9) {
			print '<br><span class="opacitymedium small">'.$langs->trans('CropPlanNeedOtherPlans', price(price2num($row['left_farm'] - $row['left'], 'MS'), 0, $langs, 1, -1, 2).$unit).'</span>';
		}
		print '</td>';
		print '<td class="right nowraponall">';
		if ($row['missing'] > 0) {
			print '<span class="error"><b>'.price(price2num($row['missing'], 'MS'), 0, $langs, 1, -1, 2).$unit.'</b></span>';
			if ($canreorder) {
				print '<br><a class="small" href="'.DOL_URL_ROOT.'/product/stock/replenish.php?search_ref='.urlencode((string) $productstatic->ref).'">'.$langs->trans('CropPlanNeedReorder').'</a>';
			}
		} else {
			print '<span class="opacitymedium">&mdash;</span>';
		}
		print '</td></tr>';
	}
	print '</table></div>';
}

print '</div>';
print dol_get_fiche_end();

llxFooter();
$db->close();
