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
 * \file    lib/dolitrace_destination.lib.php
 * \ingroup dolitrace
 * \brief   Destination of the lot of a validated harvest (audit 02, CAMPO-09, decisions D3 and D4 of 02/12/2026): what
 *          is not given a destination stays in the warehouse; sale (draft customer order with the product), processing
 *          (draft manufacturing order from a bill of materials that consumes the product), delivery to a third party,
 *          own use and waste (stock exit of the lot with the classes of Dolibarr). Each destination is saved on the
 *          harvest and shown in its traceability.
 */

/**
 * Kinds of destination: key of the label, picto, third party required, stock exit made here
 *
 * @return	array<string,array{label:string,picto:string,soc:bool,exit:bool}>
 */
function dolitraceDestKinds()
{
	return array(
		'sale' => array('label' => 'DestKindSale', 'picto' => 'fa-handshake', 'soc' => true, 'exit' => false),
		'process' => array('label' => 'DestKindProcess', 'picto' => 'fa-industry', 'soc' => false, 'exit' => false),
		'delivery' => array('label' => 'DestKindDelivery', 'picto' => 'fa-truck', 'soc' => true, 'exit' => true),
		'selfuse' => array('label' => 'DestKindSelfUse', 'picto' => 'fa-home', 'soc' => false, 'exit' => true),
		'waste' => array('label' => 'DestKindWaste', 'picto' => 'fa-trash', 'soc' => false, 'exit' => true),
	);
}

/**
 * Lot of the harvest in the warehouse: product, warehouse and lot of the receipt made at the validation, quantity
 * received and quantity still in the warehouse
 *
 * @param	DoliDB				$db			Database handler
 * @param	DoliTraceHarvest	$harvest	Harvest
 * @return	array{product:int,warehouse:int,batch:string,hasbatch:bool,received:float,available:float,unit:string}|null	Null without receipt
 */
function dolitraceHarvestLotStock($db, $harvest)
{
	$p = $db->prefix();
	$sql = "SELECT fk_product, fk_entrepot, batch, value FROM ".$p."stock_mouvement WHERE origintype = '".$db->escape($harvest->element.'@dolitrace')."' AND fk_origin = ".((int) $harvest->id)." AND value > 0 ORDER BY rowid";
	$resql = $db->query($sql);
	if (!$resql) {
		dol_syslog(__FUNCTION__.' '.$db->lasterror(), LOG_ERR);
		return null;
	}
	$res = null;
	while ($obj = $db->fetch_object($resql)) {
		if ($res === null) {
			$res = array('product' => (int) $obj->fk_product, 'warehouse' => (int) $obj->fk_entrepot, 'batch' => (string) $obj->batch, 'hasbatch' => false, 'received' => 0.0, 'available' => 0.0, 'unit' => '');
		}
		// The first receipt is the harvest; the next ones are destinations removed (stock exits given back)
		if ((int) $obj->fk_product == $res['product'] && (int) $obj->fk_entrepot == $res['warehouse'] && (string) $obj->batch === $res['batch']) {
			$res['received'] = ($res['received'] > 0 ? $res['received'] : (float) $obj->value);
		}
	}
	$db->free($resql);
	if ($res === null) {
		return null;
	}
	require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
	$product = new Product($db);
	if ($product->fetch($res['product']) > 0) {
		$res['hasbatch'] = (bool) $product->hasbatch();
		$res['unit'] = (method_exists($product, 'getLabelOfUnit') ? (string) $product->getLabelOfUnit('short') : '');
	}
	// Product managed by lot: quantity of the lot; otherwise the lot is only written on the movements: quantity of the product
	if ($res['hasbatch'] && $res['batch'] !== '') {
		$sql = "SELECT pb.qty FROM ".$p."product_batch as pb INNER JOIN ".$p."product_stock as ps ON ps.rowid = pb.fk_product_stock";
		$sql .= " WHERE ps.fk_product = ".$res['product']." AND ps.fk_entrepot = ".$res['warehouse']." AND pb.batch = '".$db->escape($res['batch'])."'";
	} else {
		$sql = "SELECT ps.reel as qty FROM ".$p."product_stock as ps WHERE ps.fk_product = ".$res['product']." AND ps.fk_entrepot = ".$res['warehouse'];
	}
	$resql = $db->query($sql);
	if ($resql && ($obj = $db->fetch_object($resql))) {
		$res['available'] = max(0.0, (float) $obj->qty);
	}
	return $res;
}

/**
 * Farm (third party) of the production plan of a harvest
 *
 * @param	DoliDB				$db			Database handler
 * @param	DoliTraceHarvest	$harvest	Harvest
 * @return	int
 */
