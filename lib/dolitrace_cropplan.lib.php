<?php
/* Copyright (C) 2026		Luigi Grillo - doliFarm.com	<info@dolifarm.com>
 * Copyright (C) 2025       Frédéric France         <frederic.france@free.fr>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    lib/dolitrace_dolitracecropplan.lib.php
 * \ingroup dolitrace
 * \brief   Library files with common functions for DoliTraceCropplan
 */

/**
 * Prepare array of tabs for DoliTraceCropplan
 *
 * @param	DoliTraceCropplan	$object					DoliTraceCropplan
 * @return 	array<array{string,string,string}>	Array of tabs
 */
function dolitracecropplanPrepareHead($object)
{
	global $db, $langs, $conf, $user;

	$langs->load("dolitrace@dolitrace");

/*
	$showtabofpagecontact = getDolGlobalInt('MAIN_DOLITRACE_SHOW_PAGE_OF_CONTACT');
	$showtabofpagenote = getDolGlobalInt('MAIN_DOLITRACE_SHOW_PAGE_OF_NOTE');
	$showtabofpagedocument = getDolGlobalInt('MAIN_DOLITRACE_SHOW_PAGE_OF_DOCUMENT');
	$showtabofpageagenda = getDolGlobalInt('MAIN_DOLITRACE_SHOW_PAGE_OF_AGENDA');
*/
	$showtabofpagecontact = 1;
	$showtabofpagenote = 1;
	$showtabofpagedocument = 1;
	$showtabofpageagenda =0;

	$h = 0;
	$head = array();

	$head[$h][0] = dolBuildUrl(dol_buildpath("/dolitrace/dolitracecropplan_card.php", 1), ['id' => $object->id]);
	$head[$h][1] = $langs->trans("DoliTraceCropplan");
	$head[$h][2] = 'card';
	$h++;
	
	// Tab: Operations
    if (isModEnabled('dolitrace')) {
        $head[$h][0] = dol_buildpath('/dolitrace/dolitracecropplan_operations.php', 1).'?id='.$object->id;
        $head[$h][1] = $langs->trans("Operations").dolitraceCropplanTabCount($db, 'dolitrace_operation', 'dolitraceoperation', (int) $object->id);
        $head[$h][2] = 'operations';
        $h++;
    }

	// Tab: treatment register of the crop plan (plant protection and fertilizations)
	if ($user->hasRight('dolitrace', 'dolitracetreatment', 'read')) {
		$nbtreatments = 0;
		$sql = "SELECT COUNT(DISTINCT t.rowid) as nb FROM ".$db->prefix()."dolitrace_treatment as t";
		$sql .= " LEFT JOIN ".$db->prefix()."dolitrace_treatment_target as g ON g.fk_treatment = t.rowid AND g.fk_cropplan = ".((int) $object->id);
		$sql .= " WHERE t.entity IN (".getEntity('dolitracetreatment').") AND (t.fk_cropplan = ".((int) $object->id)." OR g.rowid IS NOT NULL)";
		$resql = $db->query($sql);
		if ($resql) {
			$obj = $db->fetch_object($resql);
			$nbtreatments = ($obj ? (int) $obj->nb : 0);
			$db->free($resql);
		}
		$head[$h][0] = dol_buildpath('/dolitrace/dolitracecropplan_treatments.php', 1).'?id='.$object->id;
		$head[$h][1] = $langs->trans('TreatmentRegisterTab').($nbtreatments > 0 ? '<span class="badge marginleftonlyshort">'.$nbtreatments.'</span>' : '');
		$head[$h][2] = 'treatments';
		$h++;
	}

	// Tab: Harvest
    if (isModEnabled('dolitrace')) {
        $head[$h][0] = dol_buildpath('/dolitrace/dolitracecropplan_harvests.php', 1).'?id='.$object->id;
        $head[$h][1] = $langs->trans("Harvest").dolitraceCropplanTabCount($db, 'dolitrace_harvest', 'dolitraceharvest', (int) $object->id);
        $head[$h][2] = 'harvest';
        $h++;
    }

	// Tab: need of technical inputs of the plan
	if ($user->hasRight('dolitrace', 'dolitracecropplan', 'read')) {
		$head[$h][0] = dol_buildpath('/dolitrace/dolitracecropplan_needs.php', 1).'?id='.$object->id;
		$head[$h][1] = $langs->trans('CropPlanNeeds').dolitraceCropplanTabCount($db, 'dolitrace_cropplan_need', 'dolitracecropplan', (int) $object->id);
		$head[$h][2] = 'needs';
		$h++;
	}

	// Tab: costs of the plan, budget and actual costs
	if ($user->hasRight('dolitrace', 'dolitracecropplan', 'read')) {
		$head[$h][0] = dol_buildpath('/dolitrace/dolitracecropplan_costs.php', 1).'?id='.$object->id;
		$head[$h][1] = $langs->trans('CropPlanCosts');
		$head[$h][2] = 'costs';
		$h++;
	}

	// Tab: history of the crop plan (operations, treatments, harvests and lots), the base of the traceability
	$head[$h][0] = dol_buildpath('/dolitrace/dolitracecropplan_history.php', 1).'?id='.$object->id;
	$head[$h][1] = $langs->trans('CropPlanHistory');
	$head[$h][2] = 'history';
	$h++;

	if ($showtabofpagecontact) {
		$head[$h][0] = dolBuildUrl(dol_buildpath("/dolitrace/dolitracecropplan_contact.php", 1), ['id' => $object->id]);
		$head[$h][1] = $langs->trans("Contacts");
		$head[$h][2] = 'contact';
		$h++;
	}

	if ($showtabofpagenote) {
		if (isset($object->fields['note_public']) || isset($object->fields['note_private'])) {
			$nbNote = 0;
			if (!empty($object->note_private)) {
				$nbNote++;
			}
			if (!empty($object->note_public)) {
				$nbNote++;
			}
			$head[$h][0] = dolBuildUrl(dol_buildpath('/dolitrace/dolitracecropplan_note.php', 1), ['id' => $object->id]);
			$head[$h][1] = $langs->trans('Notes');
			if ($nbNote > 0) {
				$head[$h][1] .= (!getDolGlobalInt('MAIN_OPTIMIZEFORTEXTBROWSER') ? '<span class="badge marginleftonlyshort">'.$nbNote.'</span>' : '');
			}
			$head[$h][2] = 'note';
			$h++;
		}
	}

	if ($showtabofpagedocument) {
		require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
		require_once DOL_DOCUMENT_ROOT.'/core/class/link.class.php';
		$upload_dir = $conf->dolitrace->dir_output."/dolitracecropplan/".dol_sanitizeFileName($object->ref);
		$nbFiles = count(dol_dir_list($upload_dir, 'files', 0, '', '(\.meta|_preview.*\.png)$'));
		$nbLinks = Link::count($db, $object->element, $object->id);
		$head[$h][0] = dolBuildUrl(dol_buildpath("/dolitrace/dolitracecropplan_document.php", 1), ['id' => $object->id]);
		$head[$h][1] = $langs->trans('Documents');
		if (($nbFiles + $nbLinks) > 0) {
			$head[$h][1] .= '<span class="badge marginleftonlyshort">'.($nbFiles + $nbLinks).'</span>';
		}
		$head[$h][2] = 'document';
		$h++;
	}

	if ($showtabofpageagenda) {
		$head[$h][0] = dolBuildUrl(dol_buildpath("/dolitrace/dolitracecropplan_agenda.php", 1), ['id' => $object->id]);
		$head[$h][1] = $langs->trans("Events");
		$head[$h][2] = 'agenda';
		$h++;
	}

	// Show more tabs from modules
	// Entries must be declared in modules descriptor with line
	//$this->tabs = array(
	//	'entity:+tabname:Title:@dolitrace:/dolitrace/mypage.php?id=__ID__'
	//); // to add new tab
	//$this->tabs = array(
	//	'entity:-tabname:Title:@dolitrace:/dolitrace/mypage.php?id=__ID__'
	//); // to remove a tab
	complete_head_from_modules($conf, $langs, $object, $head, $h, 'dolitracecropplan@dolitrace');

	complete_head_from_modules($conf, $langs, $object, $head, $h, 'dolitracecropplan@dolitrace', 'remove');

	return $head;
}

