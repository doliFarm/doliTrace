<?php
/* Copyright (C) 2026      Luigi Grillo - doliFarm.com	<info@dolifarm.com>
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
 *    \file       htdocs/dolitrace/dolitrace_trace.php
 *    \ingroup    dolitrace
 *    \brief      Traceability of a harvested product: search by UUID, short code, lot or reference of the harvest, and
 *                history upstream (farm, plot, crop plan, operations, treatments) and downstream (stock, movements,
 *                customers); traceability sheet in PDF. Read only.
 */

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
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
// Try main.inc.php using relative path
if (!$res && file_exists("../main.inc.php")) {
	$res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

dol_include_once('/dolitrace/class/dolitracetrace.class.php');
dol_include_once('/dolitrace/class/dolitraceharvest.class.php');

$langs->loadLangs(array("dolitrace@dolitrace", "dolifarm@dolifarm", "productbatch", "stocks", "products", "companies", "other"));

$action = GETPOST('action', 'aZ09');
$search = trim(GETPOST('search', 'alphanohtml'));
$id = GETPOSTINT('id');
$uuid = GETPOST('uuid', 'alphanohtml');
if ($uuid !== '' && $search === '') {
	$search = $uuid;
}

// Security check: harvests, then the farm of each harvest through the filter of the queries
if (!isModEnabled('dolitrace') || !$user->hasRight('dolitrace', 'dolitraceharvest', 'read')) {
	accessforbidden();
}

$trace = new DoliTraceTrace($db);

// Search: one harvest found opens its history
$found = array();
// Search by product, plot and period (audit 02, CAMPO-16)
$filters = array(
	'product' => GETPOSTINT('search_product'), 'plot' => GETPOSTINT('search_plot'),
	'date_start' => (int) dol_mktime(0, 0, 0, GETPOSTINT('search_dsmonth'), GETPOSTINT('search_dsday'), GETPOSTINT('search_dsyear')),
	'date_end' => (int) dol_mktime(23, 59, 59, GETPOSTINT('search_demonth'), GETPOSTINT('search_deday'), GETPOSTINT('search_deyear')),
);
$filtered = ($filters['product'] > 0 || $filters['plot'] > 0 || $filters['date_start'] > 0 || $filters['date_end'] > 0);
if ($id <= 0 && $search === '' && $filtered) {
	$found = $trace->search($user, $filters);
	if (!is_array($found)) {
		setEventMessages($trace->error, null, 'errors');
		$found = array();
	}
}
if ($id <= 0 && $search !== '') {
	$found = $trace->find($user, $search);
	if (!is_array($found)) {
		setEventMessages($trace->error, null, 'errors');
		$found = array();
	} elseif (count($found) == 1 && empty($trace->processedLot)) {
		$id = $found[0]['id'];
	}
}

$history = null;
if ($id > 0) {
	$history = $trace->getHistory($user, $id, $langs);
	if (is_int($history)) {
		if ($history < 0) {
			setEventMessages($trace->error, null, 'errors');
		} else {
			setEventMessages($langs->trans('TraceNotFound'), null, 'warnings');
		}
		$history = null;
	}
}

// Traceability sheet in PDF
if ($action == 'pdf' && $history) {
	$content = $trace->toPdf($history, $langs);
	$filename = 'tracciabilita_'.$history['harvest']['ref'].'.pdf';
	dol_syslog('Export of the traceability sheet '.$filename, LOG_INFO);
	top_httphead('application/pdf');
	header('Content-Disposition: attachment; filename="'.dol_sanitizeFileName($filename).'"');
	header('Content-Length: '.strlen($content));
	print $content;
	exit;
}

/*
 * View
 */

$title = $langs->trans('TraceTitle');
llxHeader('', $title, '', '', 0, 0, '', '', '', 'mod-dolitrace page-trace');
print load_fiche_titre($title, '', 'fa-route');

$day = function ($date) {
	return $date ? dol_print_date($date, 'day', 'tzserver') : '';
};
$qty = function ($value, $unit = '') {
	return $value === null ? '' : price(price2num($value, 'MS')).($unit !== '' ? ' '.$unit : '');
};
$harvestlink = function ($hid, $ref) {
	return '<a href="'.dol_buildpath('/dolitrace/dolitraceharvest_card.php', 1).'?id='.((int) $hid).'">'.img_picto('', 'fa-tractor', 'class="pictofixedwidth"').dol_escape_htmltag($ref).'</a>';
};

// Search form: code or lot, or product, plot and period
$form = new Form($db);
$choices = $trace->getSearchChoices($user);
print '<form method="GET" action="'.$_SERVER['PHP_SELF'].'" id="dolitrace-trace-search">';
print '<span class="opacitymedium">'.$langs->trans('TraceHelp').'</span><br><br>';
print '<input type="text" name="search" id="search" class="minwidth400 maxwidth500" autofocus value="'.dol_escape_htmltag($id > 0 && $history ? '' : $search).'" placeholder="'.dol_escape_htmltag($langs->trans('TraceSearchPlaceholder')).'">';
print ' <input type="submit" class="button smallpaddingimp" value="'.dol_escape_htmltag($langs->trans('Search')).'">';
print '</form>';
print '<form method="GET" action="'.$_SERVER['PHP_SELF'].'" id="dolitrace-trace-filters" class="margintoponly">';
print '<span class="opacitymedium paddingright">'.$langs->trans('TraceSearchBy').'</span> ';
print '<span class="nowraponall paddingright">'.img_picto('', 'product', 'class="pictofixedwidth"').$form->selectarray('search_product', $choices['products'], $filters['product'], $langs->trans('HarvestProduct'), 0, 0, '', 0, 0, 0, '', 'maxwidth250').'</span> ';
print '<span class="nowraponall paddingright">'.img_picto('', 'fa-map-marked-alt', 'class="pictofixedwidth"').$form->selectarray('search_plot', $choices['plots'], $filters['plot'], $langs->trans('BioRegisterPlot'), 0, 0, '', 0, 0, 0, '', 'maxwidth250').'</span> ';
print '<span class="nowraponall paddingright">'.$langs->trans('HarvestDate').' '.$form->selectDate($filters['date_start'] ?: -1, 'search_ds', 0, 0, 1, '', 1, 0, 0, '', '', '', '', 1, '', $langs->trans('From')).' ';
print $form->selectDate($filters['date_end'] ?: -1, 'search_de', 0, 0, 1, '', 1, 0, 0, '', '', '', '', 1, '', $langs->trans('to')).'</span> ';
print '<input type="submit" class="button smallpaddingimp" value="'.dol_escape_htmltag($langs->trans('Search')).'">';
if ($filtered) {
	print ' <a href="'.$_SERVER['PHP_SELF'].'" class="paddingleft">'.img_picto($langs->trans('RemoveFilter'), 'searchclear').'</a>';
}
print '</form><br>';

// Visual history in sequence (audit 02, CAMPO-16): one box for each step, dimmed when the step has nothing; a click
// opens the section of the step
$chain = function (array $steps) {
	$out = '<div class="dolitrace-chain" id="dolitrace-trace-chain">';
	$first = true;
	foreach ($steps as $step) {
		if (!$first) {
			$out .= '<span class="dolitrace-chain-arrow fas fa-chevron-right opacitymedium"></span>';
		}
		$first = false;
		$tag = ($step['anchor'] !== '' && empty($step['empty']) ? 'a href="#'.$step['anchor'].'"' : 'div');
		$out .= '<'.$tag.' class="dolitrace-chain-step'.(empty($step['empty']) ? '' : ' opacitymedium').'">';
		$out .= '<div class="dolitrace-chain-title">'.img_picto('', $step['picto'], 'class="pictofixedwidth"').dol_escape_htmltag($step['label']).'</div>';
		$out .= '<div class="dolitrace-chain-value">'.$step['value'].'</div>';
		$out .= ($step['sub'] !== '' ? '<div class="dolitrace-chain-sub opacitymedium small">'.$step['sub'].'</div>' : '');
		$out .= '</'.($tag == 'div' ? 'div' : 'a').'>';
	}
	return $out.'</div>';
};
print '<style>
.dolitrace-chain { display: flex; flex-wrap: wrap; align-items: stretch; gap: 6px; margin: 8px 0 16px 0; }
.dolitrace-chain-step { flex: 1 1 140px; max-width: 220px; border: 1px solid var(--colortopbordertitle1, #ccc); border-radius: 6px; padding: 8px 10px; color: inherit; text-decoration: none; background: var(--colorbacklinepair1, transparent); }
a.dolitrace-chain-step:hover { border-color: var(--colortextlink, #263c5c); text-decoration: none; }
.dolitrace-chain-title { font-size: 0.85em; text-transform: uppercase; letter-spacing: 0.03em; opacity: 0.8; }
.dolitrace-chain-value { font-weight: bold; margin-top: 4px; overflow-wrap: anywhere; }
.dolitrace-chain-arrow { align-self: center; }
@media (max-width: 767px) { .dolitrace-chain-arrow { display: none; } .dolitrace-chain-step { max-width: none; } }
</style>';

// Stock now, customers and movements of a lot (lot of harvest or finished lot)
$downstream = function (array $data, string $suffix) use ($langs, $day, $qty) {
	$stock = array();
	$total = 0.0;
	foreach ($data['stock'] as $line) {
		$stock[] = dol_escape_htmltag($line['warehouse']).': '.$qty($line['qty']);
		$total += (float) $line['qty'];
	}
	print '<div id="dolitrace-trace-stock'.$suffix.'">'.$langs->trans('TraceStockNow').': <strong>'.(count($stock) ? implode(', ', $stock) : '0').'</strong></div>';
	if (count($data['customers'])) {
		$customers = array();
		foreach ($data['customers'] as $name => $value) {
			$customers[] = dol_escape_htmltag($name).' ('.$qty($value).')';
		}
		print '<div>'.$langs->trans('TraceCustomers').': '.implode(', ', $customers).'</div>';
	}
	print '<br><div class="div-table-responsive"><table class="noborder centpercent" id="dolitrace-trace-movements'.$suffix.'">';
	print '<tr class="liste_titre"><th>'.$langs->trans('Date').'</th><th>'.$langs->trans('BioRegisterOrigin').'</th><th>'.$langs->trans('BioRegisterDocument').'</th><th>'.$langs->trans('ThirdParty').'</th>';
	print '<th>'.$langs->trans('Warehouse').'</th><th class="right">'.$langs->trans('BioRegisterIn').'</th><th class="right">'.$langs->trans('BioRegisterOut').'</th><th class="right">'.$langs->trans('BioRegisterBalanceQty').'</th></tr>';
	if (empty($data['movements'])) {
		print '<tr class="oddeven"><td colspan="8"><span class="opacitymedium">'.$langs->trans('None').'</span></td></tr>';
	}
	foreach ($data['movements'] as $line) {
		print '<tr class="oddeven"><td class="nowraponall">'.$day($line['date']).'</td><td>'.$langs->trans('BioRegisterOrigin'.ucfirst(strtolower($line['origin']))).'</td>';
		print '<td>'.dol_escape_htmltag($line['document']).'</td><td>'.dol_escape_htmltag($line['thirdparty']).'</td><td>'.dol_escape_htmltag($line['warehouse']).'</td>';
		print '<td class="right nowraponall">'.$qty($line['qty_in']).'</td><td class="right nowraponall">'.$qty($line['qty_out']).'</td><td class="right nowraponall">'.$qty($line['balance']).'</td></tr>';
	}
	print '</table></div>';
	return $total;
};
// Summary of the customers of a lot for the visual history
$salesummary = function (array $data) use ($langs, $qty) {
	$sold = array_sum($data['customers']);
	return array(
		'value' => (count($data['customers']) ? $langs->trans('TraceChainCustomers', count($data['customers'])) : $langs->trans('TraceChainNoSale')),
		'sub' => (count($data['customers']) ? $qty($sold) : ''),
		'empty' => !count($data['customers']),
	);
};
$stocksummary = function (array $data) use ($qty) {
	$total = 0.0;
	foreach ($data['stock'] as $line) {
		$total += (float) $line['qty'];
	}
	return array('value' => $qty($total), 'sub' => implode(', ', array_map(function ($line) {
		return dol_escape_htmltag($line['warehouse']);
	}, $data['stock'])), 'empty' => (abs($total) < 1e-9));
};

// More harvests found
if (!$history && ($search !== '' || $filtered)) {
	// Lot of a finished product: manufacturing orders that made it, harvests of origin below
	if (!empty($trace->processedLot)) {
		$molinks = array();
		foreach ($trace->processedLot['mos'] as $mo) {
			$molinks[] = '<a href="'.DOL_URL_ROOT.'/mrp/mo_card.php?id='.((int) $mo['id']).'">'.img_picto('', 'mrp', 'class="pictofixedwidth"').dol_escape_htmltag($mo['ref']).'</a>';
		}
		$intermediate = array();
		foreach ($trace->processedLot['intermediate'] as $lot) {
			$intermediate[] = dol_escape_htmltag($lot['product']).' <a href="'.$_SERVER['PHP_SELF'].'?search='.urlencode($lot['batch']).'">'.dol_escape_htmltag($lot['batch']).'</a>';
		}
		print '<div class="info" id="dolitrace-trace-processed">'.$langs->trans('TraceProcessedLot', dol_escape_htmltag($trace->processedLot['lot']), dol_escape_htmltag($trace->processedLot['product'])).' '.implode(', ', $molinks);
		if (count($intermediate)) {
			// Several levels (for example a blend of oils): the lots made by other orders and used for this one
			print '<br>'.$langs->trans('TraceProcessedLevels', (int) $trace->processedLot['levels']).' '.implode(', ', $intermediate);
		}
		print '</div>';

		// Visual history and downstream of the finished lot
		$finished = null;
		if ((int) ($trace->processedLot['product_id'] ?? 0) > 0 && isModEnabled('stock') && $user->hasRight('stock', 'lire')) {
			$finished = $trace->getLotDownstream((int) $trace->processedLot['product_id'], (string) $trace->processedLot['lot']);
		}
		$steps = array(
			array('picto' => 'fa-tractor', 'label' => $langs->trans('TraceChainHarvests'), 'value' => $langs->trans('TraceChainHarvestsCount', count($found)), 'sub' => '', 'anchor' => 'dolitrace-trace-found'),
			array('picto' => 'fa-industry', 'label' => $langs->trans('TraceChainProcessing'), 'value' => $langs->trans('TraceChainOrders', count($trace->processedLot['mos'])),
				'sub' => ((int) $trace->processedLot['levels'] > 1 ? $langs->trans('TraceChainLevels', (int) $trace->processedLot['levels']) : ''), 'anchor' => 'dolitrace-trace-processed'),
			array('picto' => 'fa-barcode', 'label' => $langs->trans('TraceChainFinishedLot'), 'value' => dol_escape_htmltag($trace->processedLot['lot']), 'sub' => dol_escape_htmltag($trace->processedLot['product']), 'anchor' => ''),
		);
		if ($finished !== null) {
			$steps[] = array_merge(array('picto' => 'fa-warehouse', 'label' => $langs->trans('TraceChainStock'), 'anchor' => 'dolitrace-trace-stock-finished'), $stocksummary($finished));
			$steps[] = array_merge(array('picto' => 'fa-truck', 'label' => $langs->trans('TraceChainSales'), 'anchor' => 'dolitrace-trace-movements-finished'), $salesummary($finished));
		}
		print $chain($steps);
		if ($finished !== null) {
			print load_fiche_titre($langs->trans('TraceSectionFinishedLot', dol_escape_htmltag($trace->processedLot['lot'])), '', 'fa-truck');
			$downstream($finished, '-finished');
			print '<br>';
		}
		print load_fiche_titre($langs->trans('TraceSectionHarvestsOfOrigin'), '', 'fa-tractor');
	}
	print '<div class="div-table-responsive"><table class="noborder centpercent" id="dolitrace-trace-found">';
	print '<tr class="liste_titre"><th>'.$langs->trans('Ref').'</th><th>'.$langs->trans('HarvestDate').'</th><th>'.$langs->trans('HarvestProduct').'</th>';
	print '<th>'.$langs->trans('HarvestBatch').'</th><th>'.$langs->trans('BioRegisterPlot').'</th><th>'.$langs->trans('TreatmentFarm').'</th><th class="right">'.$langs->trans('HarvestQty').'</th><th></th></tr>';
	if (empty($found)) {
		print '<tr class="oddeven"><td colspan="8"><span class="opacitymedium">'.$langs->trans('TraceNothingFound').'</span></td></tr>';
	}
	foreach ($found as $line) {
		print '<tr class="oddeven"><td>'.$harvestlink($line['id'], $line['ref']).'</td><td>'.$day($line['date']).'</td><td>'.dol_escape_htmltag($line['product']).'</td>';
		print '<td>'.dol_escape_htmltag($line['batch']).'</td><td>'.dol_escape_htmltag($line['plot']).'</td><td>'.dol_escape_htmltag($line['farm']).'</td>';
		print '<td class="right nowraponall">'.$qty($line['qty'], $line['unit']).'</td>';
		print '<td class="right"><a class="button smallpaddingimp" href="'.$_SERVER['PHP_SELF'].'?id='.$line['id'].'">'.$langs->trans('TraceOpen').'</a></td></tr>';
	}
	print '</table></div>';
}

if ($history) {
	$h = $history['harvest'];
	$p = $history['plot'];
	$cp = $history['cropplan'];
	$statuslabels = array('BIO' => 'BioRegisterFilterBIO', 'INCONV' => 'BioRegisterFilterINCONV', 'NONBIO' => 'BioRegisterFilterNONBIO');
	// Organic status only when a managed farm is organic, or always by the setup of doliFarm (audit 02, CAMPO-18)
	dol_include_once('/dolifarm/lib/dolifarm_bio.lib.php');
	$bioshow = (!function_exists('dolifarmBioInUse') || dolifarmBioInUse());

	if (count($history['warnings'])) {
		print '<div class="warning" id="dolitrace-trace-warnings">'.implode('<br>', array_map('dol_escape_htmltag', $history['warnings'])).'</div>';
	}

	print '<div class="tabsAction">';
	print '<a class="butAction" href="'.$_SERVER['PHP_SELF'].'?id='.$h['id'].'&action=pdf&token='.newToken().'">'.$langs->trans('TraceExportPdf').'</a>';
	print '</div>';

	// Visual history: origin, operations and treatments, harvest, processing, stock, sales
	$steps = array();
	$steps[] = array('picto' => 'fa-map-marked-alt', 'label' => $langs->trans('TraceChainOrigin'), 'value' => dol_escape_htmltag(trim($p['ref'].' - '.$p['label'], ' -')),
		'sub' => dol_escape_htmltag(trim($cp['crop'].($p['comune'] !== '' ? ', '.$p['comune'] : ''), ', ')), 'anchor' => 'dolitrace-trace-origin');
	if (isset($history['operations']) || isset($history['treatments'])) {
		$nbop = count($history['operations'] ?? array());
		$nbtr = count($history['treatments'] ?? array());
		$steps[] = array('picto' => 'fa-seedling', 'label' => $langs->trans('TraceChainField'), 'value' => $langs->trans('TraceChainOperations', $nbop),
			'sub' => $langs->trans('TraceChainTreatments', $nbtr), 'anchor' => ($nbop ? 'dolitrace-trace-operations' : 'dolitrace-trace-treatments'), 'empty' => ($nbop + $nbtr == 0));
	}
	$steps[] = array('picto' => 'fa-tractor', 'label' => $langs->trans('TraceChainHarvest'), 'value' => $day($h['date']).' &middot; '.$qty($h['qty'], $h['unit']),
		'sub' => dol_escape_htmltag($h['batch']), 'anchor' => 'dolitrace-trace-harvest');
	if (isset($history['processing'])) {
		$produced = 0;
		foreach ($history['processing'] as $line) {
			$produced += count($line['produced']);
		}
		$steps[] = array('picto' => 'fa-industry', 'label' => $langs->trans('TraceChainProcessing'), 'value' => (count($history['processing']) ? $langs->trans('TraceChainOrders', count($history['processing'])) : $langs->trans('TraceChainNoProcessing')),
			'sub' => ($produced ? $langs->trans('TraceChainProducedLots', $produced) : ''), 'anchor' => 'dolitrace-trace-processing', 'empty' => !count($history['processing']));
	}
	if (isset($history['movements'])) {
		$steps[] = array_merge(array('picto' => 'fa-warehouse', 'label' => $langs->trans('TraceChainStock'), 'anchor' => 'dolitrace-trace-stock'), $stocksummary($history));
		$sale = $salesummary($history);
		if (!empty($history['destinations'])) {
			$sale['sub'] = trim($sale['sub'].' '.$langs->trans('TraceChainDestinations', count($history['destinations'])));
			$sale['empty'] = false;
		}
		$steps[] = array_merge(array('picto' => 'fa-truck', 'label' => $langs->trans('TraceChainSales'), 'anchor' => (!empty($history['destinations']) && empty($history['customers']) ? 'dolitrace-trace-destinations' : 'dolitrace-trace-movements')), $sale);
	}
	print $chain($steps);

	// Harvest and lot, with the QR code of the harvest
	print '<div class="fichecenter"><div class="fichehalfleft">';
	print load_fiche_titre($langs->trans('TraceSectionHarvest'), '', 'fa-tractor');
	print '<table class="border centpercent tableforfield" id="dolitrace-trace-harvest">';
	print '<tr><td class="titlefield">'.$langs->trans('Ref').'</td><td>'.$harvestlink($h['id'], $h['ref']).($h['label'] !== '' ? ' - '.dol_escape_htmltag($h['label']) : '').'</td></tr>';
	print '<tr><td>'.$langs->trans('HarvestProduct').'</td><td>'.dol_escape_htmltag($h['product']).'</td></tr>';
	print '<tr><td>'.$langs->trans('HarvestBatch').'</td><td>'.dol_escape_htmltag($h['batch']).'</td></tr>';
	print '<tr><td>'.$langs->trans('HarvestDate').'</td><td>'.$day($h['date']).'</td></tr>';
	print '<tr><td>'.$langs->trans('HarvestQty').'</td><td>'.$qty($h['qty'], $h['unit']).'</td></tr>';
	if ($bioshow || in_array($h['bio_status'], array('BIO', 'INCONV'), true)) {
	print '<tr><td>'.$langs->trans('HarvestBioStatus').'</td><td>'.($h['bio_status'] !== '' ? $langs->trans($statuslabels[$h['bio_status']] ?? $h['bio_status']) : '').'</td></tr>';
	}
	print '<tr><td>'.$langs->trans('TraceUuid').'</td><td class="wordbreak"><span class="fa fa-fingerprint opacitymedium paddingright"></span>'.dol_escape_htmltag($h['uuid']).'</td></tr>';
	print '<tr><td>'.$langs->trans('TraceShortCode').'</td><td><strong>'.dol_escape_htmltag($h['short']).'</strong></td></tr>';
	if ($h['note_public'] !== '') {
		print '<tr><td>'.$langs->trans('NotePublic').'</td><td>'.dol_htmlentitiesbr($h['note_public']).'</td></tr>';
	}
	print '</table>';
	print '</div><div class="fichehalfright">';
	print load_fiche_titre($langs->trans('TraceSectionOrigin'), '', 'fa-map-marked-alt');
	print '<table class="border centpercent tableforfield" id="dolitrace-trace-origin">';
	foreach ($history['farm']['header'] as $i => $line) {
		print '<tr><td class="titlefield">'.($i == 0 ? $langs->trans('TreatmentFarm') : '').'</td><td>'.dol_escape_htmltag($line).'</td></tr>';
	}
	print '<tr><td>'.$langs->trans('TraceDossier').'</td><td>'.dol_escape_htmltag($history['farm']['dossier']).'</td></tr>';
	print '<tr><td>'.$langs->trans('BioRegisterPlot').'</td><td>';
	if ($p['id'] > 0) {
		print '<a href="'.dol_buildpath('/dolifarm/dolifarmplot_card.php', 1).'?id='.$p['id'].'">'.dol_escape_htmltag(trim($p['ref'].' - '.$p['label'], ' -')).'</a>';
	}
	print '</td></tr>';
	print '<tr><td>'.$langs->trans('TraceCadastral').'</td><td>'.dol_escape_htmltag(trim($p['comune'].' '.($p['sheet'] !== '' ? $langs->trans('TraceSheetParcel', $p['sheet'], $p['parcel']) : ''))).'</td></tr>';
	print '<tr><td>'.$langs->trans('BioRegisterSurface').'</td><td>'.$qty($p['surface'], 'ha').'</td></tr>';
	if ($bioshow || !in_array((string) ($p['bio_code'] ?? ''), array('', 'CONV'), true)) {
		print '<tr><td>'.$langs->trans('BioRegisterPlotStatus').'</td><td>'.dol_escape_htmltag($p['bio_label']).'</td></tr>';
	}
	print '<tr><td>'.$langs->trans('BioRegisterCropPlan').'</td><td><a href="'.dol_buildpath('/dolitrace/dolitracecropplan_card.php', 1).'?id='.$cp['id'].'">'.dol_escape_htmltag(trim($cp['ref'].' - '.$cp['label'], ' -')).'</a>';
	// The traceability follows the whole history of the crop plan
	print ' &nbsp; <a href="'.dol_buildpath('/dolitrace/dolitracecropplan_history.php', 1).'?id='.$cp['id'].'">'.img_picto('', 'fa-route', 'class="pictofixedwidth"').$langs->trans('CropPlanHistoryOpen').'</a></td></tr>';
	print '<tr><td>'.$langs->trans('BioRegisterCrop').'</td><td>'.dol_escape_htmltag($cp['crop']).($cp['crop_eppo'] !== '' ? ' <span class="opacitymedium">('.dol_escape_htmltag($cp['crop_eppo']).')</span>' : '').'</td></tr>';
	print '<tr><td>'.$langs->trans('TraceCropPeriod').'</td><td>'.trim($day($cp['date_start']).' - '.$day($cp['date_end']), ' -').'</td></tr>';
	print '</table>';
	print '</div></div><div class="clearboth"></div>';

	// Other harvests of the lot
	if (count($history['lot'])) {
		print load_fiche_titre($langs->trans('TraceSectionLot'), '', 'fa-boxes');
		print '<div class="div-table-responsive"><table class="noborder centpercent" id="dolitrace-trace-lot">';
		print '<tr class="liste_titre"><th>'.$langs->trans('Ref').'</th><th>'.$langs->trans('HarvestDate').'</th><th>'.$langs->trans('BioRegisterPlot').'</th><th class="right">'.$langs->trans('HarvestQty').'</th>'.($bioshow ? '<th>'.$langs->trans('BioRegisterStatus').'</th>' : '').'<th></th></tr>';
		foreach ($history['lot'] as $line) {
			print '<tr class="oddeven"><td>'.$harvestlink($line['id'], $line['ref']).'</td><td>'.$day($line['date']).'</td><td>'.dol_escape_htmltag($line['plot']).'</td>';
			print '<td class="right nowraponall">'.$qty($line['qty'], $line['unit']).'</td>'.($bioshow ? '<td>'.($line['bio_status'] !== '' ? $langs->trans($statuslabels[$line['bio_status']] ?? $line['bio_status']) : '').'</td>' : '');
			print '<td class="right"><a class="button smallpaddingimp" href="'.$_SERVER['PHP_SELF'].'?id='.$line['id'].'">'.$langs->trans('TraceOpen').'</a></td></tr>';
		}
		print '</table></div>';
	}

	// Operations of the crop plan
	if (isset($history['operations'])) {
		print load_fiche_titre($langs->trans('TraceSectionOperations'), '', 'fa-seedling');
		print '<div class="div-table-responsive"><table class="noborder centpercent" id="dolitrace-trace-operations">';
		print '<tr class="liste_titre"><th>'.$langs->trans('Date').'</th><th>'.$langs->trans('Ref').'</th><th>'.$langs->trans('Type').'</th><th>'.$langs->trans('Label').'</th>';
		print '<th>'.$langs->trans('Product').'</th><th>'.$langs->trans('Batch').'</th><th class="right">'.$langs->trans('Qty').'</th>'.($bioshow ? '<th>'.$langs->trans('BioRegisterStatus').'</th>' : '').'</tr>';
		if (empty($history['operations'])) {
			print '<tr class="oddeven"><td colspan="'.($bioshow ? 8 : 7).'"><span class="opacitymedium">'.$langs->trans('None').'</span></td></tr>';
		}
		foreach ($history['operations'] as $line) {
			print '<tr class="oddeven"><td class="nowraponall">'.$day($line['date']).'</td>';
			print '<td><a href="'.dol_buildpath('/dolitrace/dolitraceoperation_card.php', 1).'?id='.$line['id'].'">'.dol_escape_htmltag($line['ref']).'</a></td>';
			print '<td>'.($line['seeding'] ? '<span class="fa fa-seedling paddingright"></span>' : '').dol_escape_htmltag($line['type_label']).'</td><td>'.dol_escape_htmltag($line['label']).'</td>';
			print '<td>'.dol_escape_htmltag($line['product']).'</td><td>'.dol_escape_htmltag($line['batch']).'</td><td class="right nowraponall">'.$qty($line['qty']).'</td>';
			if ($bioshow) {
				print '<td>'.($line['seed_status'] !== '' ? $langs->trans($statuslabels[$line['seed_status']] ?? $line['seed_status']) : '').($line['bdsb_ref'] !== '' ? ' <span class="opacitymedium">'.dol_escape_htmltag($line['bdsb_ref']).'</span>' : '').'</td></tr>';
			} else {
				print '</tr>';
			}
		}
		print '</table></div>';
	}

	// Treatments and fertilizations up to the harvest
	if (isset($history['treatments'])) {
		$s = $history['treatment_summary'];
		print load_fiche_titre($langs->trans('TraceSectionTreatments'), '', 'fa-spray-can');
		print '<div class="opacitymedium" id="dolitrace-trace-summary">'.$langs->trans('TraceSummary', $s['protection'], $s['fertilization']);
		if ($s['last_protection']) {
			print ' '.$langs->trans('TraceSummaryLast', $day($s['last_protection']), $s['last_days']);
		}
		if ($s['all_organic']) {
			print ' '.$langs->trans('TraceSummaryOrganic');
		}
		print '</div>';
		print '<div class="div-table-responsive"><table class="noborder centpercent" id="dolitrace-trace-treatments">';
		print '<tr class="liste_titre"><th>'.$langs->trans('Date').'</th><th>'.$langs->trans('Ref').'</th><th>'.$langs->trans('Product').'</th><th>'.$langs->trans('TraceSubstance').'</th>';
		print '<th>'.$langs->trans('TraceAdversity').'</th><th class="right">'.$langs->trans('TraceDose').'</th><th class="right">'.$langs->trans('Qty').'</th><th>'.$langs->trans('Batch').'</th>';
		print '<th class="right">'.$langs->trans('TraceDaysSafety').'</th></tr>';
		if (empty($history['treatments'])) {
			print '<tr class="oddeven"><td colspan="9"><span class="opacitymedium">'.$langs->trans('None').'</span></td></tr>';
		}
		foreach ($history['treatments'] as $line) {
			print '<tr class="oddeven"><td class="nowraponall">'.$day($line['date']).'</td>';
			print '<td><a href="'.dol_buildpath('/dolitrace/dolitracetreatment_card.php', 1).'?id='.$line['id'].'">'.dol_escape_htmltag($line['ref']).'</a></td>';
			print '<td><span class="fa '.($line['kind'] == 2 ? 'fa-flask' : 'fa-spray-can').' opacitymedium paddingright"></span>'.dol_escape_htmltag($line['product_label']).($line['reg_number'] !== '' ? ' <span class="opacitymedium">'.dol_escape_htmltag($line['reg_number']).'</span>' : '').'</td>';
			print '<td class="tdoverflowmax200" title="'.dol_escape_htmltag($line['substance']).'">'.dol_escape_htmltag($line['substance']).'</td><td>'.dol_escape_htmltag($line['adversity']).'</td>';
			print '<td class="right nowraponall">'.$qty($line['dose'], $line['dose_unit']).'</td><td class="right nowraponall">'.$qty($line['qty'], $line['unit']).'</td><td>'.dol_escape_htmltag($line['batch']).'</td>';
			$days = (string) $line['days_before'].($line['safety_days'] !== null ? ' / '.$line['safety_days'] : '');
			print '<td class="right nowraponall">'.($line['safety_ok'] === false ? '<span class="warning" title="'.dol_escape_htmltag($langs->trans('TraceSafetyNotKept')).'">'.$days.'</span>' : $days).'</td></tr>';
		}
		print '</table></div>';
	}

	// Downstream: stock and movements of the lot, customers
	if (isset($history['movements'])) {
		print load_fiche_titre($langs->trans('TraceSectionDownstream'), '', 'fa-truck');
		$downstream($history, '');
	}

	// Destinations given to the lot from the harvest (audit 02, CAMPO-09)
	if (!empty($history['destinations'])) {
		dol_include_once('/dolitrace/lib/dolitrace_destination.lib.php');
		$destkinds = dolitraceDestKinds();
		print load_fiche_titre($langs->trans('TraceSectionDestinations'), '', 'fa-route');
		print '<div class="div-table-responsive"><table class="noborder centpercent" id="dolitrace-trace-destinations">';
		print '<tr class="liste_titre"><th>'.$langs->trans('Date').'</th><th>'.$langs->trans('DestKind').'</th><th class="right">'.$langs->trans('Qty').'</th>';
		print '<th>'.$langs->trans('DestRecipient').'</th><th>'.$langs->trans('DestDocument').'</th><th>'.$langs->trans('DestReason').'</th></tr>';
		foreach ($history['destinations'] as $dest) {
			$def = $destkinds[$dest['kind']] ?? array('label' => $dest['kind'], 'picto' => 'fa-question');
			print '<tr class="oddeven"><td class="nowraponall">'.$day($dest['date']).'</td><td>'.img_picto('', $def['picto'], 'class="pictofixedwidth opacitymedium"').$langs->trans($def['label']).'</td>';
			print '<td class="right nowraponall">'.$qty($dest['qty']).'</td><td>'.dol_escape_htmltag($dest['soc']).'</td><td>'.dolitraceHarvestDestDocument($db, $dest).'</td>';
			print '<td>'.dol_escape_htmltag($dest['note']).'</td></tr>';
		}
		print '</table></div>';
	}

	// Processing: manufacturing orders that consumed the lot, lots of finished product (open their traceability)
	if (!empty($history['processing'])) {
		print load_fiche_titre($langs->trans('TraceSectionProcessing'), '', 'fa-industry');
		print '<div class="div-table-responsive"><table class="noborder centpercent" id="dolitrace-trace-processing">';
		$multilevel = (max(array_column($history['processing'], 'level')) > 1);
		print '<tr class="liste_titre">'.($multilevel ? '<th class="center">'.$langs->trans('TraceLevel').'</th>' : '').'<th>'.$langs->trans('Date').'</th><th>'.$langs->trans('TraceManufacturingOrder').'</th>';
		print ($multilevel ? '<th>'.$langs->trans('TraceLotConsumed').'</th>' : '').'<th class="right">'.$langs->trans('TraceQtyConsumed').'</th>';
		print '<th>'.$langs->trans('TraceProducedLots').'</th></tr>';
		foreach ($history['processing'] as $line) {
			$produced = array();
			foreach ($line['produced'] as $lot) {
				$lotlink = ($lot['batch'] !== '' ? ' <a href="'.$_SERVER['PHP_SELF'].'?search='.urlencode($lot['batch']).'">'.dol_escape_htmltag($lot['batch']).'</a>' : '');
				$produced[] = dol_escape_htmltag($lot['product']).$lotlink.' ('.$qty($lot['qty']).')';
			}
			print '<tr class="oddeven">'.($multilevel ? '<td class="center">'.((int) $line['level']).'</td>' : '').'<td class="nowraponall">'.$day($line['date']).'</td>';
			print '<td><a href="'.DOL_URL_ROOT.'/mrp/mo_card.php?id='.((int) $line['id']).'">'.img_picto('', 'mrp', 'class="pictofixedwidth"').dol_escape_htmltag($line['ref']).'</a></td>';
			print ($multilevel ? '<td>'.dol_escape_htmltag($line['consumed']).'</td>' : '');
			print '<td class="right nowraponall">'.$qty($line['qty']).'</td><td>'.(count($produced) ? implode('<br>', $produced) : '<span class="opacitymedium">'.$langs->trans('TraceNothingProduced').'</span>').'</td></tr>';
		}
		print '</table></div>';
	}
}

llxFooter();
$db->close();
