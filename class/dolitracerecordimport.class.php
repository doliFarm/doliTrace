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
 * \file    class/dolitracerecordimport.class.php
 * \ingroup dolitrace
 * \brief   Import of crop operations and harvests from a CSV file, as drafts (audit 02, CAMPO-14), with the same check
 *          (dry run in a transaction rolled back) and the same results as the import of the register of treatments
 */

dol_include_once('/dolitrace/class/dolitraceoperation.class.php');
dol_include_once('/dolitrace/class/dolitraceharvest.class.php');
dol_include_once('/dolitrace/lib/dolitrace_treatment.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_units.lib.php');

/**
 * Import of operations or harvests: one line of the file is one record
 */
class DoliTraceRecordImport
{
	/** @var DoliDB */
	public $db;

	/** @var string operation or harvest */
	public $kind;

	/** @var string */
	public $error = '';

	/** @var array<string,array<int,array<string,string>>> Lines of the file by record */
	public $records = array();

	/** @var array<int,array{record:string,line:int,id:int,ref:string,errors:string[],warnings:string[],duplicate:bool,summary:string}> */
	public $results = array();

	/** @var string Import key set on the created records */
	public $import_key = '';

	/** @var array<string,string> Records of this run (key => record of the file), to find the duplicates in the file */
	private $imported = array();

	/** @var array<string,string[]> Columns of each kind: the first ones are required */
	public static $columns = array(
		'operation' => array('date_op', 'operation_type', 'cropplan_ref', 'plot_ref', 'crop_eppo', 'date_op_end', 'label', 'operator_login', 'machine_ref', 'duration_min', 'area_ha', 'note'),
		'harvest' => array('date_harvest', 'product_ref', 'qty', 'cropplan_ref', 'plot_ref', 'crop_eppo', 'unit', 'batch', 'label', 'note'),
	);

	/** @var array<string,string[]> Required columns */
	public static $required = array('operation' => array('date_op', 'operation_type'), 'harvest' => array('date_harvest', 'product_ref', 'qty'));

	/**
	 * Constructor
	 *
	 * @param	DoliDB	$db		Database handler
	 * @param	string	$kind	operation or harvest
	 */
	public function __construct(DoliDB $db, string $kind)
	{
		$this->db = $db;
		$this->kind = ($kind == 'harvest' ? 'harvest' : 'operation');
	}

	/**
	 * Template of the file: header and one example line
	 *
	 * @param	string	$kind	operation or harvest
	 * @return	string	CSV
	 */
	public static function getTemplate(string $kind): string
	{
		$examples = array(
			'operation' => array('date_op' => '2026-03-15 08:00', 'operation_type' => 'TILLAGE_HARROWING', 'plot_ref' => 'APPEZ-0001', 'crop_eppo' => 'TRZDU', 'label' => 'Erpicatura', 'operator_login' => 'mrossi', 'machine_ref' => 'MAC-001', 'duration_min' => '120', 'area_ha' => '1.5'),
			'harvest' => array('date_harvest' => '2026-07-01', 'product_ref' => 'GRANO-DURO', 'qty' => '45', 'unit' => 'q', 'plot_ref' => 'APPEZ-0001', 'crop_eppo' => 'TRZDU', 'label' => 'Trebbiatura'),
		);
		$kind = ($kind == 'harvest' ? 'harvest' : 'operation');
		$out = fopen('php://temp', 'r+');
		fwrite($out, "\xEF\xBB\xBF");
		fputcsv($out, self::$columns[$kind], ';', '"', '\\');
		$line = array();
		foreach (self::$columns[$kind] as $column) {
			$line[] = $examples[$kind][$column] ?? '';
		}
		fputcsv($out, $line, ';', '"', '\\');
		rewind($out);
		$csv = stream_get_contents($out);
		fclose($out);
		return $csv;
	}

