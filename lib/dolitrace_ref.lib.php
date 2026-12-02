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
 * \file    lib/dolitrace_ref.lib.php
 * \ingroup dolitrace
 * \brief   Reference of a record as shown: "Draft no. 16" instead of the provisional "(PROV16)" (audit 02, CAMPO-01)
 */

/**
 * Number of a provisional reference
 *
 * @param	string	$ref	Reference
 * @return	string|null		Number ('' for "(PROV)"), null when the reference is not provisional
 */
function dolitraceDraftNumber(string $ref): ?string
{
	if (!preg_match('/^\(PROV([0-9]*)\)$/', $ref, $reg)) {
		return null;
	}
	return $reg[1];
}

/**
 * Reference as plain text: "Bozza n. 16" for a provisional one, the reference otherwise
 *
 * @param	string			$ref			Reference
 * @param	Translate|null	$outputlangs	Language, the one of the user if null
 * @return	string
 */
function dolitraceRefText(string $ref, ?Translate $outputlangs = null): string
{
	global $langs;

	$number = dolitraceDraftNumber($ref);
	if ($number === null) {
		return $ref;
	}
	$outputlangs = $outputlangs ?? $langs;
	$outputlangs->load('dolitrace@dolitrace');
	return ($number === '' ? $outputlangs->transnoentities('DraftRef') : $outputlangs->transnoentities('DraftRefNumber', $number));
}

/**
 * Reference for the pages: "Bozza" with the number less visible for a provisional one, the reference otherwise
 * (unchanged, as the callers printed it before)
 *
 * @param	string	$ref	Reference
 * @return	string			HTML
 */
function dolitraceRefHtml(string $ref): string
{
	global $langs;

	$number = dolitraceDraftNumber($ref);
	if ($number === null) {
		return $ref;
	}
	$langs->load('dolitrace@dolitrace');
	return $langs->trans('DraftRef').($number !== '' ? ' <span class="opacitymedium">'.$langs->trans('DraftRefNo', $number).'</span>' : '');
}
