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
 * Sections of the form of the operation, in order (audit 02, CAMPO-02): what and where, when and who, details of the
 * type, then the observed weather and the area and costs, which can be closed
 *
 * @return	array<string,array{label:string,fields:string[],collapsible:bool}>
 */
function dolitraceOperationFormSections()
{
	return array(
		'what' => array('label' => 'OperationStepWhat', 'collapsible' => false, 'fields' => array('fk_cropplan', 'fk_operation_type', 'label')),
		'when' => array('label' => 'OperationStepWhen', 'collapsible' => false, 'fields' => array('date_op', 'date_op_end', 'duration_min', 'fk_user_operator', 'fk_machine')),
		'details' => array('label' => 'OperationStepDetails', 'collapsible' => false, 'fields' => array('fk_pheno_stage', 'fk_adversity', 'depth_cm', 'fk_product', 'batch_input', 'seed_status', 'bdsb_ref', 'bdsb_date', 'qty_used', 'water_vol_ha', 'irrigation_method', 'water_volume', 'irrigated_area', 'fertigation', 'fk_treatment')),
		'weather' => array('label' => 'OperationStepWeather', 'collapsible' => true, 'fields' => array('weather_cond', 'weather_obs_date', 'weather_obs_temp', 'weather_obs_wind', 'weather_obs_rh')),
		'costs' => array('label' => 'OperationStepCosts', 'collapsible' => true, 'fields' => array('area_ha', 'cost_material', 'cost_manpower', 'cost_energy', 'cost_service')),
	);
}

/**
 * Fields of the form of each section: the fields shown in the form that are not in a section go into the details
 *
 * @param	DoliTraceOperation	$object	Operation
 * @return	array<string,string[]>	Section => fields
 */
function dolitraceOperationSectionFields($object)
{
	$res = array();
	$placed = array();
	foreach (dolitraceOperationFormSections() as $code => $section) {
		$res[$code] = $section['fields'];
		$placed = array_merge($placed, $section['fields']);
	}
	foreach ($object->fields as $key => $val) {
		$visible = abs((int) $val['visible']);
		if (!in_array($key, $placed, true) && in_array($visible, array(1, 3, 6), true)) {
			$res['details'][] = $key;
		}
	}
	return $res;
}

/**
 * Header of a section of the form, in a tbody of its own: the rows of the section are in the next tbody
 * (dolitraceOperationSectionBody()), so that a section can be hidden or closed as a whole
 *
 * @param	string	$code	Section
 * @param	bool	$open	Collapsible section shown open
 * @return	string	HTML
 */
function dolitraceOperationSectionHead($code, $open = true)
{
	global $langs;

	$sections = dolitraceOperationFormSections();
	$section = $sections[$code];
	$out = '<tbody class="dolitrace-step-head" data-section="'.$code.'"><tr class="liste_titre'.($section['collapsible'] ? ' cursorpointer dolitrace-step-toggle' : '').'">';
	$out .= '<td colspan="2">';
	if ($section['collapsible']) {
		$out .= '<span class="fas fa-chevron-'.($open ? 'down' : 'right').' pictofixedwidth dolitrace-step-arrow"></span>';
	}
	$out .= $langs->trans($section['label']).'</td></tr></tbody>';
	return $out;
}

/**
 * Opening of the tbody of the rows of a section
 *
 * @param	string	$code	Section
 * @param	bool	$open	Shown (a collapsible section closed: hidden)
 * @return	string	HTML
 */
function dolitraceOperationSectionBody($code, $open = true)
{
	return '<tbody class="dolitrace-step-body" data-section="'.$code.'"'.($open ? '' : ' style="display: none"').'>';
}

/**
 * Whether one of the fields of a section has a value (request or object): a collapsible section is then shown open
 *
 * @param	DoliTraceOperation	$object	Operation
 * @param	string[]			$fields	Fields
 * @return	bool
 */
function dolitraceOperationSectionFilled($object, array $fields)
{
	foreach ($fields as $field) {
		$value = (GETPOSTISSET($field) ? GETPOST($field, 'alphanohtml') : ($object->$field ?? null));
		if ($value !== null && $value !== '' && (string) $value !== '0' && (string) $value !== '-1') {
			return true;
		}
	}
	return false;
}

