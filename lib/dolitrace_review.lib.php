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
 * \file    lib/dolitrace_review.lib.php
 * \ingroup dolitrace
 * \brief   Records to check (audit 02, CAMPO-11 and CAMPO-12): drafts of operations, harvests and treatments of all the
 *          farms the user can see, with their state computed by dolitraceRecordState(), and the treatments validated
 *          with warnings; validation of a record from the list with the same checks as its card.
 */

dol_include_once('/dolitrace/lib/dolitrace_state.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_inspection.lib.php');
dol_include_once('/dolifarm/lib/dolifarm_access.lib.php');
dol_include_once('/dolifarm/lib/dolifarm_farm.lib.php');

/**
 * Kinds of records of the page: class, table, right to read, right to validate, key of the label, picto
 *
 * @return	array<string,array{class:string,file:string,read:string,validate:array{0:string,1:string},label:string,picto:string}>
 */
function dolitraceReviewKinds()
{
	return array(
		'operation' => array('class' => 'DoliTraceOperation', 'file' => '/dolitrace/class/dolitraceoperation.class.php', 'read' => 'dolitraceoperation',
			'validate' => array('dolitraceoperation', 'write'), 'label' => 'ReviewKindOperation', 'picto' => 'fa-tractor'),
		'harvest' => array('class' => 'DoliTraceHarvest', 'file' => '/dolitrace/class/dolitraceharvest.class.php', 'read' => 'dolitraceharvest',
			'validate' => array('dolitraceharvest', 'write'), 'label' => 'ReviewKindHarvest', 'picto' => 'fa-shopping-basket'),
		'treatment' => array('class' => 'DoliTraceTreatment', 'file' => '/dolitrace/class/dolitracetreatment.class.php', 'read' => 'dolitracetreatment',
			'validate' => array('dolitracetreatment', 'validate'), 'label' => 'ReviewKindTreatment', 'picto' => 'fa-spray-can'),
	);
}

/**
 * Filters of the state: code => key of the label
 *
 * tocheck: what needs an action now (to complete, to check, ready); all: the drafts, also the scheduled ones, and the
 * treatments validated with warnings.
 *
 * @return	array<string,string>
 */
function dolitraceReviewStateFilters()
{
	return array(
		'tocheck' => 'ReviewFilterToCheck',
		'incomplete' => 'RecordStateIncomplete',
		'toverify' => 'RecordStateToVerify',
		'ready' => 'RecordStateReady',
		'planned' => 'RecordStatePlanned',
		'drafts' => 'ReviewFilterDrafts',
		'validatedwarn' => 'RecordStateValidatedWarn',
		'all' => 'ReviewFilterAll',
	);
}

/**
 * Whether a state is kept by a filter of the state
 *
 * @param	string	$code	State of the record
 * @param	string	$filter	Filter (dolitraceReviewStateFilters())
 * @return	bool
 */
function dolitraceReviewStateMatch($code, $filter)
{
	if ($filter == 'all') {
		return true;
	}
	if ($filter == 'drafts') {
		return in_array($code, array('incomplete', 'toverify', 'ready', 'planned'), true);
	}
	if ($filter == 'tocheck' || $filter === '') {
		return in_array($code, array('incomplete', 'toverify', 'ready'), true);
	}
	return ($code === $filter);
}

/**
 * Records to check of the farms the user can see
 *
 * One query for each kind gives the candidates (drafts, and validated treatments with warnings when the filter asks for
 * them), newest first; each candidate is loaded to compute its state. The candidates are at most $max for each kind.
 *
 * @param	DoliDB				$db			Database handler
 * @param	User				$user		User
 * @param	array<string,mixed>	$filters	socid, sale (dolifarmSaleFilterValue(): technician, -2 without), kind, state, date_start, date_end (timestamps)
 * @param	int					$max		Candidates for each kind
 * @return	array{rows:array<int,array<string,mixed>>,counts:array<string,int>,truncated:bool}
 *          rows: kind, id, ref, status, socid, farm, cropplan, date, description, state, sales (user id => name);
 *          counts: number of records by state before the filter of the state
 */