/**
 * "+" next to the crop of a production plan (the list of the crops is not a linked field of Dolibarr): creates the
 * crop in doliFarm and comes back to the form with the new crop (dolifarm/js/dolifarm_newlink.js keeps the form)
 *
 * @param	string	$action		'create' or 'edit'
 * @param	int		$id			Id of the plan being edited
 * @return	string				JavaScript, '' without the right to create the crops
 */
function dolitraceCropNewLink($action, $id)
{
	global $user, $langs;

	if (!isModEnabled('dolifarm') || !$user->hasRight('dolifarm', 'dolifarmcrops', 'write')) {
		return '';
	}
	$back = $_SERVER['PHP_SELF'].'?action='.($action == 'edit' ? 'edit&id='.((int) $id) : 'create').'&fk_crop=--IDFORBACKTOPAGE--';
	$url = dol_buildpath('/dolifarm/dolifarmcrops_card.php', 1).'?action=create&backtopage='.urlencode($back);
	$link = '<a class="butActionNew" title="'.dol_escape_htmltag($langs->trans('New')).'" href="'.dol_escape_htmltag($url).'"><span class="fa fa-plus-circle valignmiddle"></span></a>';
	return '<script>jQuery(function() { var s = jQuery("#fk_crop"); if (s.length && !s.closest("td").find("a.butActionNew").length) { s.closest("td").append('.json_encode(' '.$link).'); } });</script>'."
";
}

