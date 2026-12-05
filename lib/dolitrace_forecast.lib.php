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
 * \file    lib/dolitrace_forecast.lib.php
 * \ingroup dolitrace
 * \brief   Expected stock from doliTrace: harvests still to come of the production plans (estimate less the validated
 *          harvests) and products of the treatments and operations still in draft (not yet taken out of the stock)
 *
 * Read only: nothing here moves the stock. Used by the column "Expected" of "Stock and lots" of doliDesk (hook of
 * doliFarm) and by the pages of doliTrace. Quantities are in the unit of the product when a conversion is possible
 * (weights with weights, volumes with volumes), otherwise as they are.
 */

dol_include_once('/dolitrace/lib/dolitrace_units.lib.php');

/**
 * Restriction to the farms the user can see: rule of doliFarm (managed farms, sales representatives)
 *
 * @param	DoliDB	$db		Database handler
 * @param	string	$field	Field of the farm (third party)
 * @return	string			SQL
 */
function dolitraceForecastRestrict($db, $field)
{
	global $user;

	// The rule of doliFarm: only the managed farms (all in multi-farm mode, the own farm otherwise) and, for a sales
	// representative, his farms
	if (dol_include_once('/dolifarm/lib/dolifarm_access.lib.php') && function_exists('dolifarmSqlSocFilter')) {
		return dolifarmSqlSocFilter($user, $field);
	}
	if ($user->hasRight('societe', 'client', 'voir')) {
		return '';
	}
	return " AND ".$field." IN (SELECT sc.fk_soc FROM ".$db->prefix()."societe_commerciaux as sc WHERE sc.fk_user = ".((int) $user->id).")";
}

/**
 * Short label of the unit of the products
 *
 * @param	DoliDB		$db			Database handler
 * @param	int[]		$productids	Products
 * @return	array<int,string>		Product => short label of its unit ('' when none)
 */
function dolitraceForecastProductUnits($db, $productids)
{
	$out = array();
	$ids = array_filter(array_map('intval', $productids));
	if (empty($ids)) {
		return $out;
	}
	$sql = "SELECT p.rowid, u.short_label FROM ".$db->prefix()."product as p LEFT JOIN ".$db->prefix()."c_units as u ON u.rowid = p.fk_unit";
	$sql .= " WHERE p.rowid IN (".$db->sanitize(implode(',', array_unique($ids))).")";
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$out[(int) $obj->rowid] = (string) $obj->short_label;
	}
	return $out;
}

/**
 * Expected entries and exits of stock from doliTrace, by product
 *
 * - entries: production plans validated (not closed) with an estimate: estimate less the validated harvests, product
 *   of the plan or, when missing, of its last harvest; date: end of the plan
 * - exits: products of the treatments and of the operations (seeds, fertilizers) in draft; date: date of the draft;
 *   need of technical inputs of the validated plans still to use (need less records and operations); date: end of the plan
 *
 * @param	DoliDB		$db			Database handler
 * @param	int[]		$productids	Only these products (empty: all)
 * @return	array<int,array<int,array{kind:string,id:int,ref:string,url:string,qty:float,date:int,unit:string}>>	Product => items (qty with sign)
 */