function dolitraceHarvestFarm($db, $harvest)
{
	if ((int) $harvest->fk_cropplan <= 0) {
		return 0;
	}
	$resql = $db->query("SELECT fk_soc FROM ".$db->prefix()."dolitrace_cropplan WHERE rowid = ".((int) $harvest->fk_cropplan));
	$obj = ($resql ? $db->fetch_object($resql) : null);
	return ($obj ? (int) $obj->fk_soc : 0);
}

/**
 * Warnings before the harvest (audit 02, CAMPO-08): pre-harvest intervals of validated treatments still running at the
 * date of the harvest, treatments of the plan still in draft up to that date
 *
 * @param	DoliDB				$db			Database handler
 * @param	User				$user		User
 * @param	DoliTraceHarvest	$harvest	Harvest
 * @return	string[]	Plain text
 */
function dolitraceHarvestSafetyWarnings($db, $user, $harvest)
{
	global $langs;

	$warnings = array();
	if ((int) $harvest->fk_cropplan <= 0 || !$user->hasRight('dolitrace', 'dolitracetreatment', 'read')) {
		return $warnings;
	}
	$p = $db->prefix();
	$sql = "SELECT cp.fk_plot, cp.date_start, cp.season, c.eppo_code FROM ".$p."dolitrace_cropplan as cp LEFT JOIN ".$p."dolifarm_crops as c ON c.rowid = cp.fk_crop";
	$sql .= " WHERE cp.rowid = ".((int) $harvest->fk_cropplan);
	$resql = $db->query($sql);
	$plan = ($resql ? $db->fetch_object($resql) : null);
	if (!$plan) {
		return $warnings;
	}
	$langs->load('dolitrace@dolitrace');
	dol_include_once('/dolitrace/class/dolitracetrace.class.php');
	$trace = new DoliTraceTrace($db);
	$date = ($harvest->date_harvest ? (is_numeric($harvest->date_harvest) ? (int) $harvest->date_harvest : (int) $db->jdate($harvest->date_harvest)) : dol_now());
	$start = ($plan->date_start ? (int) $db->jdate($plan->date_start) : dol_mktime(0, 0, 0, 1, 1, (int) $plan->season));
	foreach ($trace->getSafetyInProgress((int) $harvest->fk_cropplan, (int) $plan->fk_plot, $start, strtoupper((string) $plan->eppo_code), $date) as $line) {
		if (dol_print_date($line['date_end'], '%Y%m%d') > dol_print_date($date, '%Y%m%d')) {
			continue;	// Treatment after the day of the harvest
		}
		$warnings[] = $langs->transnoentities('HarvestWarnSafety', $line['product'], $line['ref'], dol_print_date($line['date_end'], 'day'), $line['safety_days'], dol_print_date($line['until'], 'day'));
	}
	$drafts = $trace->countDraftTreatments((int) $harvest->fk_cropplan, $date);
	if ($drafts > 0) {
		$warnings[] = $langs->transnoentities('HarvestWarnDraftTreatments', $drafts);
	}
	return $warnings;
}

/**
 * Form of a new destination of the lot
 *
 * @param	DoliDB				$db			Database handler
 * @param	Form				$form		Form
 * @param	DoliTraceHarvest	$harvest	Harvest
 * @param	string				$kind		Kind of destination
 * @return	string	HTML
 */
