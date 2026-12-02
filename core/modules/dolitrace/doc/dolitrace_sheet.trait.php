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
 *  \file       core/modules/dolitrace/doc/dolitrace_sheet.trait.php
 *  \ingroup    dolitrace
 *  \brief      One page sheet of a record of doliTrace (operation, harvest): groups of data label / value and a QR code
 */

require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

/**
 * Sheet of a record: the model gives the title, the groups of data and the QR code
 */
trait DoliTraceSheetPdf
{
	/**
	 * Settings of the page, from the setup of the PDF of Dolibarr
	 *
	 * @param	DoliDB	$db		Database handler
	 * @return	void
	 */
	protected function initSheet($db)
	{
		global $mysoc;

		$this->db = $db;
		$this->update_main_doc_field = 1;
		$this->type = 'pdf';
		$formatarray = pdf_getFormat();
		$this->page_largeur = $formatarray['width'];
		$this->page_hauteur = $formatarray['height'];
		$this->format = array($this->page_largeur, $this->page_hauteur);
		$this->marge_gauche = getDolGlobalInt('MAIN_PDF_MARGIN_LEFT', 10);
		$this->marge_droite = getDolGlobalInt('MAIN_PDF_MARGIN_RIGHT', 10);
		$this->marge_haute = getDolGlobalInt('MAIN_PDF_MARGIN_TOP', 10);
		$this->marge_basse = getDolGlobalInt('MAIN_PDF_MARGIN_BOTTOM', 10);
		$this->emetteur = $mysoc;
	}

	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	/**
	 *  Build and write the pdf to disk
	 *
	 *  @param	CommonObject	$object				Record
	 *  @param	Translate		$outputlangs		Lang output object
	 *  @param	string			$srctemplatepath	Not used
	 *  @param	int<0,1>		$hidedetails		Not used
	 *  @param	int<0,1>		$hidedesc			Not used
	 *  @param	int<0,1>		$hideref			Not used
	 *  @return	int<-1,1>							1 if OK, <=0 if KO
	 */
	public function write_file($object, $outputlangs, $srctemplatepath = '', $hidedetails = 0, $hidedesc = 0, $hideref = 0)
	{
		// phpcs:enable
		global $langs, $conf, $hookmanager, $action;

		if (!is_object($outputlangs)) {
			$outputlangs = $langs;
		}
		$outputlangs->loadLangs(array("main", "dict", "companies", "products", "other", "dolitrace@dolitrace", "dolifarm@dolifarm"));

		$dir_output = getMultidirOutput($object, $object->module);
		if (empty($dir_output)) {
			$this->error = $langs->transnoentities("ErrorConstantNotDefined", "DOLITRACE_OUTPUTDIR");
			return 0;
		}
		$dir_output .= '/'.$object->element;
		if (!empty($object->specimen)) {
			$dir = $dir_output;
			$file = $dir."/SPECIMEN.pdf";
		} else {
			$objectref = dol_sanitizeFileName($object->ref);
			$dir = $dir_output."/".$objectref;
			$file = $dir."/".$objectref.".pdf";
		}
		if (!file_exists($dir) && dol_mkdir($dir) < 0) {
			$this->error = $langs->transnoentities("ErrorCanNotCreateDir", $dir);
			return 0;
		}

		if (!is_object($hookmanager)) {
			include_once DOL_DOCUMENT_ROOT.'/core/class/hookmanager.class.php';
			$hookmanager = new HookManager($this->db);
		}
		$hookmanager->initHooks(array('pdfgeneration'));
		$parameters = array('file' => $file, 'object' => $object, 'outputlangs' => $outputlangs);
		$hookmanager->executeHooks('beforePDFCreation', $parameters, $object, $action);

		$title = $this->sheetTitle($outputlangs);
		$groups = $this->sheetGroups($object, $outputlangs);
		$qr = $this->sheetQr($object, $outputlangs);

		$pdf = pdf_getInstance($this->format);
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$pdf->setAutoPageBreak(true, $this->marge_basse + 15);
		if (class_exists('TCPDF')) {
			$pdf->setPrintHeader(false);
			$pdf->setPrintFooter(false);
		}
		$pdf->SetFont(pdf_getPDFFont($outputlangs));
		$pdf->Open();
		dol_include_once('/dolitrace/lib/dolitrace_ref.lib.php');
		$pdf->SetTitle($outputlangs->convToOutputCharset($title.' '.dolitraceRefText((string) $object->ref, $outputlangs)));
		$pdf->SetSubject($outputlangs->convToOutputCharset($title));
		$pdf->SetCreator("Dolibarr ".DOL_VERSION);
		$pdf->SetAuthor($outputlangs->convToOutputCharset($this->emetteur->name));
		$pdf->SetKeyWords($outputlangs->convToOutputCharset($object->ref.' '.$title));
		$pdf->SetMargins($this->marge_gauche, $this->marge_haute, $this->marge_droite);
		$pdf->AddPage();

		$usablewidth = $this->page_largeur - $this->marge_gauche - $this->marge_droite;
		$qrsize = 36;
		$qrx = $this->page_largeur - $this->marge_droite - $qrsize;

		// Header: logo or name of the company on the left, title, ref and status on the right
		$posy = $this->marge_haute;
		$logo = '';
		if (!empty($this->emetteur->logo)) {
			$logodir = $conf->mycompany->dir_output;
			if (!empty($conf->mycompany->multidir_output[$object->entity])) {
				$logodir = $conf->mycompany->multidir_output[$object->entity];
			}
			$logo = $logodir.'/logos/thumbs/'.$this->emetteur->logo_small;
			if (empty($this->emetteur->logo_small) || !is_readable($logo)) {
				$logo = $logodir.'/logos/'.$this->emetteur->logo;
			}
		}
		if ($logo && is_readable($logo)) {
			$pdf->Image($logo, $this->marge_gauche, $posy, 0, pdf_getHeightForLogo($logo));
		} else {
			$pdf->SetFont('', 'B', $default_font_size + 2);
			$pdf->SetXY($this->marge_gauche, $posy);
			$pdf->MultiCell(100, 6, $outputlangs->convToOutputCharset($this->emetteur->name), 0, 'L');
		}
		$pdf->SetFont('', 'B', $default_font_size + 6);
		$pdf->SetXY($this->marge_gauche + 90, $posy);
		$pdf->MultiCell($usablewidth - 90, 8, $outputlangs->convToOutputCharset($title), 0, 'R');
		$pdf->SetFont('', 'B', $default_font_size + 2);
		$pdf->SetX($this->marge_gauche + 90);
		$pdf->MultiCell($usablewidth - 90, 6, $outputlangs->convToOutputCharset(dolitraceRefText((string) $object->ref, $outputlangs)), 0, 'R');
		$pdf->SetFont('', '', $default_font_size - 1);
		$pdf->SetX($this->marge_gauche + 90);
		$status = $this->sheetStatus($object, $outputlangs);
		// Date of the validation, when the record has it
		if ((int) $object->status == 1 && !empty($object->date_validation)) {
			$status .= ' '.$outputlangs->transnoentities('SheetValidatedOn', dol_print_date($object->date_validation, 'day', false, $outputlangs, true));
		} elseif ((int) $object->status == 1 && !empty($object->date_valid)) {
			$status .= ' '.$outputlangs->transnoentities('SheetValidatedOn', dol_print_date($object->date_valid, 'day', false, $outputlangs, true));
		}
		$pdf->MultiCell($usablewidth - 90, 5, $outputlangs->convToOutputCharset(($status !== '' ? $status.' - ' : '').$outputlangs->transnoentities('SheetGenerated').' '.dol_print_date(dol_now(), 'day', false, $outputlangs, true)), 0, 'R');

		$posy = max($pdf->GetY(), $this->marge_haute + 22) + 5;
		$pdf->Line($this->marge_gauche, $posy, $this->page_largeur - $this->marge_droite, $posy);
		$posy += 5;

		// QR code on the right of the first groups
		$qrbottom = 0;
		if (!empty($qr['url'])) {
			$style = array('border' => false, 'padding' => 0, 'fgcolor' => array(0, 0, 0), 'bgcolor' => false);
			$pdf->write2DBarcode($qr['url'], 'QRCODE,M', $qrx, $posy, $qrsize, $qrsize, $style, 'N');
			$pdf->SetFont('', '', $default_font_size - 3);
			$pdf->SetXY($qrx - 5, $posy + $qrsize + 1);
			$pdf->MultiCell($qrsize + 5, 4, $outputlangs->convToOutputCharset($qr['text']), 0, 'C');
			$qrbottom = $pdf->GetY();
		}

		// Groups: label / value on two columns, narrower next to the QR code
		$labelwidth = 55;
		foreach ($groups as $grouptitle => $rows) {
			if (empty($rows)) {
				continue;
			}
			$width = ($posy < $qrbottom) ? ($qrx - $this->marge_gauche - 6) : $usablewidth;
			$pdf->SetFont('', 'B', $default_font_size);
			$pdf->SetFillColor(230, 236, 230);
			$pdf->SetXY($this->marge_gauche, $posy);
			$pdf->MultiCell($width, 6, $outputlangs->convToOutputCharset($grouptitle), 0, 'L', true);
			$posy = $pdf->GetY() + 1;
			foreach ($rows as $row) {
				$width = ($posy < $qrbottom) ? ($qrx - $this->marge_gauche - 6) : $usablewidth;
				$pdf->SetFont('', '', $default_font_size - 1);
				$pdf->SetTextColor(90, 90, 90);
				$pdf->SetXY($this->marge_gauche, $posy);
				$pdf->MultiCell($labelwidth, 5, $outputlangs->convToOutputCharset($row[0]), 0, 'L');
				$labelbottom = $pdf->GetY();
				$labelpage = $pdf->getPage();
				$pdf->SetTextColor(0, 0, 0);
				$pdf->SetXY($this->marge_gauche + $labelwidth, $posy);
				$pdf->MultiCell($width - $labelwidth, 5, $outputlangs->convToOutputCharset($row[1]), 0, 'L');
				$posy = ($pdf->getPage() != $labelpage ? $pdf->GetY() : max($labelbottom, $pdf->GetY())) + 0.5;
			}
			$posy += 4;
		}

		// Footer: issuer and link of the QR code, for who prints the sheet without a QR reader
		$pdf->setAutoPageBreak(false);
		$pdf->SetFont('', '', $default_font_size - 3);
		$pdf->SetTextColor(90, 90, 90);
		$pdf->SetXY($this->marge_gauche, $this->page_hauteur - $this->marge_basse - 8);
		$pdf->MultiCell($usablewidth, 4, $outputlangs->convToOutputCharset(trim((empty($this->emetteur->name) ? '' : $this->emetteur->name).(!empty($qr['url']) ? ' - '.$qr['url'] : ''), ' -')), 0, 'C');
		$pdf->SetTextColor(0, 0, 0);

		$pdf->Close();
		$pdf->Output($file, 'F');

		$hookmanager->initHooks(array('pdfgeneration'));
		$parameters = array('file' => $file, 'object' => $object, 'outputlangs' => $outputlangs);
		$reshook = $hookmanager->executeHooks('afterPDFCreation', $parameters, $this, $action);
		if ($reshook < 0) {
			$this->error = $hookmanager->error;
			$this->errors = $hookmanager->errors;
		}
		dolChmod($file);
		$this->result = array('fullpath' => $file);
		return 1;
	}

