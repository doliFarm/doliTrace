<?php
/* Copyright (C) 2026      Luigi Grillo - doliFarm.com	<info@dolifarm.com>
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
 * \file    htdocs/dolitrace/lib/dolitrace_treatment.lib.php
 * \ingroup dolitrace
 * \brief   Library files with common functions for DoliTraceTreatment
 */

/**
 * Prepare array of tabs for DoliTraceTreatment
 *
 * @param	DoliTraceTreatment	$object					DoliTraceTreatment
 * @return 	array<array{string,string,string}>	Array of tabs
 */
function dolitracetreatmentPrepareHead($object)
{
	global $db, $langs, $conf;

	$langs->load("dolitrace@dolitrace");

	$showtabofpagenote = 1;
	$showtabofpagedocument = 1;
	$showtabofpageagenda = 1;

	$h = 0;
	$head = array();

	$head[$h][0] = dolBuildUrl(dol_buildpath("/dolitrace/dolitracetreatment_card.php", 1), ['id' => $object->id]);
	$head[$h][1] = $langs->trans("TreatmentRecord");
	$head[$h][2] = 'card';
	$h++;


	// BEGIN MODULEBUILDER TAB NOTE
	if ($showtabofpagenote) {
		if (isset($object->fields['note_public']) || isset($object->fields['note_private'])) {
			$nbNote = 0;
			if (!empty($object->note_private)) {
				$nbNote++;
			}
			if (!empty($object->note_public)) {
				$nbNote++;
			}
			$head[$h][0] = dolBuildUrl(dol_buildpath('/dolitrace/dolitracetreatment_note.php', 1), ['id' => $object->id]);
			$head[$h][1] = $langs->trans('Notes');
			if ($nbNote > 0) {
				$head[$h][1] .= (!getDolGlobalInt('MAIN_OPTIMIZEFORTEXTBROWSER') ? '<span class="badge marginleftonlyshort">'.$nbNote.'</span>' : '');
			}
			$head[$h][2] = 'note';
			$h++;
		}
	}
	// END MODULEBUILDER TAB NOTE

	// BEGIN MODULEBUILDER TAB DOCUMENT
	if ($showtabofpagedocument) {
		require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
		require_once DOL_DOCUMENT_ROOT.'/core/class/link.class.php';
		$upload_dir = $conf->dolitrace->dir_output."/dolitracetreatment/".dol_sanitizeFileName($object->ref);
		$nbFiles = count(dol_dir_list($upload_dir, 'files', 0, '', '(\.meta|_preview.*\.png)$'));
		$nbLinks = Link::count($db, $object->element, $object->id);
		$head[$h][0] = dolBuildUrl(dol_buildpath("/dolitrace/dolitracetreatment_document.php", 1), ['id' => $object->id]);
		$head[$h][1] = $langs->trans('Documents');
		if (($nbFiles + $nbLinks) > 0) {
			$head[$h][1] .= '<span class="badge marginleftonlyshort">'.($nbFiles + $nbLinks).'</span>';
		}
		$head[$h][2] = 'document';
		$h++;
	}
	// END MODULEBUILDER TAB DOCUMENT

	// BEGIN MODULEBUILDER TAB AGENDA
	if ($showtabofpageagenda) {
		$head[$h][0] = dolBuildUrl(dol_buildpath("/dolitrace/dolitracetreatment_agenda.php", 1), ['id' => $object->id]);
		$head[$h][1] = $langs->trans("Events");
		$head[$h][2] = 'agenda';
		$h++;
	}
	// END MODULEBUILDER TAB AGENDA

	// Show more tabs from modules
	// Entries must be declared in modules descriptor with line
	//$this->tabs = array(
	//	'entity:+tabname:Title:@dolitrace:/dolitrace/mypage.php?id=__ID__'
	//); // to add new tab
	//$this->tabs = array(
	//	'entity:-tabname:Title:@dolitrace:/dolitrace/mypage.php?id=__ID__'
	//); // to remove a tab
	complete_head_from_modules($conf, $langs, $object, $head, $h, 'dolitracetreatment@dolitrace');

	complete_head_from_modules($conf, $langs, $object, $head, $h, 'dolitracetreatment@dolitrace', 'remove');

	return $head;
}

