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
 *	\file       dolitrace/dolitrace_notebook.php
 *	\ingroup    dolitrace
 *	\brief      Field notebook as one list (plan A+, step 1): crop operations, records of the register of treatments and
 *	            fertilizations and harvests of the farms the user can see; filters by farm, technician, type, status,
 *	            production plan and period, kept when the user comes back.
 */

// Load Dolibarr environment
$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
}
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
/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */

dol_include_once('/dolitrace/lib/dolitrace_notebook.lib.php');
dol_include_once('/dolifarm/lib/dolifarm_area.lib.php');
dol_include_once('/dolifarm/lib/dolifarm_icons.lib.php');
dol_include_once('/dolifarm/class/dolifarmplot.class.php');
dol_include_once('/dolitrace/class/dolitracecropplan.class.php');

$langs->loadLangs(array('dolitrace@dolitrace', 'dolifarm@dolifarm', 'companies', 'products'));

if (!isModEnabled('dolitrace')) {
	accessforbidden('Module not enabled');
}
$sources = dolitraceNotebookSources();
$canread = false;
foreach ($sources as $def) {
	$canread = $canread || $user->hasRight('dolitrace', $def['read'], 'read');
}
if (!$canread) {
	accessforbidden();
}

$limit = GETPOSTINT('limit') ?: $conf->liste_limit;
$page = max(0, GETPOSTISSET('pageplusone') ? (GETPOSTINT('pageplusone') - 1) : GETPOSTINT('page'));
$sortfield = GETPOST('sortfield', 'aZ09comma') ?: 'date';
$sortorder = GETPOST('sortorder', 'aZ09comma') ?: 'DESC';
if (!in_array($sortfield, array('date', 'ref', 'farm'), true)) {
	$sortfield = 'date';
}
$sortorder = (strtoupper($sortorder) == 'ASC' ? 'ASC' : 'DESC');

// Filters: from the request, otherwise the ones of the last visit (coming back from a record keeps the view)
$reset = (GETPOST('button_removefilter_x', 'alpha') || GETPOST('button_removefilter.x', 'alpha') || GETPOST('button_removefilter', 'alpha'));
$fromrequest = (GETPOSTISSET('socid') || GETPOSTISSET('type') || GETPOSTISSET('status') || GETPOSTISSET('search_sale') || GETPOSTISSET('fk_cropplan')
	|| GETPOSTISSET('search_plan') || GETPOSTISSET('search_all') || GETPOSTISSET('dsyear') || GETPOSTISSET('deyear'));
$saved = (!$reset && !$fromrequest && isset($_SESSION['dolitrace_notebook']) && is_array($_SESSION['dolitrace_notebook']) ? $_SESSION['dolitrace_notebook'] : null);
if ($saved !== null) {
	$filters = $saved;
} else {
	$filters = array(
		'socid' => ($reset ? 0 : GETPOSTINT('socid')),
		'sale' => dolifarmSaleFilterValue(),
		'type' => ($reset ? '' : GETPOST('type', 'alphanohtml')),
		'status' => ($reset ? '' : GETPOST('status', 'aZ09')),
		'fk_cropplan' => ($reset ? 0 : GETPOSTINT('fk_cropplan')),
		'search_plan' => ($reset ? '' : trim(GETPOST('search_plan', 'alphanohtml'))),
		'search_all' => ($reset ? '' : trim(GETPOST('search_all', 'alphanohtml'))),
		'date_start' => ($reset ? 0 : (int) dol_mktime(0, 0, 0, GETPOSTINT('dsmonth'), GETPOSTINT('dsday'), GETPOSTINT('dsyear'))),
		'date_end' => ($reset ? 0 : (int) dol_mktime(23, 59, 59, GETPOSTINT('demonth'), GETPOSTINT('deday'), GETPOSTINT('deyear'))),
	);
	$_SESSION['dolitrace_notebook'] = $filters;
}
$farms = dolifarmAreaFarms($db, $user);
if ($filters['socid'] > 0 && !isset($farms[$filters['socid']])) {
	$filters['socid'] = 0;
}
$typeoptions = dolitraceNotebookTypeOptions($db, $user);
$types = array();
foreach ($typeoptions as $options) {
	$types += $options;
}
if (!isset($types[$filters['type']])) {
	$filters['type'] = '';
}
if (!isset(dolitraceNotebookStatusOptions()[$filters['status']])) {
	$filters['status'] = '';
}
// Production plan from a link: the plan the user can see, shown by its reference
$cropplan = null;
if ($filters['fk_cropplan'] > 0) {
	$cropplan = new DoliTraceCropplan($db);
	if ($cropplan->fetch($filters['fk_cropplan']) <= 0 || !dolifarmUserCanSeeSoc($user, (int) $cropplan->fk_soc)) {
		$cropplan = null;
		$filters['fk_cropplan'] = 0;
	}
}

