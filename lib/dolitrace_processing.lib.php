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
 * \file    dolitrace/lib/dolitrace_processing.lib.php
 * \ingroup dolitrace
 * \brief   Processing of the harvests with the manufacturing orders of Dolibarr (module MRP, audit 01 phase 5):
 *          yield of the order (finished product on the raw material of harvest) against the expected yield of the
 *          product, lot of the finished product proposed from the lot of harvest consumed, with its organic status.
 *          Read only: the stock is moved by the manufacturing order of Dolibarr.
 */

dol_include_once('/dolitrace/class/dolitraceharvest.class.php');
dol_include_once('/dolitrace/lib/dolitrace_units.lib.php');

/** Extra field of the product: expected yield, units of finished product for 100 units of raw material */
const DOLITRACE_YIELD_FIELD = 'dolitrace_yield_expected';

/** Deviation from the expected yield that gives a warning (0.20 = 20%) */
const DOLITRACE_YIELD_TOLERANCE = 0.20;

/**
 * Products that are harvested (raw material of harvest) among some products
 *
 * @param	DoliDB	$db			Database handler
 * @param	int[]	$productids	Products
 * @return	array<int,int>		Ids of the harvested products
 */
function dolitraceHarvestedProducts($db, array $productids)
{
	$productids = array_filter(array_map('intval', $productids));
	if (empty($productids)) {
		return array();
	}
	$res = array();
	$resql = $db->query("SELECT DISTINCT h.fk_product_out FROM ".$db->prefix()."dolitrace_harvest as h WHERE h.fk_product_out IN (".implode(',', $productids).") AND h.entity IN (".getEntity('dolitraceharvest').")");
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$res[(int) $obj->fk_product_out] = (int) $obj->fk_product_out;
	}
	return $res;
}

/**
 * Yield of a manufacturing order: finished product (product of the order) on the raw material of harvest consumed
 *
 * The raw materials of harvest are summed in the unit of the first one planned in the order (the unit of the expected
 * yield): each consumed line in the unit of the line, otherwise of its product, converted between weights or between
 * volumes (kg, q, t; L, hl). The lines in a unit that cannot be converted (kg and L, crates...) are left out of the
 * yield and listed. A line without unit is taken in the reference unit.
 *
 * @param	DoliDB		$db		Database handler
 * @param	Mo			$mo		Manufacturing order
 * @return	?array{raw:float,produced:float,real:?float,expected:?float,deviation:?float,warning:bool,rawunit:string,unit:string,excluded:array<string,float>}	Null when no raw material of harvest is in the order
 */
function dolitraceMoYield($db, $mo)
{
	require_once __DIR__.'/dolitrace_units.lib.php';
	$lines = array();
	$sql = "SELECT mp.fk_product, mp.role, mp.position, mp.qty, mp.fk_unit, p.fk_unit as product_unit FROM ".$db->prefix()."mrp_production as mp";
	$sql .= " LEFT JOIN ".$db->prefix()."product as p ON p.rowid = mp.fk_product";
	$sql .= " WHERE mp.fk_mo = ".((int) $mo->id)." AND mp.role IN ('toconsume', 'consumed', 'produced') ORDER BY mp.position, mp.rowid";
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$obj->unit = dolitraceUnitFromId($db, (int) ($obj->fk_unit > 0 ? $obj->fk_unit : $obj->product_unit));
		$lines[] = $obj;
	}
	$harvested = dolitraceHarvestedProducts($db, array_map(function ($obj) {
		return (int) $obj->fk_product;
	}, $lines));
	if (empty($harvested)) {
		return null;
	}
	// Reference: first raw material of harvest planned, otherwise first consumed
	$ref = null;
	foreach (array('toconsume', 'consumed') as $role) {
		foreach ($lines as $obj) {
			if ($ref === null && $obj->role == $role && isset($harvested[(int) $obj->fk_product])) {
				$ref = $obj;
			}
		}
	}
	$rawunit = ($ref !== null ? $ref->unit : dolitraceProductUnit($db, (int) reset($harvested)));
	$raw = 0.0;
	$produced = 0.0;
	$excluded = array();
	foreach ($lines as $obj) {
		if ($obj->role == 'consumed' && isset($harvested[(int) $obj->fk_product])) {
			$qty = ($obj->unit === '' || $rawunit === '' ? (float) $obj->qty : dolitraceUnitConvert($db, (float) $obj->qty, $obj->unit, $rawunit));
			if ($qty === null) {
				$excluded[$obj->unit] = ($excluded[$obj->unit] ?? 0.0) + (float) $obj->qty;
			} else {
				$raw += $qty;
			}
		}
		if ($obj->role == 'produced' && (int) $obj->fk_product == (int) $mo->fk_product) {
			$produced += (float) $obj->qty;
		}
	}
	$expected = null;
	$resql = $db->query("SELECT ".DOLITRACE_YIELD_FIELD." as y FROM ".$db->prefix()."product_extrafields WHERE fk_object = ".((int) $mo->fk_product));
	if ($resql && ($obj = $db->fetch_object($resql)) && (float) $obj->y > 0) {
		$expected = (float) $obj->y;
	}
	$real = ($raw > 0 && $produced > 0 ? $produced / $raw * 100 : null);
	$deviation = ($real !== null && $expected ? ($real - $expected) / $expected : null);
	return array(
		'raw' => $raw, 'produced' => $produced, 'real' => $real, 'expected' => $expected, 'deviation' => $deviation,
		'warning' => ($deviation !== null && abs($deviation) > DOLITRACE_YIELD_TOLERANCE),
		'rawunit' => $rawunit, 'unit' => dolitraceProductUnit($db, (int) $mo->fk_product), 'excluded' => $excluded,
	);
}