/**
 * Rows of a query, by rowid
 *
 * @param	DoliDB		$db		Database handler
 * @param	string		$sql	Query, with a column rowid
 * @return	array<int,stdClass>	Rows (empty on error)
 */
function dolitraceTreatmentFetchRows($db, $sql)
{
	$rows = array();
	$resql = $db->query($sql);
	if (!$resql) {
		dol_syslog(__FUNCTION__.' '.$db->lasterror(), LOG_ERR);
		return $rows;
	}
	while ($obj = $db->fetch_object($resql)) {
		$rows[(int) $obj->rowid] = $obj;
	}
	$db->free($resql);
	return $rows;
}

/**
 * Query of the crop plans with plot and crop, for the areas of the records
 *
 * @param	DoliDB		$db		Database handler
 * @return	string				SQL ending with the WHERE on the entity
 */
function dolitraceTreatmentCropPlanSql($db)
{
	$sql = "SELECT cp.rowid, cp.ref, cp.fk_soc, cp.fk_dossier, cp.status, cp.date_start, cp.date_end, cp.fk_plot, cp.fk_crop,";
	$sql .= " p.ref as plot_ref, p.label as plot_label, p.size_conducted, p.size_total,";
	$sql .= " p.iacs_parcel, p.cadastral_reference, p.zone_zvn, c.label as crop_label, c.eppo_code";
	$sql .= " FROM ".$db->prefix()."dolitrace_cropplan as cp";
	$sql .= " INNER JOIN ".$db->prefix()."dolifarm_plot as p ON p.rowid = cp.fk_plot";
	$sql .= " INNER JOIN ".$db->prefix()."dolifarm_crops as c ON c.rowid = cp.fk_crop";
	$sql .= " WHERE cp.entity IN (".getEntity('dolitracecropplan').")";
	return $sql;
}

/**
 * One crop plan with plot and crop, whatever its status and period
 *
 * @param	DoliDB		$db		Database handler
 * @param	int			$id		Id of the crop plan
 * @return	stdClass|null		Crop plan, null if not found
 */
function dolitraceTreatmentCropPlan($db, $id)
{
	if ((int) $id <= 0) {
		return null;
	}
	$rows = dolitraceTreatmentFetchRows($db, dolitraceTreatmentCropPlanSql($db)." AND cp.rowid = ".((int) $id));
	return isset($rows[(int) $id]) ? $rows[(int) $id] : null;
}

/**
 * Crop plans of the farm in progress at the date of the record: they give plot and crop of the areas
 *
 * @param	DoliDB				$db		Database handler
 * @param	DoliTraceTreatment	$object	Record of the register
 * @return	array<int,stdClass>			Crop plans with plot and crop
 */
function dolitraceTreatmentCropPlans($db, $object)
{
	if (empty($object->fk_soc) || empty($object->date_start)) {
		return array();
	}
	$day = dol_print_date($object->date_start, '%Y-%m-%d');
	$sql = dolitraceTreatmentCropPlanSql($db);
	$sql .= " AND cp.fk_soc = ".((int) $object->fk_soc);
	$sql .= " AND cp.status IN (1, 2)";
	$sql .= " AND (cp.date_start IS NULL OR cp.date_start <= '".$db->escape($day)."')";
	$sql .= " AND (cp.date_end IS NULL OR cp.date_end >= '".$db->escape($day)."')";
	$sql .= " ORDER BY p.ref, c.label";
	return dolitraceTreatmentFetchRows($db, $sql);
}

/**
 * Plant protection products in use
 *
 * @param	DoliDB		$db		Database handler
 * @return	array<int,stdClass>	Products
 */
function dolitraceTreatmentAgroDrugs($db)
{
	$sql = "SELECT t.rowid, t.ref, t.label, t.reg_number, t.fk_product, t.max_dose_ha";
	$sql .= " FROM ".$db->prefix()."dolifarm_agrodrug as t";
	$sql .= " WHERE t.entity IN (".getEntity('dolifarmagrodrug').") AND t.status = 1";
	$sql .= " ORDER BY t.label";
	return dolitraceTreatmentFetchRows($db, $sql);
}

