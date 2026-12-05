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
 * \file    lib/dolitrace_need.lib.php
 * \ingroup dolitrace
 * \brief   Need of technical inputs of a production plan: product, dose per hectare and passes; the total follows the
 *          area of the plot. Compared with what the treatments and operations of the plan already used.
 *
 * A new plan takes the lines of the latest plan with the same crop (same farm first, then any farm of the entity), as
 * the harvested product does; they can be changed or copied from another plan. The need still to use enters the
 * expected stock (dolitrace_forecast.lib.php). The lines are data of doliTrace: nothing here moves the stock.
 */

dol_include_once('/dolitrace/lib/dolitrace_units.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_costs.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_treatment.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_forecast.lib.php');

/**
 * Area of a production plan in hectares (area conducted of the plot, or its total area)
 *
 * @param	DoliDB	$db			Database handler
 * @param	int		$planid		Production plan
 * @return	float				Hectares, 0 when unknown
 */
function dolitraceNeedPlanArea($db, $planid)
{
	return dolitraceCropPlanArea(dolitraceTreatmentCropPlan($db, (int) $planid));
}

/**
 * Lines of the need of a plan, with the totals: dose x passes x area, in the unit of the dose and of the product
 *
 * @param	DoliDB	$db			Database handler
 * @param	int		$planid		Production plan
 * @return	array<int,array<string,mixed>>	Lines
 */
function dolitraceNeedLines($db, $planid)
{
	$area = dolitraceNeedPlanArea($db, $planid);
	$lines = array();
	$sql = "SELECT n.rowid, n.rang, n.fk_product, n.dose_ha, n.dose_unit, n.passes, n.area_ha, n.note, p.ref, p.label, u.short_label as punit";
	$sql .= " FROM ".$db->prefix()."dolitrace_cropplan_need as n";
	$sql .= " LEFT JOIN ".$db->prefix()."product as p ON p.rowid = n.fk_product";
	$sql .= " LEFT JOIN ".$db->prefix()."c_units as u ON u.rowid = p.fk_unit";
	$sql .= " WHERE n.fk_cropplan = ".((int) $planid)." AND n.entity IN (".getEntity('dolitracecropplan').") ORDER BY n.rang, n.rowid";
	$resql = $db->query($sql);
	if (!$resql) {
		dol_syslog(__FUNCTION__.' '.$db->lasterror(), LOG_ERR);
		return $lines;
	}
	while ($obj = $db->fetch_object($resql)) {
		$lineare = ($obj->area_ha !== null && (float) $obj->area_ha > 0 ? (float) $obj->area_ha : $area);
		$punit = (string) $obj->punit;
		$unit = ((string) $obj->dose_unit !== '' ? (string) $obj->dose_unit : $punit);
		$total = (float) $obj->dose_ha * (float) $obj->passes * $lineare;
		$totalp = ($unit === '' || $punit === '' ? $total : dolitraceUnitConvert($db, $total, $unit, $punit));
		$lines[] = array(
			'id' => (int) $obj->rowid, 'rang' => (int) $obj->rang, 'product' => (int) $obj->fk_product, 'ref' => (string) $obj->ref, 'label' => (string) $obj->label,
			'dose' => (float) $obj->dose_ha, 'unit' => $unit, 'dose_unit' => (string) $obj->dose_unit, 'passes' => (float) $obj->passes,
			'area' => $lineare, 'area_set' => ($obj->area_ha !== null && (float) $obj->area_ha > 0), 'note' => (string) $obj->note,
			'total' => $total, 'total_product' => $totalp, 'product_unit' => $punit,
		);
	}
	return $lines;
}

/**
 * Products already used by the plan, in the unit of the product: records of plant protection and fertilization (share of
 * the plan of each record, by treated hectares) and operations (seeds, fertilizers)
 *
 * @param	DoliDB	$db			Database handler
 * @param	int		$planid		Production plan
 * @return	array<int,array{done:float,draft:float}>	Product => validated and draft quantities
 */