function dolitraceStockForecast($db, $productids = array())
{
	global $user;

	$out = array();
	$prefix = $db->prefix();
	$ids = array_filter(array_map('intval', (array) $productids));
	$only = function ($field) use ($db, $ids) {
		return ($ids ? " AND ".$field." IN (".$db->sanitize(implode(',', array_unique($ids))).")" : '');
	};
	$items = array();

	// Harvests still to come of the production plans
	if ($user->hasRight('dolitrace', 'dolitracecropplan', 'read')) {
		$sql = "SELECT c.rowid, c.ref, c.estimated_yield, c.yield_unit, c.date_end,";
		$sql .= " COALESCE(NULLIF(c.fk_output_product, 0), (SELECT h2.fk_product_out FROM ".$prefix."dolitrace_harvest as h2 WHERE h2.fk_cropplan = c.rowid AND h2.fk_product_out > 0 ORDER BY h2.date_harvest DESC, h2.rowid DESC LIMIT 1)) as fk_product";
		$sql .= " FROM ".$prefix."dolitrace_cropplan as c";
		$sql .= " WHERE c.status = 1 AND c.estimated_yield > 0 AND c.entity IN (".getEntity('dolitracecropplan').")".dolitraceForecastRestrict($db, 'c.fk_soc');
		$resql = $db->query($sql);
		$plans = array();
		while ($resql && ($obj = $db->fetch_object($resql))) {
			if ((int) $obj->fk_product > 0 && (!$ids || in_array((int) $obj->fk_product, $ids, true))) {
				$plans[(int) $obj->rowid] = $obj;
			}
		}
		$harvested = array();
		if ($plans) {
			$sql = "SELECT fk_cropplan, qty_harvested, qty_unit FROM ".$prefix."dolitrace_harvest";
			$sql .= " WHERE status = 1 AND fk_cropplan IN (".$db->sanitize(implode(',', array_keys($plans))).")";
			$resql = $db->query($sql);
			while ($resql && ($obj = $db->fetch_object($resql))) {
				$harvested[(int) $obj->fk_cropplan][] = array((float) $obj->qty_harvested, (string) $obj->qty_unit);
			}
		}
		foreach ($plans as $planid => $plan) {
			$unit = ((string) $plan->yield_unit !== '' ? (string) $plan->yield_unit : 'q');
			$left = (float) $plan->estimated_yield;
			foreach ($harvested[$planid] ?? array() as $row) {
				$qty = dolitraceUnitConvert($db, $row[0], ($row[1] !== '' ? $row[1] : $unit), $unit);
				$left -= ($qty === null ? $row[0] : $qty);
			}
			if ($left > 0) {
				$items[] = array('product' => (int) $plan->fk_product, 'kind' => 'harvest', 'id' => $planid, 'ref' => (string) $plan->ref, 'url' => dol_buildpath('/dolitrace/dolitracecropplan_card.php', 1).'?id='.$planid, 'qty' => $left, 'unit' => $unit, 'date' => (int) $db->jdate($plan->date_end));
			}
		}
	}

	// Need of technical inputs of the production plans still to use (need less records and operations, also in draft)
	if ($user->hasRight('dolitrace', 'dolitracecropplan', 'read')) {
		dol_include_once('/dolitrace/lib/dolitrace_need.lib.php');
		$sql = "SELECT c.rowid, c.ref, c.date_end FROM ".$prefix."dolitrace_cropplan as c";
		$sql .= " WHERE c.status = 1 AND c.entity IN (".getEntity('dolitracecropplan').")".dolitraceForecastRestrict($db, 'c.fk_soc');
		$sql .= " AND EXISTS (SELECT 1 FROM ".$prefix."dolitrace_cropplan_need as n WHERE n.fk_cropplan = c.rowid".$only('n.fk_product').")";
		$resql = $db->query($sql);
		$plans = array();
		while ($resql && ($obj = $db->fetch_object($resql))) {
			$plans[] = $obj;
		}
		foreach ($plans as $plan) {
			foreach (dolitraceNeedByProduct($db, (int) $plan->rowid) as $productid => $row) {
				if ($row['left'] > 0 && (!$ids || in_array((int) $productid, $ids, true))) {
					$items[] = array('product' => (int) $productid, 'kind' => 'need', 'id' => (int) $plan->rowid, 'ref' => (string) $plan->ref, 'url' => dol_buildpath('/dolitrace/dolitracecropplan_needs.php', 1).'?id='.((int) $plan->rowid), 'qty' => -$row['left'], 'unit' => '', 'date' => (int) $db->jdate($plan->date_end));
				}
			}
		}
	}

	// Products of the treatments in draft
	if ($user->hasRight('dolitrace', 'dolitracetreatment', 'read')) {
		$sql = "SELECT t.rowid, t.ref, t.date_start, tp.fk_product, tp.qty_total, tp.qty_unit";
		$sql .= " FROM ".$prefix."dolitrace_treatment_product as tp INNER JOIN ".$prefix."dolitrace_treatment as t ON t.rowid = tp.fk_treatment";
		$sql .= " WHERE t.status = 0 AND tp.fk_product > 0 AND tp.qty_total > 0 AND t.entity IN (".getEntity('dolitracetreatment').")";
		$sql .= $only('tp.fk_product').dolitraceForecastRestrict($db, 't.fk_soc');
		$resql = $db->query($sql);
		while ($resql && ($obj = $db->fetch_object($resql))) {
			$items[] = array('product' => (int) $obj->fk_product, 'kind' => 'treatment', 'id' => (int) $obj->rowid, 'ref' => (string) $obj->ref, 'url' => dol_buildpath('/dolitrace/dolitracetreatment_card.php', 1).'?id='.((int) $obj->rowid), 'qty' => -(float) $obj->qty_total, 'unit' => (string) $obj->qty_unit, 'date' => (int) $db->jdate($obj->date_start));
		}
	}

	// Products of the operations in draft (seeds, fertilizers): in the unit of the product
	if ($user->hasRight('dolitrace', 'dolitraceoperation', 'read')) {
		$sql = "SELECT o.rowid, o.ref, o.date_op, o.fk_product, o.qty_used FROM ".$prefix."dolitrace_operation as o";
		$sql .= " INNER JOIN ".$prefix."dolitrace_cropplan as c ON c.rowid = o.fk_cropplan";
		$sql .= " WHERE o.status = 0 AND o.fk_product > 0 AND o.qty_used > 0 AND o.entity IN (".getEntity('dolitraceoperation').")";
		$sql .= $only('o.fk_product').dolitraceForecastRestrict($db, 'c.fk_soc');
		$resql = $db->query($sql);
		if (!$resql) {
			dol_syslog(__FUNCTION__.' '.$db->lasterror(), LOG_ERR);
		}
		while ($resql && ($obj = $db->fetch_object($resql))) {
			$items[] = array('product' => (int) $obj->fk_product, 'kind' => 'operation', 'id' => (int) $obj->rowid, 'ref' => (string) $obj->ref, 'url' => dol_buildpath('/dolitrace/dolitraceoperation_card.php', 1).'?id='.((int) $obj->rowid), 'qty' => -(float) $obj->qty_used, 'unit' => '', 'date' => (int) $db->jdate($obj->date_op));
		}
	}

	// Quantities in the unit of the product
	$units = dolitraceForecastProductUnits($db, array_column($items, 'product'));
	foreach ($items as $item) {
		$productunit = (string) ($units[$item['product']] ?? '');
		if ($item['unit'] !== '' && $productunit !== '') {
			$qty = dolitraceUnitConvert($db, $item['qty'], $item['unit'], $productunit);
			if ($qty !== null) {
				$item['qty'] = $qty;
				$item['unit'] = $productunit;
			}
		}
		$productid = $item['product'];
		unset($item['product']);
		$out[$productid][] = $item;
	}
	return $out;
}

/**
 * Production plans validated with an estimate whose harvest cannot enter the expected stock: no product of the harvest
 *
 * @param	DoliDB	$db		Database handler
 * @return	array<int,string>	Plan => reference
 */
function dolitraceForecastPlansWithoutProduct($db)
{
	$out = array();
	$prefix = $db->prefix();
	$sql = "SELECT c.rowid, c.ref FROM ".$prefix."dolitrace_cropplan as c";
	$sql .= " WHERE c.status = 1 AND c.estimated_yield > 0 AND (c.fk_output_product IS NULL OR c.fk_output_product = 0)";
	$sql .= " AND NOT EXISTS (SELECT 1 FROM ".$prefix."dolitrace_harvest as h WHERE h.fk_cropplan = c.rowid AND h.fk_product_out > 0)";
	$sql .= " AND c.entity IN (".getEntity('dolitracecropplan').")".dolitraceForecastRestrict($db, 'c.fk_soc')." ORDER BY c.ref";
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$out[(int) $obj->rowid] = (string) $obj->ref;
	}
	return $out;
}