/**
 * Fertilizers in use
 *
 * @param	DoliDB		$db		Database handler
 * @return	array<int,stdClass>	Fertilizers
 */
function dolitraceTreatmentFertilizers($db)
{
	$sql = "SELECT t.rowid, t.ref, t.label, t.registration_number, t.fk_product, t.n_content, t.p2o5_content, t.k2o_content";
	$sql .= " FROM ".$db->prefix()."dolifarm_fertilizer as t";
	$sql .= " WHERE t.entity IN (".getEntity('dolifarmfertilizer').") AND t.status = 1";
	$sql .= " ORDER BY t.label";
	return dolitraceTreatmentFetchRows($db, $sql);
}

/**
 * Selector of a fertiliser of the farm; for a use on an organic area the products are grouped by the result of the
 * check for organic production (allowed first, then to verify, then not allowed), all selectable
 *
 * @param	DoliDB	$db			Database handler
 * @param	string	$htmlname	Name of the field
 * @param	int		$value		Selected fertiliser
 * @param	bool	$organic	Use on an organic area
 * @param	string	$morecss	CSS
 * @return	string				HTML
 */
function dolitraceTreatmentFertilizerSelect($db, $htmlname, $value, $organic, $morecss = 'minwidth200 maxwidth300')
{
	global $langs;

	$groups = array();
	$fertilizers = dolitraceTreatmentFertilizers($db);
	if ($organic && dol_include_once('/dolifarm/lib/dolifarm_organic.lib.php') && function_exists('dolifarmOrganicFertilizerCheck')) {
		$titles = array('yes' => 'PppGroupOrganicYes', 'verify' => 'PppGroupOrganicVerify', 'no' => 'PppGroupOrganicNo');
		foreach ($titles as $result => $title) {
			$groups[$result] = array('label' => $langs->trans($title), 'options' => array());
		}
		foreach ($fertilizers as $fertilizer) {
			$check = dolifarmOrganicFertilizerCheck($db, (int) $fertilizer->rowid);
			$result = isset($groups[$check['result']]) ? $check['result'] : 'verify';
			$groups[$result]['options'][$fertilizer->rowid] = $fertilizer->label;
		}
	} else {
		$groups['all'] = array('label' => '', 'options' => array());
		foreach ($fertilizers as $fertilizer) {
			$groups['all']['options'][$fertilizer->rowid] = $fertilizer->label;
		}
	}
	$out = '<select class="flat '.dol_escape_htmltag($morecss).'" name="'.dol_escape_htmltag($htmlname).'" id="'.dol_escape_htmltag($htmlname).'">';
	$out .= '<option value="-1">&nbsp;</option>';
	foreach ($groups as $group) {
		if (empty($group['options'])) {
			continue;
		}
		if ($group['label'] !== '') {
			$out .= '<optgroup label="'.dol_escape_htmltag($group['label']).'">';
		}
		foreach ($group['options'] as $id => $label) {
			$out .= '<option value="'.((int) $id).'"'.((int) $id == (int) $value ? ' selected' : '').'>'.dol_escape_htmltag((string) $label).'</option>';
		}
		if ($group['label'] !== '') {
			$out .= '</optgroup>';
		}
	}
	$out .= '</select>';
	include_once DOL_DOCUMENT_ROOT.'/core/lib/ajax.lib.php';
	$out .= ajax_combobox($htmlname);
	return $out;
}

/**
 * Adversities of the dictionary
 *
 * @param	DoliDB		$db		Database handler
 * @return	array<int,stdClass>	Adversities
 */
function dolitraceTreatmentAdversities($db)
{
	$sql = "SELECT t.rowid, t.code, t.label, t.category";
	$sql .= " FROM ".$db->prefix()."dolitrace_c_adversity as t";
	$sql .= " WHERE t.active = 1";
	$sql .= " ORDER BY t.label";
	return dolitraceTreatmentFetchRows($db, $sql);
}