	/**
	 * Read the file: separator ";" or ",", UTF-8 with or without BOM, header with the names of the columns
	 *
	 * @param	string	$content	Content of the file
	 * @return	int		Number of records, <0 if KO
	 */
	public function parse(string $content): int
	{
		global $langs;

		$this->records = array();
		if (substr($content, 0, 3) == "\xEF\xBB\xBF") {
			$content = substr($content, 3);
		}
		if (!utf8_check($content)) {
			$content = mb_convert_encoding($content, 'UTF-8', 'ISO-8859-1');
		}
		$firstline = (string) strtok($content, "\r\n");
		$separator = (substr_count($firstline, ';') >= substr_count($firstline, ',')) ? ';' : ',';
		$in = fopen('php://temp', 'r+');
		fwrite($in, $content);
		rewind($in);
		$header = fgetcsv($in, 0, $separator, '"', '\\');
		$header = is_array($header) ? array_map(function ($name) {
			return strtolower(trim((string) $name));
		}, $header) : array();
		$missing = array_diff(self::$required[$this->kind], $header);
		if (count($missing)) {
			fclose($in);
			$this->error = $langs->transnoentities('ErrorTreatmentImportColumns', implode(', ', $missing));
			return -1;
		}
		$number = 1;
		while (($values = fgetcsv($in, 0, $separator, '"', '\\')) !== false) {
			$number++;
			if ($values === array(null) || trim(implode('', $values)) === '') {
				continue;
			}
			$line = array('_line' => (string) $number);
			foreach ($header as $i => $name) {
				$line[$name] = isset($values[$i]) ? trim((string) $values[$i]) : '';
			}
			$this->records['#'.$number] = array($line);
		}
		fclose($in);
		return count($this->records);
	}

	/**
	 * Create the records read by parse() as drafts of a farm; with $dryrun all is done in a transaction rolled back
	 *
	 * @param	User	$user		User
	 * @param	int		$socid		Farm
	 * @param	bool	$dryrun		Check only
	 * @return	int		Number of records created (or that would be), <0 if KO
	 */
	public function import(User $user, int $socid, bool $dryrun): int
	{
		global $langs;

		$langs->loadLangs(array('dolitrace@dolitrace', 'dolifarm@dolifarm'));
		$this->results = array();
		$this->imported = array();
		$this->import_key = dol_print_date(dol_now(), '%Y%m%d%H%M%S');
		$farm = dolitraceTreatmentFetchRows($this->db, "SELECT rowid, nom FROM ".$this->db->prefix()."societe WHERE rowid = ".$socid." AND entity IN (".getEntity('societe').")");
		if (!isset($farm[$socid])) {
			$this->error = $langs->transnoentities('ErrorFieldRequired', $langs->transnoentitiesnoconv('TreatmentFarm'));
			return -1;
		}
		if ($dryrun) {
			$this->db->begin();
		}
		$nb = 0;
		foreach ($this->records as $key => $lines) {
			$line = $lines[0];
			$result = array('record' => (string) $key, 'line' => (int) $line['_line'], 'id' => 0, 'ref' => '', 'errors' => array(), 'warnings' => array(), 'duplicate' => false, 'summary' => '');
			$this->db->begin();
			$object = ($this->kind == 'harvest' ? $this->importHarvest($user, $socid, $line, $result) : $this->importOperation($user, $socid, $line, $result));
			if ($object && empty($result['errors'])) {
				$this->db->commit();
				$result['id'] = (int) $object->id;
				$result['ref'] = (string) $object->ref;
				$nb++;
			} else {
				$this->db->rollback();
			}
			$this->results[] = $result;
		}
		if ($dryrun) {
			$this->db->rollback();
		}
		dol_syslog(__METHOD__.' kind='.$this->kind.' socid='.$socid.' dryrun='.($dryrun ? 1 : 0).' records='.count($this->records).' created='.$nb, LOG_INFO);
		return $nb;
	}

	/**
	 * Production plan of a line: by reference, or plan of the farm on the plot (and crop) in progress at the date
	 *
	 * @param	int					$socid	Farm
	 * @param	array<string,string>	$line	Line
	 * @param	int					$date	Date of the record
	 * @param	array<string,mixed>	$result	Result, errors are added
	 * @return	stdClass|null
	 */
	private function findCropPlan(int $socid, array $line, int $date, array &$result)
	{
		global $langs;

		$sql = dolitraceTreatmentCropPlanSql($this->db)." AND cp.fk_soc = ".$socid." AND cp.status <> 9";
		$ref = ($line['cropplan_ref'] ?? '');
		if ($ref !== '') {
			$rows = dolitraceTreatmentFetchRows($this->db, $sql." AND cp.ref = '".$this->db->escape($ref)."'");
			if (count($rows) != 1) {
				$result['errors'][] = $langs->transnoentities('ErrorTreatmentImportNotFound', $langs->transnoentitiesnoconv('TreatmentCropPlan'), $ref);
				return null;
			}
			return reset($rows);
		}
		$plot = ($line['plot_ref'] ?? '');
		if ($plot === '') {
			$result['errors'][] = $langs->transnoentities('ErrorFieldRequired', 'cropplan_ref / plot_ref');
			return null;
		}
		// By plot: plans validated and in progress at the date, as in the register
		$day = dol_print_date($date, '%Y-%m-%d');
		$sql .= " AND cp.status IN (1, 2)";
		$sql .= " AND (p.ref = '".$this->db->escape($plot)."' OR p.iacs_parcel = '".$this->db->escape($plot)."' OR p.cadastral_reference = '".$this->db->escape($plot)."')";
		$sql .= " AND (cp.date_start IS NULL OR cp.date_start <= '".$this->db->escape($day)."') AND (cp.date_end IS NULL OR cp.date_end >= '".$this->db->escape($day)."')";
		if (($line['crop_eppo'] ?? '') !== '') {
			$sql .= " AND UPPER(c.eppo_code) = '".$this->db->escape(strtoupper($line['crop_eppo']))."'";
		}
		$rows = dolitraceTreatmentFetchRows($this->db, $sql);
		if (count($rows) != 1) {
			$label = trim($plot.' '.($line['crop_eppo'] ?? ''));
			$result['errors'][] = $langs->transnoentities(count($rows) ? 'ErrorTreatmentImportCropPlanMany' : 'ErrorTreatmentCropPlanNotInProgress', $label, dol_print_date($date, 'day'));
			return null;
		}
		return reset($rows);
	}