	/**
	 * Rows label / value of some fields of the record, without the empty ones
	 *
	 * @param	CommonObject	$object			Record
	 * @param	array<int,string|array{0:string,1:string}>	$items	Field keys, or rows label / value already made
	 * @param	Translate		$outputlangs	Lang output object
	 * @return	array<int,array{0:string,1:string}>
	 */
	protected function sheetRows($object, $items, $outputlangs)
	{
		$rows = array();
		foreach ($items as $item) {
			if (is_array($item)) {
				if ((string) $item[1] !== '') {
					$rows[] = $item;
				}
				continue;
			}
			$value = $this->sheetFieldText($object, $item, $outputlangs);
			if ($value !== '') {
				$rows[] = array($outputlangs->transnoentities($object->fields[$item]['label']), $value);
			}
		}
		return $rows;
	}

	/**
	 * Organic fields to print: when no managed farm is organic (doliFarm) only the ones with an organic value
	 * (audit 02, CAMPO-18), so a conventional farm does not get "Non organic" or empty organic rows
	 *
	 * @param	CommonObject	$object		Record
	 * @param	string[]		$fields		Organic fields
	 * @return	string[]
	 */
	protected function sheetBioFields($object, array $fields)
	{
		dol_include_once('/dolifarm/lib/dolifarm_bio.lib.php');
		if (!function_exists('dolifarmBioInUse') || dolifarmBioInUse()) {
			return $fields;
		}
		return array_values(array_filter($fields, function ($field) use ($object) {
			$value = $object->$field ?? null;
			return !empty($value) && !in_array((string) $value, array('CONV', 'NONBIO'), true);
		}));
	}

