<?php
/* Copyright (C) 2026		Luigi Grillo - doliFarm.com	<info@dolifarm.com>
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
 *       \file       ajax/operation_lots.php
 *       \brief      Lots of a product with stock in the inputs warehouse of the farm of a production plan, for the lot of an operation (JSON)
 */

if (!defined('NOTOKENRENEWAL')) {
	define('NOTOKENRENEWAL', 1);
}
if (!defined('NOREQUIREMENU')) {
	define('NOREQUIREMENU', '1');
}
if (!defined('NOREQUIREHTML')) {
	define('NOREQUIREHTML', '1');
}
if (!defined('NOREQUIREAJAX')) {
	define('NOREQUIREAJAX', '1');
}
if (!defined('NOREQUIRESOC')) {
	define('NOREQUIRESOC', '1');
}
if (!defined('NOCSRFCHECK')) {
	define('NOCSRFCHECK', '1');
}

// Load Dolibarr environment
$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	http_response_code(500);
	die("Include of main fails");
}

/**
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */

dol_include_once('/dolitrace/class/dolitracecropplan.class.php');
dol_include_once('/dolitrace/lib/dolitrace_access.lib.php');

if (!isModEnabled('dolitrace') || !$user->hasRight('dolitrace', 'dolitraceoperation', 'write')) {
	http_response_code(403);
	exit;
}

$productid = GETPOSTINT('fk_product');
$planid = GETPOSTINT('fk_cropplan');
$lots = array();
if ($productid > 0 && isModEnabled('stock') && isModEnabled('productbatch')) {
	$prefix = $db->prefix();
	// Farm of the plan: its warehouse of the technical inputs; without it, every warehouse
	$warehouse = 0;
	if ($planid > 0) {
		$plan = new DoliTraceCropplan($db);
		if ($plan->fetch($planid) > 0) {
			dolitraceCheckAccess($user, $plan);
			if (dol_include_once('/dolifarm/lib/dolifarm_warehouse.lib.php') && function_exists('dolifarmGetFarmWarehouse')) {
				$warehouse = dolifarmGetFarmWarehouse($db, (int) $plan->fk_soc, 'inputs');
			}
		}
	}
	$sql = "SELECT pb.batch, SUM(pb.qty) as qty, MAX(pl.eatby) as eatby FROM ".$prefix."product_batch as pb";
	$sql .= " INNER JOIN ".$prefix."product_stock as ps ON ps.rowid = pb.fk_product_stock";
	$sql .= " INNER JOIN ".$prefix."entrepot as e ON e.rowid = ps.fk_entrepot AND e.entity IN (".getEntity('stock').")";
	$sql .= " LEFT JOIN ".$prefix."product_lot as pl ON pl.fk_product = ps.fk_product AND pl.batch = pb.batch";
	$sql .= " WHERE ps.fk_product = ".((int) $productid)." AND pb.qty > 0";
	if ($warehouse > 0) {
		$sql .= " AND ps.fk_entrepot = ".((int) $warehouse);
	}
	$sql .= " GROUP BY pb.batch ORDER BY MAX(pl.eatby), pb.batch";
	$resql = $db->query($sql);
	if ($resql) {
		$langs->loadLangs(array('dolitrace@dolitrace', 'productbatch'));
		while ($obj = $db->fetch_object($resql)) {
			$text = $obj->batch.' - '.$langs->transnoentities('Stock').' '.price2num($obj->qty, 'MS');
			if ($obj->eatby) {
				$text .= ' - '.$langs->transnoentities('EatByDate').' '.dol_print_date($db->jdate($obj->eatby), 'day');
			}
			$lots[] = array('batch' => (string) $obj->batch, 'text' => $text);
		}
		$db->free($resql);
	} else {
		dol_syslog('operation_lots '.$db->lasterror(), LOG_ERR);
	}
}

top_httphead('application/json');
print json_encode(array('lots' => $lots));
