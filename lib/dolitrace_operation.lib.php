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
 * \file    lib/dolitrace_dolitraceoperation.lib.php
 * \ingroup dolitrace
 * \brief   Library files with common functions for DoliTraceOperation
 */

/**
 * Prepare array of tabs for DoliTraceOperation
 *
 * @param	DoliTraceOperation	$object					DoliTraceOperation
 * @return 	array<array{string,string,string}>	Array of tabs
 */
function dolitraceoperationPrepareHead($object)
{
	global $db, $langs, $conf;

	$langs->load("dolitrace@dolitrace");

	$showtabofpagecontact = getDolGlobalInt('MAIN_DOLITRACE_SHOW_PAGE_OF_CONTACT');
	$showtabofpagenote = getDolGlobalInt('MAIN_DOLITRACE_SHOW_PAGE_OF_NOTE');
	$showtabofpagedocument = getDolGlobalInt('MAIN_DOLITRACE_SHOW_PAGE_OF_DOCUMENT');
	$showtabofpageagenda = getDolGlobalInt('MAIN_DOLITRACE_SHOW_PAGE_OF_AGENDA');

	$h = 0;
	$head = array();

	$head[$h][0] = dolBuildUrl(dol_buildpath("/dolitrace/dolitraceoperation_card.php", 1), ['id' => $object->id]);
	$head[$h][1] = $langs->trans("DoliTraceOperation");
	$head[$h][2] = 'card';
	$h++;

	if ($showtabofpagecontact) {
		$head[$h][0] = dolBuildUrl(dol_buildpath("/dolitrace/dolitraceoperation_contact.php", 1), ['id' => $object->id]);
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
			$head[$h][0] = dolBuildUrl(dol_buildpath('/dolitrace/dolitraceoperation_note.php', 1), ['id' => $object->id]);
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
		$upload_dir = $conf->dolitrace->dir_output."/dolitraceoperation/".dol_sanitizeFileName($object->ref);
		$nbFiles = count(dol_dir_list($upload_dir, 'files', 0, '', '(\.meta|_preview.*\.png)$'));
		$nbLinks = Link::count($db, $object->element, $object->id);
		$head[$h][0] = dolBuildUrl(dol_buildpath("/dolitrace/dolitraceoperation_document.php", 1), ['id' => $object->id]);
		$head[$h][1] = $langs->trans('Documents');
		if (($nbFiles + $nbLinks) > 0) {
			$head[$h][1] .= '<span class="badge marginleftonlyshort">'.($nbFiles + $nbLinks).'</span>';
		}
		$head[$h][2] = 'document';
		$h++;
	}

	if ($showtabofpageagenda) {
		$head[$h][0] = dolBuildUrl(dol_buildpath("/dolitrace/dolitraceoperation_agenda.php", 1), ['id' => $object->id]);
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
	complete_head_from_modules($conf, $langs, $object, $head, $h, 'dolitraceoperation@dolitrace');

	complete_head_from_modules($conf, $langs, $object, $head, $h, 'dolitraceoperation@dolitrace', 'remove');

	return $head;
}

/**
 * Print the script that keeps in the select of the machine only the machines of the farm of the chosen production plan
 * (the plan can be a select or a hidden field). The class checks it again on save.
 *
 * @param	DoliDB	$db		Database
 * @return	void
 */
function dolitraceOperationMachineFilter($db)
{
	$prefix = $db->prefix();
	$planfarm = array();
	$resql = $db->query("SELECT rowid, fk_soc FROM ".$prefix."dolitrace_cropplan WHERE entity IN (".getEntity('dolitracecropplan').")");
	if ($resql) {
		while ($obj = $db->fetch_object($resql)) {
			$planfarm[(int) $obj->rowid] = (int) $obj->fk_soc;
		}
		$db->free($resql);
	}
	$machinefarm = array();
	$resql = $db->query("SELECT rowid, fk_soc FROM ".$prefix."dolifarm_machine WHERE entity IN (".getEntity('dolifarmmachine').")");
	if ($resql) {
		while ($obj = $db->fetch_object($resql)) {
			$machinefarm[(int) $obj->rowid] = (int) $obj->fk_soc;
		}
		$db->free($resql);
	}
	print '<script>
	$(document).ready(function() {
		var planFarm = '.json_encode((object) $planfarm).';
		var machineFarm = '.json_encode((object) $machinefarm).';
		var $machine = $("#fk_machine");
		var $plan = $("select[name=fk_cropplan], input[name=fk_cropplan]").first();
		if (!$machine.length || !$plan.length) {
			return;
		}
		var allOptions = $machine.find("option").clone();
		function filterMachines() {
			var farm = planFarm[parseInt($plan.val(), 10) || 0] || 0;
			var current = $machine.val();
			$machine.empty();
			allOptions.each(function() {
				var id = parseInt(this.value, 10) || 0;
				if (id <= 0 || (farm > 0 && machineFarm[id] === farm)) {
					$machine.append($(this).clone());
				}
			});
			$machine.val(parseInt(current, 10) > 0 && $machine.find("option[value=\'" + current + "\']").length ? current : "-1");
			$machine.trigger("change");
		}
		$plan.on("change", filterMachines);
		filterMachines();
	});
	</script>'."\n";
}

/**
 * Groups of fields of the operation that depend on the type: irrigation, seed (sowing, planting), soil work, product
 *
 * @param	DoliDB	$db		Database handler
 * @return	array{groups:array<string,string[]>,types:array<string,string[]>}	Fields of each group, groups of each type
 */
function dolitraceOperationTypeGroups($db)
{
	$groups = array(
		'water' => array('irrigation_method', 'water_volume', 'irrigated_area', 'fertigation', 'fk_treatment'),
		'seed' => array('seed_status', 'bdsb_ref', 'bdsb_date'),
		'soil' => array('depth_cm'),
		'product' => array('fk_product', 'batch_input', 'qty_used', 'water_vol_ha'),
	);
	$types = array();
	$resql = $db->query("SELECT code, category FROM ".$db->prefix()."dolifarm_c_operation_type WHERE active = 1");
	if ($resql) {
		while ($obj = $db->fetch_object($resql)) {
			$code = (string) $obj->code;
			$category = (string) $obj->category;
			$list = array();
			if ($category == 'WATER') {
				$list[] = 'water';
			}
			if (in_array($code, DoliTraceOperation::$seedingTypes)) {
				$list[] = 'seed';
			}
			if ($category == 'SOIL') {
				$list[] = 'soil';
			}
			// Product (seed, fertilizer, plant protection, water with fertigation, feed): not for soil work, pruning,
			// harvest, phenological stages and scouting
			if (in_array($category, array('CROP', 'NUTRI', 'PROTECTION', 'WATER', 'ANIMAL'))) {
				$list[] = 'product';
			}
			$types[$code] = $list;
		}
		$db->free($resql);
	}
	return array('groups' => $groups, 'types' => $types);
}

/**
 * Fields of the view that do not belong to the type of the operation and are empty: hidden
 *
 * @param	DoliDB				$db		Database handler
 * @param	DoliTraceOperation	$object	Operation
 * @return	void
 */
function dolitraceOperationHideViewFields($db, $object)
{
	$info = dolitraceOperationTypeGroups($db);
	$type = (string) $object->fk_operation_type;
	if (!isset($info['types'][$type])) {
		return;
	}
	foreach ($info['groups'] as $group => $fields) {
		if (in_array($group, $info['types'][$type])) {
			continue;
		}
		foreach ($fields as $field) {
			if (isset($object->fields[$field]) && empty($object->$field)) {
				$object->fields[$field]['visible'] = 0;
			}
		}
	}
}

/**
 * Script of the forms of the operation: fields shown according to the type, time spent computed from the start and
 * the end, lots of the product in the inputs warehouse of the farm
 *
 * @param	DoliDB	$db		Database handler
 * @return	string			HTML
 */
function dolitraceOperationFormScript($db, $create = false)
{
	global $langs;

	$info = dolitraceOperationTypeGroups($db);
	$lotsurl = dol_buildpath('/dolitrace/ajax/operation_lots.php', 1);
	// New operation of a type of the register: the record of the register is created instead, with the plan
	$register = '';
	if ($create) {
		$register = '
	var registerTypes = '.json_encode((object) DoliTraceOperation::$registerTypes).';
	$("[name=fk_operation_type]").on("change", function() {
		var kind = registerTypes[$(this).val()];
		if (!kind) {
			return;
		}
		var plan = parseInt($("[name=fk_cropplan]").val(), 10) || 0;
		var url = '.json_encode(dol_buildpath('/dolitrace/dolitracetreatment_card.php', 1)).' + "?action=create&kind=" + kind;
		if (plan > 0) {
			url += "&fk_cropplan=" + plan + "&backtopage=" + encodeURIComponent('.json_encode(dol_buildpath('/dolitrace/dolitracecropplan_operations.php', 1)).' + "?id=" + plan);
		}
		var machine = parseInt($("[name=fk_machine]").val(), 10) || 0;
		if (machine > 0) {
			url += "&fk_machine=" + machine;
		}
		$(this).closest("td").append($("<div class=\"opacitymedium\">").text('.json_encode($langs->transnoentities('OperationGoesToRegister')).'));
		window.location.href = url;
	});';
	}
	return '<datalist id="dolitrace_batch_list"></datalist>
<script>
jQuery(function($) {'.$register.'
	var groups = '.json_encode($info['groups']).';
	var types = '.json_encode((object) $info['types']).';
	// Fields according to the type of operation (a field with a value stays visible)
	function showByType() {
		var type = $("[name=fk_operation_type]").val() || "";
		var known = Object.prototype.hasOwnProperty.call(types, type);
		$.each(groups, function(group, fields) {
			var on = !known || types[type].indexOf(group) >= 0;
			$.each(fields, function(i, field) {
				var $row = $("tr.field_" + field);
				var $in = $row.find("[name=" + field + "]");
				var filled = $in.length && $in.is(":checkbox") ? $in.is(":checked") : ($in.val() && $in.val() !== "0" && $in.val() !== "-1");
				$row.toggle(on || !!filled);
			});
		});
	}
	$("[name=fk_operation_type]").on("change", showByType);
	showByType();

	// Time spent: minutes between the start and the end, when empty or computed before
	var lastDuration = null;
	function dateOf(name) {
		var y = parseInt($("[name=" + name + "year]").val(), 10), m = parseInt($("[name=" + name + "month]").val(), 10), d = parseInt($("[name=" + name + "day]").val(), 10);
		if (!y || !m || !d) {
			return null;
		}
		return new Date(y, m - 1, d, parseInt($("[name=" + name + "hour]").val(), 10) || 0, parseInt($("[name=" + name + "min]").val(), 10) || 0).getTime();
	}
	function computeDuration() {
		var $d = $("[name=duration_min]");
		var start = dateOf("date_op"), end = dateOf("date_op_end");
		if (!$d.length || start === null || end === null || end <= start) {
			return;
		}
		if ($d.val() === "" || $d.val() === "0" || $d.val() === lastDuration) {
			lastDuration = String(Math.round((end - start) / 60000));
			$d.val(lastDuration);
		}
	}
	$(document).on("change blur", "[name^=date_op]", function() { setTimeout(computeDuration, 50); });

	// Lots of the product with stock in the inputs warehouse of the farm of the plan (the lot stays free text)
	var $batch = $("[name=batch_input]");
	$batch.attr("list", "dolitrace_batch_list").attr("autocomplete", "off");
	function loadLots() {
		var product = parseInt($("[name=fk_product]").val(), 10) || 0;
		var $list = $("#dolitrace_batch_list").empty();
		if (product <= 0) {
			return;
		}
		$.getJSON('.json_encode($lotsurl).', {fk_product: product, fk_cropplan: $("[name=fk_cropplan]").val() || 0}, function(data) {
			$.each(data.lots || [], function(i, lot) {
				$list.append($("<option>").attr("value", lot.batch).text(lot.text));
			});
			if ((data.lots || []).length == 1 && $batch.val() === "") {
				$batch.val(data.lots[0].batch);
			}
		});
	}
	$("[name=fk_product]").on("change", loadLots);
	loadLots();
});
</script>';
}

/**
 * Production plan and plot of an operation, for the reference block of the card
 *
 * @param	DoliDB	$db		Database handler
 * @param	int		$planid	Production plan
 * @return	string			HTML ('' without plan)
 */
function dolitraceOperationPlanInfo($db, $planid)
{
	global $langs;

	if ($planid <= 0) {
		return '';
	}
	dol_include_once('/dolitrace/class/dolitracecropplan.class.php');
	$plan = new DoliTraceCropplan($db);
	if ($plan->fetch($planid) <= 0) {
		return '';
	}
	$out = $langs->trans('CropPlan').': '.$plan->getNomUrl(3);
	$out .= ' <a class="marginleftonly" href="'.dol_buildpath('/dolitrace/dolitracecropplan_operations.php', 1).'?id='.((int) $plan->id).'">'.img_picto('', 'fa-arrow-left', 'class="pictofixedwidth"').$langs->trans('OperationBackToPlan').'</a>';
	if ((int) $plan->fk_plot > 0 && dol_include_once('/dolifarm/class/dolifarmplot.class.php')) {
		$plot = new DoliFarmPlot($db);
		if ($plot->fetch((int) $plan->fk_plot) > 0) {
			$out .= '<br>'.$langs->trans('Fkplot').': '.$plot->getNomUrl(3);
		}
	}
	return $out;
}

/**
 * Origin of the costs of an operation, for the message of "Recompute costs"
 *
 * @param	DoliDB				$db		Database handler
 * @param	DoliTraceOperation	$object	Operation (costs already computed)
 * @return	array{0:string,1:string}	Text and level of the message ('mesgs' or 'warnings')
 */
function dolitraceOperationCostSource($db, $object)
{
	global $langs;

	$langs->load('dolitrace@dolitrace');
	if (!((float) $object->area_ha > 0)) {
		return array($langs->trans('OperationCostsNoArea'), 'warnings');
	}
	$types = $object->fields['fk_operation_type']['arrayofkeyval'] ?? array();
	$typelabel = $types[(string) $object->fk_operation_type] ?? (string) $object->fk_operation_type;
	dol_include_once('/dolitrace/lib/dolitrace_treatment.lib.php');
	$plan = dolitraceTreatmentCropPlan($db, (int) $object->fk_cropplan);
	$date = (is_numeric($object->date_op) ? (int) $object->date_op : (int) dol_stringtotime((string) $object->date_op));
	$rate = (dol_include_once('/dolifarm/lib/dolifarm_costs.lib.php') && function_exists('dolifarmStandardCost') ? dolifarmStandardCost($db, (string) $object->fk_operation_type, ($plan ? (int) $plan->fk_soc : 0), ($date > 0 ? $date : null)) : null);
	if (!$rate) {
		return array($langs->trans('OperationCostsNoEstimate', $typelabel), 'warnings');
	}
	$text = $langs->trans('OperationCostsFrom', $rate['label'], price($rate['manpower'], 0, $langs, 1, -1, -1, 'auto'), price($rate['machine'], 0, $langs, 1, -1, -1, 'auto'), price($rate['service'], 0, $langs, 1, -1, -1, 'auto'), price((float) $object->area_ha, 0, $langs, 0, 0, 4));
	if (!((float) $rate['total'] > 0)) {
		return array($text.' '.$langs->trans('OperationCostsEstimateZero'), 'warnings');
	}
	return array($text, 'mesgs');
}
