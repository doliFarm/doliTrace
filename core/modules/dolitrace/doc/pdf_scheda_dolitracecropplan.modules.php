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
 *  \file       core/modules/dolitrace/doc/pdf_scheda_dolitracecropplan.modules.php
 *  \ingroup    dolitrace
 *  \brief      Sheet of a production plan: plan, plot and crop, expected production, records, costs
 */

dol_include_once('/dolitrace/core/modules/dolitrace/modules_dolitracecropplan.php');
dol_include_once('/dolitrace/core/modules/dolitrace/doc/dolitrace_sheet.trait.php');

/**
 *  Sheet of a production plan
 */
class pdf_scheda_dolitracecropplan extends ModelePDFDoliTraceCropplan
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
		$this->description = $langs->trans('SheetModelCropPlan');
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
		return $outputlangs->transnoentities('SheetCropPlanTitle');
	}

	/**
	 * Status of the plan: draft, in progress, closed, disabled
	 *
	 * @param	DoliTraceCropplan	$object			Production plan
	 * @param	Translate			$outputlangs	Lang output object
	 * @return	string
	 */
	protected function sheetStatus($object, $outputlangs)
	{
		$statuskeys = array(0 => 'Draft', 1 => 'CropPlanStatusInProgress', 2 => 'Closed', 9 => 'Disabled');
		return (isset($statuskeys[(int) $object->status]) ? $outputlangs->transnoentities($statuskeys[(int) $object->status]) : '');
	}

	/**
	 * Groups of the sheet
	 *
	 * @param	DoliTraceCropplan	$object			Production plan
	 * @param	Translate			$outputlangs	Lang output object
	 * @return	array<string,array<int,array{0:string,1:string}>>	Title => rows
	 */
	protected function sheetGroups($object, $outputlangs)
	{
		$yield = $this->sheetFieldText($object, 'estimated_yield', $outputlangs);
		$unit = $this->sheetFieldText($object, 'yield_unit', $outputlangs);
		return array(
			$outputlangs->transnoentities('SheetCropPlan') => $this->sheetRows($object, array('label', 'fk_dossier', 'pcg_ref', 'date_start', 'date_end', 'fk_project'), $outputlangs),
			$outputlangs->transnoentities('SheetPlanPlot') => $this->sheetPlanRows((int) $object->id, $outputlangs),
			$outputlangs->transnoentities('SheetProduction') => $this->sheetRows($object, array(
				'fk_output_product',
				array($outputlangs->transnoentities('Estimatedyield'), ($yield !== '' ? trim($yield.' '.$unit) : '')),
			), $outputlangs),
			$outputlangs->transnoentities('SheetRecords') => $this->sheetRecordRows((int) $object->id, $outputlangs),
			$outputlangs->transnoentities('SheetCosts') => $this->sheetRows($object, array('cost_material', 'cost_manpower', 'cost_energy', 'cost_service', 'actual_cost'), $outputlangs),
			$outputlangs->transnoentities('NotePublic') => $this->sheetRows($object, array(array($outputlangs->transnoentities('Note'), trim(dol_string_nohtmltag((string) $object->note_public, 1)))), $outputlangs),
		);
	}

	/**
	 * Number of operations, treatments and harvests of the plan, with the validated ones (canceled ones excluded)
	 *
	 * @param	int			$planid			Production plan
	 * @param	Translate	$outputlangs	Lang output object
	 * @return	array<int,array{0:string,1:string}>
	 */
	private function sheetRecordRows($planid, $outputlangs)
	{
		$rows = array();
		$tables = array('dolitrace_operation' => 'SheetNbOperations', 'dolitrace_treatment' => 'SheetNbTreatments', 'dolitrace_harvest' => 'SheetNbHarvests');
		foreach ($tables as $table => $label) {
			$sql = "SELECT COUNT(*) as nb, SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as nbvalid FROM ".$this->db->prefix().$table;
			$sql .= " WHERE fk_cropplan = ".((int) $planid)." AND (status IS NULL OR status <> 9)";
			$resql = $this->db->query($sql);
			if (!$resql) {
				dol_syslog(__METHOD__.' '.$this->db->lasterror(), LOG_ERR);
				continue;
			}
			$obj = $this->db->fetch_object($resql);
			$this->db->free($resql);
			if ($obj && (int) $obj->nb > 0) {
				$rows[] = array($outputlangs->transnoentities($label), $outputlangs->transnoentities('SheetNbValidated', (int) $obj->nb, (int) $obj->nbvalid));
			}
		}
		return $rows;
	}

	/**
	 * QR code of the sheet: the card of the plan
	 *
	 * @param	DoliTraceCropplan	$object			Production plan
	 * @param	Translate			$outputlangs	Lang output object
	 * @return	array{url:string,text:string}
	 */
	protected function sheetQr($object, $outputlangs)
	{
		return array('url' => dol_buildpath('/dolitrace/dolitracecropplan_card.php', 2).'?id='.((int) $object->id), 'text' => $outputlangs->transnoentities('SheetScanToOpen'));
	}
}
