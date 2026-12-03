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
 *	\file       dolitrace/dolitrace_new.php
 *	\ingroup    dolitrace
 *	\brief      New record of the field notebook (plan A+, step 2): the user chooses what to record (treatment,
 *	            fertilization, harvest, crop operation by type) and the right card opens, with the production plan
 *	            when the page is opened from a plan.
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
dol_include_once('/dolifarm/lib/dolifarm_icons.lib.php');
dol_include_once('/dolitrace/class/dolitracecropplan.class.php');

$langs->loadLangs(array('dolitrace@dolitrace', 'dolifarm@dolifarm'));

if (!isModEnabled('dolitrace')) {
	accessforbidden('Module not enabled');
}
if (!$user->hasRight('dolitrace', 'dolitraceoperation', 'write') && !$user->hasRight('dolitrace', 'dolitracetreatment', 'write') && !$user->hasRight('dolitrace', 'dolitraceharvest', 'write')) {
	// Readers come here from the menu entry "Crop operations": the list of the records
	if ($user->hasRight('dolitrace', 'dolitraceoperation', 'read') || $user->hasRight('dolitrace', 'dolitracetreatment', 'read') || $user->hasRight('dolitrace', 'dolitraceharvest', 'read')) {
		header('Location: '.dol_buildpath('/dolitrace/dolitrace_notebook.php', 1).'?mainmenu=dolifarm&leftmenu=dolitrace_notebook');
		exit;
	}
	accessforbidden();
}

// Production plan of the page that opened this one, if the user can see it
$cropplan = null;
if (GETPOSTINT('fk_cropplan') > 0) {
	$cropplan = new DoliTraceCropplan($db);
	if ($cropplan->fetch(GETPOSTINT('fk_cropplan')) <= 0 || !dolifarmUserCanSeeSoc($user, (int) $cropplan->fk_soc)) {
		$cropplan = null;
	}
}
$groups = dolitraceNotebookNewChoices($db, $user, ($cropplan ? (int) $cropplan->id : 0));


/*
 * View
 */

$title = $langs->trans('NotebookNew');
llxHeader('', $title, '', '', 0, 0, '', '', '', 'mod-dolitrace page-notebook-new');

print load_fiche_titre($title, '', dolifarm_get_fa_icon('dolitrace'));
print '<div class="opacitymedium marginbottomonly">'.$langs->trans('NotebookNewHelp').'</div>';
if ($cropplan) {
	print '<div class="marginbottomonly">'.$langs->trans('CropPlan').': '.$cropplan->getNomUrl(1).($cropplan->label !== '' ? ' - '.dol_escape_htmltag($cropplan->label) : '').'</div>';
}

print '<style>
.dolitrace-new-group { margin: 0 0 18px 0; }
.dolitrace-new-group h3 { margin: 0 0 4px 0; font-size: 1.05em; }
.dolitrace-new-choices { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 6px; }
.dolitrace-new-choice { display: inline-flex; align-items: center; gap: 8px; min-width: 190px; padding: 10px 14px; border: 1px solid #c8c8c8; border-radius: 6px; text-decoration: none; }
.dolitrace-new-choice:hover { border-color: #888; text-decoration: none; }
@media (max-width: 600px) { .dolitrace-new-choice { min-width: 0; flex: 1 1 100%; } }
</style>';

print '<div class="marginbottomonly"><input type="search" id="dolitrace-new-filter" class="flat minwidth300" placeholder="'.dol_escape_htmltag($langs->trans('NotebookNewFilter')).'" aria-label="'.dol_escape_htmltag($langs->trans('NotebookNewFilter')).'" autofocus></div>';

foreach ($groups as $key => $group) {
	print '<div class="dolitrace-new-group" data-group="'.dol_escape_htmltag($key).'">';
	print '<h3>'.dol_escape_htmltag($group['label']).'</h3>';
	if ($group['help'] !== '') {
		print '<div class="opacitymedium small">'.dol_escape_htmltag($group['help']).'</div>';
	}
	print '<div class="dolitrace-new-choices">';
	foreach ($group['choices'] as $choice) {
		print '<a class="dolitrace-new-choice" href="'.dol_escape_htmltag($choice['url']).'">'.img_picto('', $choice['picto'], 'class="pictofixedwidth"').'<span>'.dol_escape_htmltag($choice['label']).'</span></a>';
	}
	print '</div>';
	print '</div>';
}
print '<div id="dolitrace-new-none" class="opacitymedium" style="display: none">'.$langs->trans('NoRecordFound').'</div>';

// Search of the type: hides the choices that do not match and the empty groups
print '<script>
jQuery(function ($) {
	$("#dolitrace-new-filter").on("input", function () {
		var q = $(this).val().toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "").trim();
		var shown = 0;
		$(".dolitrace-new-group").each(function () {
			var n = 0;
			$(this).find(".dolitrace-new-choice").each(function () {
				var t = $(this).text().toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "");
				var ok = (q === "" || t.indexOf(q) !== -1);
				$(this).toggle(ok);
				n += ok ? 1 : 0;
			});
			$(this).toggle(n > 0);
			shown += n;
		});
		$("#dolitrace-new-none").toggle(shown === 0);
	});
});
</script>';

llxFooter();
$db->close();
