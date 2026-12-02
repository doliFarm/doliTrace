<?php
/* Copyright (C) 2004-2018	Laurent Destailleur			<eldy@users.sourceforge.net>
 * Copyright (C) 2018-2019	Nicolas ZABOURI				<info@inovea-conseil.com>
 * Copyright (C) 2019-2024	Frédéric France				<frederic.france@free.fr>
 * Copyright (C) 2026		Luigi Grillo - doliFarm.com	<info@dolifarm.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * 	\defgroup   dolitrace     Module Dolitrace
 *  \brief      Dolitrace module descriptor.
 *
 *  \file       htdocs/dolitrace/core/modules/modDolitrace.class.php
 *  \ingroup    dolitrace
 *  \brief      Description and activation file for module Dolitrace
 */
include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';


/**
 *  Description and activation class for module Dolitrace
 */
class modDolitrace extends DolibarrModules
{
	/**
	 * Constructor. Define names, constants, directories, boxes, permissions
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		global $conf, $langs;

		$this->db = $db;

		dol_include_once('/dolifarm/lib/dolifarm_icons.lib.php');
		$this->picto = dolifarm_get_fa_icon('dolitrace');

		// Id for module (must be unique).
		// Use here a free id (See in Home -> System information -> Dolibarr for list of used modules id).
		$this->numero = 500003; // TODO Go on page https://wiki.dolibarr.org/index.php/List_of_modules_id to reserve an id number for your module

		// Key text used to identify module (for permissions, menus, etc...)
		$this->rights_class = 'dolitrace'; 

		// Family can be 'base' (core modules),'crm','financial','hr','projects','products','ecm','technic' (transverse modules),'interface' (link with external tools),'other','...'
		// It is used to group modules by family in module setup page
		$this->family = "doliFARM";

		// Module position in the family on 2 digits ('01', '10', '20', ...)
		$this->module_position = '90';

		// Gives the possibility for the module, to provide his own family info and position of this family (Overwrite $this->family and $this->module_position. Avoid this)
		//$this->familyinfo = array('myownfamily' => array('position' => '01', 'label' => $langs->trans("MyOwnFamily")));
		// Module label (no space allowed), used if translation string 'ModuleDolitraceName' not found (Dolitrace is name of module).
		$this->name = preg_replace('/^mod/i', '', get_class($this));

		// DESCRIPTION_FLAG
		// Module description, used if translation string 'ModuleDolitraceDesc' not found (Dolitrace is name of module).
		$this->description = "DolitraceDescription";
		// Used only if file README.md and README-LL.md not found.
		$this->descriptionlong = "DolitraceDescription";

		// Author
		$this->editor_name = 'doliFarm.com';
		$this->editor_url = 'https://www.dolifarm.com';		// Must be an external online web site
		$this->editor_squarred_logo = '';					// Must be image filename into the module/img directory followed with @modulename. Example: 'myimage.png@dolitrace'

		// Possible values for version are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated', 'experimental_deprecated' or a version string like 'x.y.z'
		$this->version = '1.9.0';
		// Url to the file with your last numberversion of this module
		//$this->url_last_version = 'http://www.example.com/versionmodule.txt';

		// Key used in llx_const table to save module status enabled/disabled (where DOLITRACE is value of property name of module in uppercase)
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);

		// Name of image file used for this module.
		// If file is in theme/yourtheme/img directory under name object_pictovalue.png, use this->picto='pictovalue'
		// If file is in module/img directory under name object_pictovalue.png, use this->picto='pictovalue@module'
		// To use a supported fa-xxx css style of font awesome, use this->picto='xxx'
		$this->picto = dolifarm_get_fa_icon('dolitrace');

		// Define some features supported by module (triggers, login, substitutions, menus, css, etc...)
		$this->module_parts = array(
			// Set this to 1 if module has its own trigger directory (core/triggers)
			'triggers' => 1,
			// Set this to 1 if module has its own login method file (core/login)
			'login' => 0,
			// Set this to 1 if module has its own substitution function file (core/substitutions)
			'substitutions' => 0,
			// Set this to 1 if module has its own menus handler directory (core/menus)
			'menus' => 0,
			// Set this to 1 if module overwrite template dir (core/tpl)
			'tpl' => 0,
			// Set this to 1 if module has its own barcode directory (core/modules/barcode)
			'barcode' => 0,
			// Set this to 1 if module has its own models directory (core/modules/xxx)
			'models' => 1,
			// Set this to 1 if module has its own printing directory (core/modules/printing)
			'printing' => 0,
			// Set this to 1 if module has its own theme directory (theme)
			'theme' => 0,
			// Set this to relative path of css file if module has its own css file
			'css' => array(
				//    '/dolitrace/css/dolitrace.css.php',
			),
			// Set this to relative path of js file if module must load a js on all pages
			'js' => array(
				//   '/dolitrace/js/dolitrace.js.php',
			),
			// Set here all hooks context managed by module. To find available hook context, make a "grep -r '>initHooks(' *" on source code. You can also set hook context to 'all'
			/* BEGIN MODULEBUILDER HOOKSCONTEXTS */
			'hooks' => array(
				'data' => array(
					'index',	// Home page: group of the field register in the dashboard of open elements
					'mocard',	// Manufacturing order: yield on the raw material of harvest
					'moproduction',	// Production of the order: yield, lot of the finished product proposed
				),
				'entity' => '0',
			),
			/* END MODULEBUILDER HOOKSCONTEXTS */
			// Set this to 1 if features of module are opened to external users
			'moduleforexternal' => 0,
			// Set this to 1 if the module provides a website template into doctemplates/websites/website_template-mytemplate
			'websitetemplates' => 0,
			// Set this to 1 if the module provides a captcha driver
			'captcha' => 0
		);

		// Data directories to create when module is enabled.
		// Example: this->dirs = array("/dolitrace/temp","/dolitrace/subdir");
		$this->dirs = array("/dolitrace/temp");

		// Config pages. Put here list of php page, stored into dolitrace/admin directory, to use to setup module.
		$this->config_page_url = array("setup.php@dolitrace");

		// Dependencies
		// A condition to hide module
		$this->hidden = getDolGlobalInt('MODULE_DOLITRACE_DISABLED'); // A condition to disable module;
		// List of module class names that must be enabled if this module is enabled. Example: array('always'=>array('modModuleToEnable1','modModuleToEnable2'), 'FR'=>array('modModuleToEnableFR')...)
		$this->depends = array(
			'modDolifarm',  // Dipendenza critica: Gestione Terreni e Macchine
            'modSociete',   // Core: Terze parti (Aziende agricole)
            'modProduct',   // Core: Prodotti (Fitosanitari)
            'modProjet'     // Core: Progetti (Colture/Lotti)
		);
		// List of module class names to disable if this one is disabled. Example: array('modModuleToDisable1', ...)
		$this->requiredby = array();
		// List of module class names this module is in conflict with. Example: array('modModuleToDisable1', ...)
		$this->conflictwith = array();

		// The language file dedicated to your module
		$this->langfiles = array("dolitrace@dolitrace");

		// Prerequisites
		$this->phpmin = array(8, 2); // Minimum version of PHP required by module
		// $this->phpmax = array(8, 0); // Maximum version of PHP required by module
		$this->need_dolibarr_version = array(23, 0); // Minimum version of Dolibarr required by module (same as doliFarm)
		// $this->max_dolibarr_version = array(19, -3); // Maximum version of Dolibarr required by module
		$this->need_javascript_ajax = 0;

		// Messages at activation
		$this->warnings_activation = array(); 		// Warning to show when we activate a module. Example: array('always'='text') or array('FR'='textfr','MX'='textmx'...)
		$this->warnings_activation_ext = array(); 	// Warning to show when we activate a module if another module is on. Example: array('modOtherModule' => array('always'=>'text')) or array('always' => array('FR'=>'textfr','MX'=>'textmx'...))
		//$this->automatic_activation = array('FR'=>'DolitraceWasAutomaticallyActivatedBecauseOfYourCountryChoice');
		//$this->always_enabled = false;			// If true, can't be disabled. Value true is reserved for core modules. Not allowed for external modules.

		// Constants
		// List of particular constants to add when module is enabled (key, 'chaine', value, desc, visible, 'current' or 'allentities', deleteonunactive)
		// Example: $this->const=array(1 => array('DOLITRACE_MYNEWCONST1', 'chaine', 'myvalue', 'This is a constant to add', 1),
		//                             2 => array('DOLITRACE_MYNEWCONST2', 'chaine', 'myvalue', 'This is another constant to add', 0, 'current', 1)
		// );
		$this->const = array();

		// Some keys to add into the overwriting translation tables
		/*$this->overwrite_translation = array(
			'en_US:ParentCompany'=>'Parent company or reseller',
			'fr_FR:ParentCompany'=>'Maison mère ou revendeur'
		)*/

		if (!isModEnabled("dolitrace")) {
			$conf->dolitrace = new stdClass();
			$conf->dolitrace->enabled = 0;
		}

		// Array to add new pages in new tabs
		/* BEGIN MODULEBUILDER TABS */
		// Don't forget to deactivate/reactivate your module to test your changes
		$this->tabs = array();
		/* END MODULEBUILDER TABS */
		// Example:
		// To add a new tab identified by code tabname1
		// $this->tabs[] = array('data' => 'objecttype:+tabname1:Title1:mylangfile@dolitrace:$user->hasRight('dolitrace', 'dolitraceharvest', 'read'):/dolitrace/mynewtab1.php?id=__ID__');
		// To add another new tab identified by code tabname2. Label will be result of calling all substitution functions on 'Title2' key.
		// $this->tabs[] = array('data' => 'objecttype:+tabname2:SUBSTITUTION_Title2:mylangfile@dolitrace:$user->hasRight('othermodule', 'otherobject', 'read'):/dolitrace/mynewtab2.php?id=__ID__',
		// To remove an existing tab identified by code tabname
		// $this->tabs[] = array('data' => 'objecttype:-tabname:NU:conditiontoremove');
		//
		// Where objecttype can be
		// 'categories_x'	  to add a tab in category view (replace 'x' by type of category (0=product, 1=supplier, 2=customer, 3=member)
		// 'contact'          to add a tab in contact view
		// 'contract'         to add a tab in contract view
		// 'delivery'         to add a tab in delivery view
		// 'group'            to add a tab in group view
		// 'intervention'     to add a tab in intervention view
		// 'invoice'          to add a tab in customer invoice view
		// 'supplier_invoice' to add a tab in supplier invoice view
		// 'member'           to add a tab in foundation member view
		// 'opensurveypoll'	  to add a tab in opensurvey poll view
		// 'order'            to add a tab in sale order view
		// 'supplier_order'   to add a tab in supplier order view
		// 'payment'		  to add a tab in payment view
		// 'supplier_payment' to add a tab in supplier payment view
		// 'product'          to add a tab in product view
		// 'propal'           to add a tab in propal view
		// 'project'          to add a tab in project view
		// 'stock'            to add a tab in stock view
		// 'thirdparty'       to add a tab in third party view
		// 'user'             to add a tab in user view


		// Dictionaries
		/* Example:
		 $this->dictionaries=array(
		 'langs' => 'dolitrace@dolitrace',
		 // List of tables we want to see into dictionary editor
		 'tabname' => array("table1", "table2", "table3"),
		 // Label of tables
		 'tablib' => array("Table1", "Table2", "Table3"),
		 // Request to select fields
		 'tabsql' => array('SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.$this->db->prefix().'table1 as f', 'SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.$this->db->prefix().'table2 as f', 'SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.$this->db->prefix().'table3 as f'),
		 // Sort order
		 'tabsqlsort' => array("label ASC", "label ASC", "label ASC"),
		 // List of fields (result of select to show dictionary)
		 'tabfield' => array("code,label", "code,label", "code,label"),
		 // List of fields (list of fields to edit a record)
		 'tabfieldvalue' => array("code,label", "code,label", "code,label"),
		 // List of fields (list of fields for insert)
		 'tabfieldinsert' => array("code,label", "code,label", "code,label"),
		 // Name of columns with primary key (try to always name it 'rowid')
		 'tabrowid' => array("rowid", "rowid", "rowid"),
		 // Condition to show each dictionary
		 'tabcond' => array(isModEnabled('dolitrace'), isModEnabled('dolitrace'), isModEnabled('dolitrace'), isModEnabled('dolitrace')),
		 // Tooltip for every fields of dictionaries: DO NOT PUT AN EMPTY ARRAY
		 'tabhelp' => array(array('code' => $langs->trans('CodeTooltipHelp'), 'field2' => 'field2tooltip'), array('code' => $langs->trans('CodeTooltipHelp'), 'field2' => 'field2tooltip'), ...),
		 );
		 */
		/* BEGIN MODULEBUILDER DICTIONARIES */
		// Register of the treatments and fertilizations: adversities (EPPO codes) and units of dose
		$this->dictionaries = array(
			'langs' => 'dolitrace@dolitrace',
			'tabname' => array('dolitrace_c_adversity', 'dolitrace_c_dose_unit', 'dolitrace_c_irrigation_method', 'dolitrace_c_application_method', 'dolitrace_c_justification', 'dolitrace_c_bbch'),
			'tablib' => array('DictionaryAdversity', 'DictionaryDoseUnit', 'DictionaryIrrigationMethod', 'DictionaryApplicationMethod', 'DictionaryJustification', 'DictionaryBbch'),
			'tabsql' => array(
				'SELECT rowid, code, label, category, active, position FROM '.MAIN_DB_PREFIX.'dolitrace_c_adversity',
				'SELECT rowid, code, label, kind, technical_type, basis, qty_unit, factor, active, position FROM '.MAIN_DB_PREFIX.'dolitrace_c_dose_unit',
				'SELECT rowid, code, label, agea_value, active, position FROM '.MAIN_DB_PREFIX.'dolitrace_c_irrigation_method',
				'SELECT rowid, code, label, kind, fert_group, agea_value, active, position FROM '.MAIN_DB_PREFIX.'dolitrace_c_application_method',
				'SELECT rowid, code, label, active, position FROM '.MAIN_DB_PREFIX.'dolitrace_c_justification',
				'SELECT rowid, code, label, active, position FROM '.MAIN_DB_PREFIX.'dolitrace_c_bbch',
			),
			'tabsqlsort' => array('position ASC, label ASC', 'position ASC, code ASC', 'position ASC, label ASC', 'kind ASC, position ASC, label ASC', 'position ASC, label ASC', 'position ASC, code ASC'),
			'tabfield' => array('code,label,category,position', 'code,label,kind,technical_type,basis,qty_unit,factor,position', 'code,label,agea_value,position', 'code,label,kind,fert_group,agea_value,position', 'code,label,position', 'code,label,position'),
			'tabfieldvalue' => array('code,label,category,position', 'code,label,kind,technical_type,basis,qty_unit,factor,position', 'code,label,agea_value,position', 'code,label,kind,fert_group,agea_value,position', 'code,label,position', 'code,label,position'),
			'tabfieldinsert' => array('code,label,category,position', 'code,label,kind,technical_type,basis,qty_unit,factor,position', 'code,label,agea_value,position', 'code,label,kind,fert_group,agea_value,position', 'code,label,position', 'code,label,position'),
			'tabrowid' => array('rowid', 'rowid', 'rowid', 'rowid', 'rowid', 'rowid'),
			'tabcond' => array(isModEnabled('dolitrace'), isModEnabled('dolitrace'), isModEnabled('dolitrace'), isModEnabled('dolitrace'), isModEnabled('dolitrace'), isModEnabled('dolitrace')),
			'tabhelp' => array(
				array('code' => $langs->trans('AdversityCodeHelp'), 'category' => $langs->trans('AdversityCategoryHelp')),
				array('code' => $langs->trans('DoseUnitCodeHelp'), 'kind' => $langs->trans('DoseUnitKindHelp'), 'technical_type' => $langs->trans('DoseUnitTechnicalTypeHelp'),
					'basis' => $langs->trans('DoseUnitBasisHelp'), 'qty_unit' => $langs->trans('DoseUnitQtyUnitHelp'), 'factor' => $langs->trans('DoseUnitFactorHelp')),
				array('code' => $langs->trans('IrrigationMethodCodeHelp'), 'agea_value' => $langs->trans('AgeaValueHelp')),
				array('code' => $langs->trans('ApplicationMethodCodeHelp'), 'kind' => $langs->trans('ApplicationMethodKindHelp'), 'fert_group' => $langs->trans('ApplicationMethodFertGroupHelp'), 'agea_value' => $langs->trans('AgeaValueHelp')),
				array('code' => $langs->trans('JustificationCodeHelp')),
				array('code' => $langs->trans('BbchCodeHelp')),
			),
		);
		/* END MODULEBUILDER DICTIONARIES */

		// Boxes/Widgets
		// Add here list of php file(s) stored in dolitrace/core/boxes that contains a class to show a widget.
		/* BEGIN MODULEBUILDER WIDGETS */
		$this->boxes = array(
			//  0 => array(
			//      'file' => 'dolitracewidget1.php@dolitrace',
			//      'note' => 'Widget provided by Dolitrace',
			//      'enabledbydefaulton' => 'Home',
			//  ),
			//  ...
		);
		/* END MODULEBUILDER WIDGETS */

		// Cronjobs (List of cron jobs entries to add when module is enabled)
		// unit_frequency must be 60 for minute, 3600 for hour, 86400 for day, 604800 for week
		/* BEGIN MODULEBUILDER CRON */
		$this->cronjobs = array(
			//  0 => array(
			//      'label' => 'MyJob label',
			//      'jobtype' => 'method',
			//      'class' => '/dolitrace/class/dolitraceharvest.class.php',
			//      'objectname' => 'DoliTraceHarvest',
			//      'method' => 'doScheduledJob',
			//      'parameters' => '',
			//      'comment' => 'Comment',
			//      'frequency' => 2,
			//      'unitfrequency' => 3600,
			//      'status' => 0,
			//      'test' => 'isModEnabled("dolitrace")',
			//      'priority' => 50,
			//  ),
		);
		/* END MODULEBUILDER CRON */
		// Example: $this->cronjobs=array(
		//    0=>array('label'=>'My label', 'jobtype'=>'method', 'class'=>'/dir/class/file.class.php', 'objectname'=>'MyClass', 'method'=>'myMethod', 'parameters'=>'param1, param2', 'comment'=>'Comment', 'frequency'=>2, 'unitfrequency'=>3600, 'status'=>0, 'test'=>'isModEnabled("dolitrace")', 'priority'=>50),
		//    1=>array('label'=>'My label', 'jobtype'=>'command', 'command'=>'', 'parameters'=>'param1, param2', 'comment'=>'Comment', 'frequency'=>1, 'unitfrequency'=>3600*24, 'status'=>0, 'test'=>'isModEnabled("dolitrace")', 'priority'=>50)
		// );

		// Permissions provided by this module
		$this->rights = array(); 
		$r = 0;
		// Add here entries to declare new permissions
		/* BEGIN MODULEBUILDER PERMISSIONS */
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (0 * 10) + 0 + 1);
		$this->rights[$r][1] = 'Read DoliTraceHarvest object of Dolitrace';
		$this->rights[$r][4] = 'dolitraceharvest';
		$this->rights[$r][5] = 'read';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (0 * 10) + 1 + 1);
		$this->rights[$r][1] = 'Create/Update DoliTraceHarvest object of Dolitrace';
		$this->rights[$r][4] = 'dolitraceharvest';
		$this->rights[$r][5] = 'write';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (0 * 10) + 2 + 1);
		$this->rights[$r][1] = 'Delete DoliTraceHarvest object of Dolitrace';
		$this->rights[$r][4] = 'dolitraceharvest';
		$this->rights[$r][5] = 'delete';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (1 * 10) + 0 + 1);
		$this->rights[$r][1] = 'Read DoliTraceOperation object of Dolitrace';
		$this->rights[$r][4] = 'dolitraceoperation';
		$this->rights[$r][5] = 'read';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (1 * 10) + 1 + 1);
		$this->rights[$r][1] = 'Create/Update DoliTraceOperation object of Dolitrace';
		$this->rights[$r][4] = 'dolitraceoperation';
		$this->rights[$r][5] = 'write';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (1 * 10) + 2 + 1);
		$this->rights[$r][1] = 'Delete DoliTraceOperation object of Dolitrace';
		$this->rights[$r][4] = 'dolitraceoperation';
		$this->rights[$r][5] = 'delete';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (2 * 10) + 0 + 1);
		$this->rights[$r][1] = 'Read DoliTraceCropplan object of Dolitrace';
		$this->rights[$r][4] = 'dolitracecropplan';
		$this->rights[$r][5] = 'read';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (2 * 10) + 1 + 1);
		$this->rights[$r][1] = 'Create/Update DoliTraceCropplan object of Dolitrace';
		$this->rights[$r][4] = 'dolitracecropplan';
		$this->rights[$r][5] = 'write';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (2 * 10) + 2 + 1);
		$this->rights[$r][1] = 'Delete DoliTraceCropplan object of Dolitrace';
		$this->rights[$r][4] = 'dolitracecropplan';
		$this->rights[$r][5] = 'delete';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (3 * 10) + 0 + 1);
		$this->rights[$r][1] = 'Read the register of treatments and fertilizations';
		$this->rights[$r][4] = 'dolitracetreatment';
		$this->rights[$r][5] = 'read';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (3 * 10) + 1 + 1);
		$this->rights[$r][1] = 'Create/Update draft records of the register';
		$this->rights[$r][4] = 'dolitracetreatment';
		$this->rights[$r][5] = 'write';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (3 * 10) + 2 + 1);
		$this->rights[$r][1] = 'Delete draft records of the register';
		$this->rights[$r][4] = 'dolitracetreatment';
		$this->rights[$r][5] = 'delete';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (3 * 10) + 3 + 1);
		$this->rights[$r][1] = 'Validate, correct and cancel records of the register';
		$this->rights[$r][4] = 'dolitracetreatment';
		$this->rights[$r][5] = 'validate';
		$r++;

		$this->rights[$r][0] = $this->numero . sprintf('%02d', (4 * 10) + 0 + 1);
		$this->rights[$r][1] = 'Read the inspections of the organic control body';
		$this->rights[$r][4] = 'dolitracebioinspection';
		$this->rights[$r][5] = 'read';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (4 * 10) + 1 + 1);
		$this->rights[$r][1] = 'Create, update and close the inspections (closing freezes the registers up to the date of the inspection)';
		$this->rights[$r][4] = 'dolitracebioinspection';
		$this->rights[$r][5] = 'write';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (4 * 10) + 2 + 1);
		$this->rights[$r][1] = 'Reopen a closed inspection (unfreeze the registers), with a reason';
		$this->rights[$r][4] = 'dolitracebioinspection';
		$this->rights[$r][5] = 'reopen';
		$r++;

		// Field app (PWA): workers and contractors make drafts that the office completes and validates
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (5 * 10) + 0 + 1);
		$this->rights[$r][1] = 'Use the field app: create drafts of operations and harvests on the farms the user can see (no update, no delete)';
		$this->rights[$r][4] = 'dolitracepwa';
		$this->rights[$r][5] = 'use';
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf('%02d', (5 * 10) + 1 + 1);
		$this->rights[$r][1] = 'Use the field app: create drafts of treatments and fertilizations (they enter the register only when the office validates them)';
		$this->rights[$r][4] = 'dolitracepwa';
		$this->rights[$r][5] = 'treatment';
		$r++;

		/* END MODULEBUILDER PERMISSIONS */


		// Main menu entries to add
		$this->menu = array();
		$r = 0;
		// Add here entries to declare new menus
		// No top menu: the entries are a section of the left menu of the only top menu of the suite, "dolifarm" (doliTrace
		// depends on doliFarm), after the Farm dossier (positions 1100+) and before the Field data of doliField (3000+)
		/* BEGIN MODULEBUILDER LEFTMENU DOLITRACECROPPLAN */
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm',	// Head of the section "Field notebook"
			'type' => 'left',
			'titre' => 'MenuFieldNotebook',
			'prefix' => img_picto('', dolifarm_get_fa_icon('dolitrace'), 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace',
			'url' => '/dolitrace/dolitraceindex.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitracecropplan", "read") || $user->hasRight("dolitrace", "dolitraceoperation", "read") || $user->hasRight("dolitrace", "dolitraceharvest", "read") || $user->hasRight("dolitrace", "dolitracetreatment", "read") || $user->hasRight("dolitrace", "dolitracebioinspection", "read")',	// Dolibarr shows the entries under it only if it is enabled
			'target' => '',
			'user' => 2,
			'object' => 'DoliTraceCropplan'
		);
		// Field notebook as one list: operations, register and harvests (plan A+, step 1)
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitrace',
			'type' => 'left',
			'titre' => 'NotebookMenu',
			'prefix' => img_picto('', 'fa-list', 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_notebook',
			'url' => '/dolitrace/dolitrace_notebook.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitraceoperation", "read") || $user->hasRight("dolitrace", "dolitraceharvest", "read") || $user->hasRight("dolitrace", "dolitracetreatment", "read")',
			'target' => '',
			'user' => 2,
		);
		// New record of the field notebook: choice of what to record (plan A+, step 2)
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitrace',
			'type' => 'left',
			'titre' => 'NotebookNew',
			'prefix' => img_picto('', 'fa-plus-circle', 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_new',
			'url' => '/dolitrace/dolitrace_new.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitraceoperation", "write") || $user->hasRight("dolitrace", "dolitraceharvest", "write") || $user->hasRight("dolitrace", "dolitracetreatment", "write")',
			'target' => '',
			'user' => 2,
		);
		// Records to check of all the farms (audit 02, CAMPO-11)
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitrace',
			'type' => 'left',
			'titre' => 'ReviewMenu',
			'prefix' => img_picto('', 'fa-clipboard-check', 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_review',
			'url' => '/dolitrace/dolitrace_review.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitraceoperation", "read") || $user->hasRight("dolitrace", "dolitraceharvest", "read") || $user->hasRight("dolitrace", "dolitracetreatment", "read")',
			'target' => '',
			'user' => 2,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitrace',
			'type' => 'left',
			'titre' => 'DoliTraceCropplans',
			'prefix' => img_picto('', dolifarm_get_fa_icon('cropplan'), 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitracecropplan',
			'url' => '/dolitrace/dolitracecropplan_list.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitracecropplan", "read")',
			'target' => '',
			'user' => 2,
			'object' => 'DoliTraceCropplan'
		);
		/*
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitracecropplan',
			'type' => 'left',
			'titre' => 'ListDoliTraceCropplan',
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_cropplan_list',
			'url' => '/dolitrace/dolitracecropplan_list.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitracecropplan", "read")',
			'target' => '',
			'user' => 2,
			'object' => 'DoliTraceCropplan'
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitracecropplan',
			'type' => 'left',
			'titre' => 'NewDoliTraceCropplan',
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_cropplan_new',
			'url' => '/dolitrace/dolitracecropplan_card.php?action=create',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitracecropplan", "write")',
			'target' => '',
			'user' => 2,
			'object' => 'DoliTraceCropplan'
		);
		*/
		/* BEGIN MODULEBUILDER LEFTMENU DOLITRACEOPERATION */
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitrace',
			'type' => 'left',
			'titre' => 'DoliTraceOperations',
			'prefix' => img_picto('', dolifarm_get_fa_icon('operation'), 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitraceoperation',
			'url' => '/dolitrace/dolitraceoperation_list.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitraceoperation", "read")',
			'target' => '',
			'user' => 2,
			'object' => 'DoliTraceOperation'
		);
		/*
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitraceoperation',
			'type' => 'left',
			'titre' => 'ListDoliTraceOperation',
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_operation_list',
			'url' => '/dolitrace/dolitraceoperation_list.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitraceoperation", "read")',
			'target' => '',
			'user' => 2,
			'object' => 'DoliTraceOperation'
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitraceoperation',
			'type' => 'left',
			'titre' => 'NewDoliTraceOperation',
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_operation_new',
			'url' => '/dolitrace/dolitraceoperation_card.php?action=create',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitraceoperation", "write")',
			'target' => '',
			'user' => 2,
			'object' => 'DoliTraceOperation'
		);
		*/
		/* BEGIN MODULEBUILDER LEFTMENU DOLITRACEHARVEST */
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitrace',
			'type' => 'left',
			'titre' => 'DoliTraceHarvests',
			'prefix' => img_picto('', dolifarm_get_fa_icon('harvest'), 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitraceharvest',
			'url' => '/dolitrace/dolitraceharvest_list.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitraceharvest", "read")',
			'target' => '',
			'user' => 2,
			'object' => 'DoliTraceHarvest'
		);
		/*
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitraceharvest',
			'type' => 'left',
			'titre' => 'ListDoliTraceHarvests',
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_harvest_list',
			'url' => '/dolitrace/dolitraceharvest_list.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitraceharvest", "read")',
			'target' => '',
			'user' => 2,
			'object' => 'DoliTraceHarvest'
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitraceharvest',
			'type' => 'left',
			'titre' => 'NewDoliTraceHarvest',
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_harvest_new',
			'url' => '/dolitrace/dolitraceharvest_card.php?action=create',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitraceharvest", "write")',
			'target' => '',
			'user' => 2,
			'object' => 'DoliTraceHarvest'
		);
		*/
		/* BEGIN MODULEBUILDER LEFTMENU DOLITRACETREATMENT */
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitrace',
			'type' => 'left',
			'titre' => 'TreatmentRegister',
			'prefix' => img_picto('', 'fa-spray-can', 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitracetreatment',
			'url' => '/dolitrace/dolitracetreatment_list.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitracetreatment", "read")',
			'target' => '',
			'user' => 2,
			'object' => 'DoliTraceTreatment'
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitracetreatment',
			'type' => 'left',
			'titre' => 'NewTreatmentRecord',
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_treatment_new',
			'url' => '/dolitrace/dolitracetreatment_card.php?action=create',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitracetreatment", "write")',
			'target' => '',
			'user' => 2,
			'object' => 'DoliTraceTreatment'
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitracetreatment',
			'type' => 'left',
			'titre' => 'TreatmentExport',
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_treatment_export',
			'url' => '/dolitrace/dolitracetreatment_export.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitracetreatment", "read")',
			'target' => '',
			'user' => 2,
			'object' => 'DoliTraceTreatment'
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitracetreatment',
			'type' => 'left',
			'titre' => 'TreatmentImport',
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_treatment_import',
			'url' => '/dolitrace/dolitracetreatment_import.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitracetreatment", "write")',
			'target' => '',
			'user' => 2,
			'object' => 'DoliTraceTreatment'
		);
		// Section "Organic": registers of organic production (all the data of the farm, not only the harvests) and inspections of the control body
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitrace',
			'type' => 'left',
			'titre' => 'DolitraceMenuOrganic',
			'prefix' => img_picto('', 'fa-leaf', 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_bio',
			'url' => '/dolitrace/dolitrace_bioregister.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace") && (getDolGlobalInt("DOLIFARM_BIO_IN_USE") || getDolGlobalInt("DOLIFARM_BIO_SHOW"))',
			'perms' => '$user->hasRight("dolitrace", "dolitraceharvest", "read") || $user->hasRight("dolitrace", "dolitracebioinspection", "read")',
			'target' => '',
			'user' => 2,
		);
		// Registers of organic production: stock in and out, mass balance, summary by plot, seeds, inputs, treatments, purchases, harvests, sales (read only)
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitrace_bio',
			'type' => 'left',
			'titre' => 'BioRegister',
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_bioregister',
			'url' => '/dolitrace/dolitrace_bioregister.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace") && (getDolGlobalInt("DOLIFARM_BIO_IN_USE") || getDolGlobalInt("DOLIFARM_BIO_SHOW"))',
			'perms' => '$user->hasRight("dolitrace", "dolitraceharvest", "read")',
			'target' => '',
			'user' => 2,
		);
		// Inspections of the organic control body: closing one freezes the registers of the farm up to its date
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitrace_bio',
			'type' => 'left',
			'titre' => 'BioInspections',
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_bioinspection',
			'url' => '/dolitrace/dolitracebioinspection_list.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace") && (getDolGlobalInt("DOLIFARM_BIO_IN_USE") || getDolGlobalInt("DOLIFARM_BIO_SHOW"))',
			'perms' => '$user->hasRight("dolitrace", "dolitracebioinspection", "read")',
			'target' => '',
			'user' => 2,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitrace_bio',
			'type' => 'left',
			'titre' => 'NewBioInspection',
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_bioinspection_new',
			'url' => '/dolitrace/dolitracebioinspection_card.php?action=create',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace") && (getDolGlobalInt("DOLIFARM_BIO_IN_USE") || getDolGlobalInt("DOLIFARM_BIO_SHOW"))',
			'perms' => '$user->hasRight("dolitrace", "dolitracebioinspection", "write")',
			'target' => '',
			'user' => 2,
		);
		// Traceability of a harvested product: search by UUID, short code or lot, history upstream and downstream
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitrace',
			'type' => 'left',
			'titre' => 'TraceTitle',
			'prefix' => img_picto('', 'fa-route', 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_trace',
			'url' => '/dolitrace/dolitrace_trace.php',
			'langs' => 'dolitrace@dolitrace',
			'position' => 2000 + $r,
			'enabled' => 'isModEnabled("dolitrace")',
			'perms' => '$user->hasRight("dolitrace", "dolitraceharvest", "read")',
			'target' => '',
			'user' => 2,
		);
		/* END MODULEBUILDER LEFTMENU DOLITRACETREATMENT */
		/* BEGIN MODULEBUILDER LEFTMENU MYOBJECT */
		/*
		$this->menu[$r++]=array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitrace',      // '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                          // This is a Left menu entry
			'titre' => 'DoliTraceHarvest',
			'prefix' => img_picto('', $this->picto, 'class="pictofixedwidth valignmiddle paddingright"'),
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitraceharvest',
			'url' => '/dolitrace/dolitraceindex.php',
			'langs' => 'dolitrace@dolitrace',	        // Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 2000 + $r,
			'enabled' => "isModEnabled('dolitrace')", // Define condition to show or hide menu entry. Use isModEnabled("dolitrace") if entry must be visible if module is enabled.
			'perms' => '$user->hasRight("dolitrace", "dolitraceharvest", "read")',
			'target' => '',
			'user' => 2,				                // 0=Menu for internal users, 1=external users, 2=both
			'object' => 'DoliTraceHarvest'
		);
		$this->menu[$r++]=array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitraceharvest',	    // '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',			                // This is a Left menu entry
			'titre' => 'New_DoliTraceHarvest',
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_harvest_new',
			'url' => '/dolitrace/dolitraceharvest_card.php?action=create',
			'langs' => 'dolitrace@dolitrace',	        // Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 2000 + $r,
			'enabled' => "isModEnabled('dolitrace')", // Define condition to show or hide menu entry. Use isModEnabled("dolitrace") if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '$user->hasRight("dolitrace", "dolitraceharvest", "write")'
			'target' => '',
			'user' => 2,				                // 0=Menu for internal users, 1=external users, 2=both
			'object' => 'DoliTraceHarvest'
		);
		$this->menu[$r++]=array(
			'fk_menu' => 'fk_mainmenu=dolifarm,fk_leftmenu=dolitraceharvest',	    // '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',			                // This is a Left menu entry
			'titre' => 'List_DoliTraceHarvest',
			'mainmenu' => 'dolifarm',
			'leftmenu' => 'dolitrace_harvest_list',
			'url' => '/dolitrace/dolitraceharvest_list.php',
			'langs' => 'dolitrace@dolitrace',	        // Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 2000 + $r,
			'enabled' => "isModEnabled('dolitrace')", // Define condition to show or hide menu entry. Use isModEnabled("dolitrace") if entry must be visible if module is enabled.
			'perms' => '$user->hasRight("dolitrace", "dolitraceharvest", "read")'
			'target' => '',
			'user' => 2,				                // 0=Menu for internal users, 1=external users, 2=both
			'object' => 'DoliTraceHarvest'
		);
		*/
		/* END MODULEBUILDER LEFTMENU MYOBJECT */


		// Exports profiles provided by this module
		$r = 0;
		/* BEGIN MODULEBUILDER EXPORT MYOBJECT */
		/*
		$langs->load("dolitrace@dolitrace");
		$this->export_code[$r] = $this->rights_class.'_'.$r;
		$this->export_label[$r] = 'DoliTraceHarvestLines';	// Translation key (used only if key ExportDataset_xxx_z not found)
		$this->export_icon[$r] = $this->picto;
		// Define $this->export_fields_array, $this->export_TypeFields_array and $this->export_entities_array
		$keyforclass = 'DoliTraceHarvest'; $keyforclassfile='/dolitrace/class/dolitraceharvest.class.php'; $keyforelement='dolitraceharvest@dolitrace';
		include DOL_DOCUMENT_ROOT.'/core/commonfieldsinexport.inc.php';
		//$this->export_fields_array[$r]['t.fieldtoadd']='FieldToAdd'; $this->export_TypeFields_array[$r]['t.fieldtoadd']='Text';
		//unset($this->export_fields_array[$r]['t.fieldtoremove']);
		//$keyforclass = 'DoliTraceHarvestLine'; $keyforclassfile='/dolitrace/class/dolitraceharvest.class.php'; $keyforelement='dolitraceharvestline@dolitrace'; $keyforalias='tl';
		//include DOL_DOCUMENT_ROOT.'/core/commonfieldsinexport.inc.php';
		$keyforselect='dolitraceharvest'; $keyforaliasextra='extra'; $keyforelement='dolitraceharvest@dolitrace';
		include DOL_DOCUMENT_ROOT.'/core/extrafieldsinexport.inc.php';
		//$keyforselect='dolitraceharvestline'; $keyforaliasextra='extraline'; $keyforelement='dolitraceharvestline@dolitrace';
		//include DOL_DOCUMENT_ROOT.'/core/extrafieldsinexport.inc.php';
		//$this->export_dependencies_array[$r] = array('dolitraceharvestline' => array('tl.rowid','tl.ref')); // To force to activate one or several fields if we select some fields that need same (like to select a unique key if we ask a field of a child to avoid the DISTINCT to discard them, or for computed field than need several other fields)
		//$this->export_special_array[$r] = array('t.field' => '...');
		//$this->export_examplevalues_array[$r] = array('t.field' => 'Example');
		//$this->export_help_array[$r] = array('t.field' => 'FieldDescHelp');
		$this->export_sql_start[$r]='SELECT DISTINCT ';
		$this->export_sql_end[$r]  =' FROM '.$this->db->prefix().'dolitrace_harvest as t';
		//$this->export_sql_end[$r]  .=' LEFT JOIN '.$this->db->prefix().'dolitrace_harvest_line as tl ON tl.fk_dolitraceharvest = t.rowid';
		$this->export_sql_end[$r] .=' WHERE 1 = 1';
		$this->export_sql_end[$r] .=' AND t.entity IN ('.getEntity('dolitraceharvest').')';
		$r++; */
		/* END MODULEBUILDER EXPORT MYOBJECT */

		// Imports profiles provided by this module
		$r = 0;
		/* BEGIN MODULEBUILDER IMPORT MYOBJECT */
		/*
		$langs->load("dolitrace@dolitrace");
		$this->import_code[$r] = $this->rights_class.'_'.$r;
		$this->import_label[$r] = 'DoliTraceHarvestLines';	// Translation key (used only if key ExportDataset_xxx_z not found)
		$this->import_icon[$r] = $this->picto;
		$this->import_tables_array[$r] = array('t' => $this->db->prefix().'dolitrace_harvest', 'extra' => $this->db->prefix().'dolitrace_harvest_extrafields');
		$this->import_tables_creator_array[$r] = array('t' => 'fk_user_author'); // Fields to store import user id
		$import_sample = array();
		$keyforclass = 'DoliTraceHarvest'; $keyforclassfile='/dolitrace/class/dolitraceharvest.class.php'; $keyforelement='dolitraceharvest@dolitrace';
		include DOL_DOCUMENT_ROOT.'/core/commonfieldsinimport.inc.php';
		$import_extrafield_sample = array();
		$keyforselect='dolitraceharvest'; $keyforaliasextra='extra'; $keyforelement='dolitraceharvest@dolitrace';
		include DOL_DOCUMENT_ROOT.'/core/extrafieldsinimport.inc.php';
		$this->import_fieldshidden_array[$r] = array('extra.fk_object' => 'lastrowid-'.$this->db->prefix().'dolitrace_harvest');
		$this->import_regex_array[$r] = array();
		$this->import_examplevalues_array[$r] = array_merge($import_sample, $import_extrafield_sample);
		$this->import_updatekeys_array[$r] = array('t.ref' => 'Ref');
		$this->import_convertvalue_array[$r] = array(
			't.ref' => array(
				'rule'=>'getrefifauto',
				'class'=>(!getDolGlobalString('DOLITRACE_MYOBJECT_ADDON') ? 'mod_dolitraceharvest_standard' : getDolGlobalString('DOLITRACE_MYOBJECT_ADDON')),
				'path'=>"/core/modules/dolitrace/".(!getDolGlobalString('DOLITRACE_MYOBJECT_ADDON') ? 'mod_dolitraceharvest_standard' : getDolGlobalString('DOLITRACE_MYOBJECT_ADDON')).'.php',
				'classobject'=>'DoliTraceHarvest',
				'pathobject'=>'/dolitrace/class/dolitraceharvest.class.php',
			),
			't.fk_soc' => array('rule' => 'fetchidfromref', 'file' => '/societe/class/societe.class.php', 'class' => 'Societe', 'method' => 'fetch', 'element' => 'ThirdParty'),
			't.fk_user_valid' => array('rule' => 'fetchidfromref', 'file' => '/user/class/user.class.php', 'class' => 'User', 'method' => 'fetch', 'element' => 'user'),
			't.fk_mode_reglement' => array('rule' => 'fetchidfromcodeorlabel', 'file' => '/compta/paiement/class/cpaiement.class.php', 'class' => 'Cpaiement', 'method' => 'fetch', 'element' => 'cpayment'),
		);
		$this->import_run_sql_after_array[$r] = array();
		$r++; */
		/* END MODULEBUILDER IMPORT MYOBJECT */
	}

	/**
	 *  Function called when module is enabled.
	 *  The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database.
	 *  It also creates data directories
	 *
	 *  @param      string  $options    Options when enabling module ('', 'noboxes')
	 *  @return     int<-1,1>          	1 if OK, <=0 if KO
	 */
	public function init($options = '')
	{
		global $conf, $langs;

		// Create tables of module at module activation
		//$result = $this->_load_tables('/install/mysql/', 'dolitrace');
		$result = $this->_load_tables('/dolitrace/sql/');
		if ($result < 0) {
			return -1; // Do not activate module if error 'not allowed' returned when loading module SQL queries (the _load_table run sql with run_sql with the error allowed parameter set to 'default')
		}

		// Organic farming in use (doliFarm), read by the menu Organic (audit 02, CAMPO-18)
		dol_include_once('/dolifarm/lib/dolifarm_bio.lib.php');
		if (function_exists('dolifarmBioRefreshInUse')) {
			dolifarmBioRefreshInUse($this->db);
		}

		// Stories of the farm and of the product, shown on the public traceability page
		include_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
		$extrafields = new ExtraFields($this->db);
		foreach (array('thirdparty', 'product') as $elementtype) {
			$result = $extrafields->addExtraField('dolitrace_public_story', 'DolitracePublicStory', 'text', 1100, '', $elementtype, 0, 0, '', '', 1, '', '3', 'DolitracePublicStoryHelp', '', '', 'dolitrace@dolitrace', 'isModEnabled("dolitrace")');
			if ($result < 0) {
				$this->error = $extrafields->error;
				return -1;
			}
		}
		// Code of the process of a bill of materials, in the lots made by its manufacturing orders (281126A1-E01, D5)
		$result = $extrafields->addExtraField('dolitrace_process_code', 'DolitraceProcessCode', 'varchar', 1120, '8', 'bom_bom', 0, 0, '', '', 1, '', '1', 'DolitraceProcessCodeHelp', '', '', 'dolitrace@dolitrace', 'isModEnabled("dolitrace") && isModEnabled("bom")');
		if ($result < 0) {
			$this->error = $extrafields->error;
			return -1;
		}
		// Expected yield of a finished product: units for 100 units of raw material of harvest (manufacturing orders)
		$result = $extrafields->addExtraField('dolitrace_yield_expected', 'DolitraceYieldExpected', 'double', 1110, '24,4', 'product', 0, 0, '', '', 1, '', '1', 'DolitraceYieldExpectedHelp', '', '', 'dolitrace@dolitrace', 'isModEnabled("dolitrace") && isModEnabled("mrp")');
		if ($result < 0) {
			$this->error = $extrafields->error;
			return -1;
		}

		// Create extrafields during init
		//include_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
		//$extrafields = new ExtraFields($this->db);
		//$result0=$extrafields->addExtraField('dolitrace_separator1', "Separator 1", 'separator', 1,  0, 'thirdparty',   0, 0, '', array('options'=>array(1=>1)), 1, '', 1, 0, '', '', 'dolitrace@dolitrace', 'isModEnabled("dolitrace")');
		//$result1=$extrafields->addExtraField('dolitrace_myattr1', "New Attr 1 label", 'boolean', 1,  3, 'thirdparty',   0, 0, '', '', 1, '', -1, 0, '', '', 'dolitrace@dolitrace', 'isModEnabled("dolitrace")');
		//$result2=$extrafields->addExtraField('dolitrace_myattr2', "New Attr 2 label", 'varchar', 1, 10, 'project',      0, 0, '', '', 1, '', -1, 0, '', '', 'dolitrace@dolitrace', 'isModEnabled("dolitrace")');
		//$result3=$extrafields->addExtraField('dolitrace_myattr3', "New Attr 3 label", 'varchar', 1, 10, 'bank_account', 0, 0, '', '', 1, '', -1, 0, '', '', 'dolitrace@dolitrace', 'isModEnabled("dolitrace")');
		//$result4=$extrafields->addExtraField('dolitrace_myattr4', "New Attr 4 label", 'select',  1,  3, 'thirdparty',   0, 1, '', array('options'=>array('code1'=>'Val1','code2'=>'Val2','code3'=>'Val3')), 1,'', -1, 0, '', '', 'dolitrace@dolitrace', 'isModEnabled("dolitrace")');
		//$result5=$extrafields->addExtraField('dolitrace_myattr5', "New Attr 5 label", 'text',    1, 10, 'user',         0, 0, '', '', 1, '', -1, 0, '', '', 'dolitrace@dolitrace', 'isModEnabled("dolitrace")');

		// Permissions
		$this->remove($options);

		$sql = array();

		// Document templates: only the one page sheets of doliTrace (1.8.0). The models generated by ModuleBuilder (commercial
		// layout, ODT) were removed: disabled, and the records and the settings that chose them go back to the sheet
		$doctypes = array('dolitraceoperation', 'dolitraceharvest', 'dolitracecropplan');
		$doctypesin = "'".implode("','", $doctypes)."'";
		$sql[] = "DELETE FROM ".$this->db->prefix()."document_model WHERE type IN (".$doctypesin.") AND (nom LIKE 'standard\\_%' OR nom LIKE 'generic\\_%')";
		foreach (array('operation', 'harvest', 'cropplan') as $table) {
			$sql[] = "UPDATE ".$this->db->prefix()."dolitrace_".$table." SET model_pdf = NULL WHERE model_pdf LIKE 'standard\\_%' OR model_pdf LIKE 'generic\\_%'";
		}
		$sql[] = "DELETE FROM ".$this->db->prefix()."const WHERE name IN ('OPERATION_ADDON_PDF', 'HARVEST_ADDON_PDF', 'CROPPLAN_ADDON_PDF') AND (value LIKE 'standard\\_dolitrace%' OR value LIKE 'generic\\_dolitrace%')";
		// Growth stage "0" saved from the empty choice of the list before 1.5.12: no stage
		$sql[] = "UPDATE ".$this->db->prefix()."dolitrace_operation SET fk_pheno_stage = NULL WHERE fk_pheno_stage = '0'";
		// Operations created without status before 1.5.15: drafts
		$sql[] = "UPDATE ".$this->db->prefix()."dolitrace_operation SET status = 0 WHERE status IS NULL";
		// Demo operations imported before 1.2.0 with codes that are not in the dictionary of the types (audit 02, CAMPO-04):
		// the codes of the dictionary, as in the demo script since then
		foreach (array('OP_SOIL_PLOW' => 'SOIL_PLOWING', 'OP_SOIL_HARROW_ROT' => 'SOIL_REFINING', 'OP_SOWING_PRECISION' => 'PLANTING', 'OP_MONITOR_PEST' => 'SCOUTING') as $old => $new) {
			$sql[] = "UPDATE ".$this->db->prefix()."dolitrace_operation SET fk_operation_type = '".$new."' WHERE fk_operation_type = '".$old."'";
		}
		// One page sheets of operations and harvests (1.5.17) and production plans (1.8.0), the default models
		foreach ($doctypes as $doctype) {
			$sql[] = "DELETE FROM ".$this->db->prefix()."document_model WHERE nom = 'scheda_".$doctype."' AND type = '".$doctype."' AND entity = ".((int) $conf->entity);
			$sql[] = "INSERT INTO ".$this->db->prefix()."document_model (nom, type, entity, libelle) VALUES('scheda_".$doctype."', '".$doctype."', ".((int) $conf->entity).", 'Scheda')";
		}
		$this->initProductionWarehouse();
		$this->initContractorCategory();
		$this->initHarvestUuids();
		$this->initTreatmentWarnings();
		// Growth stages: general BBCH scale (the codes changed or disabled in the dictionary are kept)
		dol_include_once('/dolitrace/lib/dolitrace_bbch.lib.php');
		if (dolitraceBbchInitDictionary($this->db, $langs) < 0) {
			$this->error = $this->db->lasterror();
			return -1;
		}

		return $this->_init($sql, $options);
	}

	/**
	 *	Give its own UUID to the harvests without one, or with the UUID of their crop plan (copied by the versions
	 *	before 1.3.0): the UUID identifies the harvest in the traceability
	 *
	 *	@return	int		Number of harvests updated, <0 if KO
	 */
	public function initHarvestUuids()
	{
		dol_include_once('/dolitrace/class/dolitracetrace.class.php');
		$prefix = $this->db->prefix();
		$sql = "SELECT h.rowid FROM ".$prefix."dolitrace_harvest as h";
		$sql .= " LEFT JOIN ".$prefix."dolitrace_cropplan as cp ON cp.rowid = h.fk_cropplan";
		$sql .= " WHERE h.uuid IS NULL OR h.uuid = '' OR h.uuid = cp.uuid";
		$resql = $this->db->query($sql);
		if (!$resql) {
			dol_syslog(__METHOD__.' '.$this->db->lasterror(), LOG_ERR);
			return -1;
		}
		$ids = array();
		while ($obj = $this->db->fetch_object($resql)) {
			$ids[] = (int) $obj->rowid;
		}
		$this->db->free($resql);
		foreach ($ids as $id) {
			$this->db->query("UPDATE ".$prefix."dolitrace_harvest SET uuid = '".$this->db->escape(DoliTraceTrace::newUuid())."' WHERE rowid = ".((int) $id));
		}
		if (count($ids)) {
			dol_syslog(__METHOD__.' '.count($ids).' harvests with a new UUID', LOG_INFO);
		}
		return count($ids);
	}

	/**
	 *	Number of the warnings of the treatments validated before 1.6.1, for the portfolio of the dashboard of doliFarm
	 *
	 *	@return	int		Number of treatments updated, <0 if KO
	 */
	public function initTreatmentWarnings()
	{
		dol_include_once('/dolitrace/class/dolitracetreatment.class.php');
		$sql = "SELECT t.rowid FROM ".$this->db->prefix()."dolitrace_treatment as t WHERE t.status = 1 AND t.warnings_count IS NULL";
		$resql = $this->db->query($sql);
		if (!$resql) {
			dol_syslog(__METHOD__.' '.$this->db->lasterror(), LOG_ERR);
			return -1;
		}
		$ids = array();
		while ($obj = $this->db->fetch_object($resql)) {
			$ids[] = (int) $obj->rowid;
		}
		$this->db->free($resql);
		$nb = 0;
		foreach ($ids as $id) {
			$treatment = new DoliTraceTreatment($this->db);
			if ($treatment->fetch($id) > 0 && $treatment->saveWarningsCount() >= 0) {
				$nb++;
			}
		}
		if ($nb) {
			dol_syslog(__METHOD__.' '.$nb.' treatments with the number of warnings', LOG_INFO);
		}
		return $nb;
	}

	/**
	 *	Function called when module is disabled.
	 *	Remove from database constants, boxes and permissions from Dolibarr database.
	 *	Data directories are not deleted
	 *
	 *	@param	string		$options	Options when enabling module ('', 'noboxes')
	 *	@return	int<-1,1>				1 if OK, <=0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}

	/**
	 * Supplier category of the contractors, created once; its id in DOLITRACE_CONTRACTOR_CATEGORY
	 *
	 * @return	void
	 */
	public function initContractorCategory()
	{
		global $user, $conf;

		// Supplier category "Contoterzista": the contractors of the register of treatments (created once, kept if renamed)
		if (!isModEnabled('categorie') || getDolGlobalInt('DOLITRACE_CONTRACTOR_CATEGORY') > 0) {
			return;
		}
		require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
		require_once DOL_DOCUMENT_ROOT.'/categories/class/categorie.class.php';
		global $langs;
		$langs->load('dolitrace@dolitrace');
		$label = $langs->transnoentitiesnoconv('ContractorCategory');
		$category = new Categorie($this->db);
		if ($category->fetch(0, $label, Categorie::TYPE_SUPPLIER) <= 0) {
			$category = new Categorie($this->db);
			$category->label = $label;
			$category->type = Categorie::TYPE_SUPPLIER;
			$category->description = $langs->transnoentitiesnoconv('ContractorCategoryDesc');
			$category->visible = 0;
			if ($category->create($user) <= 0) {
				dol_syslog(__METHOD__.' '.$category->error, LOG_ERR);
				return;
			}
		}
		dolibarr_set_const($this->db, 'DOLITRACE_CONTRACTOR_CATEGORY', (int) $category->id, 'chaine', 0, '', $conf->entity);
	}

	/**
	 *	Find or create the production warehouse of the harvest lots, and save its id in DOLITRACE_WAREHOUSE_PROD.
	 *	Entrepot::create() saves the label in the ref column, so the warehouse is found by id, not by ref.
	 *
	 *	@return	int		Id of the warehouse, <0 if KO
	 */
	public function initProductionWarehouse()
	{
		global $conf, $user;

		require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
		require_once DOL_DOCUMENT_ROOT.'/product/stock/class/entrepot.class.php';

		$label = 'Magazzino Produzione';
		$warehouseid = 0;

		// 1. Warehouse already saved in the constant, if it still exists
		$savedid = getDolGlobalInt('DOLITRACE_WAREHOUSE_PROD');
		if ($savedid > 0) {
			$sql = "SELECT rowid FROM ".$this->db->prefix()."entrepot WHERE rowid = ".((int) $savedid)." AND entity IN (".getEntity('stock').")";
			$resql = $this->db->query($sql);
			if ($resql && ($obj = $this->db->fetch_object($resql))) {
				$warehouseid = (int) $obj->rowid;
			}
		}

		// 2. Warehouse created by an earlier version (ref 'Magazzino Produzione' or 'W_PROD')
		if (!$warehouseid) {
			$sql = "SELECT rowid FROM ".$this->db->prefix()."entrepot";
			$sql .= " WHERE ref IN ('".$this->db->escape($label)."', 'W_PROD') AND entity = ".((int) $conf->entity);
			$sql .= " ORDER BY rowid LIMIT 1";
			$resql = $this->db->query($sql);
			if ($resql && ($obj = $this->db->fetch_object($resql))) {
				$warehouseid = (int) $obj->rowid;
			}
		}

		// 3. New warehouse
		if (!$warehouseid) {
			$warehouse = new Entrepot($this->db);
			$warehouse->label = $label;
			$warehouse->lieu = 'Virtuale';
			$warehouse->description = 'Magazzino tecnico per la gestione dei lotti di campagna (creato da doliTrace)';
			$warehouse->statut = Entrepot::STATUS_OPEN_ALL;
			$warehouseid = $warehouse->create($user);
			if ($warehouseid <= 0) {
				dol_syslog(__METHOD__." production warehouse not created: ".$warehouse->error, LOG_ERR);
				return -1;
			}
			dol_syslog(__METHOD__." production warehouse created, id ".$warehouseid);
		}

		if ($warehouseid != $savedid) {
			dolibarr_set_const($this->db, 'DOLITRACE_WAREHOUSE_PROD', $warehouseid, 'chaine', 0, 'Production warehouse of the harvest lots', $conf->entity);
		}

		return $warehouseid;
	}
}
