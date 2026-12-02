<?php
/* Copyright (C) 2026 Luigi Grillo - doliFarm.com <info@dolifarm.com>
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
 * \file    lib/dolitrace_notebook.lib.php
 * \ingroup dolitrace
 * \brief   Field notebook as one list (plan A+, step 1): crop operations, records of the register of treatments and
 *          fertilizations and harvests of the farms the user can see, in one query (UNION ALL) sorted and paged by the
 *          database. The data stay in their tables, with their rules.
 */

dol_include_once('/dolifarm/lib/dolifarm_access.lib.php');
dol_include_once('/dolifarm/lib/dolifarm_farm.lib.php');

/**
 * Sources of the list: class, file, right to read, picto
 *
 * @return	array<string,array{class:string,file:string,read:string,picto:string}>
 */
function dolitraceNotebookSources()
{
	return array(
		'operation' => array('class' => 'DoliTraceOperation', 'file' => '/dolitrace/class/dolitraceoperation.class.php', 'read' => 'dolitraceoperation', 'picto' => 'fa-tractor'),
		'treatment' => array('class' => 'DoliTraceTreatment', 'file' => '/dolitrace/class/dolitracetreatment.class.php', 'read' => 'dolitracetreatment', 'picto' => 'fa-book'),
		'harvest' => array('class' => 'DoliTraceHarvest', 'file' => '/dolitrace/class/dolitraceharvest.class.php', 'read' => 'dolitraceharvest', 'picto' => 'fa-shopping-basket'),
	);
}

/**
 * Values of the filter of the type, by group, for the sources the user can read
 *
 * 'operation' (all the crop operations), 'op:CODE' (one type of operation), 'treatment' (all the register),
 * 'treatment1' (plant protection), 'treatment2' (fertilization), 'harvest'.
 *
 * @param	DoliDB	$db		Database handler
 * @param	User	$user	User
 * @return	array<string,array<string,string>>	Label of the group => (value => label)
 */
function dolitraceNotebookTypeOptions($db, $user)
{
	global $langs;

	$groups = array();
	if ($user->hasRight('dolitrace', 'dolitraceoperation', 'read')) {
		dol_include_once('/dolitrace/class/dolitraceoperation.class.php');
		$options = array('operation' => $langs->trans('NotebookAllOperations'));
		foreach (DoliTraceOperation::typeLabels($db) as $code => $label) {
			$options['op:'.$code] = $label;
		}
		$groups[$langs->trans('NotebookGroupOperations')] = $options;
	}
	if ($user->hasRight('dolitrace', 'dolitracetreatment', 'read')) {
		$groups[$langs->trans('NotebookGroupRegister')] = array(
			'treatment' => $langs->trans('NotebookAllRegister'),
			'treatment1' => $langs->trans('TreatmentKindPlantProtection'),
			'treatment2' => $langs->trans('TreatmentKindFertilization'),
		);
	}
	if ($user->hasRight('dolitrace', 'dolitraceharvest', 'read')) {
		$groups[$langs->trans('NotebookGroupHarvests')] = array('harvest' => $langs->trans('NotebookAllHarvests'));
	}
	return $groups;
}

/**
 * Group of a type of crop operation on the page "New record" (the dictionary has no grouping usable here)
 *
 * @param	string	$code	Code of the type
 * @return	string			soil, sowing, care, water, phases or other
 */