/**
 * Adversity of the dictionary with an EPPO code. When the code is not in the dictionary but is an active pest code
 * of the EPPO data imported in doliFarm, it is added to the dictionary (label = Italian or preferred name): any
 * adversity of the EPPO database can be used and the dictionary keeps the adversities really used.
 *
 * @param	DoliDB			$db		Database handler
 * @param	string			$code	EPPO code
 * @param	string			$error	Error message, when not found
 * @return	stdClass|null			Row of the dictionary (rowid, code, label, category), null if not found
 */
function dolitraceTreatmentAdversityByCode($db, $code, &$error = '')
{
	global $langs;

	$error = '';
	$code = strtoupper(trim((string) $code));
	if ($code === '') {
		return null;
	}
	$sql = "SELECT t.rowid, t.code, t.label, t.category FROM ".$db->prefix()."dolitrace_c_adversity as t WHERE t.code = '".$db->escape($code)."'";
	$rows = dolitraceTreatmentFetchRows($db, $sql);
	if (count($rows)) {
		return reset($rows);
	}
	$langs->load('dolifarm@dolifarm');
	if (!dol_include_once('/dolifarm/lib/dolifarm_eppo.lib.php') || !function_exists('dolifarmEppoDataAvailable') || !dolifarmEppoDataAvailable()) {
		$error = $langs->trans('ErrorEppoCodeNotFound', $code);
		return null;
	}
	$error = dolifarmEppoCheckCode($db, $code, 'pest');
	if ($error !== '') {
		return null;
	}
	$eppo = dolifarmEppoFetch($db, $code);
	if (!$eppo || empty($eppo->is_active)) {
		$error = $langs->trans('ErrorEppoCodeNotFound', $code);
		return null;
	}
	$label = dol_trunc((string) ($eppo->name_it ?: $eppo->prefname), 250, 'right', 'UTF-8', 1);
	$label = mb_strtoupper(mb_substr($label, 0, 1, 'UTF-8'), 'UTF-8').mb_substr($label, 1, null, 'UTF-8');
	$category = ($eppo->datatype == 'PFL' ? 'WEED' : 'OTHER');
	$sql = "INSERT INTO ".$db->prefix()."dolitrace_c_adversity (code, label, category, active, position)";
	$sql .= " VALUES ('".$db->escape($code)."', '".$db->escape($label)."', '".$db->escape($category)."', 1, 0)";
	if (!$db->query($sql)) {
		$error = $db->lasterror();
		dol_syslog(__FUNCTION__.' '.$error, LOG_ERR);
		return null;
	}
	dol_syslog(__FUNCTION__.' adversity '.$code.' added to the dictionary from the EPPO data', LOG_INFO);
	$row = new stdClass();
	$row->rowid = (int) $db->last_insert_id($db->prefix()."dolitrace_c_adversity");
	$row->code = $code;
	$row->label = $label;
	$row->category = $category;
	return $row;
}

/**
 * Units of dose for a kind and a technical type of record
 *
 * @param	DoliDB		$db					Database handler
 * @param	int			$kind				1 plant protection, 2 fertilization
 * @param	int			$technical_type		1 surfaces, 2 closed spaces, 3 seeds
 * @return	array<int,stdClass>				Units
 */
function dolitraceTreatmentDoseUnits($db, $kind, $technical_type)
{
	$sql = "SELECT t.rowid, t.code, t.label, t.basis, t.qty_unit, t.factor";
	$sql .= " FROM ".$db->prefix()."dolitrace_c_dose_unit as t";
	$sql .= " WHERE t.active = 1";
	$sql .= " AND t.kind IN (0, ".((int) $kind).")";
	$sql .= " AND t.technical_type IN (0, ".((int) $technical_type).")";
	$sql .= " ORDER BY t.position, t.label";
	return dolitraceTreatmentFetchRows($db, $sql);
}

/**
 * Buildings of the farm
 *
 * @param	DoliDB		$db		Database handler
 * @param	int			$socid	Third party of the farm
 * @return	array<int,stdClass>	Buildings
 */