// Parameters of the links of the page (pages, sort)
$param = '&socid='.((int) $filters['socid']).'&type='.urlencode($filters['type']).'&status='.urlencode($filters['status']).'&search_sale='.((int) $filters['sale']);
$param .= '&fk_cropplan='.((int) $filters['fk_cropplan']).'&search_plan='.urlencode($filters['search_plan']).'&search_all='.urlencode($filters['search_all']);
foreach (array('ds' => $filters['date_start'], 'de' => $filters['date_end']) as $prefix => $date) {
	if ($date > 0) {
		$param .= '&'.$prefix.'day='.dol_print_date($date, '%d').'&'.$prefix.'month='.dol_print_date($date, '%m').'&'.$prefix.'year='.dol_print_date($date, '%Y');
	}
}
if ($limit != $conf->liste_limit) {
	$param .= '&limit='.((int) $limit);
}
$param .= '&mainmenu=dolifarm&leftmenu=dolitrace_notebook';


/*
 * View
 */

$data = dolitraceNotebookRecords($db, $user, $filters, $sortfield, $sortorder, $limit, $page * $limit);
if ($data !== null && $page > 0 && $page * $limit >= $data['total']) {
	$page = 0;
	$data = dolitraceNotebookRecords($db, $user, $filters, $sortfield, $sortorder, $limit, 0);
}
if ($data === null) {
	setEventMessages($langs->trans('ErrorSQL'), null, 'errors');
	$data = array('total' => 0, 'rows' => array());
}
$form = new Form($db);
$multifarm = (count($farms) > 1);

$title = $langs->trans('MenuFieldNotebook');
llxHeader('', $title, '', '', 0, 0, '', '', '', 'mod-dolitrace page-notebook');

// New record: the page of the choice of what to record (plan A+, step 2)
$newbuttons = '';
if ($user->hasRight('dolitrace', 'dolitraceoperation', 'write') || $user->hasRight('dolitrace', 'dolitracetreatment', 'write') || $user->hasRight('dolitrace', 'dolitraceharvest', 'write')) {
	$newbuttons = dolGetButtonTitle($langs->trans('NotebookNew'), '', 'fa fa-plus-circle', dol_buildpath('/dolitrace/dolitrace_new.php', 1).($cropplan ? '?fk_cropplan='.$cropplan->id : ''));
}

print '<form method="GET" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'" name="notebookform">';
print '<input type="hidden" name="mainmenu" value="dolifarm"><input type="hidden" name="leftmenu" value="dolitrace_notebook">';
print '<input type="hidden" name="sortfield" value="'.dol_escape_htmltag($sortfield).'">';
print '<input type="hidden" name="sortorder" value="'.dol_escape_htmltag($sortorder).'">';
print '<input type="hidden" name="page" value="'.((int) $page).'">';

