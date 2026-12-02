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
 *	\file       dolitrace/dolitrace_review.php
 *	\ingroup    dolitrace
 *	\brief      Records to check (audit 02, CAMPO-11): drafts of operations, harvests and treatments of all the farms the
 *	            user can see, with their state (to complete, to check, ready, scheduled) and the treatments validated with
 *	            warnings; filters by farm, technician, kind, state and period, kept when the user comes back; validation of
 *	            one or more records ready to validate.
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

dol_include_once('/dolitrace/lib/dolitrace_review.lib.php');
dol_include_once('/dolifarm/lib/dolifarm_area.lib.php');
dol_include_once('/dolifarm/lib/dolifarm_icons.lib.php');

$langs->loadLangs(array('dolitrace@dolitrace', 'dolifarm@dolifarm', 'companies', 'errors'));

if (!isModEnabled('dolitrace')) {
	accessforbidden('Module not enabled');
}
$kinds = dolitraceReviewKinds();
$canread = false;
foreach ($kinds as $def) {
	$canread = $canread || $user->hasRight('dolitrace', $def['read'], 'read');
}
if (!$canread) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');
$limit = GETPOSTINT('limit') ?: 50;
$page = max(0, GETPOSTINT('page'));

// Filters: from the request, otherwise the ones of the last visit (coming back from a record keeps the view)
$reset = (GETPOST('button_removefilter_x', 'alpha') || GETPOST('button_removefilter.x', 'alpha') || GETPOST('button_removefilter', 'alpha'));
$fromrequest = ($action != 'validate') && (GETPOSTISSET('socid') || GETPOSTISSET('kind') || GETPOSTISSET('state') || GETPOSTISSET('search_sale') || GETPOSTISSET('dsyear') || GETPOSTISSET('deyear'));
$saved = (!$reset && !$fromrequest && isset($_SESSION['dolitrace_review']) && is_array($_SESSION['dolitrace_review']) ? $_SESSION['dolitrace_review'] : null);
if ($saved !== null) {
	$filters = $saved;
} else {
	$filters = array(
		'socid' => ($reset ? 0 : GETPOSTINT('socid')),
		'sale' => dolifarmSaleFilterValue(),
		'kind' => ($reset ? '' : GETPOST('kind', 'aZ09')),
		'state' => ($reset ? 'tocheck' : (GETPOST('state', 'aZ09') ?: 'tocheck')),
		'date_start' => ($reset ? 0 : (int) dol_mktime(0, 0, 0, GETPOSTINT('dsmonth'), GETPOSTINT('dsday'), GETPOSTINT('dsyear'))),
		'date_end' => ($reset ? 0 : (int) dol_mktime(23, 59, 59, GETPOSTINT('demonth'), GETPOSTINT('deday'), GETPOSTINT('deyear'))),
	);
	$_SESSION['dolitrace_review'] = $filters;
}
$farms = dolifarmAreaFarms($db, $user);
if ($filters['socid'] > 0 && !isset($farms[$filters['socid']])) {
	$filters['socid'] = 0;
}
if (!isset($kinds[$filters['kind']])) {
	$filters['kind'] = '';
}
if (!isset(dolitraceReviewStateFilters()[$filters['state']])) {
	$filters['state'] = 'tocheck';
}

// Parameters of the links of the page (pages, states)
$param = '&socid='.((int) $filters['socid']).'&kind='.urlencode($filters['kind']).'&search_sale='.((int) $filters['sale']).'&limit='.((int) $limit);
foreach (array('ds' => $filters['date_start'], 'de' => $filters['date_end']) as $prefix => $date) {
	if ($date > 0) {
		$param .= '&'.$prefix.'day='.dol_print_date($date, '%d').'&'.$prefix.'month='.dol_print_date($date, '%m').'&'.$prefix.'year='.dol_print_date($date, '%Y');
	}
}
$selfurl = $_SERVER['PHP_SELF'].'?mainmenu=dolifarm&leftmenu=dolitrace';


/*
 * Actions
 */