function dolitraceHarvestDestinationForm($db, $form, $harvest, $kind)
{
	global $langs;

	$kinds = dolitraceDestKinds();
	$lot = dolitraceHarvestLotStock($db, $harvest);
	if (!isset($kinds[$kind]) || $lot === null) {
		return '';
	}
	$def = $kinds[$kind];
	$free = dolitraceHarvestLotFree($db, $harvest, $lot);
	$out = '<form method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?id='.((int) $harvest->id)).'" id="dolitrace-dest-form">';
	$out .= '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="adddest"><input type="hidden" name="kind" value="'.dol_escape_htmltag($kind).'">';
	$out .= '<table class="border centpercent tableforfieldcreate">';
	$out .= '<tr class="liste_titre"><td colspan="2">'.img_picto('', $def['picto'], 'class="pictofixedwidth"').$langs->trans('DestNew', $langs->transnoentitiesnoconv($def['label'])).'</td></tr>';
	if ($kind == 'process') {
		$boms = dolitraceHarvestBoms($db, $lot['product']);
		if (!count($boms)) {
			$out .= '<tr><td colspan="2"><div class="warning">'.$langs->trans('DestErrorNoBom');
			if (isModEnabled('bom') && $GLOBALS['user']->hasRight('bom', 'write')) {
				$out .= ' <a href="'.DOL_URL_ROOT.'/bom/bom_card.php?action=create">'.img_picto('', 'bom', 'class="pictofixedwidth"').$langs->trans('DestCreateBom').'</a>';
			}
			$out .= '</div></td></tr></table></form>';
			return $out;
		}
		$options = array();
		foreach ($boms as $bom) {
			$options[$bom['id']] = $bom['ref'].' - '.($bom['label'] !== '' ? $bom['label'] : $bom['product_label']).($bom['product_label'] !== '' && $bom['label'] !== '' ? ' ('.$bom['product_label'].')' : '');
		}
		$out .= '<tr><td class="titlefieldcreate fieldrequired">'.$langs->trans('BOM').'</td><td>'.$form->selectarray('bomid', $options, GETPOSTINT('bomid') ?: (count($options) == 1 ? key($options) : -1), count($options) > 1 ? 1 : 0, 0, 0, '', 0, 0, 0, '', 'minwidth300').'</td></tr>';
	}
	$qty = (GETPOSTISSET('qty') ? GETPOST('qty', 'alpha') : price2num($free, 'MS'));
	$out .= '<tr><td class="titlefieldcreate fieldrequired">'.$langs->trans('Qty').'</td><td><input type="text" name="qty" class="width75 right" value="'.dol_escape_htmltag((string) $qty).'"> '.dol_escape_htmltag($lot['unit']);
	$out .= ' <span class="opacitymedium">'.$langs->trans('DestFree', price($free, 0, $langs, 0, -1, -1).' '.dol_escape_htmltag($lot['unit'])).'</span></td></tr>';
	if ($def['exit']) {
		$date = dol_mktime(12, 0, 0, GETPOSTINT('date_destmonth'), GETPOSTINT('date_destday'), GETPOSTINT('date_destyear'));
		$out .= '<tr><td class="fieldrequired">'.$langs->trans('Date').'</td><td>'.$form->selectDate($date ?: dol_now(), 'date_dest', 0, 0, 0, 'dolitracedest', 1, 1).'</td></tr>';
	}
	if ($def['soc']) {
		$out .= '<tr><td class="fieldrequired">'.$langs->trans($kind == 'sale' ? 'Customer' : 'DestRecipient').'</td><td>';
		$out .= img_picto('', 'company', 'class="pictofixedwidth"').$form->select_company(GETPOSTINT('socid'), 'socid', ($kind == 'sale' ? '((s.client:IN:1,2,3) AND (s.status:=:1))' : '(s.status:=:1)'), 1, 0, 0, array(), 0, 'minwidth300').'</td></tr>';
	}
	if ($kind == 'delivery') {
		$out .= '<tr><td>'.$langs->trans('DestDocRef').'</td><td><input type="text" name="doc_ref" class="minwidth200" maxlength="128" value="'.dol_escape_htmltag(GETPOST('doc_ref', 'alphanohtml')).'"></td></tr>';
	}
	if ($def['exit'] || $kind == 'process') {
		$out .= '<tr><td'.($kind == 'waste' ? ' class="fieldrequired"' : '').'>'.$langs->trans('DestReason').'</td><td><input type="text" name="note" class="minwidth300" maxlength="255" value="'.dol_escape_htmltag(GETPOST('note', 'alphanohtml')).'"></td></tr>';
	}
	$out .= '<tr><td colspan="2" class="opacitymedium small">'.$langs->trans('DestHelp'.ucfirst($kind)).'</td></tr>';
	$out .= '</table>';
	$out .= '<div class="center margintoponly"><input type="submit" class="button button-save" value="'.dol_escape_htmltag($langs->trans('Save')).'"> &nbsp; ';
	$out .= '<a class="button button-cancel" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?id='.((int) $harvest->id)).'">'.$langs->trans('Cancel').'</a></div>';
	$out .= '</form>';
	return $out;
}

/**
 * Destinations of a harvest
 *
 * @param	DoliDB	$db			Database handler
 * @param	int		$harvestid	Harvest
 * @return	array<int,array{id:int,kind:string,date:int,qty:float,socid:int,soc:string,element_type:string,fk_element:int,doc_ref:string,note:string,user:int}>
 */
function dolitraceHarvestDestinations($db, $harvestid)
{
	$rows = array();
	$sql = "SELECT d.rowid, d.kind, d.date_dest, d.qty, d.fk_soc, s.nom as soc, d.element_type, d.fk_element, d.doc_ref, d.note, d.fk_user_creat";
	$sql .= " FROM ".$db->prefix()."dolitrace_harvest_dest as d LEFT JOIN ".$db->prefix()."societe as s ON s.rowid = d.fk_soc";
	$sql .= " WHERE d.fk_harvest = ".((int) $harvestid)." AND d.entity IN (".getEntity('dolitraceharvest').") ORDER BY d.date_dest, d.rowid";
	$resql = $db->query($sql);
	if (!$resql) {
		// Table created at the activation of doliTrace 1.8.0
		dol_syslog(__FUNCTION__.' '.$db->lasterror(), LOG_WARNING);
		return $rows;
	}
	while ($obj = $db->fetch_object($resql)) {
		$rows[(int) $obj->rowid] = array(
			'id' => (int) $obj->rowid, 'kind' => (string) $obj->kind, 'date' => (int) $db->jdate($obj->date_dest), 'qty' => (float) $obj->qty,
			'socid' => (int) $obj->fk_soc, 'soc' => (string) $obj->soc, 'element_type' => (string) $obj->element_type, 'fk_element' => (int) $obj->fk_element,
			'doc_ref' => (string) $obj->doc_ref, 'note' => (string) $obj->note, 'user' => (int) $obj->fk_user_creat,
		);
	}
	$db->free($resql);
	return $rows;
}