	/**
	 * Value of a field as plain text, '' if empty or not enabled
	 *
	 * @param	CommonObject	$object			Record
	 * @param	string			$key			Field key
	 * @param	Translate		$outputlangs	Lang output object
	 * @return	string
	 */
	protected function sheetFieldText($object, $key, $outputlangs)
	{
		if (empty($object->fields[$key]) || (isset($object->fields[$key]['enabled']) && !verifCond((string) $object->fields[$key]['enabled']))) {
			return '';
		}
		$val = $object->fields[$key];
		$value = $object->$key;
		if ($value === null || $value === '' || (in_array($val['type'], array('date', 'datetime')) && empty($value))) {
			return '';
		}
		if ((preg_match('/^integer:/', $val['type']) || preg_match('/^sellist:/', $val['type'])) && (string) $value === '0') {
			return '';
		}
		if (preg_match('/^integer:/', $val['type']) && (int) $value <= 0) {
			return '';
		}
		if ($val['type'] == 'boolean') {
			return (empty($value) ? '' : $outputlangs->transnoentities('Yes'));
		}
		if (in_array($val['type'], array('date', 'datetime'))) {
			return dol_print_date($value, ($val['type'] == 'date' ? 'day' : 'dayhour'), false, $outputlangs);
		}
		if (preg_match('/^double/', $val['type']) || in_array($val['type'], array('int', 'integer'))) {
			return ((float) $value == 0 ? '' : price(price2num($value, 'MS'), 0, $outputlangs, 0, -1, -1));
		}
		if ($val['type'] == 'price') {
			return ((float) $value == 0 ? '' : price($value, 0, $outputlangs, 0, -1, -1, 'auto'));
		}
		$text = $object->showOutputField($val, $key, $value, '', '', '', 0);
		return trim(dol_string_nohtmltag($text, 1));
	}