// Validation of the records chosen, or of one record (button of its row); the others are skipped with their reason
if ($action == 'validate') {
	$keys = (GETPOST('validateone', 'aZ09') !== '' ? array(GETPOST('validateone', 'aZ09')) : GETPOST('toselect', 'array:aZ09'));
	$done = array();
	$skipped = array();
	foreach ((array) $keys as $key) {
		list($result, $text) = dolitraceReviewValidate($db, $user, (string) $key);
		if ($result > 0) {
			$done[] = $text;
		} else {
			$skipped[] = $text;
		}
	}
	if (count($done)) {
		setEventMessages($langs->trans('ReviewValidated', count($done)), array(dol_escape_htmltag(implode(', ', $done))), 'mesgs');
	}
	if (count($skipped)) {
		setEventMessages($langs->trans('ReviewSkipped', count($skipped)), array_map('dol_escape_htmltag', $skipped), 'warnings');
	}
	if (!count($keys)) {
		setEventMessages($langs->trans('ReviewNoneSelected'), null, 'warnings');
	}
	header('Location: '.$selfurl.'&state='.urlencode($filters['state']).$param.'&page='.$page);
	exit;
}


/*
 * View
 */

$data = dolitraceReviewRecords($db, $user, $filters);
$rows = $data['rows'];
$total = count($rows);
if ($page * $limit >= $total) {
	$page = 0;
}
$canvalidate = false;
foreach (array_keys($kinds) as $kind) {
	$canvalidate = $canvalidate || dolitraceReviewCanValidate($user, $kind);
}
$form = new Form($db);

$title = $langs->trans('ReviewTitle');
llxHeader('', $title, '', '', 0, 0, '', '', '', 'mod-dolitrace page-review');

print load_fiche_titre($title, '', dolifarm_get_fa_icon('dolitrace'));
print '<div class="opacitymedium marginbottomonly">'.$langs->trans('ReviewHelp').'</div>';

// Filters
print '<form method="GET" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'" class="marginbottomonly">';
print '<input type="hidden" name="mainmenu" value="dolifarm"><input type="hidden" name="leftmenu" value="dolitrace">';
print '<input type="hidden" name="limit" value="'.((int) $limit).'">';
print '<div class="divsearchfield">'.img_picto('', 'company', 'class="pictofixedwidth"');
print '<select name="socid" class="flat maxwidth250" aria-label="'.dol_escape_htmltag($langs->trans('ThirdParty')).'">';
print '<option value="0">'.dol_escape_htmltag($langs->trans('ReviewAllFarms', count($farms))).'</option>';
foreach ($farms as $id => $name) {
	print '<option value="'.((int) $id).'"'.($id == $filters['socid'] ? ' selected' : '').'>'.dol_escape_htmltag($name).'</option>';
}
print '</select></div>';
print dolifarmSaleFilterHtml((int) $filters['sale']);
print '<div class="divsearchfield"><select name="kind" class="flat" aria-label="'.dol_escape_htmltag($langs->trans('ReviewKind')).'">';
print '<option value="">'.dol_escape_htmltag($langs->trans('ReviewAllKinds')).'</option>';
foreach ($kinds as $kind => $def) {
	if ($user->hasRight('dolitrace', $def['read'], 'read')) {
		print '<option value="'.$kind.'"'.($kind == $filters['kind'] ? ' selected' : '').'>'.dol_escape_htmltag($langs->trans($def['label'])).'</option>';
	}
}
print '</select></div>';
print '<div class="divsearchfield"><select name="state" class="flat" aria-label="'.dol_escape_htmltag($langs->trans('RecordState')).'">';
foreach (dolitraceReviewStateFilters() as $code => $key) {
	print '<option value="'.$code.'"'.($code == $filters['state'] ? ' selected' : '').'>'.dol_escape_htmltag($langs->trans($key)).'</option>';
}
print '</select></div>';
print '<div class="divsearchfield">'.$langs->trans('ReviewPeriod').' '.$form->selectDate($filters['date_start'] ?: -1, 'ds', 0, 0, 1, '', 1, 0).' - '.$form->selectDate($filters['date_end'] ?: -1, 'de', 0, 0, 1, '', 1, 0).'</div>';
print '<div class="divsearchfield">'.$form->showFilterButtons().'</div>';
print '</form>';