function dolitraceNeedUsed($db, $planid)
{
	$prefix = $db->prefix();
	$planid = (int) $planid;
	$out = array();
	$addqty = function ($productid, $qty, $status) use (&$out) {
		if (!isset($out[$productid])) {
			$out[$productid] = array('done' => 0.0, 'draft' => 0.0);
		}
		$out[$productid][$status == 1 ? 'done' : 'draft'] += $qty;
	};
	// Share of each record that belongs to the plan: treated hectares, or number of areas when they have no hectares
	$sql = "SELECT t.rowid, t.status,";
	$sql .= " SUM(CASE WHEN tt.fk_cropplan = ".$planid." AND tt.treated_unit = 'HA' THEN tt.treated_qty WHEN tt.fk_cropplan = ".$planid." AND tt.treated_unit = 'M2' THEN tt.treated_qty / 10000 ELSE 0 END) as area_plan,";
	$sql .= " SUM(CASE WHEN tt.treated_unit = 'HA' THEN tt.treated_qty WHEN tt.treated_unit = 'M2' THEN tt.treated_qty / 10000 ELSE 0 END) as area_all,";
	$sql .= " SUM(CASE WHEN tt.fk_cropplan = ".$planid." THEN 1 ELSE 0 END) as nb_plan, COUNT(tt.rowid) as nb_all";
	$sql .= " FROM ".$prefix."dolitrace_treatment as t INNER JOIN ".$prefix."dolitrace_treatment_target as tt ON tt.fk_treatment = t.rowid";
	$sql .= " WHERE t.entity IN (".getEntity('dolitracetreatment').") AND t.status IN (0, 1)";
	$sql .= " AND t.rowid IN (SELECT fk_treatment FROM ".$prefix."dolitrace_treatment_target WHERE fk_cropplan = ".$planid.")";
	$sql .= " GROUP BY t.rowid, t.status";
	$shares = array();
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$share = ((float) $obj->area_all > 0 ? (float) $obj->area_plan / (float) $obj->area_all : ((int) $obj->nb_all > 0 ? (int) $obj->nb_plan / (int) $obj->nb_all : 1));
		$shares[(int) $obj->rowid] = array($share, (int) $obj->status);
	}
	if ($shares) {
		$sql = "SELECT tp.fk_treatment, tp.fk_product, tp.qty_total, tp.qty_unit, u.short_label as punit FROM ".$prefix."dolitrace_treatment_product as tp";
		$sql .= " INNER JOIN ".$prefix."product as p ON p.rowid = tp.fk_product LEFT JOIN ".$prefix."c_units as u ON u.rowid = p.fk_unit";
		$sql .= " WHERE tp.fk_product > 0 AND tp.qty_total > 0 AND tp.fk_treatment IN (".$db->sanitize(implode(',', array_keys($shares))).")";
		$resql = $db->query($sql);
		while ($resql && ($obj = $db->fetch_object($resql))) {
			$qty = (float) $obj->qty_total;
			if ((string) $obj->qty_unit !== '' && (string) $obj->punit !== '') {
				$converted = dolitraceUnitConvert($db, $qty, (string) $obj->qty_unit, (string) $obj->punit);
				$qty = ($converted === null ? $qty : $converted);
			}
			$share = $shares[(int) $obj->fk_treatment];
			$addqty((int) $obj->fk_product, $qty * $share[0], $share[1]);
		}
	}
	// Operations of the plan with a product (quantity in the unit of the product)
	$sql = "SELECT fk_product, status, SUM(qty_used) as qty FROM ".$prefix."dolitrace_operation";
	$sql .= " WHERE fk_cropplan = ".$planid." AND fk_product > 0 AND qty_used > 0 AND status IN (0, 1) AND entity IN (".getEntity('dolitraceoperation').")";
	$sql .= " GROUP BY fk_product, status";
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$addqty((int) $obj->fk_product, (float) $obj->qty, (int) $obj->status);
	}
	return $out;
}