print_barre_liste($title, $page, $_SERVER['PHP_SELF'], $param, $sortfield, $sortorder, '', count($data['rows']), $data['total'], dolifarm_get_fa_icon('dolitrace'), 0, $newbuttons, '', $limit, 0, 0, 1);
print '<div class="opacitymedium marginbottomonly">'.$langs->trans('NotebookHelp').'</div>';
// The lists of each kind, with all their columns, the mass actions and the export of Dolibarr (plan A+, step 3)
$detailed = array();
foreach (array('operation' => array('dolitraceoperation_list.php', 'NotebookGroupOperations'), 'treatment' => array('dolitracetreatment_list.php', 'NotebookGroupRegister'), 'harvest' => array('dolitraceharvest_list.php', 'NotebookGroupHarvests')) as $source => $list) {
	if ($user->hasRight('dolitrace', $sources[$source]['read'], 'read')) {
		$detailed[] = '<a href="'.dol_buildpath('/dolitrace/'.$list[0], 1).'?mainmenu=dolifarm&leftmenu=dolitrace_notebook">'.img_picto('', $sources[$source]['picto'], 'class="pictofixedwidth"').$langs->trans($list[1]).'</a>';
	}
}
if (count($detailed)) {
	print '<div class="small marginbottomonly"><span class="opacitymedium">'.$langs->trans('NotebookDetailedLists').'</span> '.implode(' &nbsp; ', $detailed).'</div>';
}

// Weather of the plots of the production plans in progress (doliField), for the farm, the sales representative and the
// plan of the filters (a plan chosen: its plot, even if the plan is over)
if (isModEnabled('dolifield') && $user->hasRight('dolifield', 'read') && $user->hasRight('dolitrace', 'dolitracecropplan', 'read')
	&& dol_include_once('/dolifield/lib/dolifield_plotweather.lib.php') && function_exists('dolifieldPlotsWeatherTable')) {
	$sql = "SELECT DISTINCT pl.rowid, pl.ref, pl.label FROM ".$db->prefix()."dolitrace_cropplan as c";
	$sql .= " INNER JOIN ".$db->prefix()."dolifarm_plot as pl ON pl.rowid = c.fk_plot";
	$sql .= " WHERE c.entity IN (".getEntity('dolitracecropplan').")";
	$sql .= ($filters['fk_cropplan'] > 0 ? " AND c.rowid = ".((int) $filters['fk_cropplan']) : " AND c.status = 1");
	$sql .= dolifarmSqlSocFilter($user, 'c.fk_soc');
	if ($filters['socid'] > 0) {
		$sql .= " AND c.fk_soc = ".((int) $filters['socid']);
	}
	if ($filters['sale'] > 0) {
		$sql .= dolifarmSqlSaleFilter((int) $filters['sale'], 'c.fk_soc');
	}
	$sql .= " ORDER BY pl.ref".$db->plimit(31);
	$resql = $db->query($sql);
	$weatherplots = array();
	if ($resql) {
		while ($obj = $db->fetch_object($resql)) {
			$weatherplots[(int) $obj->rowid] = array('ref' => (string) $obj->ref, 'label' => (string) $obj->label);
		}
		$db->free($resql);
	}
	$more = (count($weatherplots) > 30);
	$weatherplots = array_slice($weatherplots, 0, 30, true);
	print dolifieldPlotsWeatherTable($db, $user, $weatherplots, $langs->trans('NotebookWeatherTitle'), ($more ? $langs->trans('NotebookWeatherMore', 30) : ''));
	if (count($weatherplots)) {
		print '<br>';
	}
}