// Counts by state (before the filter of the state): a click shows them
$chips = array('incomplete' => 'status8', 'toverify' => 'status1', 'ready' => 'status3', 'planned' => 'status0', 'validatedwarn' => 'status1');
print '<div class="marginbottomonly">';
foreach ($chips as $code => $badge) {
	$nb = (int) ($data['counts'][$code] ?? 0);
	if ($code == 'validatedwarn' && !in_array($filters['state'], array('validatedwarn', 'all'), true)) {
		// Not counted with the drafts: only the link
		print '<a class="marginrightonly" href="'.dol_escape_htmltag($selfurl.'&state=validatedwarn'.$param).'">'.dolGetBadge($langs->trans('RecordStateValidatedWarn'), '', 'status0').'</a> ';
		continue;
	}
	$label = $langs->trans(dolitraceReviewStateFilters()[$code]).': '.$nb;
	// Colored when there are records, bold when it is the filter chosen
	$label = ($filters['state'] == $code ? '<b>'.dol_escape_htmltag($label).'</b>' : dol_escape_htmltag($label));
	print '<a class="marginrightonly" href="'.dol_escape_htmltag($selfurl.'&state='.$code.$param).'">'.dolGetBadge($label, '', ($nb ? $badge : 'status0')).'</a> ';
}
print '</div>';
if ($data['truncated']) {
	print info_admin($langs->trans('ReviewTruncated'), 0, 0, 'warning');
}

// List
print '<form method="POST" action="'.dol_escape_htmltag($selfurl).'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="validate">';
print '<input type="hidden" name="page" value="'.((int) $page).'">';

print '<div class="div-table-responsive">';
print '<table class="tagtable liste noborder centpercent">';
print '<tr class="liste_titre">';
if ($canvalidate) {
	print '<th class="center width20"><input type="checkbox" id="reviewall" title="'.dol_escape_htmltag($langs->trans('ReviewSelectReady')).'" onclick="jQuery(\'.reviewcheck\').prop(\'checked\', this.checked);"></th>';
}
print '<th>'.$langs->trans('ReviewKind').'</th><th>'.$langs->trans('Ref').'</th><th>'.$langs->trans('ReviewFarm').'</th><th>'.$langs->trans('CropPlan').'</th>';
print '<th class="center">'.$langs->trans('Date').'</th><th>'.$langs->trans('Description').'</th><th>'.$langs->trans('ReviewTechnician').'</th>';
print '<th class="center">'.$langs->trans('RecordState').'</th><th>'.$langs->trans('ReviewReasons').'</th><th class="center">'.$langs->trans('ReviewAction').'</th>';
print '</tr>';