function dolitraceTreatmentBuildings($db, $socid)
{
	$sql = "SELECT t.rowid, t.ref, t.label, t.surface_covered, t.volume, t.cadastral_comune, t.cadastral_sheet, t.cadastral_parcel";
	$sql .= " FROM ".$db->prefix()."dolifarm_building as t";
	$sql .= " WHERE t.entity IN (".getEntity('dolifarmbuilding').") AND t.status = 1";
	$sql .= " AND t.fk_soc = ".((int) $socid);
	$sql .= " ORDER BY t.ref";
	return dolitraceTreatmentFetchRows($db, $sql);
}

/**
 * Treated quantity of the record in the basis of a unit of dose
 *
 * The areas are converted to the basis (ha and m², kg and t). For the basis HL the quantity is the volume of water (l/ha) by the treated hectares.
 *
 * @param	DoliTraceTreatment	$object		Record with its areas
 * @param	string				$basis		HA, M2, M3, HL, KG or T
 * @return	float|null						Quantity, null when no area is in a compatible unit
 */
function dolitraceTreatmentQtyInBasis($object, $basis)
{
	if ($basis == 'HL') {
		// Volume of water in l/ha: hectolitres = l/ha / 100 x treated hectares
		$hectares = dolitraceTreatmentQtyInBasis($object, 'HA');
		return ($object->water_volume > 0 && $hectares > 0) ? $object->water_volume / 100 * $hectares : null;
	}
	$conversions = array(
		'HA' => array('HA' => 1, 'M2' => 0.0001),
		'M2' => array('M2' => 1, 'HA' => 10000),
		'M3' => array('M3' => 1),
		'KG' => array('KG' => 1, 'T' => 1000),
		'T' => array('T' => 1, 'KG' => 0.001),
		'KSEED' => array('KSEED' => 1),
	);
	if (empty($conversions[$basis])) {
		return null;
	}
	$qty = null;
	foreach ($object->targets as $target) {
		if ($target->treated_qty === null || $target->treated_qty === '' || !isset($conversions[$basis][$target->treated_unit])) {
			continue;
		}
		$qty = (float) $qty + (float) $target->treated_qty * $conversions[$basis][$target->treated_unit];
	}
	return $qty;
}

/**
 * Print the scripts that keep in the form of a treatment only the dossiers, crop plans, operators and machines of the
 * chosen farm (the class and the trigger of doliFarm check them again on save)
 *
 * @return	void
 */
function dolitraceTreatmentFarmFilters()
{
	if (!dol_include_once('/dolifarm/lib/dolifarm_fields.lib.php') || !function_exists('dolifarmPrintThirdpartyFilter')) {
		return;
	}
	dolifarmPrintThirdpartyFilter('fk_dossier', 'dolifarm_farmdossier', 'dolifarmfarmdossier');
	dolifarmPrintThirdpartyFilter('fk_cropplan', 'dolitrace_cropplan', 'dolitracecropplan', false);
	dolifarmPrintThirdpartyFilter('fk_operator', 'dolifarm_operator', 'dolifarmoperator');
	dolifarmPrintThirdpartyFilter('fk_machine', 'dolifarm_machine', 'dolifarmmachine', false);
	dolitraceTreatmentOperatorInfo();
}

/**
 * Script of the forms of the register: license of the chosen operator (number, expiry, missing or expired at the date
 * of the treatment) and a hint when the farm has no operator; "+" of the contractor creating a third party already
 * in the category of the contractors
 *
 * @return	void
 */