/**
 * Need of a plan by product: total, used (validated and draft), still to use, in the unit of the product
 *
 * @param	DoliDB	$db			Database handler
 * @param	int		$planid		Production plan
 * @return	array<int,array{need:float,done:float,draft:float,left:float,unit:string,unconverted:bool}>
 */
function dolitraceNeedByProduct($db, $planid)
{
	$out = array();
	foreach (dolitraceNeedLines($db, $planid) as $line) {
		if ($line['product'] <= 0) {
			continue;
		}
		$pid = $line['product'];
		if (!isset($out[$pid])) {
			$out[$pid] = array('need' => 0.0, 'done' => 0.0, 'draft' => 0.0, 'left' => 0.0, 'unit' => $line['product_unit'], 'unconverted' => false);
		}
		if ($line['total_product'] === null) {
			$out[$pid]['unconverted'] = true;	// Dose in a unit that cannot become the one of the product (e.g. l for kg)
		} else {
			$out[$pid]['need'] += $line['total_product'];
		}
	}
	if ($out) {
		foreach (dolitraceNeedUsed($db, $planid) as $pid => $used) {
			if (isset($out[$pid])) {
				$out[$pid]['done'] = $used['done'];
				$out[$pid]['draft'] = $used['draft'];
			}
		}
		foreach ($out as $pid => $row) {
			$out[$pid]['left'] = max(0.0, $row['need'] - $row['done'] - $row['draft']);
		}
	}
	return $out;
}

/**
 * Plan whose need a new plan takes: the latest with the same crop and some lines, of the same farm first
 *
 * @param	DoliDB	$db			Database handler
 * @param	int		$cropid		Crop
 * @param	int		$socid		Farm
 * @param	int		$exclude	Plan left out (the new one)
 * @return	int					Plan, 0 if none
 */
function dolitraceNeedSourcePlan($db, $cropid, $socid, $exclude = 0)
{
	if ((int) $cropid <= 0) {
		return 0;
	}
	$sql = "SELECT c.rowid FROM ".$db->prefix()."dolitrace_cropplan as c";
	$sql .= " WHERE c.entity IN (".getEntity('dolitracecropplan').") AND c.fk_crop = ".((int) $cropid)." AND c.rowid <> ".((int) $exclude)." AND c.status <> 9";
	$sql .= " AND EXISTS (SELECT 1 FROM ".$db->prefix()."dolitrace_cropplan_need as n WHERE n.fk_cropplan = c.rowid)".dolitraceForecastRestrict($db, 'c.fk_soc');
	$sql .= " ORDER BY CASE WHEN c.fk_soc = ".((int) $socid)." THEN 0 ELSE 1 END, c.date_start DESC, c.rowid DESC";
	$sql .= $db->plimit(1);
	$resql = $db->query($sql);
	$obj = ($resql ? $db->fetch_object($resql) : null);
	return ($obj ? (int) $obj->rowid : 0);
}

/**
 * Copy the lines of the need of a plan into another one (the area of the lines is left to the plot of the new plan)
 *
 * @param	DoliDB	$db			Database handler
 * @param	User	$user		User
 * @param	int		$fromid		Plan copied
 * @param	int		$toid		Plan that receives the lines
 * @param	bool	$replace	Remove the lines of $toid first
 * @return	int					Lines copied, <0 if KO
 */