if (!$total) {
	print '<tr class="oddeven"><td colspan="'.($canvalidate ? 11 : 10).'" class="center opacitymedium">'.$langs->trans($filters['state'] == 'tocheck' ? 'ReviewNothingToCheck' : 'NoRecordFound').'</td></tr>';
}
dol_include_once('/dolitrace/class/dolitracecropplan.class.php');
$cpstatic = new DoliTraceCropplan($db);
foreach (array_slice($rows, $page * $limit, $limit) as $row) {
	$key = $row['kind'].'_'.$row['id'];
	$st = $row['state'];
	$validable = (in_array($st['code'], array('ready', 'planned'), true) && dolitraceReviewCanValidate($user, $row['kind']));
	print '<tr class="oddeven">';
	if ($canvalidate) {
		print '<td class="center">'.($validable ? '<input type="checkbox" class="reviewcheck" name="toselect[]" value="'.dol_escape_htmltag($key).'">' : '').'</td>';
	}
	print '<td class="nowraponall">'.img_picto('', $kinds[$row['kind']]['picto'], 'class="pictofixedwidth opacitymedium"').dol_escape_htmltag($langs->trans($kinds[$row['kind']]['label'])).'</td>';
	print '<td class="nowraponall">'.dolitraceReviewNomUrl($db, $row).'</td>';
	print '<td class="tdoverflowmax150" title="'.dol_escape_htmltag($row['farm']).'">'.dol_escape_htmltag($row['farm']).'</td>';
	print '<td class="tdoverflowmax150">';
	if ($row['cropplan']) {
		$cpstatic->id = $row['cropplan']['id'];
		$cpstatic->ref = $row['cropplan']['ref'];
		$cpstatic->label = $row['cropplan']['label'];
		print $cpstatic->getNomUrl(0);
	}
	print '</td>';
	print '<td class="center nowraponall">'.dol_print_date($row['date'], 'day').'</td>';
	$description = $row['description'].($row['label'] !== '' && $row['label'] !== $row['description'] ? ' - '.$row['label'] : '');
	print '<td class="tdoverflowmax200" title="'.dol_escape_htmltag($description).'">'.dol_escape_htmltag($description).'</td>';
	print '<td class="tdoverflowmax100 opacitymedium" title="'.dol_escape_htmltag(implode(', ', $row['sales'])).'">'.dol_escape_htmltag(implode(', ', $row['sales'])).'</td>';
	print '<td class="center nowraponall">'.dolitraceRecordStateBadge($st).'</td>';
	// First reason, the others in the tooltip
	$reasons = array_map(static function ($r) {
		return dol_string_nohtmltag((string) $r, 1);
	}, $st['reasons']);
	print '<td class="tdoverflowmax250"'.(count($reasons) ? ' title="'.dol_escape_htmltag(implode("\n", $reasons)).'"' : '').'>';
	if (count($reasons)) {
		print dol_escape_htmltag((string) reset($reasons)).(count($reasons) > 1 ? ' <span class="badge badge-secondary">+'.(count($reasons) - 1).'</span>' : '');
	}
	print '</td>';
	print '<td class="center nowraponall">';
	if ($validable) {
		print '<button type="submit" class="button smallpaddingimp reposition" name="validateone" value="'.dol_escape_htmltag($key).'">'.$langs->trans('Validate').'</button>';
	} else {
		print '<a class="button smallpaddingimp" href="'.dol_escape_htmltag(dol_buildpath('/dolitrace/dolitrace'.$row['kind'].'_card.php', 1).'?id='.$row['id']).'">'.$langs->trans($st['code'] == 'validatedwarn' ? 'ReviewSee' : 'ReviewOpen').'</a>';
	}
	print '</td>';
	print '</tr>';
}
print '</table>';
print '</div>';

// Foot: rows shown, pages, validation of the records chosen
$pages = (int) ceil($total / $limit);
print '<div class="marginbottomonly margintoponly">';
if ($total) {
	print '<span class="opacitymedium">'.$langs->trans('ReviewShownOf', $page * $limit + 1, min($total, ($page + 1) * $limit), $total).'</span>';
}
if ($pages > 1) {
	print ' &nbsp; ';
	if ($page > 0) {
		print '<a href="'.dol_escape_htmltag($selfurl.'&state='.urlencode($filters['state']).$param.'&page='.($page - 1)).'">'.img_picto('', 'fa-chevron-left', 'class="pictofixedwidth"').$langs->trans('Previous').'</a> &nbsp; ';
	}
	if ($page < $pages - 1) {
		print '<a href="'.dol_escape_htmltag($selfurl.'&state='.urlencode($filters['state']).$param.'&page='.($page + 1)).'">'.$langs->trans('Next').img_picto('', 'fa-chevron-right', 'class="paddingleft"').'</a>';
	}
}
if ($canvalidate && $total) {
	print '<div class="right"><input type="submit" class="button" value="'.dol_escape_htmltag($langs->trans('ReviewValidateSelected')).'">';
	print '<div class="opacitymedium small">'.$langs->trans('ReviewValidateHelp').'</div></div>';
}
print '</div>';
print '</form>';

llxFooter();
$db->close();