/**
 * Badge with the number of records of a production plan, for its tabs
 *
 * @param	DoliDB	$db			Database handler
 * @param	string	$table		Table of the records, without prefix, with the column fk_cropplan
 * @param	string	$element	Element of the records, for getEntity()
 * @param	int		$id			Production plan
 * @return	string				HTML, '' when there is no record
 */
function dolitraceCropplanTabCount($db, $table, $element, $id)
{
	$nb = 0;
	$resql = $db->query("SELECT COUNT(rowid) as nb FROM ".$db->prefix().$db->sanitize($table)." WHERE fk_cropplan = ".((int) $id)." AND entity IN (".getEntity($element).")");
	if ($resql) {
		$obj = $db->fetch_object($resql);
		$nb = ($obj ? (int) $obj->nb : 0);
		$db->free($resql);
	}
	return ($nb > 0 ? '<span class="badge marginleftonlyshort">'.$nb.'</span>' : '');
}

/**
 * Harvests of a production plan against the estimate: total of the harvests not canceled, in the unit of the estimate
 *
 * @param	DoliDB	$db			Database handler
 * @param	int		$planid		Production plan
 * @param	int		$excludeid	Harvest left out (0 for none)
 * @param	float	$extraqty	Quantity added to the total (a harvest being saved)
 * @param	string	$extraunit	Unit of $extraqty
 * @return	array{total:float,unit:string,estimate:float,pct:float|null,over:bool,threshold:int,unconverted:int}|null	Null when the plan has no estimate
 */
function dolitraceCropplanHarvestProgress($db, $planid, $excludeid = 0, $extraqty = 0.0, $extraunit = '')
{
	dol_include_once('/dolitrace/lib/dolitrace_units.lib.php');

	$resql = $db->query("SELECT estimated_yield, yield_unit FROM ".$db->prefix()."dolitrace_cropplan WHERE rowid = ".((int) $planid));
	$plan = ($resql ? $db->fetch_object($resql) : null);
	if (!$plan || !((float) $plan->estimated_yield > 0)) {
		return null;
	}
	$unit = ((string) $plan->yield_unit !== '' ? (string) $plan->yield_unit : 'q');
	$total = 0.0;
	$unconverted = 0;
	$rows = array();
	$sql = "SELECT qty_harvested, qty_unit FROM ".$db->prefix()."dolitrace_harvest WHERE fk_cropplan = ".((int) $planid)." AND (status IS NULL OR status <> 9)";
	if ($excludeid > 0) {
		$sql .= " AND rowid <> ".((int) $excludeid);
	}
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$rows[] = array((float) $obj->qty_harvested, (string) $obj->qty_unit);
	}
	if ((float) $extraqty > 0) {
		$rows[] = array((float) $extraqty, (string) $extraunit);
	}
	foreach ($rows as $row) {
		if (!($row[0] > 0)) {
			continue;
		}
		$qty = dolitraceUnitConvert($db, $row[0], ($row[1] !== '' ? $row[1] : $unit), $unit);
		if ($qty === null) {
			$unconverted++;
		} else {
			$total += $qty;
		}
	}
	$threshold = getDolGlobalInt('DOLITRACE_HARVEST_OVER_ESTIMATE_PCT', 20);
	$estimate = (float) $plan->estimated_yield;
	return array(
		'total' => $total, 'unit' => $unit, 'estimate' => $estimate, 'pct' => ($total > 0 ? $total * 100 / $estimate : null),
		'over' => ($total > $estimate * (1 + $threshold / 100)), 'threshold' => $threshold, 'unconverted' => $unconverted,
	);
}