function dolitraceNeedCopy($db, $user, $fromid, $toid, $replace = false)
{
	$prefix = $db->prefix();
	$db->begin();
	if ($replace && !$db->query("DELETE FROM ".$prefix."dolitrace_cropplan_need WHERE fk_cropplan = ".((int) $toid))) {
		$db->rollback();
		return -1;
	}
	$rang = 0;
	$resql = $db->query("SELECT MAX(rang) as rang FROM ".$prefix."dolitrace_cropplan_need WHERE fk_cropplan = ".((int) $toid));
	if ($resql && ($obj = $db->fetch_object($resql))) {
		$rang = (int) $obj->rang;
	}
	$sql = "INSERT INTO ".$prefix."dolitrace_cropplan_need (entity, fk_cropplan, rang, fk_product, dose_ha, dose_unit, passes, area_ha, note, date_creation, fk_user_creat)";
	$sql .= " SELECT entity, ".((int) $toid).", rang + ".$rang.", fk_product, dose_ha, dose_unit, passes, NULL, note, '".$db->idate(dol_now())."', ".((int) $user->id);
	$sql .= " FROM ".$prefix."dolitrace_cropplan_need WHERE fk_cropplan = ".((int) $fromid)." AND entity IN (".getEntity('dolitracecropplan').") ORDER BY rang, rowid";
	$resql = $db->query($sql);
	if (!$resql) {
		dol_syslog(__FUNCTION__.' '.$db->lasterror(), LOG_ERR);
		$db->rollback();
		return -1;
	}
	$nb = (int) $db->affected_rows($resql);
	$db->commit();
	return $nb;
}

/**
 * Warnings on the plant protection products of the need: revoked, suspended or with the authorisation expired at the
 * date (catalogue of the Ministry of Health in doliFarm)
 *
 * @param	DoliDB		$db			Database handler
 * @param	int[]		$productids	Products
 * @param	int			$date		Date of the check
 * @return	array<int,string>		Product => warning
 */
function dolitraceNeedProductWarnings($db, $productids, $date)
{
	global $langs;

	$out = array();
	$ids = array_filter(array_map('intval', $productids));
	if (empty($ids) || !isModEnabled('dolifarm')) {
		return $out;
	}
	$sql = "SELECT a.fk_product, a.label, a.admin_status, a.date_revocation, a.auth_expiration_date FROM ".$db->prefix()."dolifarm_agrodrug as a";
	$sql .= " WHERE a.fk_product IN (".$db->sanitize(implode(',', array_unique($ids))).") AND a.entity IN (".getEntity('dolifarmagrodrug').")";
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$status = strtolower(trim((string) $obj->admin_status));
		$revoked = $db->jdate($obj->date_revocation);
		$authend = $db->jdate($obj->auth_expiration_date);
		if (str_starts_with($status, 'revocat') && (empty($revoked) || $revoked <= $date)) {
			$out[(int) $obj->fk_product] = $langs->trans('WarningTreatmentRevoked', $obj->label, $revoked ? dol_print_date($revoked, 'day') : '-');
		} elseif (str_starts_with($status, 'sospes')) {
			$out[(int) $obj->fk_product] = $langs->trans('WarningTreatmentSuspended', $obj->label);
		} elseif (!empty($authend) && $authend < $date) {
			$out[(int) $obj->fk_product] = $langs->trans('WarningTreatmentAuthExpired', $obj->label, dol_print_date($authend, 'day'));
		}
	}
	return $out;
}

/**
 * Warehouses of the technical inputs of a farm: the one of its farm dossier and its sub-warehouses
 *
 * @param	DoliDB	$db		Database handler
 * @param	int		$socid	Farm
 * @return	int[]			Warehouses, empty when the dossier has none (then the stock of all the warehouses counts)
 */
function dolitraceNeedFarmWarehouses($db, $socid)
{
	$out = array();
	if (!isModEnabled('dolifarm') || (int) $socid <= 0) {
		return $out;
	}
	$sql = "SELECT d.fk_warehouse_inputs FROM ".$db->prefix()."dolifarm_farmdossier as d";
	$sql .= " WHERE d.fk_soc = ".((int) $socid)." AND d.status IN (0, 1) AND d.fk_warehouse_inputs > 0";
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$out[(int) $obj->fk_warehouse_inputs] = (int) $obj->fk_warehouse_inputs;
	}
	// Sub-warehouses, a few levels down
	for ($level = 0; $level < 5 && $out; $level++) {
		$resql = $db->query("SELECT rowid FROM ".$db->prefix()."entrepot WHERE fk_parent IN (".$db->sanitize(implode(',', $out)).") AND rowid NOT IN (".$db->sanitize(implode(',', $out)).")");
		$found = 0;
		while ($resql && ($obj = $db->fetch_object($resql))) {
			$out[(int) $obj->rowid] = (int) $obj->rowid;
			$found++;
		}
		if (!$found) {
			break;
		}
	}
	return array_values($out);
}