	/**
	 * One operation
	 *
	 * @param	User					$user	User
	 * @param	int						$socid	Farm
	 * @param	array<string,string>	$line	Line
	 * @param	array<string,mixed>		$result	Result
	 * @return	DoliTraceOperation|null
	 */
	private function importOperation(User $user, int $socid, array $line, array &$result)
	{
		global $langs;

		$object = new DoliTraceOperation($this->db);
		$date = $this->parseDate($line['date_op'] ?? '');
		if (!$date) {
			$result['errors'][] = $langs->transnoentities('ErrorTreatmentImportValue', 'date_op', $line['date_op'] ?? '');
			return null;
		}
		$type = trim($line['operation_type'] ?? '');
		$types = (array) $object->fields['fk_operation_type']['arrayofkeyval'];
		if (!isset($types[$type])) {
			// Also by label, as shown in the form
			$bylabel = array_keys(array_filter($types, function ($label) use ($type, $langs) {
				return dol_strtolower($langs->transnoentitiesnoconv((string) $label)) == dol_strtolower($type);
			}));
			$type = (count($bylabel) == 1 ? (string) $bylabel[0] : '');
		}
		if ($type === '') {
			$result['errors'][] = $langs->transnoentities('ErrorTreatmentImportValue', 'operation_type', $line['operation_type'] ?? '');
			return null;
		}
		if (isset(DoliTraceOperation::$registerTypes[$type])) {
			$result['errors'][] = $langs->transnoentities('ErrorImportUseRegister');
			return null;
		}
		$plan = $this->findCropPlan($socid, $line, $date, $result);
		if (!$plan) {
			return null;
		}
		$result['summary'] = dol_print_date($date, 'dayhour').' - '.$langs->transnoentitiesnoconv((string) $types[$type]).' - '.$plan->ref.' ('.$plan->plot_ref.')';
		$object->ref = '(PROV)';
		$object->fk_cropplan = (int) $plan->rowid;
		$object->fk_operation_type = $type;
		$object->date_op = $date;
		$object->label = dol_trunc(($line['label'] ?? '') !== '' ? $line['label'] : $langs->transnoentitiesnoconv((string) $types[$type]), 255, 'right', 'UTF-8', 1);
		$object->status = 0;
		$object->import_key = $this->import_key;
		if (($line['date_op_end'] ?? '') !== '') {
			$object->date_op_end = $this->parseDate($line['date_op_end']);
			if (!$object->date_op_end) {
				$result['errors'][] = $langs->transnoentities('ErrorTreatmentImportValue', 'date_op_end', $line['date_op_end']);
			}
		}
		foreach (array('duration_min' => 'duration_min', 'area_ha' => 'area_ha') as $column => $field) {
			$number = $this->parseNumber($line[$column] ?? '');
			if ($number === false) {
				$result['errors'][] = $langs->transnoentities('ErrorTreatmentImportValue', $column, $line[$column]);
			} else {
				$object->$field = ($number === null ? null : ($field == 'duration_min' ? (int) round($number) : $number));
			}
		}
		if (($line['note'] ?? '') !== '') {
			$object->note_private = $line['note'];
		}
		// Operator (Dolibarr user) and machine of the farm: if not found the draft is created without them
		if (($line['operator_login'] ?? '') !== '') {
			$rows = dolitraceTreatmentFetchRows($this->db, "SELECT rowid FROM ".$this->db->prefix()."user WHERE statut = 1 AND entity IN (0, ".((int) $GLOBALS['conf']->entity).") AND (login = '".$this->db->escape($line['operator_login'])."' OR CONCAT(firstname, ' ', lastname) = '".$this->db->escape($line['operator_login'])."')");
			if (count($rows) == 1) {
				$object->fk_user_operator = (int) key($rows);
			} else {
				$result['warnings'][] = $langs->transnoentities('WarningTreatmentImportOperator', $line['operator_login']);
			}
		}
		if (($line['machine_ref'] ?? '') !== '') {
			$rows = dolitraceTreatmentFetchRows($this->db, "SELECT rowid FROM ".$this->db->prefix()."dolifarm_machine WHERE fk_soc = ".$socid." AND entity IN (".getEntity('dolifarmmachine').") AND ref = '".$this->db->escape($line['machine_ref'])."'");
			if (count($rows) == 1) {
				$object->fk_machine = (int) key($rows);
			} else {
				$result['warnings'][] = $langs->transnoentities('WarningTreatmentImportMachine', $line['machine_ref']);
			}
		}
		if (count($result['errors'])) {
			return null;
		}
		// Duplicates: same plan, type and start, in the register or in the file
		$key = $object->fk_cropplan.'|'.$type.'|'.$date;
		if ($this->isDuplicate($key, "SELECT ref FROM ".$this->db->prefix()."dolitrace_operation WHERE fk_cropplan = ".((int) $object->fk_cropplan)." AND fk_operation_type = '".$this->db->escape($type)."' AND date_op = '".$this->db->idate($date)."' AND status <> 9", $result)) {
			return null;
		}
		if ($object->create($user) <= 0) {
			$result['errors'][] = dol_string_nohtmltag($object->error ?: implode(' ', (array) $object->errors), 0);
			return null;
		}
		$this->imported[$key] = (string) $result['line'];
		return $object;
	}