	/**
	 * Status of the record in the header of the sheet
	 *
	 * @param	CommonObject	$object			Record
	 * @param	Translate		$outputlangs	Lang output object
	 * @return	string
	 */
	protected function sheetStatus($object, $outputlangs)
	{
		$statuskeys = array(0 => 'Draft', 1 => 'Validated', 9 => 'Canceled');
		return (isset($statuskeys[(int) $object->status]) ? $outputlangs->transnoentities($statuskeys[(int) $object->status]) : '');
	}

	/**
	 * Rows of the production plan of a record: plan, plot, farm
	 *
	 * @param	int			$planid			Production plan
	 * @param	Translate	$outputlangs	Lang output object
	 * @return	array<int,array{0:string,1:string}>
	 */
	protected function sheetPlanRows($planid, $outputlangs)
	{
		$rows = array();
		if ($planid <= 0) {
			return $rows;
		}
		dol_include_once('/dolitrace/class/dolitracecropplan.class.php');
		$plan = new DoliTraceCropplan($this->db);
		if ($plan->fetch($planid) <= 0) {
			return $rows;
		}
		$rows[] = array($outputlangs->transnoentities('CropPlan'), dolitraceRefText((string) $plan->ref, $outputlangs).($plan->label ? ' - '.$plan->label : ''));
		if ((int) $plan->fk_plot > 0 && dol_include_once('/dolifarm/class/dolifarmplot.class.php')) {
			$plot = new DoliFarmPlot($this->db);
			if ($plot->fetch((int) $plan->fk_plot) > 0) {
				$rows[] = array($outputlangs->transnoentities('Fkplot'), $plot->ref.($plot->label ? ' - '.$plot->label : ''));
			}
		}
		$crop = $this->sheetFieldText($plan, 'fk_crop', $outputlangs);
		if ($crop !== '') {
			$rows[] = array($outputlangs->transnoentities('CropPlanCrop'), $crop);
		}
		if ((int) $plan->fk_soc > 0) {
			require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
			$soc = new Societe($this->db);
			if ($soc->fetch((int) $plan->fk_soc) > 0) {
				$rows[] = array($outputlangs->transnoentities('Farm'), $soc->name);
			}
		}
		return $rows;
	}
}