// Register of treatments and fertilizations as a print of the list (plan A+, step 5): PDF, CSV and JSON of the export
// page, for the farm and the period chosen above; the content required by the law stays the one of the export
$registerview = in_array($filters['type'], array('treatment', 'treatment1', 'treatment2'), true) && $user->hasRight('dolitrace', 'dolitracetreatment', 'read');
if ($registerview) {
	$exportform = 'dolitrace-register-export';
	print '<div class="info clearboth" id="dolitrace-register-print">';
	print '<strong>'.img_picto('', 'fa-file-pdf', 'class="pictofixedwidth"').$langs->trans('NotebookRegisterPrint').'</strong>';
	print '<div class="opacitymedium small marginbottomonly">'.$langs->trans('NotebookRegisterPrintHelp').'</div>';
	print '<button type="submit" class="button smallpaddingimp" form="'.$exportform.'" name="format" value="pdf">'.img_picto('', 'fa-download', 'class="pictofixedwidth"').$langs->trans('ExportDownloadPdf').'</button> ';
	print '<button type="submit" class="button smallpaddingimp" form="'.$exportform.'" name="format" value="csv">'.img_picto('', 'fa-file-csv', 'class="pictofixedwidth"').$langs->trans('TreatmentExportCsv').'</button> ';
	print '<button type="submit" class="button smallpaddingimp" form="'.$exportform.'" name="format" value="json">'.img_picto('', 'fa-file-code', 'class="pictofixedwidth"').$langs->trans('TreatmentExportJson').'</button> ';
	print '<label class="marginleftonly"><input type="checkbox" form="'.$exportform.'" name="withcanceled" value="1"> '.$langs->trans('TreatmentExportWithCanceled').'</label>';
	print ' &nbsp; <a class="small" href="'.dol_buildpath('/dolitrace/dolitracetreatment_export.php', 1).'?mainmenu=dolifarm&leftmenu=dolitrace_notebook">'.$langs->trans('NotebookRegisterMoreChoices').'</a>';
	print '</div>';
}

// Filters
print '<div class="liste_titre liste_titre_bydiv centpercent">';
if ($multifarm) {
	print '<div class="divsearchfield">'.img_picto('', 'company', 'class="pictofixedwidth"');
	print '<select name="socid" class="flat maxwidth250" aria-label="'.dol_escape_htmltag($langs->trans('ReviewFarm')).'">';
	print '<option value="0">'.dol_escape_htmltag($langs->trans('ReviewAllFarms', count($farms))).'</option>';
	foreach ($farms as $id => $name) {
		print '<option value="'.((int) $id).'"'.($id == $filters['socid'] ? ' selected' : '').'>'.dol_escape_htmltag($name).'</option>';
	}
	print '</select></div>';
	print dolifarmSaleFilterHtml((int) $filters['sale']);
}
print '<div class="divsearchfield"><select name="type" class="flat maxwidth300" aria-label="'.dol_escape_htmltag($langs->trans('ReviewKind')).'">';
print '<option value="">'.dol_escape_htmltag($langs->trans('ReviewAllKinds')).'</option>';
foreach ($typeoptions as $group => $options) {
	print '<optgroup label="'.dol_escape_htmltag($group).'">';
	foreach ($options as $value => $label) {
		print '<option value="'.dol_escape_htmltag($value).'"'.($value === $filters['type'] ? ' selected' : '').'>'.dol_escape_htmltag($label).'</option>';
	}
	print '</optgroup>';
}
print '</select></div>';
print '<div class="divsearchfield"><select name="status" class="flat" aria-label="'.dol_escape_htmltag($langs->trans('Status')).'">';
foreach (dolitraceNotebookStatusOptions() as $value => $key) {
	print '<option value="'.$value.'"'.($value === $filters['status'] ? ' selected' : '').'>'.dol_escape_htmltag($langs->trans($key)).'</option>';
}
print '</select></div>';
print '<div class="divsearchfield">';
if ($cropplan) {
	// Plan from a link: shown with a cross to remove it
	print '<input type="hidden" name="fk_cropplan" value="'.((int) $cropplan->id).'">';
	print $langs->trans('CropPlan').': '.$cropplan->getNomUrl(1).' <a href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?'.ltrim(str_replace('&fk_cropplan='.((int) $filters['fk_cropplan']), '&fk_cropplan=0', $param), '&')).'" title="'.dol_escape_htmltag($langs->trans('RemoveFilter')).'">'.img_picto('', 'fa-times', 'class="opacitymedium"').'</a>';
} else {
	print '<input type="text" name="search_plan" class="flat maxwidth150" value="'.dol_escape_htmltag($filters['search_plan']).'" placeholder="'.dol_escape_htmltag($langs->trans('CropPlan')).'">';
}
print '</div>';
print '<div class="divsearchfield"><input type="text" name="search_all" class="flat maxwidth150" value="'.dol_escape_htmltag($filters['search_all']).'" placeholder="'.dol_escape_htmltag($langs->trans('NotebookSearch')).'"></div>';
print '<div class="divsearchfield">'.$langs->trans('ReviewPeriod').' '.$form->selectDate($filters['date_start'] ?: -1, 'ds', 0, 0, 1, '', 1, 0).' - '.$form->selectDate($filters['date_end'] ?: -1, 'de', 0, 0, 1, '', 1, 0).'</div>';
print '<div class="divsearchfield">'.$form->showFilterButtons().'</div>';
print '</div>';