function dolitraceNotebookTypeGroup($code)
{
	static $groups = array(
		'soil' => array('SOIL_PLOWING', 'SOIL_HARROWING', 'SOIL_HOEING', 'SOIL_BREAKING', 'SOIL_CULTIVATING', 'SOIL_MILLING', 'SOIL_REFINING', 'SUBSOILING',
			'DEEP_PLOWING', 'DIGGING', 'HOEING', 'ROLLING', 'LEVELLING', 'STONE_REMOVAL', 'MECH_DEVITALIZATION', 'EARTHING_UP', 'TT_Cultivation'),
		'sowing' => array('PLANTING', 'SOWING_DIRECT', 'TRANSPLANTING', 'PLANTATION', 'OVERSEEDING', 'GREEN_MANURE'),
		'care' => array('WEED_REMOVAL', 'PRUNING', 'GREEN_PRUNING', 'SUCKER_REMOVAL', 'HARVEST_THIN', 'SHREDDING', 'MOWING', 'RESIDUE_COLLECTION', 'GRAZING', 'SCOUTING'),
		'water' => array('IRRIGATION', 'FROST_IRRIGATION'),
		'phases' => array('EMERGENCE', 'FLOWERING', 'FRUIT_SET', 'VERAISON', 'CROP_END'),
	);
	foreach ($groups as $group => $codes) {
		if (in_array($code, $codes, true)) {
			return $group;
		}
	}
	return 'other';
}

/**
 * Choices of the page "New record" the user can create: records of the register, harvest, crop operations by group
 *
 * The types of operation of the register (plant protection, fertilization) are the choices of the register; the type
 * "Main harvest" is the choice Harvest (the harvest card moves the stock and makes the lot).
 *
 * @param	DoliDB	$db			Database handler
 * @param	User	$user		User
 * @param	int		$cropplanid	Production plan passed to the card (0 = none)
 * @return	array<string,array{label:string,help:string,choices:array<int,array{label:string,url:string,picto:string}>}>	Groups, in order
 */
function dolitraceNotebookNewChoices($db, $user, $cropplanid = 0)
{
	global $langs;

	$plan = ($cropplanid > 0 ? '&fk_cropplan='.((int) $cropplanid) : '');
	$groups = array();
	if ($user->hasRight('dolitrace', 'dolitracetreatment', 'write')) {
		$url = dol_buildpath('/dolitrace/dolitracetreatment_card.php', 1).'?action=create'.$plan.'&kind=';
		$groups['register'] = array('label' => $langs->trans('NotebookGroupRegister'), 'help' => $langs->trans('NotebookNewRegisterHelp'), 'choices' => array(
			array('label' => $langs->trans('TreatmentKindPlantProtection'), 'url' => $url.'1', 'picto' => 'fa-spray-can'),
			array('label' => $langs->trans('TreatmentKindFertilization'), 'url' => $url.'2', 'picto' => 'fa-seedling'),
		));
	}
	if ($user->hasRight('dolitrace', 'dolitraceharvest', 'write')) {
		$groups['harvest'] = array('label' => $langs->trans('NotebookGroupHarvests'), 'help' => $langs->trans('NotebookNewHarvestHelp'), 'choices' => array(
			array('label' => $langs->trans('ReviewKindHarvest'), 'url' => dol_buildpath('/dolitrace/dolitraceharvest_card.php', 1).'?action=create'.$plan, 'picto' => 'fa-shopping-basket'),
		));
	}
	if ($user->hasRight('dolitrace', 'dolitraceoperation', 'write')) {
		dol_include_once('/dolitrace/class/dolitraceoperation.class.php');
		$pictos = array('soil' => 'fa-tractor', 'sowing' => 'fa-seedling', 'care' => 'fa-cut', 'water' => 'fa-tint', 'phases' => 'fa-leaf', 'other' => 'fa-tasks');
		$operations = array_fill_keys(array_keys($pictos), array());
		$url = dol_buildpath('/dolitrace/dolitraceoperation_card.php', 1).'?action=create'.$plan.'&fk_operation_type=';
		$resql = $db->query("SELECT code, label FROM ".$db->prefix()."dolifarm_c_operation_type WHERE active = 1 ORDER BY position ASC, label ASC");
		if ($resql) {
			while ($obj = $db->fetch_object($resql)) {
				$code = (string) $obj->code;
				if (isset(DoliTraceOperation::$registerTypes[$code]) || $code == 'HARVEST') {
					continue;
				}
				$group = dolitraceNotebookTypeGroup($code);
				$operations[$group][] = array('label' => $langs->trans((string) $obj->label), 'url' => $url.urlencode($code), 'picto' => $pictos[$group]);
			}
			$db->free($resql);
		}
		foreach ($operations as $group => $choices) {
			if (!count($choices)) {
				continue;
			}
			usort($choices, static function ($a, $b) {
				return strcoll($a['label'], $b['label']);
			});
			$groups['op_'.$group] = array('label' => $langs->trans('NotebookGroupOp'.ucfirst($group)), 'help' => '', 'choices' => $choices);
		}
	}
	return $groups;
}