function dolitraceReviewRecords($db, $user, array $filters, $max = 1000)
{
	global $langs;

	$langs->loadLangs(array('dolitrace@dolitrace', 'dolifarm@dolifarm'));
	$res = array('rows' => array(), 'counts' => array(), 'truncated' => false);
	$p = $db->prefix();
	$socid = (int) ($filters['socid'] ?? 0);
	$sale = (int) ($filters['sale'] ?? 0);
	$onlykind = (string) ($filters['kind'] ?? '');
	$state = (string) ($filters['state'] ?? 'tocheck');
	$datestart = (int) ($filters['date_start'] ?? 0);
	$dateend = (int) ($filters['date_end'] ?? 0);
	// Validated treatments with warnings only when the filter asks for them; drafts unless only those are asked
	$withdrafts = ($state != 'validatedwarn');
	$withwarned = in_array($state, array('validatedwarn', 'all'), true);
	$types = null;

	foreach (dolitraceReviewKinds() as $kind => $def) {
		if (($onlykind !== '' && $onlykind != $kind) || !$user->hasRight('dolitrace', $def['read'], 'read')) {
			continue;
		}
		if ($kind != 'treatment' && !$withdrafts) {
			continue;
		}
		dol_include_once($def['file']);
		if ($kind == 'operation') {
			$sql = "SELECT o.rowid, cp.fk_soc, o.date_op as dateref, o.fk_operation_type as info, o.label as info2, cp.rowid as cp_id, cp.ref as cp_ref, cp.label as cp_label, s.nom as farm";
			$sql .= " FROM ".$p."dolitrace_operation as o INNER JOIN ".$p."dolitrace_cropplan as cp ON cp.rowid = o.fk_cropplan";
			$sql .= " LEFT JOIN ".$p."societe as s ON s.rowid = cp.fk_soc";
			$sql .= " WHERE o.entity IN (".getEntity('dolitraceoperation').") AND o.status = 0";
			$socfield = 'cp.fk_soc';
			$datefield = 'o.date_op';
		} elseif ($kind == 'harvest') {
			$sql = "SELECT h.rowid, cp.fk_soc, h.date_harvest as dateref, pr.label as info, h.label as info2, cp.rowid as cp_id, cp.ref as cp_ref, cp.label as cp_label, s.nom as farm";
			$sql .= " FROM ".$p."dolitrace_harvest as h INNER JOIN ".$p."dolitrace_cropplan as cp ON cp.rowid = h.fk_cropplan";
			$sql .= " LEFT JOIN ".$p."product as pr ON pr.rowid = h.fk_product_out";
			$sql .= " LEFT JOIN ".$p."societe as s ON s.rowid = cp.fk_soc";
			$sql .= " WHERE h.entity IN (".getEntity('dolitraceharvest').") AND h.status = 0";
			$socfield = 'cp.fk_soc';
			$datefield = 'h.date_harvest';
		} else {
			$status = array();
			if ($withdrafts) {
				$status[] = "t.status = 0";
			}
			if ($withwarned) {
				$status[] = "(t.status = 1 AND t.warnings_count > 0)";
			}
			$sql = "SELECT t.rowid, t.fk_soc, t.date_start as dateref, t.kind as info, t.reason as info2, cp.rowid as cp_id, cp.ref as cp_ref, cp.label as cp_label, s.nom as farm";
			$sql .= " FROM ".$p."dolitrace_treatment as t LEFT JOIN ".$p."dolitrace_cropplan as cp ON cp.rowid = t.fk_cropplan";
			$sql .= " LEFT JOIN ".$p."societe as s ON s.rowid = t.fk_soc";
			$sql .= " WHERE t.entity IN (".getEntity('dolitracetreatment').") AND (".implode(" OR ", $status).")";
			$socfield = 't.fk_soc';
			$datefield = 't.date_start';
		}
		// Farms the user can see; farm, technician (sales representative of the farm) and period chosen
		$sql .= dolifarmSqlSocFilter($user, $socfield);
		if ($socid > 0) {
			$sql .= " AND ".$socfield." = ".$socid;
		}
		$sql .= dolifarmSqlSaleFilter($sale, $socfield);
		if ($datestart > 0) {
			$sql .= " AND ".$datefield." >= '".$db->idate($datestart)."'";
		}
		if ($dateend > 0) {
			$sql .= " AND ".$datefield." <= '".$db->idate($dateend)."'";
		}
		$sql .= " ORDER BY ".$datefield." DESC, 1 DESC".$db->plimit($max + 1);
		$resql = $db->query($sql);
		if (!$resql) {
			dol_syslog(__FUNCTION__.' '.$db->lasterror(), LOG_ERR);
			continue;
		}
		$n = 0;
		// The constructor loads the dictionaries (some ms): one object, cloned for each record
		$proto = new $def['class']($db);
		while ($obj = $db->fetch_object($resql)) {
			if (++$n > $max) {
				$res['truncated'] = true;
				break;
			}
			$record = clone $proto;
			if ($record->fetch((int) $obj->rowid) <= 0) {
				continue;
			}
			$st = dolitraceRecordState($db, $record);
			$res['counts'][$st['code']] = ($res['counts'][$st['code']] ?? 0) + 1;
			if (!dolitraceReviewStateMatch($st['code'], $state)) {
				continue;
			}
			// What the record is about: type of operation, product harvested, kind of treatment and products
			if ($kind == 'operation') {
				if ($types === null) {
					$types = DoliTraceOperation::typeLabels($db);
				}
				$description = ($types[(string) $obj->info] ?? (string) $obj->info);
			} elseif ($kind == 'harvest') {
				$description = (string) $obj->info;
			} else {
				$description = $langs->transnoentities($record->fields['kind']['arrayofkeyval'][(string) $obj->info] ?? '');
				$products = array_filter(array_map(static function ($line) {
					return (string) $line->product_label;
				}, (array) $record->products));
				$description .= (count($products) ? ': '.implode(', ', $products) : '');
			}
			$res['rows'][] = array(
				'kind' => $kind, 'id' => (int) $obj->rowid, 'ref' => (string) $record->ref, 'status' => (int) $record->status,
				'socid' => (int) $obj->fk_soc, 'farm' => (string) $obj->farm, 'date' => (int) $db->jdate($obj->dateref),
				'cropplan' => ((int) $obj->cp_id > 0 ? array('id' => (int) $obj->cp_id, 'ref' => (string) $obj->cp_ref, 'label' => (string) $obj->cp_label) : null),
				'description' => trim($description), 'label' => trim((string) $obj->info2), 'state' => $st, 'sales' => array(),
			);
		}
		$db->free($resql);
	}

	// Technicians of the farms of the rows
	$socids = array_unique(array_filter(array_column($res['rows'], 'socid')));
	if (count($socids)) {
		$sales = array();
		$sql = "SELECT sc.fk_soc, u.rowid, u.firstname, u.lastname, u.login FROM ".$p."societe_commerciaux as sc INNER JOIN ".$p."user as u ON u.rowid = sc.fk_user";
		$sql .= " WHERE sc.fk_soc IN (".$db->sanitize(implode(',', $socids)).") ORDER BY u.lastname, u.firstname";
		$resql = $db->query($sql);
		if ($resql) {
			while ($obj = $db->fetch_object($resql)) {
				$sales[(int) $obj->fk_soc][(int) $obj->rowid] = (trim($obj->firstname.' '.$obj->lastname) ?: (string) $obj->login);
			}
			$db->free($resql);
		}
		foreach ($res['rows'] as $i => $row) {
			$res['rows'][$i]['sales'] = $sales[$row['socid']] ?? array();
		}
	}

	// Oldest first: what waits since longer comes first; the scheduled ones by date too
	usort($res['rows'], static function ($a, $b) {
		return ($a['date'] <=> $b['date']) ?: strcmp($a['kind'], $b['kind']) ?: ($a['id'] <=> $b['id']);
	});
	return $res;
}