/**
 * Values proposed in a new operation (audit 02, CAMPO-03): area and farm of each plan, last operator of each plan,
 * last machine of each farm for each type
 *
 * @param	DoliDB	$db		Database handler
 * @param	User	$user	User
 * @return	array{area:array<int,float>,operator:array<int,int>,machine:array<string,int>,farm:array<int,int>}
 */
function dolitraceOperationPrefillData($db, $user)
{
	dol_include_once('/dolifarm/lib/dolifarm_access.lib.php');
	$p = $db->prefix();
	$res = array('area' => array(), 'operator' => array(), 'machine' => array(), 'farm' => array());
	$socfilter = dolifarmSqlSocFilter($user, 'cp.fk_soc');
	$rows = function ($sql) use ($db) {
		$out = array();
		$resql = $db->query($sql);
		if ($resql) {
			while ($obj = $db->fetch_object($resql)) {
				$out[] = $obj;
			}
			$db->free($resql);
		} else {
			dol_syslog('dolitraceOperationPrefillData '.$db->lasterror(), LOG_ERR);
		}
		return $out;
	};
	// Area of the plot of the plan, as fillCosts() uses it when the area of the operation is empty
	$sql = "SELECT cp.rowid, cp.fk_soc, pl.size_conducted, pl.size_total FROM ".$p."dolitrace_cropplan as cp LEFT JOIN ".$p."dolifarm_plot as pl ON pl.rowid = cp.fk_plot";
	$sql .= " WHERE cp.entity IN (".getEntity('dolitracecropplan').") AND cp.status <> 9".$socfilter;
	foreach ($rows($sql) as $obj) {
		$area = ((float) $obj->size_conducted > 0 ? (float) $obj->size_conducted : (float) $obj->size_total);
		if ($area > 0) {
			$res['area'][(int) $obj->rowid] = $area;
		}
		$res['farm'][(int) $obj->rowid] = (int) $obj->fk_soc;
	}
	// Last operation with an operator in each plan
	$sql = "SELECT o.fk_cropplan, o.fk_user_operator FROM ".$p."dolitrace_operation as o INNER JOIN (SELECT o2.fk_cropplan, MAX(o2.rowid) as lastid FROM ".$p."dolitrace_operation as o2";
	$sql .= " WHERE o2.entity IN (".getEntity('dolitraceoperation').") AND o2.fk_user_operator > 0 AND o2.status <> 9 GROUP BY o2.fk_cropplan) as x ON x.lastid = o.rowid";
	foreach ($rows($sql) as $obj) {
		if (isset($res['farm'][(int) $obj->fk_cropplan])) {
			$res['operator'][(int) $obj->fk_cropplan] = (int) $obj->fk_user_operator;
		}
	}
	// Last operation with a machine of each farm for each type
	$sql = "SELECT cp.fk_soc, o.fk_operation_type, o.fk_machine FROM ".$p."dolitrace_operation as o INNER JOIN ".$p."dolitrace_cropplan as cp ON cp.rowid = o.fk_cropplan";
	$sql .= " INNER JOIN (SELECT cp2.fk_soc, o2.fk_operation_type, MAX(o2.rowid) as lastid FROM ".$p."dolitrace_operation as o2 INNER JOIN ".$p."dolitrace_cropplan as cp2 ON cp2.rowid = o2.fk_cropplan";
	$sql .= " WHERE o2.entity IN (".getEntity('dolitraceoperation').") AND o2.fk_machine > 0 AND o2.status <> 9 GROUP BY cp2.fk_soc, o2.fk_operation_type) as x ON x.lastid = o.rowid";
	$sql .= " WHERE 1 = 1".$socfilter;
	foreach ($rows($sql) as $obj) {
		$res['machine'][((int) $obj->fk_soc).'|'.$obj->fk_operation_type] = (int) $obj->fk_machine;
	}
	return $res;
}

/**
 * Script of the sections of the form: collapsible sections; for a new operation the sections after the first one are
 * shown when the type is chosen, and the operator, the machine and the area of the plan are proposed
 *
 * @param	DoliDB	$db		Database handler
 * @param	User	$user	User
 * @param	bool	$create		New operation
 * @param	bool	$prefill	The operator was set by the page (not chosen by the user): it can be replaced
 * @return	string	HTML
 */