/**
 * Validated bills of materials (manufacturing) that consume a product, with the quantity to produce for one unit of
 * the product consumed
 *
 * @param	DoliDB	$db			Database handler
 * @param	int		$productid	Product consumed
 * @return	array<int,array{id:int,ref:string,label:string,product:int,product_label:string,ratio:float}>	ratio: units produced for one unit consumed
 */
function dolitraceHarvestBoms($db, $productid)
{
	$boms = array();
	if (!isModEnabled('bom') || $productid <= 0) {
		return $boms;
	}
	$p = $db->prefix();
	$sql = "SELECT b.rowid, b.ref, b.label, b.qty, b.fk_product, pr.label as product_label, bl.qty as lineqty, bl.efficiency, bl.qty_frozen";
	$sql .= " FROM ".$p."bom_bom as b INNER JOIN ".$p."bom_bomline as bl ON bl.fk_bom = b.rowid LEFT JOIN ".$p."product as pr ON pr.rowid = b.fk_product";
	$sql .= " WHERE bl.fk_product = ".((int) $productid)." AND b.status = 1 AND b.bomtype = 0 AND b.entity IN (".getEntity('bom').")";
	$sql .= " ORDER BY b.ref";
	$resql = $db->query($sql);
	if (!$resql) {
		dol_syslog(__FUNCTION__.' '.$db->lasterror(), LOG_ERR);
		return $boms;
	}
	while ($obj = $db->fetch_object($resql)) {
		// Consumed by the order: line quantity x quantity to produce / quantity of the bill / efficiency (Mo::createProduction())
		$efficiency = ((float) $obj->efficiency > 0 && (float) $obj->efficiency <= 1 ? (float) $obj->efficiency : 1.0);
		$ratio = ((float) $obj->lineqty > 0 ? ((float) $obj->qty > 0 ? (float) $obj->qty : 1.0) * $efficiency / (float) $obj->lineqty : 0.0);
		if (!empty($obj->qty_frozen)) {
			$ratio = 0.0;	// Fixed quantity, not proportional: the quantity to produce is chosen in the order
		}
		$boms[(int) $obj->rowid] = array('id' => (int) $obj->rowid, 'ref' => (string) $obj->ref, 'label' => (string) $obj->label, 'product' => (int) $obj->fk_product,
			'product_label' => (string) $obj->product_label, 'ratio' => $ratio);
	}
	$db->free($resql);
	return $boms;
}

/**
 * New destination of the lot of a validated harvest
 *
 * @param	DoliDB				$db			Database handler
 * @param	User				$user		User
 * @param	DoliTraceHarvest	$harvest	Harvest (validated)
 * @param	array<string,mixed>	$data		kind, qty, socid, bomid, doc_ref, note, date
 * @return	array{0:int,1:string,2:string}	1 done or -1 error; message, plain text; url of the document created ('' without)
 */