/**
 * Values of the filter of the status
 *
 * '' all but the versions replaced by a newer one; the replaced versions exist only in the register.
 *
 * @return	array<string,string>	Value => key of the label
 */
function dolitraceNotebookStatusOptions()
{
	return array('' => 'NotebookStatusAny', 'draft' => 'Draft', 'validated' => 'Validated', 'canceled' => 'Canceled', 'replaced' => 'NotebookStatusReplaced');
}

/**
 * Records of the field notebook
 *
 * @param	DoliDB				$db			Database handler
 * @param	User				$user		User
 * @param	array<string,mixed>	$filters	socid, sale, type (dolitraceNotebookTypeOptions()), status (dolitraceNotebookStatusOptions()),
 *                                          fk_cropplan, search_plan, search_all, date_start, date_end (timestamps)
 * @param	string				$sortfield	date, ref or farm
 * @param	string				$sortorder	ASC or DESC
 * @param	int					$limit		Rows of the page (0 = all)
 * @param	int					$offset		First row
 * @return	array{total:int,rows:array<int,object>}|null	null on error of the database
 */
function dolitraceNotebookRecords($db, $user, array $filters, $sortfield = 'date', $sortorder = 'DESC', $limit = 50, $offset = 0)
{
	$p = $db->prefix();
	$type = (string) ($filters['type'] ?? '');
	$status = (string) ($filters['status'] ?? '');
	$socid = (int) ($filters['socid'] ?? 0);
	$sale = (int) ($filters['sale'] ?? 0);
	$cropplan = (int) ($filters['fk_cropplan'] ?? 0);
	$searchplan = trim((string) ($filters['search_plan'] ?? ''));
	$searchall = trim((string) ($filters['search_all'] ?? ''));
	$datestart = (int) ($filters['date_start'] ?? 0);
	$dateend = (int) ($filters['date_end'] ?? 0);
	$statuscodes = array('draft' => 0, 'validated' => 1, 'canceled' => 9, 'replaced' => 8);

	$parts = array();
	foreach (dolitraceNotebookSources() as $source => $def) {
		if (!$user->hasRight('dolitrace', $def['read'], 'read')) {
			continue;
		}
		// Type chosen: only its source
		if ($type !== '' && strpos($type, $source) !== 0 && !($source == 'operation' && strpos($type, 'op:') === 0)) {
			continue;
		}
		if ($status == 'replaced' && $source != 'treatment') {
			continue;
		}
		if ($source == 'operation') {
			$sql = "SELECT 'operation' as src, o.rowid as id, o.ref, o.date_op as dateref, o.fk_operation_type as info, 0 as kind, o.label, o.status, 0 as version,";
			$sql .= " cp.fk_soc as socid, s.nom as farm, cp.rowid as cp_id, cp.ref as cp_ref, cp.label as cp_label, cp.fk_plot as plot_id,";
			$sql .= " pr.label as product, o.qty_used as qty, cu.short_label as qty_unit";
			$sql .= " FROM ".$p."dolitrace_operation as o";
			$sql .= " LEFT JOIN ".$p."dolitrace_cropplan as cp ON cp.rowid = o.fk_cropplan";
			$sql .= " LEFT JOIN ".$p."product as pr ON pr.rowid = o.fk_product";
			$sql .= " LEFT JOIN ".$p."c_units as cu ON cu.rowid = pr.fk_unit";
			$sql .= " LEFT JOIN ".$p."societe as s ON s.rowid = cp.fk_soc";
			$sql .= " WHERE o.entity IN (".getEntity('dolitraceoperation').")";
			if (strpos($type, 'op:') === 0) {
				$sql .= " AND o.fk_operation_type = '".$db->escape(substr($type, 3))."'";
			}
			$alias = 'o';
			$socfield = 'cp.fk_soc';
			$datefield = 'o.date_op';
			$labelfield = 'o.label';
		} elseif ($source == 'treatment') {
			$sql = "SELECT 'treatment' as src, t.rowid as id, t.ref, t.date_start as dateref, '' as info, t.kind, t.reason as label, t.status, t.version,";
			$sql .= " t.fk_soc as socid, s.nom as farm, cp.rowid as cp_id, cp.ref as cp_ref, cp.label as cp_label, cp.fk_plot as plot_id,";
			$sql .= " NULL as product, NULL as qty, NULL as qty_unit";
			$sql .= " FROM ".$p."dolitrace_treatment as t";
			$sql .= " LEFT JOIN ".$p."dolitrace_cropplan as cp ON cp.rowid = t.fk_cropplan";
			$sql .= " LEFT JOIN ".$p."societe as s ON s.rowid = t.fk_soc";
			$sql .= " WHERE t.entity IN (".getEntity('dolitracetreatment').")";
			if ($type == 'treatment1' || $type == 'treatment2') {
				$sql .= " AND t.kind = ".((int) substr($type, -1));
			}
			$alias = 't';
			$socfield = 't.fk_soc';
			$datefield = 't.date_start';
			$labelfield = 't.reason';
		} else {
			$sql = "SELECT 'harvest' as src, h.rowid as id, h.ref, h.date_harvest as dateref, '' as info, 0 as kind, h.label, h.status, 0 as version,";
			$sql .= " cp.fk_soc as socid, s.nom as farm, cp.rowid as cp_id, cp.ref as cp_ref, cp.label as cp_label, cp.fk_plot as plot_id,";
			$sql .= " pr.label as product, h.qty_harvested as qty, h.qty_unit";
			$sql .= " FROM ".$p."dolitrace_harvest as h";
			$sql .= " LEFT JOIN ".$p."dolitrace_cropplan as cp ON cp.rowid = h.fk_cropplan";
			$sql .= " LEFT JOIN ".$p."product as pr ON pr.rowid = h.fk_product_out";
			$sql .= " LEFT JOIN ".$p."societe as s ON s.rowid = cp.fk_soc";
			$sql .= " WHERE h.entity IN (".getEntity('dolitraceharvest').")";
			$alias = 'h';
			$socfield = 'cp.fk_soc';
			$datefield = 'h.date_harvest';
			$labelfield = 'h.label';
		}
		// Farms the user can see; farm and technician chosen
		$sql .= dolifarmSqlSocFilter($user, $socfield);
		if ($socid > 0) {
			$sql .= " AND ".$socfield." = ".$socid;
		}
		$sql .= dolifarmSqlSaleFilter($sale, $socfield);
		// Status: without filter, all but the replaced versions of the register
		if (isset($statuscodes[$status])) {
			$sql .= " AND ".$alias.".status = ".$statuscodes[$status];
		} elseif ($source == 'treatment') {
			$sql .= " AND t.status <> ".$statuscodes['replaced'];
		}
		if ($datestart > 0) {
			$sql .= " AND ".$datefield." >= '".$db->idate($datestart)."'";
		}
		if ($dateend > 0) {
			$sql .= " AND ".$datefield." <= '".$db->idate($dateend)."'";
		}
		// Production plan: a record of the register can be on several plans (lines of the areas)
		if ($cropplan > 0) {
			$sql .= " AND (cp.rowid = ".$cropplan;
			if ($source == 'treatment') {
				$sql .= " OR EXISTS (SELECT g.rowid FROM ".$p."dolitrace_treatment_target as g WHERE g.fk_treatment = t.rowid AND g.fk_cropplan = ".$cropplan.")";
			}
			$sql .= ")";
		}
		if ($searchplan !== '') {
			$like = "'%".$db->escape($db->escapeforlike($searchplan))."%'";
			$sql .= " AND (cp.ref LIKE ".$like." OR cp.label LIKE ".$like;
			if ($source == 'treatment') {
				$sql .= " OR EXISTS (SELECT g.rowid FROM ".$p."dolitrace_treatment_target as g INNER JOIN ".$p."dolitrace_cropplan as cpg ON cpg.rowid = g.fk_cropplan";
				$sql .= " WHERE g.fk_treatment = t.rowid AND (cpg.ref LIKE ".$like." OR cpg.label LIKE ".$like."))";
			}
			$sql .= ")";
		}
		if ($searchall !== '') {
			$sql .= natural_search(array($alias.'.ref', $labelfield), $searchall);
		}
		$parts[] = $sql;
	}

	$res = array('total' => 0, 'rows' => array());
	if (!count($parts)) {
		return $res;
	}
	$union = implode(" UNION ALL ", $parts);

	$resql = $db->query("SELECT COUNT(*) as nb FROM (".$union.") as u");
	if (!$resql) {
		dol_syslog(__FUNCTION__.' '.$db->lasterror(), LOG_ERR);
		return null;
	}
	$obj = $db->fetch_object($resql);
	$res['total'] = (int) $obj->nb;
	$db->free($resql);
	if (!$res['total']) {
		return $res;
	}

	$sorts = array('date' => 'u.dateref', 'ref' => 'u.ref', 'farm' => 'u.farm');
	$order = (strtoupper($sortorder) == 'ASC' ? 'ASC' : 'DESC');
	$sql = "SELECT u.* FROM (".$union.") as u ORDER BY ".($sorts[$sortfield] ?? 'u.dateref')." ".$order.", u.id ".$order;
	if ($limit > 0) {
		$sql .= $db->plimit($limit, $offset);
	}
	$resql = $db->query($sql);
	if (!$resql) {
		dol_syslog(__FUNCTION__.' '.$db->lasterror(), LOG_ERR);
		return null;
	}
	while ($obj = $db->fetch_object($resql)) {
		$obj->products = array();
		$obj->plots = array();
		$res['rows'][] = $obj;
	}
	$db->free($resql);
	dolitraceNotebookCompleteRows($db, $res['rows']);
	return $res;
}

