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
 * \file    lib/dolitrace_state.lib.php
 * \ingroup dolitrace
 * \brief   State of a record of the notebook computed from its data (audit 02, CAMPO-06): a draft is to complete, to
 *          check (warnings), scheduled (future date) or ready to validate; a validated record shows when and by whom.
 *          No new status in the database: the status of the record stays draft, validated or canceled.
 */

/**
 * State of an operation, a harvest or a treatment record
 *
 * For a treatment record the areas and the products must be loaded (fetch with the lines).
 *
 * @param	DoliDB			$db		Database handler
 * @param	CommonObject	$object	Operation, harvest or treatment record
 * @return	array{code:string,label:string,badge:string,reasons:string[],date:int,user:string}
 *          code: incomplete, toverify, planned, ready, validated, validatedwarn, canceled, other
 */
function dolitraceRecordState($db, $object)
{
	global $langs;

	$langs->loadLangs(array('errors', 'dolitrace@dolitrace'));
	$res = array('code' => 'other', 'label' => '', 'badge' => 'status0', 'reasons' => array(), 'date' => 0, 'user' => '');
	$status = (int) $object->status;
	$element = (string) $object->element;

	if ($status == 9) {
		$res['code'] = 'canceled';
	} elseif ($status == 1) {
		$res['code'] = 'validated';
		$res['date'] = (int) (!empty($object->date_valid) ? $object->date_valid : 0);
		$res['user'] = dolitraceStateUserName($db, (int) ($object->fk_user_valid ?? 0));
		if ($element == 'dolitracetreatment' && (int) $object->warnings_count > 0) {
			$res['code'] = 'validatedwarn';
			$res['reasons'][] = $langs->transnoentities('RecordStateValidatedWarnings', (int) $object->warnings_count);
		}
	} elseif ($status == 0) {
		$missing = array();
		$warnings = array();
		if ($element == 'dolitracetreatment') {
			$missing = $object->checkForValidation();
			if (!count($missing)) {
				$warnings = $object->getWarnings();
			}
		} elseif ($element == 'dolitraceoperation') {
			foreach (array('fk_cropplan' => 'CropPlan', 'fk_operation_type' => 'OperationType', 'date_op' => 'Dateop') as $field => $label) {
				if (empty($object->$field)) {
					$missing[] = $langs->transnoentities('ErrorFieldRequired', $langs->transnoentitiesnoconv($label));
				}
			}
			// Product used without quantity: the cost and the stock movement of the seed cannot be computed
			if ((int) $object->fk_product > 0 && !((float) $object->qty_used > 0)) {
				$missing[] = $langs->transnoentities('ErrorFieldRequired', $langs->transnoentitiesnoconv('Qtyused'));
			}
			if (!count($missing)) {
				$warnings = $object->getOrganicWarnings();
			}
		} elseif ($element == 'dolitraceharvest') {
			foreach (array('fk_cropplan' => 'HarvestCropPlan', 'date_harvest' => 'HarvestDate', 'fk_product_out' => 'HarvestProduct') as $field => $label) {
				if (empty($object->$field)) {
					$missing[] = $langs->transnoentities('ErrorFieldRequired', $langs->transnoentitiesnoconv($label));
				}
			}
			if (!((float) $object->qty_harvested > 0)) {
				$missing[] = $langs->transnoentities('ErrorFieldRequired', $langs->transnoentitiesnoconv('HarvestQty'));
			}
		}
		if (count($missing)) {
			$res['code'] = 'incomplete';
			$res['reasons'] = $missing;
		} elseif (count($warnings)) {
			$res['code'] = 'toverify';
			$res['reasons'] = $warnings;
		} else {
			$date = (int) ($element == 'dolitraceoperation' ? $object->date_op : ($element == 'dolitraceharvest' ? $object->date_harvest : $object->date_start));
			$res['code'] = ($date > dol_now() ? 'planned' : 'ready');
		}
	}

	$labels = array(
		'incomplete' => array('RecordStateIncomplete', 'status8'),
		'toverify' => array('RecordStateToVerify', 'status1'),
		'planned' => array('RecordStatePlanned', 'status0'),
		'ready' => array('RecordStateReady', 'status3'),
		'validated' => array('RecordStateValidated', 'status4'),
		'validatedwarn' => array('RecordStateValidatedWarn', 'status1'),
		'canceled' => array('RecordStateCanceled', 'status9'),
	);
	if (isset($labels[$res['code']])) {
		$res['label'] = $langs->transnoentities($labels[$res['code']][0]);
		$res['badge'] = $labels[$res['code']][1];
	}
	return $res;
}

/**
 * Badge of the state, with the reasons and the validation in the tooltip
 *
 * @param	array{code:string,label:string,badge:string,reasons:string[],date:int,user:string}	$state	State
 * @return	string	HTML
 */
function dolitraceRecordStateBadge(array $state)
{
	if ($state['label'] === '') {
		return '';
	}
	$title = dolitraceRecordStateText($state);
	$params = ($title !== '' ? array('badgeParams' => array('attr' => array('class' => 'classfortooltip', 'title' => dol_nl2br($title)))) : array());
	return dolGetStatus(dol_escape_htmltag($state['label']), '', '', $state['badge'], 5, '', $params);
}

