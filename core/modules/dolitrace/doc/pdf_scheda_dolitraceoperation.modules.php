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
 *  \file       core/modules/dolitrace/doc/pdf_scheda_dolitraceoperation.modules.php
 *  \ingroup    dolitrace
 *  \brief      Sheet of an operation: data of the operation, plan and plot, weather, product, irrigation, costs
 */

dol_include_once('/dolitrace/core/modules/dolitrace/modules_dolitraceoperation.php');
dol_include_once('/dolitrace/core/modules/dolitrace/doc/dolitrace_sheet.trait.php');

/**
 *  Sheet of an operation
 */
class pdf_scheda_dolitraceoperation extends ModelePDFDoliTraceOperation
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
		$this->description = $langs->trans('SheetModelOperation');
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
		return $outputlangs->transnoentities('SheetOperationTitle');
	}

	/**
	 * Groups of the sheet
	 *
	 * @param	DoliTraceOperation	$object			Operation
	 * @param	Translate			$outputlangs	Lang output object
	 * @return	array<string,array<int,array{0:string,1:string}>>	Title => rows
	 */
	protected function sheetGroups($object, $outputlangs)
	{
		// Unit of the product next to the quantity and the dose
		$unit = '';
		if ((int) $object->fk_product > 0) {
			require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
			$prod = new Product($this->db);
			if ($prod->fetch((int) $object->fk_product) > 0 && $prod->fk_unit > 0) {
				$unit = (string) $prod->getLabelOfUnit('short', $outputlangs, 1);
			}
		}
		$qty = $this->sheetFieldText($object, 'qty_used', $outputlangs);
		$dose = $this->sheetFieldText($object, 'water_vol_ha', $outputlangs);
		return array(
			$outputlangs->transnoentities('SheetOperation') => $this->sheetRows($object, array('fk_operation_type', 'label', 'date_op', 'date_op_end', 'duration_min', 'fk_user_operator', 'fk_machine'), $outputlangs),
			$outputlangs->transnoentities('SheetPlanPlot') => $this->sheetPlanRows((int) $object->fk_cropplan, $outputlangs),
			$outputlangs->transnoentities('SheetWeather') => $this->sheetRows($object, array('weather_cond'), $outputlangs),
			$outputlangs->transnoentities('SheetCropStatus') => $this->sheetRows($object, array('fk_pheno_stage', 'fk_adversity', 'depth_cm'), $outputlangs),
			$outputlangs->transnoentities('SheetProduct') => $this->sheetRows($object, array_merge(array(
				'fk_product', 'batch_input',
				array($outputlangs->transnoentities('Qtyused'), ($qty !== '' ? trim($qty.' '.$unit) : '')),
				array($outputlangs->transnoentities('Watervolha'), ($dose !== '' ? trim($dose.' '.$unit.'/ha') : ''))),
				$this->sheetBioFields($object, array('seed_status', 'bdsb_ref', 'bdsb_date'))
			), $outputlangs),
			$outputlangs->transnoentities('SheetIrrigation') => $this->sheetRows($object, array('irrigation_method', 'water_volume', 'irrigated_area', 'fertigation', 'fk_treatment'), $outputlangs),
			$outputlangs->transnoentities('SheetCosts') => $this->sheetRows($object, array('area_ha', 'cost_material', 'cost_manpower', 'cost_energy', 'cost_service'), $outputlangs),
			$outputlangs->transnoentities('NotePublic') => $this->sheetRows($object, array(array($outputlangs->transnoentities('Note'), trim(dol_string_nohtmltag((string) $object->note_public, 1)))), $outputlangs),
		);
	}

	/**
	 * QR code of the sheet: the card of the operation
	 *
	 * @param	DoliTraceOperation	$object			Operation
	 * @param	Translate			$outputlangs	Lang output object
	 * @return	array{url:string,text:string}
	 */
	protected function sheetQr($object, $outputlangs)
	{
		return array('url' => dol_buildpath('/dolitrace/dolitraceoperation_card.php', 2).'?id='.((int) $object->id), 'text' => $outputlangs->transnoentities('SheetScanToOpen'));
	}
}