/**
 * Html of the yield, for the card of the manufacturing order
 *
 * @param	array<string,mixed>		$yield	Result of dolitraceMoYield()
 * @param	Translate				$langs	Languages
 * @return	string
 */
function dolitraceMoYieldHtml(array $yield, $langs)
{
	$num = function ($value) use ($langs) {
		return price($value, 0, $langs, 0, 0, 2);
	};
	$units = ($yield['unit'] !== '' ? $yield['unit'].' ' : '').$langs->trans('YieldPer100', $yield['rawunit']);
	if ($yield['real'] === null) {
		$html = '<span class="opacitymedium">'.$langs->trans('YieldNotYet').'</span>';
	} else {
		$html = '<strong>'.$num($yield['real']).'</strong> '.dol_escape_htmltag($units);
		$html .= ' <span class="opacitymedium">('.$num($yield['produced']).' / '.$num($yield['raw']).')</span>';
	}
	if (!empty($yield['excluded'])) {
		$left = array();
		foreach ($yield['excluded'] as $unit => $qty) {
			$left[] = $num($qty).($unit !== '' ? ' '.$unit : '');
		}
		$html .= ' '.img_warning('').' <span class="warning">'.dol_escape_htmltag($langs->trans('YieldUnitsExcluded', $yield['rawunit'], implode(', ', $left))).'</span>';
	}
	if ($yield['expected'] !== null) {
		$html .= ' &middot; '.$langs->trans('YieldExpected', $num($yield['expected']));
		if ($yield['deviation'] !== null) {
			$text = $langs->trans('YieldDeviation', ($yield['deviation'] > 0 ? '+' : '').$num($yield['deviation'] * 100));
			$html .= ' '.($yield['warning'] ? img_warning($langs->trans('YieldWarning', $num(DOLITRACE_YIELD_TOLERANCE * 100))).' <span class="warning">'.$text.'</span>' : '<span class="opacitymedium">'.$text.'</span>');
		}
	}
	return $html;
}

/**
 * Organic status of a lot of harvest: the suffix of the lot, otherwise the status of its harvest
 *
 * @param	DoliDB	$db			Database handler
 * @param	int		$productid	Product
 * @param	string	$batch		Lot
 * @return	?string				BIO, INCONV, NONBIO or '' (harvest without status); null if not a lot of harvest
 */
function dolitraceLotBioStatus($db, $productid, $batch)
{
	$base = DoliTraceHarvest::lotBase((string) $batch);
	$sql = "SELECT h.bio_status FROM ".$db->prefix()."dolitrace_harvest as h WHERE h.fk_product_out = ".((int) $productid);
	$sql .= " AND h.batch_number = '".$db->escape($base)."' AND h.status = 1 AND h.entity IN (".getEntity('dolitraceharvest').")";
	$resql = $db->query($sql);
	$statuses = array();
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$statuses[(string) $obj->bio_status] = true;
	}
	if (empty($statuses)) {
		return null;
	}
	$suffix = DoliTraceHarvest::lotSuffixStatus((string) $batch);
	if ($suffix !== '') {
		return $suffix;
	}
	return (count($statuses) == 1 ? (string) array_key_first($statuses) : '');
}