function dolitraceHarvestAddDestination($db, $user, $harvest, array $data)
{
	global $langs;

	$langs->loadLangs(array('dolitrace@dolitrace', 'errors', 'orders', 'mrp'));
	$kinds = dolitraceDestKinds();
	$kind = (string) ($data['kind'] ?? '');
	$qty = (float) price2num($data['qty'] ?? 0, 'MS');
	$socid = (int) ($data['socid'] ?? 0);
	$note = trim((string) ($data['note'] ?? ''));
	$docref = trim((string) ($data['doc_ref'] ?? ''));
	$date = (int) ($data['date'] ?? 0) ?: dol_now();

	if ((int) $harvest->status != DoliTraceHarvest::STATUS_VALIDATED) {
		return array(-1, $langs->transnoentities('DestErrorNotValidated'), '');
	}
	if (!isset($kinds[$kind])) {
		return array(-1, $langs->transnoentities('ErrorBadParameters'), '');
	}
	$lot = dolitraceHarvestLotStock($db, $harvest);
	if ($lot === null) {
		return array(-1, $langs->transnoentities('DestErrorNoStock'), '');
	}
	if (!($qty > 0)) {
		return array(-1, $langs->transnoentities('ErrorFieldRequired', $langs->transnoentitiesnoconv('Qty')), '');
	}
	// Planned destinations (orders not yet shipped or produced) are counted too: the lot is not promised twice
	$free = dolitraceHarvestLotFree($db, $harvest, $lot);
	if ($qty > $free + 1e-9) {
		return array(-1, $langs->transnoentities('DestErrorQty', price($qty, 0, $langs, 0, -1, -1).' '.$lot['unit'],price($free, 0, $langs, 0, -1, -1).' '.$lot['unit']), '');
	}
	if ($kinds[$kind]['soc'] && $socid <= 0) {
		return array(-1, $langs->transnoentities('ErrorFieldRequired', $langs->transnoentitiesnoconv($kind == 'sale' ? 'Customer' : 'DestRecipient')), '');
	}
	if ($socid > 0 && function_exists('dolifarmUserCanSeeSoc') && !dolifarmUserCanSeeSoc($user, $socid, false)) {
		return array(-1, $langs->transnoentities('ErrorForbidden'), '');
	}
	if ($kind == 'waste' && $note === '') {
		return array(-1, $langs->transnoentities('ErrorFieldRequired', $langs->transnoentitiesnoconv('DestReason')), '');
	}
	// Rights and bill of materials checked before any change
	if ($kind == 'sale' && (!isModEnabled('order') || !$user->hasRight('commande', 'creer'))) {
		return array(-1, $langs->transnoentities('DestErrorNoRight', $langs->transnoentitiesnoconv('Order')), '');
	}
	$boms = array();
	$bomid = (int) ($data['bomid'] ?? 0);
	if ($kind == 'process') {
		if (!isModEnabled('mrp') || !$user->hasRight('mrp', 'write')) {
			return array(-1, $langs->transnoentities('DestErrorNoRight', $langs->transnoentitiesnoconv('ManufacturingOrder')), '');
		}
		$boms = dolitraceHarvestBoms($db, $lot['product']);
		if (!isset($boms[$bomid])) {
			return array(-1, $langs->transnoentities(count($boms) ? 'DestErrorChooseBom' : 'DestErrorNoBom'), '');
		}
	}
	if ($kinds[$kind]['exit'] && !isModEnabled('stock')) {
		return array(-1, $langs->transnoentities('DestErrorNoStock'), '');
	}

	$db->begin();
	$p = $db->prefix();
	$sql = "INSERT INTO ".$p."dolitrace_harvest_dest (entity, fk_harvest, kind, date_dest, qty, fk_soc, doc_ref, note, datec, fk_user_creat) VALUES (";
	$sql .= ((int) $harvest->entity ?: (int) $GLOBALS['conf']->entity).", ".((int) $harvest->id).", '".$db->escape($kind)."', '".$db->idate($date)."', ".((float) $qty).", ";
	$sql .= ($socid > 0 ? $socid : "NULL").", ".($docref !== '' ? "'".$db->escape(dol_trunc($docref, 128, 'right', 'UTF-8', 1))."'" : "NULL").", ";
	$sql .= ($note !== '' ? "'".$db->escape(dol_trunc($note, 255, 'right', 'UTF-8', 1))."'" : "NULL").", '".$db->idate(dol_now())."', ".((int) $user->id).")";
	if (!$db->query($sql)) {
		$db->rollback();
		return array(-1, $db->lasterror(), '');
	}
	$destid = (int) $db->last_insert_id($p.'dolitrace_harvest_dest');
	$url = '';
	$lotlabel = ($lot['batch'] !== '' ? $langs->transnoentities('DestLotOfHarvest', $lot['batch'], $harvest->ref) : $langs->transnoentities('DestHarvest', $harvest->ref));

	if ($kind == 'sale') {
		// Draft customer order with the product and the quantity; the lot is chosen in the shipment
		require_once DOL_DOCUMENT_ROOT.'/commande/class/commande.class.php';
		require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
		require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
		$soc = new Societe($db);
		$soc->fetch($socid);
		$product = new Product($db);
		$product->fetch($lot['product']);
		$order = new Commande($db);
		$order->socid = $socid;
		$order->date = dol_now();
		$order->note_private = $lotlabel;
		$order->linked_objects = array($harvest->element => (int) $harvest->id);
		$orderid = $order->create($user);
		if ($orderid <= 0) {
			$db->rollback();
			return array(-1, $order->error ?: implode(' ', $order->errors), '');
		}
		$prices = $product->getSellPrice($GLOBALS['mysoc'], $soc);
		$res = $order->addline($lotlabel, (float) ($prices['pu_ht'] ?? 0), $qty, (float) ($prices['tva_tx'] ?? 0), 0, 0, $lot['product'], 0, 0, 0, $prices['price_base_type'] ?? 'HT');
		if ($res <= 0) {
			$db->rollback();
			return array(-1, $order->error ?: implode(' ', $order->errors), '');
		}
		$element = array('commande', (int) $orderid);
		$url = DOL_URL_ROOT.'/commande/card.php?id='.((int) $orderid);
	} elseif ($kind == 'process') {
		// Draft manufacturing order from a bill of materials that consumes the product (decision D4)
		require_once DOL_DOCUMENT_ROOT.'/mrp/class/mo.class.php';
		$mo = new Mo($db);
		$mo->ref = '(PROV)';
		$mo->fk_bom = $bomid;
		$mo->fk_product = $boms[$bomid]['product'];
		$mo->qty = ($boms[$bomid]['ratio'] > 0 ? (float) price2num($qty * $boms[$bomid]['ratio'], 'MS') : 1);
		$mo->fk_warehouse = $lot['warehouse'];
		$mo->label = dol_trunc($lotlabel, 255, 'right', 'UTF-8', 1);
		$mo->fk_soc = dolitraceHarvestFarm($db, $harvest);
		$mo->date_start_planned = dol_now();
		$mo->status = Mo::STATUS_DRAFT;
		$moid = $mo->create($user);
		if ($moid <= 0) {
			$db->rollback();
			return array(-1, $langs->transnoentities($mo->error ?: 'Error').' '.implode(' ', (array) $mo->errors), '');
		}
		$mo->add_object_linked($harvest->element, (int) $harvest->id);
		$element = array('mo', (int) $moid);
		$url = DOL_URL_ROOT.'/mrp/mo_card.php?id='.((int) $moid);
	} else {
		// Delivery, own use, waste: stock exit of the lot from the warehouse of the harvest
		require_once DOL_DOCUMENT_ROOT.'/product/stock/class/mouvementstock.class.php';
		$label = $langs->transnoentities($kinds[$kind]['label']).' - '.$lotlabel;
		if ($kind == 'delivery') {
			require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
			$soc = new Societe($db);
			$soc->fetch($socid);
			$label = $langs->transnoentities('DestDeliveryTo', $soc->name).($docref !== '' ? ' ('.$docref.')' : '').' - '.$lotlabel;
		} elseif ($note !== '') {
			$label .= ' - '.$note;
		}
		$mouv = new MouvementStock($db);
		$mouv->setOrigin($harvest->element.'@dolitrace', (int) $harvest->id);
		$mouvid = $mouv->livraison($user, $lot['product'], $lot['warehouse'], $qty, 0, dol_trunc($label, 255, 'right', 'UTF-8', 1), $date, '', '', $lot['batch']);
		if ($mouvid <= 0) {
			$db->rollback();
			return array(-1, $mouv->error ?: implode(' ', (array) $mouv->errors), '');
		}
		$element = array('', 0);
		if (!$db->query("UPDATE ".$p."dolitrace_harvest_dest SET fk_stock_movement = ".((int) $mouvid)." WHERE rowid = ".$destid)) {
			$db->rollback();
			return array(-1, $db->lasterror(), '');
		}
	}
	if ($element[1] > 0 && !$db->query("UPDATE ".$p."dolitrace_harvest_dest SET element_type = '".$db->escape($element[0])."', fk_element = ".((int) $element[1])." WHERE rowid = ".$destid)) {
		$db->rollback();
		return array(-1, $db->lasterror(), '');
	}
	$db->commit();
	return array(1, $langs->transnoentities('DestAdded', $langs->transnoentitiesnoconv($kinds[$kind]['label'])), $url);
}