function dolitraceOperationSectionScript($db, $user, $create, $prefill = false)
{
	global $langs;

	$data = ($create ? dolitraceOperationPrefillData($db, $user) : array('area' => array(), 'operator' => array(), 'machine' => array(), 'farm' => array()));
	return '<script>
jQuery(function($) {
	// Collapsible sections
	$(".dolitrace-step-toggle").on("click", function() {
		var code = $(this).closest("tbody").data("section");
		var $body = $("tbody.dolitrace-step-body[data-section=" + code + "]");
		$body.toggle();
		$(this).find(".dolitrace-step-arrow").toggleClass("fa-chevron-down", $body.is(":visible")).toggleClass("fa-chevron-right", !$body.is(":visible"));
	});
	var create = '.($create ? 'true' : 'false').';
	var planArea = '.json_encode((object) array_map(static function ($ha) use ($langs) {
		return price($ha, 0, $langs, 0, -1, -1);
	}, $data['area'])).';
	var planOperator = '.json_encode((object) $data['operator']).';
	var planFarm = '.json_encode((object) $data['farm']).';
	var lastMachine = '.json_encode((object) $data['machine']).';
	var areaText = '.json_encode($langs->transnoentities('OperationPlanArea', '%s')).';
	var areaHint = '.json_encode($langs->transnoentities('OperationAreaFromPlan', '%s')).';
	var $plan = $("select[name=fk_cropplan], input[name=fk_cropplan]").first();
	var $type = $("[name=fk_operation_type]");
	function planId() {
		return parseInt($plan.val(), 10) || 0;
	}
	// Area of the plan under the plan and as hint of the area (empty: the area of the plan is used)
	function showArea() {
		if (!create) {
			return;
		}
		var area = planArea[planId()];
		var $info = $("#dolitrace_plan_area");
		if (!$info.length) {
			$info = $("<div id=\"dolitrace_plan_area\" class=\"opacitymedium small\"></div>");
			$plan.closest("td").append($info);
		}
		$info.text(area ? areaText.replace("%s", area) : "");
		$("[name=area_ha]").attr("placeholder", area ? areaHint.replace("%s", area) : "").css("min-width", area ? "11em" : "");
	}
	// A value proposed is replaced when the plan or the type changes; a value chosen by the user is kept
	function propose($field, value) {
		if (!$field.length) {
			return;
		}
		var current = String(parseInt($field.val(), 10) || 0);
		if (current !== "0" && current !== $field.data("proposed")) {
			return;
		}
		if (value && $field.find("option[value=" + parseInt(value, 10) + "]").length) {
			$field.val(String(value)).trigger("change");
			$field.data("proposed", String(value));
		}
	}
	function proposeValues() {
		if (!create) {
			return;
		}
		propose($("select[name=fk_user_operator]"), planOperator[planId()]);
		var farm = planFarm[planId()] || 0;
		propose($("select[name=fk_machine]"), lastMachine[farm + "|" + ($type.val() || "")]);
	}
	// New operation: the sections after the first one when the type is chosen
	function showSteps() {
		if (!create) {
			return;
		}
		var type = $type.val() || "";
		var ready = (type !== "" && type !== "-1" && type !== "0");
		$("tbody.dolitrace-step-head, tbody.dolitrace-step-body").each(function() {
			var code = $(this).data("section");
			if (code === "what") {
				return;
			}
			var $arrow = $("tbody.dolitrace-step-head[data-section=" + code + "] .dolitrace-step-arrow");
			if ($(this).hasClass("dolitrace-step-body") && $arrow.length) {
				$(this).toggle(ready && $arrow.hasClass("fa-chevron-down"));
				return;
			}
			$(this).toggle(ready);
		});
		$("#dolitrace_step_hint").toggle(!ready);
	}
	if (create && '.($prefill ? 'true' : 'false').') {
		$("select[name=fk_user_operator]").data("proposed", String(parseInt($("select[name=fk_user_operator]").val(), 10) || 0));
	}
	$plan.on("change", function() { showArea(); proposeValues(); });
	$type.on("change", function() { showSteps(); proposeValues(); });
	showArea();
	showSteps();
	proposeValues();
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
	$types = DoliTraceOperation::typeLabels($db);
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