/**
 * Data for the lot proposed on the page of the production: lots of harvest already consumed or in stock for the raw
 * materials of the order (with base and organic status), products of the lines to produce.
 * Format of the lot (setup DOLITRACE_MO_LOT_FORMAT, decision D5 of audit 02): 'product', lot of harvest + reference
 * of the product (281126A1-OLIO); 'process', lot of harvest + code of the process + number (281126A1-E01): the code is
 * the one of the bill of materials of the order (extrafield), otherwise the first letter of its label; the number
 * follows the lots already made with the same base and code.
 *
 * @param	DoliDB	$db		Database handler
 * @param	Mo		$mo		Manufacturing order
 * @return	array{lots:array<string,array{base:string,status:string}>,consumed:string[],produce:array<int,string>,format?:string,code?:string,used?:string[]}
 */
function dolitraceMoLotData($db, $mo)
{
	$p = $db->prefix();
	$data = array('lots' => array(), 'consumed' => array(), 'produce' => array());
	$consume = array();
	$sql = "SELECT mp.rowid, mp.fk_product, mp.role, mp.batch, pr.ref FROM ".$p."mrp_production as mp LEFT JOIN ".$p."product as pr ON pr.rowid = mp.fk_product";
	$sql .= " WHERE mp.fk_mo = ".((int) $mo->id)." ORDER BY mp.rowid";
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		if ($obj->role == 'toproduce') {
			// Part of the lot from the reference of the product: letters and digits only
			$data['produce'][(int) $obj->rowid] = trim(preg_replace('/[^A-Z0-9]+/', '-', strtoupper((string) $obj->ref)), '-');
		} elseif ($obj->role == 'toconsume') {
			$consume[(int) $obj->fk_product] = (int) $obj->fk_product;
		} elseif ($obj->role == 'consumed' && (string) $obj->batch !== '') {
			$consume[(int) $obj->fk_product] = (int) $obj->fk_product;
			$data['consumed'][] = (string) $obj->batch;
		}
	}
	$harvested = dolitraceHarvestedProducts($db, $consume);
	if (empty($harvested) || empty($data['produce'])) {
		return array('lots' => array(), 'consumed' => array(), 'produce' => array());
	}
	// Lots of the raw materials: in stock now, or already consumed by this order
	$candidates = array();
	$sql = "SELECT DISTINCT ps.fk_product, pb.batch FROM ".$p."product_batch as pb INNER JOIN ".$p."product_stock as ps ON ps.rowid = pb.fk_product_stock";
	$sql .= " WHERE ps.fk_product IN (".implode(',', $harvested).") AND pb.qty > 0";
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$candidates[(string) $obj->batch] = (int) $obj->fk_product;
	}
	$resql = $db->query("SELECT DISTINCT mp.fk_product, mp.batch FROM ".$p."mrp_production as mp WHERE mp.fk_mo = ".((int) $mo->id)." AND mp.role = 'consumed' AND mp.fk_product IN (".implode(',', $harvested).") AND mp.batch <> ''");
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$candidates[(string) $obj->batch] = (int) $obj->fk_product;
	}
	foreach ($candidates as $batch => $productid) {
		$status = dolitraceLotBioStatus($db, $productid, $batch);
		if ($status !== null) {
			$data['lots'][(string) $batch] = array('base' => DoliTraceHarvest::lotBase((string) $batch), 'status' => $status);
		}
	}
	$data['consumed'] = array_values(array_filter($data['consumed'], function ($batch) use ($data) {
		return isset($data['lots'][$batch]);
	}));
	if (getDolGlobalString('DOLITRACE_MO_LOT_FORMAT') == 'process' && !empty($data['lots'])) {
		$data['format'] = 'process';
		$data['code'] = dolitraceMoProcessCode($db, $mo);
		// Lots already made with this code (all products), to follow the number
		$data['used'] = array();
		$like = "'%-".$db->escape($data['code'])."%'";
		$sql = "SELECT DISTINCT batch FROM ".$p."product_lot WHERE batch LIKE ".$like." AND entity IN (".getEntity('product_lot').")";
		$sql .= " UNION SELECT DISTINCT batch FROM ".$p."mrp_production WHERE role IN ('produced', 'toproduce') AND batch LIKE ".$like." AND fk_mo <> ".((int) $mo->id);
		$resql = $db->query($sql);
		while ($resql && ($obj = $db->fetch_object($resql))) {
			$data['used'][] = (string) $obj->batch;
		}
	}
	return $data;
}