/**
 * Quantity of the lot without a destination: in the warehouse, less the sales and processing not yet shipped or produced
 *
 * The quantity of an order already shipped or of a manufacturing order already consumed has left the warehouse: only
 * the part still to ship or to consume is taken away.
 *
 * @param	DoliDB				$db			Database handler
 * @param	DoliTraceHarvest	$harvest	Harvest
 * @param	array<string,mixed>	$lot		dolitraceHarvestLotStock()
 * @return	float
 */
function dolitraceHarvestLotFree($db, $harvest, array $lot)
{
	$free = (float) $lot['available'];
	foreach (dolitraceHarvestDestinations($db, (int) $harvest->id) as $dest) {
		if ($dest['element_type'] === '' || $dest['fk_element'] <= 0) {
			continue;
		}
		$free -= dolitraceHarvestDestPending($db, $dest, $lot);
	}
	return max(0.0, $free);
}

/**
 * Quantity of a sale or processing still to leave the warehouse: planned, less what the shipments or the consumptions of
 * the document already moved for the lot; 0 when the document is canceled or deleted
 *
 * @param	DoliDB				$db		Database handler
 * @param	array<string,mixed>	$dest	Destination
 * @param	array<string,mixed>	$lot	dolitraceHarvestLotStock()
 * @return	float
 */