/**
 * Availability of the need of a plan: stock in the warehouses of the farm, what all the plans in progress of the farm
 * still need and what is missing (the stock is shared by the plans of the farm)
 *
 * @param	DoliDB				$db		Database handler
 * @param	DoliTraceCropplan	$plan	Production plan
 * @return	array{rows:array<int,array<string,mixed>>,warehouses:int[]}	Product => need of the plan (dolitraceNeedByProduct()) plus stock, left_farm, missing
 */
function dolitraceNeedAvailability($db, $plan)
{
	$rows = dolitraceNeedByProduct($db, (int) $plan->id);
	$warehouses = dolitraceNeedFarmWarehouses($db, (int) $plan->fk_soc);
	if (empty($rows)) {
		return array('rows' => $rows, 'warehouses' => $warehouses);
	}
	$ids = array_keys($rows);
	// Stock of today
	$stock = array_fill_keys($ids, 0.0);
	$sql = "SELECT ps.fk_product, SUM(ps.reel) as qty FROM ".$db->prefix()."product_stock as ps INNER JOIN ".$db->prefix()."entrepot as e ON e.rowid = ps.fk_entrepot";
	$sql .= " WHERE ps.fk_product IN (".$db->sanitize(implode(',', $ids)).") AND e.entity IN (".getEntity('stock').") AND e.statut > 0";
	if ($warehouses) {
		$sql .= " AND ps.fk_entrepot IN (".$db->sanitize(implode(',', $warehouses)).")";
	}
	$sql .= " GROUP BY ps.fk_product";
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$stock[(int) $obj->fk_product] = (float) $obj->qty;
	}
	// Still to use by the plans in progress of the same farm (this one included, also when it is still a draft)
	$leftfarm = array_fill_keys($ids, 0.0);
	$sql = "SELECT c.rowid FROM ".$db->prefix()."dolitrace_cropplan as c";
	$sql .= " WHERE c.fk_soc = ".((int) $plan->fk_soc)." AND c.status = 1 AND c.rowid <> ".((int) $plan->id)." AND c.entity IN (".getEntity('dolitracecropplan').")";
	$sql .= " AND EXISTS (SELECT 1 FROM ".$db->prefix()."dolitrace_cropplan_need as n WHERE n.fk_cropplan = c.rowid AND n.fk_product IN (".$db->sanitize(implode(',', $ids))."))";
	$resql = $db->query($sql);
	$others = array();
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$others[] = (int) $obj->rowid;
	}
	foreach ($others as $otherid) {
		foreach (dolitraceNeedByProduct($db, $otherid) as $pid => $row) {
			if (isset($leftfarm[$pid])) {
				$leftfarm[$pid] += $row['left'];
			}
		}
	}
	foreach ($rows as $pid => $row) {
		$rows[$pid]['stock'] = $stock[$pid];
		$rows[$pid]['left_farm'] = $leftfarm[$pid] + $row['left'];
		$rows[$pid]['missing'] = max(0.0, $rows[$pid]['left_farm'] - max(0.0, $stock[$pid]));
	}
	return array('rows' => $rows, 'warehouses' => $warehouses);
}

/**
 * Stock of the season for the dashboard: harvests still to come of the plans in progress, technical inputs missing in
 * the warehouses of the farms (need still to use of all their plans in progress less the stock) and plans whose
 * harvest cannot enter the expected stock (no harvested product)
 *
 * @param	DoliDB	$db		Database handler
 * @param	int		$socid	Only this farm (0: all the farms the user can see)
 * @return	array{harvests:array<int,array<string,mixed>>,missing:array<int,array<string,mixed>>,noproduct:array<int,string>}
 */