/**
 * Link to the card of a record of dolitraceReviewRecords() (built only for the rows shown)
 *
 * @param	DoliDB				$db		Database handler
 * @param	array<string,mixed>	$row	Row
 * @return	string	HTML
 */
function dolitraceReviewNomUrl($db, array $row)
{
	static $objects = array();

	$kinds = dolitraceReviewKinds();
	if (!isset($kinds[$row['kind']])) {
		return '';
	}
	if (!isset($objects[$row['kind']])) {
		dol_include_once($kinds[$row['kind']]['file']);
		$objects[$row['kind']] = new $kinds[$row['kind']]['class']($db);
	}
	$object = $objects[$row['kind']];
	$object->id = $row['id'];
	$object->ref = $row['ref'];
	$object->status = $row['status'];
	$object->label = $row['label'];
	return $object->getNomUrl(1);
}

/**
 * Whether the user can validate a record of a kind
 *
 * @param	User	$user	User
 * @param	string	$kind	Kind (dolitraceReviewKinds())
 * @return	bool
 */
function dolitraceReviewCanValidate($user, $kind)
{
	$kinds = dolitraceReviewKinds();
	return isset($kinds[$kind]) && $user->hasRight('dolitrace', $kinds[$kind]['validate'][0], $kinds[$kind]['validate'][1]);
}