/**
 * Code of the process of a manufacturing order for the lots it makes: extrafield of its bill of materials, otherwise
 * the first letter of the label (or reference) of the bill, otherwise P
 *
 * @param	DoliDB	$db		Database handler
 * @param	Mo		$mo		Manufacturing order
 * @return	string	Letters and digits, upper case, at most 8
 */
function dolitraceMoProcessCode($db, $mo)
{
	$code = '';
	if ((int) $mo->fk_bom > 0) {
		$p = $db->prefix();
		$sql = "SELECT b.ref, b.label, ef.dolitrace_process_code FROM ".$p."bom_bom as b LEFT JOIN ".$p."bom_bom_extrafields as ef ON ef.fk_object = b.rowid WHERE b.rowid = ".((int) $mo->fk_bom);
		$resql = $db->query($sql);
		if (!$resql) {
			// Extrafield created at the activation of doliTrace 1.8.0
			$resql = $db->query("SELECT b.ref, b.label, '' as dolitrace_process_code FROM ".$p."bom_bom as b WHERE b.rowid = ".((int) $mo->fk_bom));
		}
		if ($resql && ($obj = $db->fetch_object($resql))) {
			$code = preg_replace('/[^A-Z0-9]/', '', strtoupper(dol_string_unaccent((string) $obj->dolitrace_process_code)));
			if ($code === '') {
				$code = substr(preg_replace('/[^A-Z]/', '', strtoupper(dol_string_unaccent((string) ($obj->label !== '' && $obj->label !== null ? $obj->label : $obj->ref)))), 0, 1);
			}
		}
	}
	return ($code !== '' ? substr($code, 0, 8) : 'P');
}

/**
 * Script of the page of the production: fills the empty lots to produce with the lot proposed, and updates it while
 * the lots to consume are chosen. Proposed lot: base of the first lot of harvest, part of the product, suffix of the
 * organic status when all the lots of harvest have the same status (BIO or INCONV). The user can always change it.
 *
 * @param	array<string,mixed>		$data	Result of dolitraceMoLotData()
 * @return	string
 */
function dolitraceMoLotScript(array $data)
{
	if (empty($data['lots']) || empty($data['produce'])) {
		return '';
	}
	$js = '<script>'."\n".'jQuery(function ($) {'."\n";
	$js .= '	var data = '.json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).';'."\n";
	$js .= <<<'JS'
	function propose() {
		var lots = data.consumed.slice();
		$('input[name^="batch-"], select[name^="batch-"]').each(function () {
			var v = $.trim($(this).val() || '');
			if (v !== '' && data.lots[v] && lots.indexOf(v) < 0) { lots.push(v); }
		});
		if (!lots.length) { return; }
		var statuses = {};
		lots.forEach(function (l) { statuses[data.lots[l].status] = true; });
		var keys = Object.keys(statuses);
		var suffix = (keys.length === 1 && (keys[0] === 'BIO' || keys[0] === 'INCONV')) ? '-' + keys[0] : '';
		var base = data.lots[lots[0]].base;
		// Format 'process': code of the process and next number for this base (281126A1-E01)
		var number = '';
		if (data.format === 'process') {
			var max = 0, prefix = base + '-' + data.code;
			(data.used || []).forEach(function (b) {
				if (b.indexOf(prefix) === 0) {
					var m = b.substring(prefix.length).match(/^(\d+)/);
					if (m) { max = Math.max(max, parseInt(m[1], 10)); }
				}
			});
			number = data.code + String(max + 1).padStart(2, '0');
		}
		$('input[name^="batchtoproduce-"]').each(function () {
			var line = (this.name.split('-')[1] || '');
			var part = (data.format === 'process' ? number : data.produce[line]);
			if (data.produce[line] === undefined) { return; }
			var proposed = base + (part !== '' ? '-' + part : '') + suffix;
			var now = $.trim($(this).val());
			if (now === '' || now === $(this).attr('data-dolitrace-proposed')) {
				$(this).val(proposed).attr('data-dolitrace-proposed', proposed).attr('title', proposed);
			}
		});
	}
	propose();
	$(document).on('change', 'input[name^="batch-"], select[name^="batch-"]', propose);
});
JS;
	$js .= "\n</script>\n";
	return $js;
}