function dolitraceTreatmentOperatorInfo()
{
	global $db, $langs;

	$operators = array();
	$resql = $db->query("SELECT rowid, license_number, license_end FROM ".$db->prefix()."dolifarm_operator WHERE entity IN (".getEntity('dolifarmoperator').")");
	if ($resql) {
		while ($obj = $db->fetch_object($resql)) {
			$end = $db->jdate($obj->license_end);
			$operators[(int) $obj->rowid] = array('n' => (string) $obj->license_number, 'end' => ($end ? dol_print_date($end, '%Y-%m-%d') : ''), 'endtxt' => ($end ? dol_print_date($end, 'day') : ''));
		}
		$db->free($resql);
	}
	$texts = array(
		'none' => $langs->transnoentities('TreatmentOperatorNone'),
		'ok' => $langs->transnoentities('TreatmentOperatorLicenseOk'),
		'missing' => $langs->transnoentities('TreatmentOperatorLicenseMissing'),
		'expired' => $langs->transnoentities('TreatmentOperatorLicenseExpired'),
	);
	$category = getDolGlobalInt('DOLITRACE_CONTRACTOR_CATEGORY');
	print '<script>
	jQuery(function($) {
		var operators = '.json_encode((object) $operators).';
		var texts = '.json_encode($texts).';
		var $op = $("#fk_operator");
		if ($op.length) {
			var $info = $("<div id=\"dolitrace_operator_info\" class=\"small\"></div>");
			$op.closest("td").append($info);
			var pad = function(n) { return (n < 10 ? "0" : "") + n; };
			var showInfo = function() {
				var y = $("[name=date_startyear]").val(), m = $("[name=date_startmonth]").val(), d = $("[name=date_startday]").val();
				var day = (y && m && d ? y + "-" + pad(parseInt(m, 10)) + "-" + pad(parseInt(d, 10)) : "");
				var id = parseInt($op.val(), 10) || 0;
				var real = $op.find("option").filter(function() { return parseInt(this.value, 10) > 0; }).length;
				var html = "";
				if (!real && (parseInt($("#fk_soc").val(), 10) || 0) > 0) {
					html = "<span class=\"warning\">" + texts.none + "</span>";
				} else if (id > 0 && operators[id]) {
					var o = operators[id];
					if (!o.n || !o.end) {
						html = "<span class=\"error\">" + texts.missing + "</span>";
					} else if (day && o.end < day) {
						html = "<span class=\"error\">" + texts.expired.replace("%s", o.endtxt) + "</span>";
					} else {
						html = "<span class=\"opacitymedium\">" + texts.ok.replace("%s", $("<span>").text(o.n).html()).replace("%s", o.endtxt) + "</span>";
					}
				}
				$info.html(html);
			};
			$op.on("change", showInfo);
			$("#fk_soc").on("change", function() { setTimeout(showInfo, 50); });
			$(document).on("change blur", "[name^=date_start]", function() { setTimeout(showInfo, 50); });
			showInfo();
		}'.($category > 0 ? '
		// "+" of the contractor: the new third party is a supplier of the category of the contractors
		$("tr.field_fk_soc_contractor a.butActionNew").each(function() {
			var url = new URL(this.href, window.location.href);
			url.searchParams.set("type", "f");
			url.searchParams.set("fournisseur", "1");
			url.searchParams.append("suppcats[]", "'.$category.'");
			this.href = url.toString();
		});' : '').'
	});
	</script>'."\n";
}

/**
 * Contractors: the third parties of the supplier category of the contractors, when it has some
 *
 * @param	DoliTraceTreatment	$object		Record
 * @return	void
 */
function dolitraceTreatmentContractorFilter($object)
{
	$category = getDolGlobalInt('DOLITRACE_CONTRACTOR_CATEGORY');
	if ($category <= 0 || !isModEnabled('categorie') || empty($object->fields['fk_soc_contractor'])) {
		return;
	}
	global $db;
	$ids = array();
	$resql = $db->query("SELECT fk_soc FROM ".$db->prefix()."categorie_fournisseur WHERE fk_categorie = ".((int) $category));
	if ($resql) {
		while ($obj = $db->fetch_object($resql)) {
			$ids[] = (int) $obj->fk_soc;
		}
		$db->free($resql);
	}
	if ((int) $object->fk_soc_contractor > 0) {
		$ids[] = (int) $object->fk_soc_contractor;
	}
	if (!count($ids)) {
		// No contractor in the category yet: every third party, the help says how to add them
		return;
	}
	$parts = explode(':', $object->fields['fk_soc_contractor']['type'], 5);
	$parts[4] = (isset($parts[4]) && $parts[4] !== '' ? '('.$parts[4].') AND ' : '').'(t.rowid:IN:'.implode(',', array_unique($ids)).')';
	$object->fields['fk_soc_contractor']['type'] = implode(':', $parts);
}