// List
print '<div class="div-table-responsive">';
print '<table class="tagtable liste noborder centpercent">';
print '<tr class="liste_titre">';
print_liste_field_titre('ReviewKind', $_SERVER['PHP_SELF'], '', '', $param, '', $sortfield, $sortorder);
print_liste_field_titre('Ref', $_SERVER['PHP_SELF'], 'ref', '', $param, '', $sortfield, $sortorder);
print_liste_field_titre('Date', $_SERVER['PHP_SELF'], 'date', '', $param, '', $sortfield, $sortorder, 'center ');
if ($multifarm) {
	print_liste_field_titre('ReviewFarm', $_SERVER['PHP_SELF'], 'farm', '', $param, '', $sortfield, $sortorder);
}
print_liste_field_titre('CropPlan', $_SERVER['PHP_SELF'], '', '', $param, '', $sortfield, $sortorder);
print_liste_field_titre('NotebookPlot', $_SERVER['PHP_SELF'], '', '', $param, '', $sortfield, $sortorder);
print_liste_field_titre('Description', $_SERVER['PHP_SELF'], '', '', $param, '', $sortfield, $sortorder);
print_liste_field_titre('NotebookProducts', $_SERVER['PHP_SELF'], '', '', $param, '', $sortfield, $sortorder);
print_liste_field_titre('Status', $_SERVER['PHP_SELF'], '', '', $param, '', $sortfield, $sortorder, 'center ');
print '</tr>';
$ncols = ($multifarm ? 9 : 8);