function dolitraceSeasonStock($db, $socid = 0)
{
	$out = array('harvests' => array(), 'missing' => array(), 'noproduct' => array());
	$prefix = $db->prefix();
	$sql = "SELECT c.rowid, c.ref, c.fk_soc FROM ".$prefix."dolitrace_cropplan as c";
	$sql .= " WHERE c.status = 1 AND c.entity IN (".getEntity('dolitracecropplan').")".dolitraceForecastRestrict($db, 'c.fk_soc');
	if ((int) $socid > 0) {
		$sql .= " AND c.fk_soc = ".((int) $socid);
	}
	$plans = array();
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$plans[(int) $obj->rowid] = $obj;
	}
	if (empty($plans)) {
		return $out;
	}

	// Harvests still to come (expected stock of doliTrace, entries of the plans above)
	foreach (dolitraceStockForecast($db) as $productid => $items) {
		foreach ($items as $item) {
			if ($item['kind'] == 'harvest' && isset($plans[$item['id']])) {
				$out['harvests'][] = array('product' => (int) $productid, 'plan' => $item['id'], 'ref' => $item['ref'], 'url' => $item['url'], 'qty' => $item['qty'], 'unit' => $item['unit'], 'date' => $item['date']);
			}
		}
	}
	usort($out['harvests'], static function ($a, $b) {
		return ((int) $a['date'] <=> (int) $b['date']);
	});

	// Technical inputs missing: by farm and product
	$left = array();	// farm => product => array(qty, unit, plans)
	foreach ($plans as $planid => $plan) {
		foreach (dolitraceNeedByProduct($db, $planid) as $productid => $row) {
			if ($row['left'] <= 0) {
				continue;
			}
			$socplan = (int) $plan->fk_soc;
			if (!isset($left[$socplan][$productid])) {
				$left[$socplan][$productid] = array('qty' => 0.0, 'unit' => $row['unit'], 'plans' => array());
			}
			$left[$socplan][$productid]['qty'] += $row['left'];
			$left[$socplan][$productid]['plans'][$planid] = (string) $plan->ref;
		}
	}
	foreach ($left as $socplan => $products) {
		$warehouses = dolitraceNeedFarmWarehouses($db, $socplan);
		$sql = "SELECT ps.fk_product, SUM(ps.reel) as qty FROM ".$prefix."product_stock as ps INNER JOIN ".$prefix."entrepot as e ON e.rowid = ps.fk_entrepot";
		$sql .= " WHERE ps.fk_product IN (".$db->sanitize(implode(',', array_keys($products))).") AND e.entity IN (".getEntity('stock').") AND e.statut > 0";
		if ($warehouses) {
			$sql .= " AND ps.fk_entrepot IN (".$db->sanitize(implode(',', $warehouses)).")";
		}
		$sql .= " GROUP BY ps.fk_product";
		$stock = array();
		$resql = $db->query($sql);
		while ($resql && ($obj = $db->fetch_object($resql))) {
			$stock[(int) $obj->fk_product] = (float) $obj->qty;
		}
		foreach ($products as $productid => $row) {
			$have = max(0.0, $stock[$productid] ?? 0.0);
			if ($row['qty'] > $have + 1e-9) {
				$out['missing'][] = array('soc' => $socplan, 'product' => $productid, 'need' => $row['qty'], 'stock' => $have, 'missing' => $row['qty'] - $have, 'unit' => $row['unit'], 'plans' => $row['plans']);
			}
		}
	}

	// Plans with an estimate and no harvested product
	foreach (dolitraceForecastPlansWithoutProduct($db) as $planid => $ref) {
		if (isset($plans[$planid])) {
			$out['noproduct'][$planid] = $ref;
		}
	}
	return $out;
}