	/**
	 * One harvest
	 *
	 * @param	User					$user	User
	 * @param	int						$socid	Farm
	 * @param	array<string,string>	$line	Line
	 * @param	array<string,mixed>		$result	Result
	 * @return	DoliTraceHarvest|null
	 */
	private function importHarvest(User $user, int $socid, array $line, array &$result)
	{
		global $langs;

		$object = new DoliTraceHarvest($this->db);
		$date = $this->parseDate($line['date_harvest'] ?? '');
		if (!$date) {
			$result['errors'][] = $langs->transnoentities('ErrorTreatmentImportValue', 'date_harvest', $line['date_harvest'] ?? '');
			return null;
		}
		$rows = dolitraceTreatmentFetchRows($this->db, "SELECT rowid, ref, label FROM ".$this->db->prefix()."product WHERE ref = '".$this->db->escape($line['product_ref'] ?? '')."' AND entity IN (".getEntity('product').")");
		if (count($rows) != 1) {
			$result['errors'][] = $langs->transnoentities('ErrorTreatmentImportNotFound', $langs->transnoentitiesnoconv('HarvestProduct'), $line['product_ref'] ?? '');
			return null;
		}
		$product = reset($rows);
		$qty = $this->parseNumber($line['qty'] ?? '');
		if ($qty === false || $qty === null || $qty <= 0) {
			$result['errors'][] = $langs->transnoentities('ErrorTreatmentImportValue', 'qty', $line['qty'] ?? '');
			return null;
		}
		$plan = $this->findCropPlan($socid, $line, $date, $result);
		if (!$plan) {
			return null;
		}
		$units = dolitraceUnitOptions($this->db);
		$unit = ($line['unit'] ?? '') !== '' ? $line['unit'] : dolitraceProductUnit($this->db, (int) $product->rowid);
		if ($unit !== '' && !isset($units[$unit])) {
			$match = array_filter(array_keys($units), function ($code) use ($unit) {
				return strtolower((string) $code) == strtolower($unit);
			});
			$unit = (count($match) == 1 ? (string) reset($match) : '');
			if ($unit === '') {
				$result['errors'][] = $langs->transnoentities('ErrorTreatmentImportValue', 'unit', $line['unit']);
				return null;
			}
		}
		$result['summary'] = dol_print_date($date, 'day').' - '.$product->ref.' '.price($qty).' '.$unit.' - '.$plan->ref.' ('.$plan->plot_ref.')';
		$object->ref = '(PROV)';
		$object->fk_cropplan = (int) $plan->rowid;
		$object->date_harvest = $date;
		$object->fk_product_out = (int) $product->rowid;
		$object->qty_harvested = $qty;
		$object->qty_unit = $unit;
		$object->label = dol_trunc(($line['label'] ?? '') !== '' ? $line['label'] : (string) $product->label, 255, 'right', 'UTF-8', 1);
		$object->status = 0;
		$object->import_key = $this->import_key;
		if (($line['note'] ?? '') !== '') {
			$object->note_private = $line['note'];
		}
		if (($line['batch'] ?? '') !== '') {
			if ($object->isLotUsed($line['batch'])) {
				$result['warnings'][] = $langs->transnoentities('WarningImportLotUsed', $line['batch']);
			}
			$object->batch_number = dol_trunc($line['batch'], 128, 'right', 'UTF-8', 1);
		}
		// Duplicates: same plan, product, day and quantity
		$key = $object->fk_cropplan.'|'.$object->fk_product_out.'|'.dol_print_date($date, '%Y%m%d').'|'.price2num($qty);
		$sql = "SELECT ref FROM ".$this->db->prefix()."dolitrace_harvest WHERE fk_cropplan = ".((int) $object->fk_cropplan)." AND fk_product_out = ".((int) $object->fk_product_out);
		$sql .= " AND date_harvest = '".$this->db->escape(dol_print_date($date, '%Y-%m-%d'))."' AND qty_harvested = ".((float) $qty)." AND status <> 9";
		if ($this->isDuplicate($key, $sql, $result)) {
			return null;
		}
		if ($object->create($user) <= 0) {
			$result['errors'][] = dol_string_nohtmltag($object->error ?: implode(' ', (array) $object->errors), 0);
			return null;
		}
		$this->imported[$key] = (string) $result['line'];
		return $object;
	}