if (!count($data['rows'])) {
	print '<tr class="oddeven"><td colspan="'.$ncols.'" class="center opacitymedium">'.$langs->trans('NoRecordFound').'</td></tr>';
}
$optypes = ($user->hasRight('dolitrace', 'dolitraceoperation', 'read') ? DoliTraceOperation::typeLabels($db) : array());
$cpstatic = new DoliTraceCropplan($db);
$plotstatic = new DoliFarmPlot($db);
foreach ($data['rows'] as $row) {
	print '<tr class="oddeven">';
	// Type: of operation, kind of record of the register, harvest
	if ($row->src == 'operation') {
		$typelabel = ($optypes[(string) $row->info] ?? (string) $row->info);
	} elseif ($row->src == 'treatment') {
		$typelabel = $langs->trans((int) $row->kind == 2 ? 'TreatmentKindFertilization' : 'TreatmentKindPlantProtection');
	} else {
		$typelabel = $langs->trans('ReviewKindHarvest');
	}
	$typetitle = ($row->src == 'treatment' ? $typelabel.' - '.$langs->trans('NotebookGroupRegister') : $typelabel);
	print '<td class="tdoverflowmax200" title="'.dol_escape_htmltag($typetitle).'">'.img_picto('', $sources[$row->src]['picto'], 'class="pictofixedwidth opacitymedium"').dol_escape_htmltag($typelabel).'</td>';
	print '<td class="nowraponall">'.dolitraceNotebookObjectHtml($db, $row).'</td>';
	print '<td class="center nowraponall">'.dol_print_date($db->jdate($row->dateref), ($row->src == 'harvest' ? 'day' : 'dayhour')).'</td>';
	if ($multifarm) {
		print '<td class="tdoverflowmax150" title="'.dol_escape_htmltag((string) $row->farm).'">'.dol_escape_htmltag((string) $row->farm).'</td>';
	}
	print '<td class="tdoverflowmax150">';
	if ((int) $row->cp_id > 0) {
		$cpstatic->id = (int) $row->cp_id;
		$cpstatic->ref = (string) $row->cp_ref;
		$cpstatic->label = (string) $row->cp_label;
		print $cpstatic->getNomUrl(0);
	}
	print '</td>';
	// Plots: the first one, the others counted (records of the register on several areas)
	$plots = $row->plots;
	$plottitle = implode(', ', array_map(static function ($plot) {
		return $plot['ref'].($plot['label'] !== '' ? ' - '.$plot['label'] : '');
	}, $plots));
	print '<td class="tdoverflowmax150" title="'.dol_escape_htmltag($plottitle).'">';
	if (count($plots)) {
		$first = reset($plots);
		if ($first['id'] > 0) {
			$plotstatic->id = $first['id'];
			$plotstatic->ref = $first['ref'];
			$plotstatic->label = $first['label'];
			print $plotstatic->getNomUrl(0);
		} else {
			print dol_escape_htmltag($first['ref']);
		}
		if (count($plots) > 1) {
			print ' <span class="badge badge-secondary">+'.(count($plots) - 1).'</span>';
		}
	}
	print '</td>';
	print '<td class="tdoverflowmax200" title="'.dol_escape_htmltag((string) $row->label).'">'.dol_escape_htmltag((string) $row->label).'</td>';
	$products = array_map(static function ($product) use ($langs) {
		return $product['label'].($product['qty'] > 0 ? ' '.price(price2num($product['qty'], 'MS'), 0, $langs, 0, 0, -1).($product['unit'] !== '' ? ' '.$product['unit'] : '') : '');
	}, $row->products);
	print '<td class="tdoverflowmax250" title="'.dol_escape_htmltag(implode(', ', $products)).'">'.dol_escape_htmltag(implode(', ', $products)).'</td>';
	print '<td class="center nowraponall">'.dolitraceNotebookObjectHtml($db, $row, 'status').'</td>';
	print '</tr>';
}
print '</table>';
print '</div>';
print '</form>';

// Form of the print of the register: farm and period of the filters (without period: the current year, as the export page)
if ($registerview) {
	print '<form method="POST" id="'.$exportform.'" action="'.dol_buildpath('/dolitrace/dolitracetreatment_export.php', 1).'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="export">';
	print '<input type="hidden" name="socid" value="'.((int) $filters['socid']).'">';
	if ($filters['date_start'] > 0 || $filters['date_end'] > 0) {
		// Open side of the period: from the first day of the year of the other date, or to its last day
		$year = (int) dol_print_date($filters['date_start'] > 0 ? $filters['date_start'] : $filters['date_end'], '%Y');
		$from = ($filters['date_start'] > 0 ? $filters['date_start'] : dol_get_first_day($year, 1));
		$to = ($filters['date_end'] > 0 ? $filters['date_end'] : dol_get_last_day($year, 12));
		foreach (array('datefrom' => $from, 'dateto' => $to) as $prefix => $date) {
			print '<input type="hidden" name="'.$prefix.'day" value="'.dol_print_date($date, '%d').'">';
			print '<input type="hidden" name="'.$prefix.'month" value="'.dol_print_date($date, '%m').'">';
			print '<input type="hidden" name="'.$prefix.'year" value="'.dol_print_date($date, '%Y').'">';
		}
	}
	print '</form>';
}

llxFooter();
$db->close();