/**
 * Products and plots of the rows shown: products and areas of the records of the register (several lines), plot of
 * the production plan of the others
 *
 * @param	DoliDB			$db		Database handler
 * @param	array<int,object>	$rows	Rows of dolitraceNotebookRecords(), completed in place (products, plots)
 * @return	void
 */
function dolitraceNotebookCompleteRows($db, array &$rows)
{
	$p = $db->prefix();
	$records = array();
	$plotids = array();
	foreach ($rows as $k => $row) {
		if ($row->src == 'treatment') {
			$records[(int) $row->id] = $k;
		} elseif ((int) $row->plot_id > 0) {
			$plotids[(int) $row->plot_id] = (int) $row->plot_id;
		}
	}
	$targets = array();
	if (count($records)) {
		$ids = $db->sanitize(implode(',', array_keys($records)));
		$resql = $db->query("SELECT fk_treatment, product_label, qty_total, qty_unit FROM ".$p."dolitrace_treatment_product WHERE fk_treatment IN (".$ids.") ORDER BY fk_treatment, rang, rowid");
		if ($resql) {
			while ($obj = $db->fetch_object($resql)) {
				$rows[$records[(int) $obj->fk_treatment]]->products[] = array('label' => (string) $obj->product_label, 'qty' => (float) $obj->qty_total, 'unit' => (string) $obj->qty_unit);
			}
			$db->free($resql);
		}
		$resql = $db->query("SELECT fk_treatment, fk_plot, location_ref FROM ".$p."dolitrace_treatment_target WHERE fk_treatment IN (".$ids.") ORDER BY fk_treatment, rang, rowid");
		if ($resql) {
			while ($obj = $db->fetch_object($resql)) {
				$targets[(int) $obj->fk_treatment][] = $obj;
				if ((int) $obj->fk_plot > 0) {
					$plotids[(int) $obj->fk_plot] = (int) $obj->fk_plot;
				}
			}
			$db->free($resql);
		}
	}
	$plots = array();
	if (count($plotids)) {
		$resql = $db->query("SELECT rowid, ref, label FROM ".$p."dolifarm_plot WHERE rowid IN (".$db->sanitize(implode(',', $plotids)).")");
		if ($resql) {
			while ($obj = $db->fetch_object($resql)) {
				$plots[(int) $obj->rowid] = array('id' => (int) $obj->rowid, 'ref' => (string) $obj->ref, 'label' => (string) $obj->label);
			}
			$db->free($resql);
		}
	}
	foreach ($rows as $k => $row) {
		if ($row->src == 'treatment') {
			// Areas of the record: plots (once each), or the place written on the line (buildings, other areas)
			foreach ($targets[(int) $row->id] ?? array() as $target) {
				if ((int) $target->fk_plot > 0 && isset($plots[(int) $target->fk_plot])) {
					$rows[$k]->plots[(int) $target->fk_plot] = $plots[(int) $target->fk_plot];
				} elseif (trim((string) $target->location_ref) !== '') {
					$rows[$k]->plots[] = array('id' => 0, 'ref' => trim((string) $target->location_ref), 'label' => '');
				}
			}
			$rows[$k]->plots = array_values($rows[$k]->plots);
		} else {
			if ((int) $row->plot_id > 0 && isset($plots[(int) $row->plot_id])) {
				$rows[$k]->plots[] = $plots[(int) $row->plot_id];
			}
			if (trim((string) $row->product) !== '') {
				$rows[$k]->products[] = array('label' => (string) $row->product, 'qty' => (float) $row->qty, 'unit' => (string) $row->qty_unit);
			}
		}
	}
}