/**
 * Validation of a record from the list, with the checks of its card: right, farm visible, register not frozen by an
 * inspection, state ready or scheduled (a record to complete or with warnings is validated from its card, where the
 * warnings are confirmed)
 *
 * @param	DoliDB	$db		Database handler
 * @param	User	$user	User
 * @param	string	$key	Kind and id of the record: "operation_12"
 * @return	array{0:int,1:string}	1 validated, 0 skipped, -1 error; reference and reason, plain text
 */
function dolitraceReviewValidate($db, $user, $key)
{
	global $langs;

	$langs->loadLangs(array('dolitrace@dolitrace'));
	$kinds = dolitraceReviewKinds();
	if (!preg_match('/^([a-z]+)_(\d+)$/', (string) $key, $m) || !isset($kinds[$m[1]])) {
		return array(-1, $langs->transnoentities('ErrorBadParameters'));
	}
	$kind = $m[1];
	$def = $kinds[$kind];
	dol_include_once($def['file']);
	$record = new $def['class']($db);
	if ($record->fetch((int) $m[2]) <= 0) {
		return array(-1, $langs->transnoentities('ErrorRecordNotFound'));
	}
	$ref = (string) $record->ref;
	// Entity and farm of the record
	$socid = ($kind == 'treatment' ? (int) $record->fk_soc : 0);
	if ($kind != 'treatment' && (int) $record->fk_cropplan > 0) {
		$obj = $db->fetch_object($db->query("SELECT fk_soc FROM ".$db->prefix()."dolitrace_cropplan WHERE rowid = ".((int) $record->fk_cropplan)));
		$socid = ($obj ? (int) $obj->fk_soc : 0);
	}
	// The objects do not load the entity: read from the table
	$obj = $db->fetch_object($db->query("SELECT entity FROM ".$db->prefix().$record->table_element." WHERE rowid = ".((int) $record->id)));
	if (!$obj || !in_array((int) $obj->entity, array_map('intval', explode(',', getEntity($record->element))), true) || ($socid > 0 && !dolifarmUserCanSeeSoc($user, $socid))) {
		return array(-1, $ref.': '.$langs->transnoentities('ReviewForbidden'));
	}
	if (!dolitraceReviewCanValidate($user, $kind)) {
		return array(0, $ref.': '.$langs->transnoentities('ReviewNoRightValidate'));
	}
	if (dolitraceFrozenBy($record)) {
		return array(0, $ref.': '.$langs->transnoentities('ReviewFrozen'));
	}
	$st = dolitraceRecordState($db, $record);
	if (!in_array($st['code'], array('ready', 'planned'), true)) {
		return array(0, $ref.': '.$st['label'].' - '.$langs->transnoentities('ReviewOpenToValidate'));
	}
	if ($record->validate($user) <= 0) {
		return array(-1, $ref.': '.($record->error ?: implode(' ', (array) $record->errors) ?: $langs->transnoentities('Error')));
	}
	return array(1, (string) $record->ref);
}

/**
 * Url of the page of the records to check with some filters
 *
 * @param	array<string,mixed>	$params	socid, kind, state, search_sale
 * @return	string
 */
function dolitraceReviewUrl(array $params = array())
{
	$q = array_filter($params, static function ($v) {
		return $v !== '' && $v !== 0 && $v !== null;
	});
	return dol_buildpath('/dolitrace/dolitrace_review.php', 1).'?mainmenu=dolifarm&leftmenu=dolitrace'.(count($q) ? '&'.http_build_query($q) : '');
}
