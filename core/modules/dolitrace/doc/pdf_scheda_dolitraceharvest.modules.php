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
 *  \file       core/modules/dolitrace/doc/pdf_scheda_dolitraceharvest.modules.php
 *  \ingroup    dolitrace
 *  \brief      Sheet of a harvest: data of the harvest, plan and plot, traceability with the QR code of the lot, costs
 */

dol_include_once('/dolitrace/core/modules/dolitrace/modules_dolitraceharvest.php');
dol_include_once('/dolitrace/core/modules/dolitrace/doc/dolitrace_sheet.trait.php');

/**
 *  Sheet of a harvest
 */
class pdf_scheda_dolitraceharvest extends ModelePDFDoliTraceHarvest
{
	use DoliTraceSheetPdf;

	/**
	 * @var DoliDB Database handler
	 */
	public $db;

	/**
	 * @var string Model name
	 */
	public $name;

	/**
	 * @var string Version
	 */
	public $version = 'dolibarr';

	/**
	 *	Constructor
	 *
	 *	@param	DoliDB	$db		Database handler
	 */
	public function __construct($db)
	{
		global $langs;

		$langs->loadLangs(array("main", "dolitrace@dolitrace"));
		$this->name = 'scheda';
		$this->description = $langs->trans('SheetModelHarvest');
		$this->initSheet($db);
	}

	/**
	 * Title of the sheet
	 *
	 * @param	Translate	$outputlangs	Lang output object
	 * @return	string
	 */
	protected function sheetTitle($outputlangs)
	{
		return $outputlangs->transnoentities('SheetHarvestTitle');
	}

	/**
	 * Groups of the sheet
	 *
	 * @param	DoliTraceHarvest	$object			Harvest
	 * @param	Translate			$outputlangs	Lang output object
	 * @return	array<string,array<int,array{0:string,1:string}>>	Title => rows
	 */
	protected function sheetGroups($object, $outputlangs)
	{
		$qty = $this->sheetFieldText($object, 'qty_harvested', $outputlangs);
		$trace = array();
		if ((string) $object->uuid !== '') {
			dol_include_once('/dolitrace/class/dolitracetrace.class.php');
			$trace[] = array($outputlangs->transnoentities('TraceShortCode'), DoliTraceTrace::shortCode((string) $object->uuid));
			$trace[] = array($outputlangs->transnoentities('DigitalPassport'), (string) $object->uuid);
			if (getDolGlobalInt('DOLITRACE_PUBLIC_ENABLED')) {
				$trace[] = array($outputlangs->transnoentities('SheetPublicPage'), DoliTraceTrace::publicUrl((string) $object->uuid));
			}
		}
		return array(
			$outputlangs->transnoentities('SheetHarvest') => $this->sheetRows($object, array_merge(array(
				'label', 'date_harvest', 'fk_product_out',
				array($outputlangs->transnoentities('HarvestQty'), ($qty !== '' ? trim($qty.' '.$object->qty_unit) : '')),
				'batch_number'), $this->sheetBioFields($object, array('bio_status'))
			), $outputlangs),
			$outputlangs->transnoentities('SheetPlanPlot') => $this->sheetPlanRows((int) $object->fk_cropplan, $outputlangs),
			$outputlangs->transnoentities('SheetTrace') => $trace,
			$outputlangs->transnoentities('SheetCosts') => $this->sheetRows($object, array('cost_material', 'cost_manpower', 'cost_energy'), $outputlangs),
			$outputlangs->transnoentities('NotePublic') => $this->sheetRows($object, array(array($outputlangs->transnoentities('Note'), trim(dol_string_nohtmltag((string) $object->note_public, 1)))), $outputlangs),
		);
	}

	/**
	 * QR code of the sheet: traceability of the lot (public page when enabled), otherwise the card
	 *
	 * @param	DoliTraceHarvest	$object			Harvest
	 * @param	Translate			$outputlangs	Lang output object
	 * @return	array{url:string,text:string}
	 */
	protected function sheetQr($object, $outputlangs)
	{
		if ((string) $object->uuid === '') {
			return array('url' => dol_buildpath('/dolitrace/dolitraceharvest_card.php', 2).'?id='.((int) $object->id), 'text' => $outputlangs->transnoentities('SheetScanToOpen'));
		}
		dol_include_once('/dolitrace/class/dolitracetrace.class.php');
		return array('url' => DoliTraceTrace::qrUrl((string) $object->uuid), 'text' => $outputlangs->transnoentities('SheetScanTrace'));
	}
}