/**
 * Link to the card of a record of the list, with its status
 *
 * @param	DoliDB	$db		Database handler
 * @param	object	$row	Row of dolitraceNotebookRecords()
 * @param	string	$what	'url' for the link, 'status' for the badge of the status
 * @return	string	HTML
 */
function dolitraceNotebookObjectHtml($db, $row, $what = 'url')
{
	static $objects = array();

	$sources = dolitraceNotebookSources();
	if (!isset($sources[$row->src])) {
		return '';
	}
	if (!isset($objects[$row->src])) {
		dol_include_once($sources[$row->src]['file']);
		$objects[$row->src] = new $sources[$row->src]['class']($db);
	}
	$object = $objects[$row->src];
	$object->id = (int) $row->id;
	$object->ref = (string) $row->ref;
	$object->label = (string) $row->label;
	$object->status = (int) $row->status;
	if ($row->src == 'treatment') {
		$object->kind = (int) $row->kind;
		$object->version = (int) $row->version;
	}
	return ($what == 'status' ? $object->getLibStatut(5) : $object->getNomUrl(1));
}

/**
 * Line under the state of a record that says what its status allows (plan A+, step 4): the register cannot be changed
 * after the validation and is corrected with a new version; operations and harvests go back to draft to be changed
 *
 * @param	CommonObject	$object		Operation, harvest or record of the register
 * @return	string			HTML, empty for the other statuses
 */
function dolitraceRecordRulesLine($object)
{
	global $langs;

	$langs->load('dolitrace@dolitrace');
	$kinds = array('dolitracetreatment' => 'Register', 'dolitraceoperation' => 'Operation', 'dolitraceharvest' => 'Harvest');
	$kind = $kinds[$object->element] ?? '';
	$status = (int) $object->status;
	$states = array(0 => 'Draft', 1 => 'Validated', 8 => 'Replaced');
	if ($kind === '' || empty($object->id) || !isset($states[$status]) || ($status == 8 && $kind != 'Register')) {
		return '';
	}
	return '<div class="opacitymedium small marginbottomonly dolitrace-record-rules">'.img_picto('', 'fa-info-circle', 'class="pictofixedwidth"').$langs->trans('RecordRules'.$kind.$states[$status]).'</div>';
}