function dolitraceHarvestDestPending($db, array $dest, array $lot)
{
	$p = $db->prefix();
	if ($dest['element_type'] == 'commande') {
		$obj = $db->fetch_object($db->query("SELECT fk_statut as status FROM ".$p."commande WHERE rowid = ".((int) $dest['fk_element'])));
		if (!$obj || (int) $obj->status < 0 || (int) $obj->status == 3) {
			return 0.0;	// Deleted, canceled or delivered
		}
		$sql = "SELECT SUM(-sm.value) as qty FROM ".$p."stock_mouvement as sm INNER JOIN ".$p."expedition as e ON e.rowid = sm.fk_origin AND sm.origintype = 'shipping'";
		$sql .= " INNER JOIN ".$p."element_element as ee ON ee.fk_target = e.rowid AND ee.targettype = 'shipping' AND ee.sourcetype = 'commande' AND ee.fk_source = ".((int) $dest['fk_element']);
	} else {
		$obj = $db->fetch_object($db->query("SELECT status FROM ".$p."mrp_mo WHERE rowid = ".((int) $dest['fk_element'])));
		if (!$obj || in_array((int) $obj->status, array(3, 9), true)) {
			return 0.0;	// Deleted, produced or canceled
		}
		$sql = "SELECT SUM(-sm.value) as qty FROM ".$p."stock_mouvement as sm WHERE sm.origintype = 'mo' AND sm.fk_origin = ".((int) $dest['fk_element']);
	}
	$sql .= " AND sm.fk_product = ".((int) $lot['product'])." AND sm.fk_entrepot = ".((int) $lot['warehouse']);
	if ($lot['hasbatch']) {
		$sql .= " AND sm.batch = '".$db->escape($lot['batch'])."'";
	}
	$resql = $db->query($sql);
	$moved = ($resql && ($obj = $db->fetch_object($resql)) ? max(0.0, (float) $obj->qty) : 0.0);
	return max(0.0, $dest['qty'] - $moved);
}

/**
 * Removal of a destination: the stock exit is given back to the warehouse; the order or the manufacturing order stays
 * (it is deleted in Dolibarr if needed)
 *
 * @param	DoliDB				$db			Database handler
 * @param	User				$user		User
 * @param	DoliTraceHarvest	$harvest	Harvest
 * @param	int					$destid		Destination
 * @return	array{0:int,1:string}	1 done or -1 error; message
 */
function dolitraceHarvestDeleteDestination($db, $user, $harvest, $destid)
{
	global $langs;

	$dests = dolitraceHarvestDestinations($db, (int) $harvest->id);
	if (!isset($dests[$destid])) {
		return array(-1, $langs->transnoentities('ErrorRecordNotFound'));
	}
	$dest = $dests[$destid];
	$kinds = dolitraceDestKinds();
	$db->begin();
	if (!empty($kinds[$dest['kind']]['exit'])) {
		$lot = dolitraceHarvestLotStock($db, $harvest);
		if ($lot === null) {
			$db->rollback();
			return array(-1, $langs->transnoentities('DestErrorNoStock'));
		}
		require_once DOL_DOCUMENT_ROOT.'/product/stock/class/mouvementstock.class.php';
		$mouv = new MouvementStock($db);
		$mouv->setOrigin($harvest->element.'@dolitrace', (int) $harvest->id);
		$label = $langs->transnoentities('DestRemoved', $langs->transnoentitiesnoconv($kinds[$dest['kind']]['label']), $harvest->ref);
		if ($mouv->reception($user, $lot['product'], $lot['warehouse'], $dest['qty'], 0, dol_trunc($label, 255, 'right', 'UTF-8', 1), '', '', $lot['batch']) <= 0) {
			$db->rollback();
			return array(-1, $mouv->error ?: implode(' ', (array) $mouv->errors));
		}
	}
	if (!$db->query("DELETE FROM ".$db->prefix()."dolitrace_harvest_dest WHERE rowid = ".((int) $destid))) {
		$db->rollback();
		return array(-1, $db->lasterror());
	}
	$db->commit();
	return array(1, $langs->transnoentities($dest['element_type'] !== '' ? 'DestRemovedDocStays' : 'DestRemovedStock'));
}

/**
 * Link to the document or the stock movement of a destination
 *
 * @param	DoliDB				$db		Database handler
 * @param	array<string,mixed>	$dest	Destination
 * @return	string	HTML
 */