/**
 * Text of the state: validation date and user, or the reasons
 *
 * @param	array{code:string,label:string,badge:string,reasons:string[],date:int,user:string}	$state	State
 * @return	string	Plain text, one line per item
 */
function dolitraceRecordStateText(array $state)
{
	global $langs;

	$lines = array();
	if (in_array($state['code'], array('validated', 'validatedwarn'))) {
		if ($state['date'] > 0 && $state['user'] !== '') {
			$lines[] = $langs->transnoentities('RecordStateValidatedOnBy', dol_print_date($state['date'], 'dayhour', 'tzuserrel'), $state['user']);
		} elseif ($state['date'] > 0) {
			$lines[] = $langs->transnoentities('RecordStateValidatedOn', dol_print_date($state['date'], 'dayhour', 'tzuserrel'));
		}
	} elseif ($state['code'] == 'planned') {
		$lines[] = $langs->transnoentities('RecordStatePlannedHelp');
	} elseif ($state['code'] == 'ready') {
		$lines[] = $langs->transnoentities('RecordStateReadyHelp');
	}
	foreach ($state['reasons'] as $reason) {
		$lines[] = dol_string_nohtmltag((string) $reason, 1);
	}
	return implode("\n", $lines);
}

/**
 * Line under the banner of the card: state, when and by whom it was validated, why it is to complete or to check
 *
 * @param	array{code:string,label:string,badge:string,reasons:string[],date:int,user:string}	$state	State
 * @param	bool	$withreasons	Show the reasons (false when the card shows the warnings in its own box)
 * @return	string	HTML
 */
function dolitraceRecordStateLine(array $state, $withreasons = true)
{
	global $langs;

	if ($state['label'] === '' || $state['code'] == 'canceled') {
		return '';
	}
	$text = '';
	if (in_array($state['code'], array('validated', 'validatedwarn'))) {
		if ($state['date'] > 0) {
			$text = ($state['user'] !== '' ? $langs->transnoentities('RecordStateOnBy', dol_print_date($state['date'], 'dayhour', 'tzuserrel'), $state['user'])
				: $langs->transnoentities('RecordStateOn', dol_print_date($state['date'], 'dayhour', 'tzuserrel')));
			$text = dol_escape_htmltag($text);
		}
		if (count($state['reasons'])) {
			$text .= ($text !== '' ? ' - ' : '').dol_escape_htmltag(implode(' ', $state['reasons']));
		}
	} elseif ($state['code'] == 'planned') {
		$text = dol_escape_htmltag($langs->transnoentities('RecordStatePlannedHelp'));
	} elseif ($state['code'] == 'ready') {
		$text = dol_escape_htmltag($langs->transnoentities('RecordStateReadyHelp'));
	} elseif ($state['code'] == 'toverify' && !$withreasons) {
		$text = dol_escape_htmltag($langs->transnoentities('RecordStateToVerifyHelp', count($state['reasons'])));
	} elseif (count($state['reasons'])) {
		$text = implode('<br>', array_map(static function ($r) {
			return '- '.dol_escape_htmltag(dol_string_nohtmltag((string) $r, 1));
		}, $state['reasons']));
		$text = '<br>'.$text;
	}
	$html = '<div class="dolitrace-state marginbottomonly margintoponly">';
	$html .= '<span class="opacitymedium">'.$langs->transnoentities('RecordState').':</span> '.dolGetStatus(dol_escape_htmltag($state['label']), '', '', $state['badge'], 5);
	if ($text !== '') {
		$html .= ' <span class="small">'.$text.'</span>';
	}
	$html .= '</div>';
	return $html;
}

/**
 * Status cell of a list: the state of drafts and validated records, the status of the others
 *
 * @param	DoliDB			$db		Database handler
 * @param	CommonObject	$object	Record of the row (fields of the list)
 * @return	string	HTML
 */
function dolitraceListStateBadge($db, $object)
{
	if (!in_array((int) $object->status, array(0, 1))) {
		return $object->getLibStatut(5);
	}
	static $protos = array();

	$record = $object;
	// Draft treatment record: the areas and the products are needed for the checks; the constructor loads the
	// dictionaries (some ms), so one object is cloned for each row
	if ($object->element == 'dolitracetreatment' && (int) $object->status == 0) {
		$class = get_class($object);
		if (!isset($protos[$class])) {
			$protos[$class] = new $class($db);
		}
		$record = clone $protos[$class];
		if ($record->fetch((int) $object->id) <= 0) {
			return $object->getLibStatut(5);
		}
	}
	return dolitraceRecordStateBadge(dolitraceRecordState($db, $record));
}

/**
 * Full name of a user, with a cache
 *
 * @param	DoliDB	$db		Database handler
 * @param	int		$userid	User
 * @return	string
 */
function dolitraceStateUserName($db, $userid)
{
	static $cache = array();

	if ($userid <= 0) {
		return '';
	}
	if (!isset($cache[$userid])) {
		require_once DOL_DOCUMENT_ROOT.'/user/class/user.class.php';
		$u = new User($db);
		$cache[$userid] = ($u->fetch($userid) > 0 ? $u->getFullName($GLOBALS['langs']) : '');
	}
	return $cache[$userid];
}