	/**
	 * Whether a record is already in the file (this run) or in the database
	 *
	 * @param	string				$key	Key of the record in the file
	 * @param	string				$sql	Query of the same record in the database (column ref)
	 * @param	array<string,mixed>	$result	Result, the error and the flag are added
	 * @return	bool
	 */
	private function isDuplicate(string $key, string $sql, array &$result): bool
	{
		global $langs;

		if (isset($this->imported[$key])) {
			$result['errors'][] = $langs->transnoentities('ErrorImportDuplicateInFile', $this->imported[$key]);
			$result['duplicate'] = true;
			return true;
		}
		$sql .= " AND (import_key IS NULL OR import_key <> '".$this->db->escape($this->import_key)."')";
		$resql = $this->db->query($sql);
		if ($resql && ($obj = $this->db->fetch_object($resql))) {
			$result['errors'][] = $langs->transnoentities('ErrorTreatmentImportExists', $obj->ref);
			$result['duplicate'] = true;
			return true;
		}
		return false;
	}

	/**
	 * Number of the file: decimal point or comma
	 *
	 * @param	string	$value	Value
	 * @return	float|null|false	Number, null if empty, false if not a number
	 */
	private function parseNumber(string $value)
	{
		$value = str_replace(' ', '', $value);
		if ($value === '') {
			return null;
		}
		if (strpos($value, ',') !== false) {
			$value = str_replace(',', '.', str_replace('.', '', $value));
		}
		return is_numeric($value) ? (float) $value : false;
	}

	/**
	 * Date of the file in the time zone of the user: YYYY-MM-DD or DD/MM/YYYY, with optional HH:MM
	 *
	 * @param	string	$value	Value
	 * @return	int		Timestamp, 0 if empty or not valid
	 */
	private function parseDate(string $value): int
	{
		if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})(?:[ T](\d{1,2}):(\d{2})(?::\d{2})?)?$/', $value, $reg)) {
			list($year, $month, $day) = array($reg[1], $reg[2], $reg[3]);
		} elseif (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})(?: (\d{1,2}):(\d{2})(?::\d{2})?)?$/', $value, $reg)) {
			list($day, $month, $year) = array($reg[1], $reg[2], $reg[3]);
		} else {
			return 0;
		}
		if (!checkdate((int) $month, (int) $day, (int) $year)) {
			return 0;
		}
		return (int) dol_mktime(isset($reg[4]) ? (int) $reg[4] : 0, isset($reg[5]) ? (int) $reg[5] : 0, 0, (int) $month, (int) $day, (int) $year, 'tzuser');
	}
}

/**
 * Outcome of a record of an import, for the preview (audit 02, CAMPO-14): ready, to verify (warnings), duplicate
 * (already in the register or twice in the file), rejected (errors)
 *
 * @param	array<string,mixed>	$result	Result of a record
 * @return	string	ok, toverify, duplicate, rejected
 */
function dolitraceImportOutcome(array $result): string
{
	if (!empty($result['duplicate'])) {
		return 'duplicate';
	}
	if (!empty($result['errors'])) {
		return 'rejected';
	}
	return (!empty($result['warnings']) ? 'toverify' : 'ok');
}