function dolitraceHarvestDestDocument($db, array $dest)
{
	if ($dest['element_type'] == 'commande' && $dest['fk_element'] > 0) {
		require_once DOL_DOCUMENT_ROOT.'/commande/class/commande.class.php';
		$doc = new Commande($db);
		return ($doc->fetch($dest['fk_element']) > 0 ? $doc->getNomUrl(1).' '.$doc->getLibStatut(3) : '');
	}
	if ($dest['element_type'] == 'mo' && $dest['fk_element'] > 0) {
		require_once DOL_DOCUMENT_ROOT.'/mrp/class/mo.class.php';
		$doc = new Mo($db);
		return ($doc->fetch($dest['fk_element']) > 0 ? $doc->getNomUrl(1).' '.$doc->getLibStatut(3) : '');
	}
	return dol_escape_htmltag($dest['doc_ref']);
}

/**
 * Box "Destination of the lot" of a validated harvest: quantity in the warehouse and without destination, destinations
 * given, buttons of the new destinations
 *
 * @param	DoliDB				$db				Database handler
 * @param	DoliTraceHarvest	$harvest		Harvest
 * @param	bool				$canedit		The user can give or remove a destination
 * @return	string	HTML
 */
function dolitraceHarvestDestinationHtml($db, $harvest, $canedit)
{
	global $langs;

	$langs->loadLangs(array('dolitrace@dolitrace', 'orders', 'mrp', 'companies', 'productbatch'));
	$lot = dolitraceHarvestLotStock($db, $harvest);
	$dests = dolitraceHarvestDestinations($db, (int) $harvest->id);
	$kinds = dolitraceDestKinds();
	$out = load_fiche_titre($langs->trans('DestTitle'), '', 'fa-route');
	if ($lot === null) {
		return $out.'<div class="opacitymedium marginbottomonly">'.$langs->trans('DestNoStock').'</div>';
	}
	$free = dolitraceHarvestLotFree($db, $harvest, $lot);
	$qtytext = function ($qty) use ($langs, $lot) {
		return price($qty, 0, $langs, 0, -1, -1).($lot['unit'] !== '' ? ' '.dol_escape_htmltag($lot['unit']) : '');
	};
	$out .= '<div class="marginbottomonly">'.img_picto('', 'stock', 'class="pictofixedwidth"').$langs->trans('DestInWarehouse', $qtytext($lot['available']), $qtytext($lot['received']));
	if ($lot['batch'] !== '') {
		$out .= ' <span class="opacitymedium">('.$langs->trans('Batch').' '.dol_escape_htmltag($lot['batch']).')</span>';
	}
	if (abs($free - $lot['available']) > 1e-9) {
		$out .= ' &middot; '.$langs->trans('DestFree', $qtytext($free));
	}
	$out .= '</div>';

	if (count($dests)) {
		$out .= '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
		$out .= '<tr class="liste_titre"><th>'.$langs->trans('Date').'</th><th>'.$langs->trans('DestKind').'</th><th class="right">'.$langs->trans('Qty').'</th>';
		$out .= '<th>'.$langs->trans('DestRecipient').'</th><th>'.$langs->trans('DestDocument').'</th><th>'.$langs->trans('DestReason').'</th>'.($canedit ? '<th></th>' : '').'</tr>';
		foreach ($dests as $dest) {
			$def = $kinds[$dest['kind']] ?? array('label' => $dest['kind'], 'picto' => 'fa-question');
			$out .= '<tr class="oddeven"><td class="nowraponall">'.dol_print_date($dest['date'], 'day').'</td>';
			$out .= '<td class="nowraponall">'.img_picto('', $def['picto'], 'class="pictofixedwidth opacitymedium"').$langs->trans($def['label']).'</td>';
			$out .= '<td class="right nowraponall">'.$qtytext($dest['qty']).'</td>';
			$out .= '<td class="tdoverflowmax150">'.dol_escape_htmltag($dest['soc']).'</td>';
			$out .= '<td class="nowraponall">'.dolitraceHarvestDestDocument($db, $dest).'</td>';
			$out .= '<td class="tdoverflowmax200" title="'.dol_escape_htmltag($dest['note']).'">'.dol_escape_htmltag($dest['note']).'</td>';
			if ($canedit) {
				$out .= '<td class="right"><a class="reposition" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?id='.((int) $harvest->id).'&action=deletedest&destid='.$dest['id'].'&token='.newToken()).'" title="'.dol_escape_htmltag($langs->trans('DestRemove')).'">'.img_delete().'</a></td>';
			}
			$out .= '</tr>';
		}
		$out .= '</table></div>';
	} else {
		$out .= '<div class="opacitymedium marginbottomonly">'.$langs->trans('DestNone').'</div>';
	}

	if ($canedit && $free > 0) {
		$out .= '<div class="marginbottomonly margintoponly">';
		foreach ($kinds as $code => $def) {
			$out .= '<a class="butAction reposition" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?id='.((int) $harvest->id).'&action=dest_'.$code.'&token='.newToken()).'">'.img_picto('', $def['picto'], 'class="pictofixedwidth"').$langs->trans($def['label']).'</a>';
		}
		$out .= '</div>';
	}
	return $out;
}
