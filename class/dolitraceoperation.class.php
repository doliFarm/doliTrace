<?php
/* Copyright (C) 2017       Laurent Destailleur      <eldy@users.sourceforge.net>
 * Copyright (C) 2023-2025  Frédéric France          <frederic.france@free.fr>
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
 * \file        class/dolitraceoperation.class.php
 * \ingroup     dolitrace
 * \brief       This file is a CRUD class file for DoliTraceOperation (Create/Read/Update/Delete)
 */

// Put here all includes required by your class file
require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';
dol_include_once('/dolitrace/lib/dolitrace_ref.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_inspection.lib.php');
dol_include_once('/dolifarm/lib/dolifarm_help.lib.php'); // Help texts by role (doliFarm >= 1.5.9)
dol_include_once('/dolitrace/lib/dolitrace_weather.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_period.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_costs.lib.php');
//require_once DOL_DOCUMENT_ROOT . '/societe/class/societe.class.php';
//require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';

/**
 * Class for DoliTraceOperation
 */
class DoliTraceOperation extends CommonObject
{
	/**
	 * @var string 		ID of module.
	 */
	public $module = 'dolitrace';

	/**
	 * @var string 		ID to identify managed object.
	 */
	public $element = 'dolitraceoperation';

	/**
	 * @var string		Prefix to check for any trigger code of any business class to prevent bad value for trigger code.
	 * @see CommonTrigger::call_trigger()
	 */
	public $TRIGGER_PREFIX = 'DOLITRACE_OPERATION';	// Will be used to build trgiger keys 'DOLITRACE_OPERATION_MODIFY', ...

	/**
	 * @var string 		Name of table without prefix where object is stored. This is also the key used for extrafields management (so extrafields know the link to the parent table).
	 */
	public $table_element = 'dolitrace_operation';

	/**
	 * @var string 		If permission must be checked with hasRight('dolitrace', 'read') and not hasright('dolitrace', 'dolitraceoperation', 'read'), you can uncomment this line
	 */
	//public $element_for_permission = 'dolitrace';

	/**
	 * @var string 		String with name of icon for dolitraceoperation. Must be a 'fa-xxx' fontawesome code (or 'fa-xxx_fa_color_size') or 'dolitraceoperation@dolitrace' if picto is file 'img/object_dolitraceoperation.png'.
	 */
	public $picto = 'fa-file';

	/**
	 * @var int<0,1>	Does object support extrafields ? 0=No, 1=Yes
	 */
	public $isextrafieldmanaged = 0;

	/**
	 * @var int<0,1>|string		Does this object support multicompany module ?
	 * 							0=No test on entity, 1=Test with field entity in local table, 'field@table'=Test entity into the field@table (example 'fk_soc@societe')
	 */
	public $ismultientitymanaged = 1;

	/**
     * @var array|null  Cache dei tipi operazione per evitare query multiple
     */
    protected static $cache_operation_types = null;

	/**
	 * @var array<string,string>|null	Labels of all the types of operation, also the disabled ones
	 */
	protected static $cache_type_labels = null;

	const STATUS_DRAFT = 0;
	const STATUS_VALIDATED = 1;
	const STATUS_CANCELED = 9;

	// State of the stock of the seed of a sowing or planting
	const STOCK_NONE = 0;
	const STOCK_MOVED = 1;
	const STOCK_TO_REGULARIZE = 2;
	const STOCK_REVERSED = 3;

	// Type of the irrigations (register of the irrigations)
	const TYPE_IRRIGATION = 'IRRIGATION';

	/**
	 * @var string[]	Types of the sowing and planting: the reproductive material has an organic status (Reg. EU 2018/848, annex II part I point 1.8)
	 */
	/**
	 * @var array<string,int>	Types of operation recorded in the register of treatments and fertilizations: kind of the record
	 */
	public static $registerTypes = array('TT_Pesticide' => 1, 'TT_Fertiliser' => 2);

	public static $seedingTypes = array('PLANTING', 'SOWING_DIRECT', 'TRANSPLANTING', 'OVERSEEDING', 'PLANTATION');

	/**
	 *  'type' field format:
	 *  	'integer', 'integer:ObjectClass:PathToClass[:AddCreateButtonOrNot[:Filter[:Sortfield]]]',
	 *  	'select' (list of values are in 'options'. for integer list of values are in 'arrayofkeyval'),
	 *  	'sellist:TableName:LabelFieldName[:KeyFieldName[:KeyFieldParent[:Filter[:CategoryIdType[:CategoryIdList[:SortField]]]]]]',
	 *  	'chkbxlst:...',
	 *  	'varchar(x)',
	 *  	'text', 'text:none', 'html',
	 *   	'double(24,8)', 'real', 'price', 'stock',
	 *  	'date', 'datetime', 'timestamp', 'duration',
	 *  	'boolean', 'checkbox', 'radio', 'array',
	 *  	'email', 'phone', 'url', 'password', 'ip'
	 *		Note: Filter must be a Dolibarr Universal Filter syntax string. Example: "(t.ref:like:'SO-%') or (t.date_creation:<:'20160101') or (t.status:!=:0) or (t.nature:is:NULL)"
	 *  'length' the length of field. Example: 255, '24,8'
	 *  'label' the translation key.
	 *  'langfile' the key of the language file for translation.
	 *  'alias' the alias used into some old hard coded SQL requests
	 *  'picto' is code of a picto to show before value in forms
	 *  'enabled' is a condition when the field must be managed (Example: 1 or 'getDolGlobalInt("MY_SETUP_PARAM")' or 'isModEnabled("multicurrency")' ...)
	 *  'position' is the sort order of field.
	 *  'notnull' is set to 1 if not null in database. Set to -1 if we must set data to null if empty ('' or 0).
	 *  'visible' says if field is visible in list (Examples: 0=Not visible, 1=Visible on list and create/update/view forms, 2=Visible on list only, 3=Visible on create/update/view form only (not list), 4=Visible on list and update/view form (not create). 5=Visible on list and view form (not create/not update). 6=visible on list and update/view form (not update). Using a negative value means field is not shown by default on list but can be selected for viewing)
	 *  'noteditable' says if field is not editable (1 or 0)
	 *  'alwayseditable' says if field can be modified also when status is not draft ('1' or '0')
	 *  'default' is a default value for creation (can still be overwritten by the Setup of Default Values if the field is editable in creation form). Note: If default is set to '(PROV)' and field is 'ref', the default value will be set to '(PROVid)' where id is rowid when a new record is created.
	 *  'index' if we want an index in database.
	 *  'foreignkey'=>'tablename.field' if the field is a foreign key (it is recommended to name the field fk_...).
	 *  'searchall' is 1 if we want to search in this field when making a search from the quick search button.
	 *  'isameasure' must be set to 1 or 2 if field can be used for measure. Field type must be summable like integer or double(24,8). Use 1 in most cases, or 2 if you don't want to see the column total into list (for example for percentage)
	 *  'css' and 'cssview' and 'csslist' is the CSS style to use on field. 'css' is used in creation and update. 'cssview' is used in view mode. 'csslist' is used for columns in lists. For example: 'css'=>'minwidth300 maxwidth500 widthcentpercentminusx', 'cssview'=>'wordbreak', 'csslist'=>'tdoverflowmax200'
	 *  'placeholder' to set the placeholder of a varchar field.
	 *  'help' and 'helplist' is a 'TranslationString' to use to show a tooltip on field. You can also use 'TranslationString:keyfortooltiponlick' for a tooltip on click.
	 *  'showoncombobox' if value of the field must be visible into the label of the combobox that list record
	 *  'disabled' is 1 if we want to have the field locked by a 'disabled' attribute. In most cases, this is never set into the definition of $fields into class, but is set dynamically by some part of code like the constructor of the class.
	 *  'arrayofkeyval' to set a list of values if type is a list of predefined values. For example: array("0"=>"Draft","1"=>"Active","-1"=>"Cancel"). Note that type can be 'integer' or 'varchar'
	 *  'autofocusoncreate' to have field having the focus on a create form. Only 1 field should have this property set to 1.
	 *  'comment' is not used. You can store here any text of your choice. It is not used by application.
	 *	'validate' is 1 if you need to validate the field with $this->validateField(). Need MAIN_ACTIVATE_VALIDATION_RESULT.
	 *  'copytoclipboard' is 1 or 2 to allow to add a picto to copy value into clipboard (1=picto after label, 2=picto after value)
	 *
	 *  Note: To have value dynamic, you can set value to 0 in definition and edit the value on the fly into the constructor.
	 */

	// BEGIN MODULEBUILDER PROPERTIES
	/**
	 * @inheritdoc
	 * Array with all fields and their property. Do not use it as a static var. It may be modified by constructor.
	 */
	public $fields = array(
		"rowid" => array("type" => "int", "label" => "TechnicalID", "enabled" => "1", 'position' => 10, 'notnull' => 1, "visible" => "0",),
		"ref" => array("type" => "varchar(128)", "label" => "Ref", 'searchall' => 1, "enabled" => "1", 'position' => 15, 'notnull' => 0, "visible" => "5", "csslist" => "tdoverflowmax150", "showoncombobox" => "1",),
		"entity" => array("type" => "integer", "label" => "Entity", "enabled" => "1", 'position' => 20, 'notnull' => 1, "visible" => "0", "default" => "1", "index" => 1,),
		"fk_cropplan" => array("type" => "integer:DoliTraceCropplan:dolitrace/class/dolitracecropplan.class.php","label" => "CropPlan","enabled" => "1","position" => 25,"notnull" => 1,"visible" => "1","index" => 1,"css" => "minwidth300", ),
		"date_op" => array("type" => "datetime", "label" => "Dateop", "enabled" => "1", 'position' => 30, 'notnull' => 1, "visible" => "-1",),
		"date_op_end" => array("type" => "datetime", "label" => "OperationDateEnd", "help" => "OperationDateEndHelp", "enabled" => "1", 'position' => 31, 'notnull' => 0, "visible" => "-1",),
		//"fk_operation_type" => array("type" => "varchar(32)", "label" => "Fkoperationtype", "enabled" => "1", 'position' => 35, 'notnull' => 1, "visible" => "-1", "css" => "maxwidth500 widthcentpercentminusxx",),
		"fk_operation_type" => array(
        "type" => "varchar(32)",
        "label" => "OperationType",
        "enabled" => "1",
        "position" => 22,
        "notnull" => 1,
        "visible" => "1",
        "showoncombobox" => 1,
        "index" => 1,
        "css" => "minwidth300",
        "arrayofkeyval" => array(), 
    ),
		
		"label" => array("showoncombobox" => 2, "type" => "varchar(255)", "label" => "Label", 'searchall' => 1, "enabled" => "1", 'position' => 40, 'notnull' => 0, "visible" => "1", "alwayseditable" => "1", "css" => "minwidth300", "cssview" => "wordbreak", "csslist" => "tdoverflowmax150",),
		"weather_cond" => array("type" => "varchar(128)", "label" => "Weathercond", "help" => "OperationWeatherHelp", "enabled" => "1", 'position' => 61, 'notnull' => 0, "visible" => "-1",),
		// Weather observed in the field (1.5.9)
		'weather_obs_date' => array('type' => 'datetime', 'label' => 'WeatherObsDate', 'help' => 'WeatherObsHelp', 'enabled' => 1, 'position' => 62, 'notnull' => 0, 'visible' => -1),
		'weather_obs_temp' => array('type' => 'double(24,8)', 'label' => 'WeatherObsTemp', 'enabled' => 1, 'position' => 63, 'notnull' => 0, 'visible' => -1, 'css' => 'maxwidth75'),
		'weather_obs_wind' => array('type' => 'double(24,8)', 'label' => 'WeatherObsWind', 'enabled' => 1, 'position' => 64, 'notnull' => 0, 'visible' => -1, 'css' => 'maxwidth75'),
		'weather_obs_rh' => array('type' => 'double(24,8)', 'label' => 'WeatherObsRh', 'enabled' => 1, 'position' => 65, 'notnull' => 0, 'visible' => -1, 'css' => 'maxwidth75'),
		"fk_pheno_stage" => array("type" => "varchar(64)", "label" => "OperationBbch", "help" => "OperationBbchHelp", "enabled" => "1", 'position' => 66, 'notnull' => 0, "visible" => "-1", "css" => "maxwidth500 widthcentpercentminusxx",),
		"fk_adversity" => array("type" => "varchar(64)", "label" => "Fkadversity", "enabled" => "1", 'position' => 67, 'notnull' => 0, "visible" => "-1", "css" => "maxwidth500 widthcentpercentminusxx",),
		"fk_machine" => array("type" => "int", "label" => "Fkmachine", "enabled" => "1", 'position' => 60, 'notnull' => 0, "visible" => "-1", "css" => "maxwidth500 widthcentpercentminusxx",),
		"duration_min" => array("type" => "int", "label" => "Durationmin", "help" => "DurationminHelp", "enabled" => "1", 'position' => 32, 'notnull' => 0, "visible" => "-1",),
		"depth_cm" => array("type" => "double(5,2)", "label" => "Depthcm", "enabled" => "1", 'position' => 70, 'notnull' => 0, "visible" => "-1",),
		"fk_product" => array("type" => "integer:Product:product/class/product.class.php:1", "get_name_url_params" => "1::0:-1:0::1", "label" => "Fkproduct", "picto" => "product", "enabled" => "1", 'position' => 75, 'notnull' => 0, "visible" => "-1", "css" => "maxwidth500 widthcentpercentminusxx", "csslist" => "tdoverflowmax150",),
		"batch_input" => array("type" => "varchar(128)", "label" => "Batchinput", "help" => "BatchinputHelp", "enabled" => "1", 'position' => 80, 'notnull' => 0, "visible" => "-1",),
		// Organic production: sowing and planting (copied from the product when empty)
		"seed_status" => array("type" => "varchar(16)", "label" => "OperationSeedStatus", "enabled" => "1", 'position' => 81, 'notnull' => 0, "visible" => "-1", "arrayofkeyval" => array('BIO' => 'SeedStatusBio', 'INCONV' => 'SeedStatusInConversion', 'NONBIO' => 'SeedStatusNonBio'), "help" => "OperationSeedStatusHelp",),
		"bdsb_ref" => array("type" => "varchar(64)", "label" => "OperationBdsbRef", "enabled" => "1", 'position' => 82, 'notnull' => 0, "visible" => "-1", "help" => "OperationBdsbRefHelp",),
		"bdsb_date" => array("type" => "date", "label" => "OperationBdsbDate", "enabled" => "1", 'position' => 83, 'notnull' => 0, "visible" => "-1",),
		"qty_used" => array("type" => "double(24,8)", "label" => "Qtyused", "enabled" => "1", 'position' => 85, 'notnull' => 0, "visible" => "-1",),
		// Seed taken out of the inputs warehouse of the farm by a validated sowing or planting (set by moveStock() only)
		"stock_status" => array("type" => "integer", "label" => "OperationStockStatus", "enabled" => "1", 'position' => 86, 'notnull' => 1, "visible" => "0", "default" => "0",),
		"stock_error" => array("type" => "varchar(255)", "label" => "OperationStockError", "enabled" => "1", 'position' => 87, 'notnull' => 0, "visible" => "0",),
		"fk_warehouse" => array("type" => "integer", "label" => "Warehouse", "enabled" => "1", 'position' => 87, 'notnull' => 0, "visible" => "0",),
		"fk_stock_movement" => array("type" => "integer", "label" => "StockMovement", "enabled" => "1", 'position' => 87, 'notnull' => 0, "visible" => "0",),
		"water_vol_ha" => array("type" => "double(24,8)", "label" => "Watervolha", "enabled" => "1", 'position' => 88, 'notnull' => 0, "visible" => "-1",),
		"irrigation_method" => array("type" => "sellist:dolitrace_c_irrigation_method:label:code::active=1", "label" => "IrrigationMethod", "enabled" => "1", 'position' => 89, 'notnull' => 0, "visible" => "-1", "help" => "IrrigationOnlyHelp", "css" => "maxwidth300",),
		"water_volume" => array("type" => "double(24,8)", "label" => "IrrigationWaterVolume", "enabled" => "1", 'position' => 90, 'notnull' => 0, "visible" => "-1", "help" => "IrrigationWaterVolumeHelp", "isameasure" => 1,),
		"irrigated_area" => array("type" => "double(24,8)", "label" => "IrrigatedArea", "enabled" => "1", 'position' => 91, 'notnull' => 0, "visible" => "-1", "help" => "IrrigatedAreaHelp", "isameasure" => 1,),
		"fertigation" => array("type" => "boolean", "label" => "Fertigation", "enabled" => "1", 'position' => 92, 'notnull' => 0, "visible" => "-1", "default" => "0", "help" => "FertigationHelp",),
		"fk_treatment" => array("type" => "integer:DoliTraceTreatment:dolitrace/class/dolitracetreatment.class.php:0:(t.kind:=:2)", "label" => "FertigationRecord", "enabled" => "1", 'position' => 93, 'notnull' => 0, "visible" => "-1", "help" => "FertigationRecordHelp", "css" => "maxwidth300",),
		// Costs: computed from the standard costs per hectare of doliFarm and the area when left empty
		"area_ha" => array("type" => "double(24,8)", "label" => "OperationAreaHa", "enabled" => "1", 'position' => 94, 'notnull' => 0, "visible" => "-1", "help" => "OperationAreaHaHelp", "isameasure" => 1,),
		"cost_material" => array("type" => "price", "label" => "Costmaterial", "enabled" => "1", 'position' => 95, 'notnull' => 0, "visible" => "-1", "help" => "OperationCostMaterialHelp",),
		"cost_manpower" => array("type" => "price", "label" => "Costmanpower", "enabled" => "1", 'position' => 100, 'notnull' => 0, "visible" => "-1", "help" => "OperationCostAutoHelp",),
		"cost_energy" => array("type" => "price", "label" => "Costenergy", "enabled" => "1", 'position' => 105, 'notnull' => 0, "visible" => "-1", "help" => "OperationCostAutoHelp",),
		"cost_service" => array("type" => "price", "label" => "Costservice", "enabled" => "1", 'position' => 106, 'notnull' => 0, "visible" => "-1", "help" => "OperationCostAutoHelp",),
		"status" => array("type" => "int", "label" => "Status", "enabled" => "1", 'position' => 500, 'notnull' => 0, "visible" => "2", "noteditable" => "1", "arrayofkeyval" => array("0" => "Draft", "1" => "Validated", "9" => "Canceled"),),
		"fk_user_operator" => array("type" => "integer:User:user/class/user.class.php", "label" => "Fkuseroperator", "picto" => "user", "enabled" => "1", 'position' => 50, 'notnull' => 0, "visible" => "-1", "css" => "maxwidth500 widthcentpercentminusxx", "csslist" => "tdoverflowmax150",),
		"note_private" => array("type" => "text", "label" => "NotePrivate", "enabled" => "1", 'position' => 120, 'notnull' => 0, "visible" => "0", "cssview" => "wordbreak",),
		"note_public" => array("type" => "text", "label" => "NotePublic", "enabled" => "1", 'position' => 125, 'notnull' => 0, "visible" => "0", "cssview" => "wordbreak",),
		"model_pdf" => array("type" => "varchar(255)", "label" => "Modelpdf", "enabled" => "1", 'position' => 130, 'notnull' => 0, "visible" => "0",),
		"last_main_doc" => array("type" => "varchar(255)", "label" => "Lastmaindoc", "enabled" => "1", 'position' => 135, 'notnull' => 0, "visible" => "0",),
		"datec" => array("type" => "datetime", "label" => "DateCreation", "enabled" => "1", 'position' => 140, 'notnull' => 0, "visible" => "-2",),
		"date_valid" => array("type" => "datetime", "label" => "DateValidation", "enabled" => "1", 'position' => 145, 'notnull' => 0, "visible" => "-2",),
		"fk_user_valid" => array("type" => "integer:User:user/class/user.class.php", "label" => "UserValidation", "picto" => "user", "enabled" => "1", 'position' => 146, 'notnull' => -1, "visible" => "-2",),
		"tms" => array("type" => "timestamp", "label" => "DateModification", "enabled" => "1", 'position' => 150, 'notnull' => 0, "visible" => "-2",),
		"fk_user_creat" => array("type" => "integer:User:user/class/user.class.php", "label" => "UserAuthor", "picto" => "user", "enabled" => "1", 'position' => 155, 'notnull' => 0, "visible" => "-2", "css" => "maxwidth500 widthcentpercentminusxx", "csslist" => "tdoverflowmax150",),
		"fk_user_modif" => array("type" => "integer:User:user/class/user.class.php", "label" => "UserModif", "picto" => "user", "enabled" => "1", 'position' => 160, 'notnull' => -1, "visible" => "-2", "css" => "maxwidth500 widthcentpercentminusxx", "csslist" => "tdoverflowmax150",),
		"import_key" => array("type" => "varchar(14)", "label" => "ImportId", "enabled" => "1", 'position' => 900, 'notnull' => 0, "visible" => "-2",),
	);
	public $rowid;
	public $ref;
	public $fk_cropplan;
	public $date_op;

	/**
	 * @var int|string|null	End of the operation (AGEA field notebook: start and end of each crop operation and phenological stage)
	 */
	public $date_op_end;
	public $fk_operation_type;
	public $label;
	public $weather_cond;
	/** @var int|string|null Time of the weather observed in the field */
	public $weather_obs_date;
	/** @var float|string|null Temperature observed, degrees C */
	public $weather_obs_temp;
	/** @var float|string|null Wind observed, m/s */
	public $weather_obs_wind;
	/** @var float|string|null Relative humidity observed, percent */
	public $weather_obs_rh;
	public $fk_pheno_stage;
	public $fk_adversity;
	public $fk_machine;
	public $duration_min;
	public $depth_cm;
	public $fk_product;
	public $batch_input;

	/**
	 * @var string|null		Organic status of the reproductive material: BIO, INCONV or NONBIO
	 */
	public $seed_status;

	/**
	 * @var string|null		Number of the derogation of the BDSB (banca dati sementi biologiche) for non organic material
	 */
	public $bdsb_ref;

	/**
	 * @var int|string|null	Date of the derogation
	 */
	public $bdsb_date;
	public $qty_used;

	/**
	 * @var int		State of the stock of the seed (STOCK_*)
	 */
	public $stock_status = 0;

	/**
	 * @var string|null	Reason of a movement of the seed to regularize
	 */
	public $stock_error;

	/**
	 * @var int|null	Warehouse the seed was taken out of
	 */
	public $fk_warehouse;

	/**
	 * @var int|null	Movement that took the seed out
	 */
	public $fk_stock_movement;
	public $water_vol_ha;
	public $entity;
	public $irrigation_method;
	public $water_volume;
	public $irrigated_area;
	public $fertigation;
	public $fk_treatment;
	public $cost_material;
	public $cost_manpower;
	public $cost_energy;
	/**
	 * @var float|string|null Cost of the services of third parties (contractors)
	 */
	public $cost_service;
	/**
	 * @var float|string|null Area worked, in hectares
	 */
	public $area_ha;
	public $status;
	public $fk_user_operator;
	public $note_private;
	public $note_public;
	public $model_pdf;
	public $last_main_doc;
	public $datec;
	public $date_valid;

	/**
	 * @var int|null User who validated the operation
	 */
	public $fk_user_valid;
	public $tms;
	public $fk_user_creat;
	public $fk_user_modif;
	public $import_key;
	// END MODULEBUILDER PROPERTIES



	// If this object has a subtable with lines

	// /**
	//  * @var string    Name of subtable line
	//  */
	// public $table_element_line = 'dolitrace_dolitraceoperationline';

	// /**
	//  * @var string    Field name with ID of parent key if this object has a parent, Or Field name of in child tables to link to this record.
	//  */
	// public $fk_element = 'fk_dolitraceoperation';

	// /**
	//  * @var string    Name of subtable class that manage subtable lines
	//  */
	// public $class_element_line = 'DoliTraceOperationline';

	// /**
	//  * @var array	List of child tables. To test if we can delete object.
	//  */
	// protected $childtables = array('mychildtable' => array('name'=>'DoliTraceOperation', 'fk_element'=>'fk_dolitraceoperation'));

	// /**
	//  * @var array    List of child tables. To know object to delete on cascade.
	//  *               If name matches '@ClassName:FilePathClass:ParentFkFieldName' (the recommended mode) it will
	//  *               call method ClassName->deleteByParentField(parentId, 'ParentFkFieldName') to fetch and delete child object.
	//  *               Using an array like childtables should not be implemented because a child may have other child, so we must only use the method that call deleteByParentField().
	//  */
	// protected $childtablesoncascade = array('dolitrace_dolitraceoperationdet');

	// /**
	//  * @var DoliTraceOperationLine[]     Array of subtable lines
	//  */
	// public $lines = array();



	/**
	 * @var int<0,1>	1 to validate the record right after its creation (card, setup DOLITRACE_AUTOVALIDATE_OPERATION)
	 */
	public $autovalidate = 0;

	/**
	 * Constructor
	 *
	 * @param	DoliDB $db Database handler
	 */
	public function __construct(DoliDB $db)
	{
		global $langs;

		$this->db = $db;
		
		dol_include_once('/dolifarm/lib/dolifarm_icons.lib.php');
		$this->picto = dolifarm_get_fa_icon('operation');
		// Drop-down lists only with the farms the user can see (doliFarm >= 1.3.1)
		dol_include_once('/dolifarm/lib/dolifarm_access.lib.php');
		// Growth stage from the BBCH dictionary
		if (dol_include_once('/dolitrace/lib/dolitrace_bbch.lib.php')) {
			foreach (dolitraceBbchList($db, $langs) as $code => $label) {
				if (strlen($code) <= 2) {
					$this->fields['fk_pheno_stage']['arrayofkeyval'][$code] = $code.' - '.$label;
				}
			}
		}
		// Machine from the list of the machines in use (the card keeps those of the farm of the plan)
		$this->fields['fk_machine']['type'] = 'integer:DoliFarmMachine:dolifarm/class/dolifarmmachine.class.php:0:(t.status:=:1)';
		$this->fields['fk_machine']['picto'] = 'fa-tractor';
		if (function_exists('dolifarmRestrictLinkFields')) {
			dolifarmRestrictLinkFields($this, array('fk_cropplan', 'fk_treatment', 'fk_machine'));
		}

		if (!getDolGlobalInt('MAIN_SHOW_TECHNICAL_ID') && isset($this->fields['rowid']) && !empty($this->fields['ref'])) {
			$this->fields['rowid']['visible'] = 0;
		}
		if (!isModEnabled('multicompany') && isset($this->fields['entity'])) {
			$this->fields['entity']['enabled'] = 0;
		}

		// Example to show how to set values of fields definition dynamically
		/*if ($user->hasRight('dolitrace', 'dolitraceoperation', 'read')) {
			$this->fields['myfield']['visible'] = 1;
			$this->fields['myfield']['noteditable'] = 0;
		}*/
 
		// Unset fields that are disabled
		foreach ($this->fields as $key => $val) {
			if (isset($val['enabled']) && empty($val['enabled'])) {
				unset($this->fields[$key]);
			}
		}

		// ---------------------------------------------------------------------
        // POPOLAMENTO DINAMICO DIZIONARIO (Select Box)
        // ---------------------------------------------------------------------
        
        // 1. Inizializziamo la cache se non esiste
        if (self::$cache_operation_types === null) {
            self::$cache_operation_types = array();

            // 2. Query al Database (Tabella nel core Dolifarm)
            // ATTENZIONE: Controlla che il nome tabella nel tuo DB sia esattamente questo.
            // Solitamente è: prefisso + c_ + nome_modulo + _ + nome_dizionario
            $sql = "SELECT code, label FROM " . MAIN_DB_PREFIX . "dolifarm_c_operation_type";
            $sql .= " WHERE active = 1";
            $sql .= " ORDER BY position ASC, label ASC";

            $resql = $this->db->query($sql);
            if ($resql) {
                while ($obj = $this->db->fetch_object($resql)) {
                    // Traduzione della Label
                    $label_trans = ($langs->trans($obj->label) != $obj->label ? $langs->trans($obj->label) : $obj->label);
                    self::$cache_operation_types[$obj->code] = $label_trans;
                }
            } else {
                // Log errore SQL (utile per capire se il nome tabella è sbagliato)
                dol_syslog("Errore caricamento OperationTypes: " . $this->db->lasterror(), LOG_ERR);
            }
        }

        // 3. INIEZIONE NELL'ARRAY DEI CAMPI
        // Questo è il passaggio chiave: prendiamo il campo esistente e riempiamo la lista.
        // Se la cache è vuota (errore SQL o tabella vuota), Dolibarr mostrerà una Textbox.
        // Se la cache ha dati, Dolibarr mostrerà una Select.
        if (!empty(self::$cache_operation_types)) {
            $this->fields['fk_operation_type']['arrayofkeyval'] = self::$cache_operation_types;
        }


		// Translate some data of arrayofkeyval
		if (is_object($langs)) {
			foreach ($this->fields as $key => $val) {
				if (!empty($val['arrayofkeyval']) && is_array($val['arrayofkeyval'])) {
					foreach ($val['arrayofkeyval'] as $key2 => $val2) {
						$this->fields[$key]['arrayofkeyval'][$key2] = $langs->trans($val2);
					}
				}
			}
		}
	}

	/**
	 * Draft without ref: (PROVid), like the other objects of Dolibarr, so that its documents have their own directory
	 * (the ref is the name of the directory; validate() gives the final ref and renames the directory)
	 *
	 * @return	void
	 */
	public function setProvisionalRef()
	{
		if (trim((string) $this->ref) !== '' || empty($this->id)) {
			return;
		}
		$ref = '(PROV'.((int) $this->id).')';
		if ($this->db->query("UPDATE ".$this->db->prefix().$this->table_element." SET ref = '".$this->db->escape($ref)."' WHERE rowid = ".((int) $this->id)." AND (ref IS NULL OR ref = '')")) {
			$this->ref = $ref;
		} else {
			dol_syslog(__METHOD__.' '.$this->db->lasterror(), LOG_ERR);
		}
	}

	/**
	 * Create object into database
	 *
	 * @param	User		$user		User that creates
	 * @param	int<0,1> 	$notrigger	0=launch triggers after, 1=disable triggers
	 * @return	int<-1,max>				Return integer <0 if KO, Id of created object if OK
	 */
	public function create(User $user, $notrigger = 0)
	{
		// Registers frozen by a closed inspection of the organic control body
		if (dolitraceFrozenCheck($this) < 0) {
			return -1;
		}
		global $conf;

		// createCommon() does not fill the entity
		if (empty($this->entity)) {
			$this->entity = $conf->entity;
		}
		if ($this->checkData() < 0) {
			return -1;
		}
		// A new operation is a draft (the status was left NULL when not set)
		if ($this->status === null || $this->status === '') {
			$this->status = self::STATUS_DRAFT;
		}
		$this->fillCosts();
		// Date of creation: the column is datec, which createCommon() does not fill by itself (it fills only date_creation)
		$this->datec = dol_now();
		$result = $this->createCommon($user, $notrigger);
		if ($result > 0) {
			$this->setProvisionalRef();
			// Fertigation: draft of the fertilization record in the register
			$this->createFertigationDraft($user);
		}

		// Validation right after the creation (setup of doliTrace, only from the card): if it fails the record stays
		// a draft and the user sees why
		if ($result > 0 && !empty($this->autovalidate)) {
			global $langs;
			$this->fetch($this->id);
			if ($this->validate($user, $notrigger) < 0) {
				setEventMessages($langs->trans('AutoValidateFailed', $this->error), $this->errors, 'warnings');
			}
		}

		return $result;
	}

	/**
	 * Clone an object into another one
	 *
	 * @param	User 	$user		User that creates
	 * @param	int 	$fromid		Id of object to clone
	 * @return	self|int<-1,-1>		New object created, <0 if KO
	 */
	public function createFromClone(User $user, $fromid)
	{
		global $langs, $extrafields;
		$error = 0;

		dol_syslog(__METHOD__, LOG_DEBUG);

		$object = new self($this->db);

		$this->db->begin();

		// Load source object
		$result = $object->fetchCommon($fromid);
		if ($result > 0 && !empty($object->table_element_line)) {
			$object->fetchLines();
		}

		// get lines so they will be clone
		//foreach($this->lines as $line)
		//	$line->fetch_optionals();

		// Reset some properties
		unset($object->id);
		unset($object->fk_user_creat);
		unset($object->import_key);

		// Clear fields
		if (property_exists($object, 'ref')) {
			$object->ref = ''; // The copy is a draft: (PROVid) at creation, the final ref at validation
		}
		if (property_exists($object, 'label')) {
			$object->label = empty($this->fields['label']['default']) ? $langs->trans("CopyOf")." ".$object->label : $this->fields['label']['default'];
		}
		if (property_exists($object, 'status')) {
			$object->status = self::STATUS_DRAFT;
		}
		// The copy has not moved any seed
		$object->stock_status = self::STOCK_NONE;
		$object->stock_error = null;
		$object->fk_warehouse = null;
		$object->fk_stock_movement = null;
		if (property_exists($object, 'date_creation')) {
			$object->date_creation = dol_now();
		}
		if (property_exists($object, 'date_modification')) {
			$object->date_modification = null;
		}
		// ...
		// Clear extrafields that are unique
		if (is_array($object->array_options) && count($object->array_options) > 0) {
			$extrafields->fetch_name_optionals_label($this->table_element);
			foreach ($object->array_options as $key => $option) {
				$shortkey = preg_replace('/options_/', '', $key);
				if (!empty($extrafields->attributes[$this->table_element]['unique'][$shortkey])) {
					//var_dump($key);
					//var_dump($clonedObj->array_options[$key]); exit;
					unset($object->array_options[$key]);
				}
			}
		}

		// Create clone
		$object->context['createfromclone'] = 'createfromclone';
		$object->datec = dol_now();
		$result = $object->createCommon($user);
		if ($result < 0) {
			$error++;
			$this->setErrorsFromObject($object);
		}

		if (!$error) {
			// copy internal contacts
			if ($this->copy_linked_contact($object, 'internal') < 0) {
				$error++;
			}
		}

		if (!$error) {
			// copy external contacts if same company
			if (!empty($object->socid) && ((property_exists($this, 'fk_soc') && ($this->fk_soc == $object->socid)) || (property_exists($this, 'socid') && ($this->socid == $object->socid)))) {	// @phpstan-ignore-line
				if ($this->copy_linked_contact($object, 'external') < 0) {
					$error++;
				}
			}
		}

		unset($object->context['createfromclone']);

		// End
		if (!$error) {
			$this->db->commit();
			return $object;
		} else {
			$this->db->rollback();
			return -1;
		}
	}

	/**
	 * Load object in memory from the database
	 *
	 * @param	int    		$id   			Id object
	 * @param	string 		$ref  			Ref
	 * @param	int<0,1>	$noextrafields	0=Default to load extrafields, 1=No extrafields
	 * @param	int<0,1>	$nolines		0=Default to load lines, 1=No lines
	 * @return	int<-1,1>					Return integer <0 if KO, 0 if not found, >0 if OK
	 */
	public function fetch($id, $ref = null, $noextrafields = 0, $nolines = 0)
	{
		$result = $this->fetchCommon($id, $ref, '', $noextrafields);
		// Type disabled in the dictionary after the operation was saved: its label, not the code
		$type = (string) $this->fk_operation_type;
		if ($result > 0 && $type !== '' && !isset($this->fields['fk_operation_type']['arrayofkeyval'][$type])) {
			$labels = self::typeLabels($this->db);
			if (isset($labels[$type])) {
				$this->fields['fk_operation_type']['arrayofkeyval'][$type] = $labels[$type];
			}
		}
		if ($result > 0 && !empty($this->table_element_line) && empty($nolines)) {
			$this->fetchLines($noextrafields);
		}
		return $result;
	}

	/**
	 * Labels of all the types of operation, also the disabled ones (the lists of choice only have the enabled ones):
	 * operations saved before a type was disabled show its label, not the code
	 *
	 * @param	DoliDB	$db		Database handler
	 * @return	array<string,string>	Code => translated label, enabled types first
	 */
	public static function typeLabels($db)
	{
		global $langs;

		if (self::$cache_type_labels === null) {
			self::$cache_type_labels = array();
			$resql = $db->query("SELECT code, label FROM ".$db->prefix()."dolifarm_c_operation_type ORDER BY active DESC, position ASC, label ASC");
			if ($resql) {
				while ($obj = $db->fetch_object($resql)) {
					$label = (string) $obj->label;
					self::$cache_type_labels[(string) $obj->code] = (is_object($langs) && $label !== '' ? $langs->trans($label) : $label);
				}
				$db->free($resql);
			}
		}
		return self::$cache_type_labels;
	}

	/**
	 * Label of a type of operation, the code when it is not in the dictionary
	 *
	 * @param	DoliDB	$db		Database handler
	 * @param	string	$code	Code of the type
	 * @return	string
	 */
	public static function typeLabel($db, $code)
	{
		$labels = self::typeLabels($db);
		return (string) ($labels[(string) $code] ?? $code);
	}

	/**
	 * Load object lines in memory from the database
	 *
	 * @param	int<0,1>	$noextrafields	0=Default to load extrafields, 1=No extrafields
	 * @return 	int<-1,1>					Return integer <0 if KO, 0 if not found, >0 if OK
	 */
	public function fetchLines($noextrafields = 0)
	{
		$this->lines = array();

		$result = $this->fetchLinesCommon('', $noextrafields);
		return $result;
	}


	/**
	 * Load list of objects in memory from the database.
	 * Using a fetchAll() with limit = 0 is a very bad practice. Instead try to forge yourself an optimized SQL request with
	 * your own loop with start and stop pagination.
	 *
	 * @param	string		$sortorder	Sort Order
	 * @param	string		$sortfield	Sort field
	 * @param	int<0,max>	$limit		Limit the number of lines returned
	 * @param	int<0,max>	$offset		Offset
	 * @param	string		$filter		Filter as an Universal Search string.
	 *                                  Example: '((client:=:1) OR ((client:>=:2) AND (client:<=:3))) AND (client:!=:8) AND (nom:like:'a%')'
	 * @param	string		$filtermode	No longer used
	 * @return	array<int,self>|int<-1,-1>	 <0 if KO, array of pages if OK
	 */
	public function fetchAll($sortorder = '', $sortfield = '', $limit = 1000, $offset = 0, string $filter = '', $filtermode = 'AND')
	{
		dol_syslog(__METHOD__, LOG_DEBUG);

		$records = array();

		$sql = "SELECT ";
		$sql .= $this->getFieldList('t');
		$sql .= " FROM ".$this->db->prefix().$this->table_element." as t";
		if (!empty($this->isextrafieldmanaged) && $this->isextrafieldmanaged == 1) {
			$sql .= " LEFT JOIN ".$this->db->prefix().$this->table_element."_extrafields as te ON te.fk_object = t.rowid";
		}
		if (!empty($this->ismultientitymanaged) && (int) $this->ismultientitymanaged == 1) {
			$sql .= " WHERE t.entity IN (".getEntity($this->element).")";
		} elseif (preg_match('/^\w+@\w+$/', (string) $this->ismultientitymanaged)) {
			$tmparray = explode('@', (string) $this->ismultientitymanaged);
			$sql .= " LEFT JOIN ".$this->db->prefix().$tmparray[1]." as pt ON t.".$this->db->sanitize($tmparray[0])." = pt.rowid";
			$sql .= " WHERE pt.entity IN (".getEntity($this->element).")";
		} else {
			$sql .= " WHERE 1 = 1";
		}

		// Manage filter
		$errormessage = '';
		$sql .= forgeSQLFromUniversalSearchCriteria($filter, $errormessage);
		if ($errormessage) {
			$this->errors[] = $errormessage;
			dol_syslog(__METHOD__.' '.implode(',', $this->errors), LOG_ERR);
			return -1;
		}

		if (!empty($sortfield)) {
			$sql .= $this->db->order($sortfield, $sortorder);
		}
		if (!empty($limit)) {
			$sql .= $this->db->plimit($limit, $offset);
		}

		$resql = $this->db->query($sql);
		if ($resql) {
			$num = $this->db->num_rows($resql);
			$i = 0;
			while ($i < ($limit ? min($limit, $num) : $num)) {
				$obj = $this->db->fetch_object($resql);

				$record = new self($this->db);
				$record->setVarsFromFetchObj($obj);

				if (!empty($record->isextrafieldmanaged)) {
					$record->fetch_optionals();
				}

				$records[$record->id] = $record;

				$i++;
			}
			$this->db->free($resql);

			return $records;
		} else {
			$this->errors[] = 'Error '.$this->db->lasterror();
			dol_syslog(__METHOD__.' '.implode(',', $this->errors), LOG_ERR);

			return -1;
		}
	}

	/**
	 * Update object into database
	 *
	 * @param	User		$user		User that modifies
	 * @param	int<0,1>	$notrigger	0=launch triggers after, 1=disable triggers
	 * @return	int<-1,1>				Return integer <0 if KO, >0 if OK
	 */
	public function update(User $user, $notrigger = 0)
	{
		// Registers frozen by a closed inspection of the organic control body
		if (dolitraceFrozenCheck($this) < 0) {
			return -1;
		}
		if ($this->checkData() < 0) {
			return -1;
		}
		$this->clearAutoCosts();
		$this->fillCosts();
		// Seed already taken out: a change of product, lot, quantity or crop plan puts it back and takes it out again
		$old = null;
		if ((int) $this->stock_status == self::STOCK_MOVED && $this->id > 0) {
			$old = new self($this->db);
			if ($old->fetch($this->id) <= 0 || (int) $old->stock_status != self::STOCK_MOVED || !$this->stockChanged($old)) {
				$old = null;
			}
		}
		$plans = dolitraceRecordCropPlans($this->db, $this->element, (int) $this->id);
		$result = $this->updateCommon($user, $notrigger);
		if ($result > 0) {
			// Costs of the plan before and after (operation moved to another plan)
			dolitraceSyncRecordCosts($this->db, $this->element, (int) $this->id, $plans);
			// Fertigation: draft of the fertilization record in the register
			$this->createFertigationDraft($user);
		}
		if ($result > 0 && $this->status == self::STATUS_VALIDATED) {
			if ($old) {
				$old->reverseStock($user);
				$this->stock_status = $old->stock_status;
				$this->stock_error = $old->stock_error;
				$this->fk_warehouse = $old->fk_warehouse;
				$this->fk_stock_movement = $old->fk_stock_movement;
			}
			$this->moveStock($user);
		}
		return $result;
	}

	/**
	 * Data of the stock movement of the seed changed since the record was saved
	 *
	 * @param	self	$old	Operation as saved
	 * @return	bool
	 */
	private function stockChanged($old)
	{
		return ((int) $old->fk_product != (int) $this->fk_product || (int) $old->fk_cropplan != (int) $this->fk_cropplan
			|| (string) $old->batch_input !== (string) $this->batch_input || (string) $old->fk_operation_type !== (string) $this->fk_operation_type
			|| price2num((float) $old->qty_used, 'MS') != price2num((float) $this->qty_used, 'MS'));
	}

	/**
	 * Take the seed of a validated sowing or planting out of the inputs warehouse of the farm
	 *
	 * After the validation, in its own transaction: an error of the stock never blocks the operation, the seed stays
	 * "to regularize" with the reason and the movement can be tried again. The quantity used is in the unit of the product.
	 *
	 * @param	User	$user	User that validates
	 * @return	int				1 if moved, 0 if nothing to move, <0 if to regularize
	 */
	public function moveStock(User $user)
	{
		return $this->stockMovement($user, false);
	}

	/**
	 * Put back in stock the seed taken out by an operation set back to draft, canceled, deleted or changed
	 *
	 * @param	User	$user	User of the action
	 * @return	int				1 if put back, 0 if nothing to put back, <0 if KO
	 */
	public function reverseStock(User $user)
	{
		return $this->stockMovement($user, true);
	}

	/**
	 * Stock movement of the seed of the operation (MouvementStock, never SQL on the stock tables)
	 *
	 * @param	User	$user		User of the action
	 * @param	bool	$reverse	False to take the seed out, true to put back what was taken out
	 * @return	int					1 if moved, 0 if nothing to move, <0 if the movement failed
	 */
	private function stockMovement(User $user, $reverse)
	{
		global $langs;

		if (!isModEnabled('stock') || $this->id <= 0) {
			return 0;
		}
		require_once DOL_DOCUMENT_ROOT.'/product/stock/class/mouvementstock.class.php';
		require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
		$langs->load('dolitrace@dolitrace');

		$status = (int) $this->stock_status;
		$warehouseid = $this->fk_warehouse;
		$movementid = $this->fk_stock_movement;
		if ($reverse) {
			// Only what was taken out goes back
			if ($status != self::STOCK_MOVED) {
				if ($status == self::STOCK_TO_REGULARIZE) {
					$this->saveStockStatus(self::STOCK_NONE, '', null, null);
				}
				return 0;
			}
		} elseif ($status == self::STOCK_MOVED || $this->status != self::STATUS_VALIDATED) {
			return 0;
		}

		$prod = new Product($this->db);
		if (!$reverse && (!in_array((string) $this->fk_operation_type, self::$seedingTypes) || empty($this->fk_product)
			|| $prod->fetch((int) $this->fk_product) <= 0 || $prod->type != Product::TYPE_PRODUCT || !((float) $this->qty_used > 0))) {
			// No seed of the stock: nothing to move
			if ($status != self::STOCK_NONE || (string) $this->stock_error !== '') {
				$this->saveStockStatus(self::STOCK_NONE, '', null, null);
			}
			return 0;
		}

		$error = '';
		$qty = 0;
		$batch = '';
		$reversedate = 0;
		if ($reverse) {
			// The same product, lot and quantity that were taken out
			$mouvout = new MouvementStock($this->db);
			if (!($movementid > 0) || $mouvout->fetch($movementid) <= 0 || $prod->fetch((int) $mouvout->product_id) <= 0) {
				$error = $langs->transnoentitiesnoconv('ErrorTreatmentStockMovement');
			} else {
				$qty = abs((float) $mouvout->qty);
				$batch = (string) $mouvout->batch;
				$warehouseid = (int) $mouvout->warehouse_id;
				// At the date of the movement it reverses: the registers of the period stay balanced (the creation date keeps when it was done)
				$reversedate = (int) $mouvout->datem;
			}
		} else {
			dol_include_once('/dolitrace/lib/dolitrace_treatment.lib.php');
			dol_include_once('/dolifarm/lib/dolifarm_warehouse.lib.php');
			$cropplan = dolitraceTreatmentCropPlan($this->db, (int) $this->fk_cropplan);
			$warehouseid = (($cropplan && function_exists('dolifarmGetFarmWarehouse')) ? dolifarmGetFarmWarehouse($this->db, (int) $cropplan->fk_soc, 'inputs') : 0);
			$batch = ($prod->hasbatch() ? trim((string) $this->batch_input) : '');
			$qty = (float) $this->qty_used;
			if ($warehouseid <= 0) {
				$error = $langs->transnoentitiesnoconv((function_exists('dolifarmHelpKey') ? dolifarmHelpKey('ErrorTreatmentNoWarehouse') : 'ErrorTreatmentNoWarehouse'));
			} elseif ($prod->hasbatch() && $batch === '') {
				$error = $langs->transnoentitiesnoconv('ErrorTreatmentBatchRequired');
			}
		}

		if ($error === '') {
			$this->db->begin();
			$mouv = new MouvementStock($this->db);
			$mouv->setOrigin($this->element.'@dolitrace', $this->id);
			if ($reverse) {
				$result = $mouv->reception($user, $prod->id, $warehouseid, $qty, (float) $prod->pmp, $langs->trans('OperationStockReversal', $this->ref), '', '', $batch, ($reversedate > 0 ? $reversedate : dol_now()));
			} else {
				$date = (is_numeric($this->date_op) ? (int) $this->date_op : dol_stringtotime((string) $this->date_op));
				$result = $mouv->livraison($user, $prod->id, $warehouseid, $qty, (float) $prod->pmp, $langs->trans('OperationStockTaken', $this->ref), (empty($date) ? '' : $date), '', '', $batch);
			}
			if ($result > 0) {
				$this->db->commit();
				$status = ($reverse ? self::STOCK_REVERSED : self::STOCK_MOVED);
				$movementid = ($reverse ? $movementid : (int) $result);
			} else {
				$this->db->rollback();
				$error = dol_string_nohtmltag(dol_html_entity_decode($mouv->error ? $mouv->error : implode(', ', $mouv->errors), ENT_QUOTES | ENT_HTML5));
				if ($error === '') {
					$error = $langs->transnoentitiesnoconv('ErrorTreatmentStockMovement');
				}
			}
		}
		if ($error !== '') {
			if (!$reverse) {
				$status = self::STOCK_TO_REGULARIZE;
			}
			dol_syslog(__METHOD__.' operation '.$this->id.': '.$error, LOG_WARNING);
		}
		$this->saveStockStatus($status, $error, $warehouseid, $movementid);
		return ($error !== '' ? -1 : 1);
	}

	/**
	 * Save the state of the stock of the seed
	 *
	 * @param	int			$status			State of the stock (STOCK_*)
	 * @param	string		$error			Reason of a movement to regularize
	 * @param	int|null	$warehouseid	Warehouse
	 * @param	int|null	$movementid		Movement that took the seed out
	 * @return	void
	 */
	private function saveStockStatus($status, $error, $warehouseid, $movementid)
	{
		$sql = "UPDATE ".$this->db->prefix().$this->table_element." SET";
		$sql .= " stock_status = ".((int) $status);
		$sql .= ", stock_error = ".($error !== '' ? "'".$this->db->escape(dol_trunc($error, 250, 'right', 'UTF-8', 1))."'" : "NULL");
		$sql .= ", fk_warehouse = ".($warehouseid > 0 ? ((int) $warehouseid) : "NULL");
		$sql .= ", fk_stock_movement = ".($movementid > 0 ? ((int) $movementid) : "NULL");
		$sql .= " WHERE rowid = ".((int) $this->id);
		if (!$this->db->query($sql)) {
			dol_syslog(__METHOD__.' '.$this->db->lasterror(), LOG_ERR);
			return;
		}
		$this->stock_status = $status;
		$this->stock_error = ($error !== '' ? $error : null);
		$this->fk_warehouse = ($warehouseid > 0 ? (int) $warehouseid : null);
		$this->fk_stock_movement = ($movementid > 0 ? (int) $movementid : null);
	}

	/**
	 * Area and costs from the crop plan and the standard costs per hectare of doliFarm
	 *
	 * The area is the one of the plot of the crop plan (area irrigated for irrigations) when empty. Labour, machines
	 * and services are the standard cost per hectare of the type of operation times the area; the material is the
	 * quantity used times the average price of the product. Only empty values are filled, unless $force: a value
	 * written by the user is kept.
	 *
	 * @param	bool	$force	Compute again all the costs (and the area when it was not written)
	 * @return	int				1 if something was computed, 0 otherwise
	 */
	public function fillCosts($force = false)
	{
		$isempty = static function ($value) {
			return ($value === null || $value === '');
		};
		$changed = 0;
		dol_include_once('/dolitrace/lib/dolitrace_treatment.lib.php');
		$cropplan = dolitraceTreatmentCropPlan($this->db, (int) $this->fk_cropplan);
		if ($isempty($this->area_ha)) {
			$area = null;
			if ($this->fk_operation_type == self::TYPE_IRRIGATION && (float) $this->irrigated_area > 0) {
				$area = (float) $this->irrigated_area;
			} elseif ($cropplan) {
				$area = ((float) $cropplan->size_conducted > 0 ? (float) $cropplan->size_conducted : ((float) $cropplan->size_total > 0 ? (float) $cropplan->size_total : null));
			}
			if ($area !== null) {
				$this->area_ha = $area;
				$changed = 1;
			}
		}
		// Quantity of product and dose per hectare (water_vol_ha): the quantity gives the dose, or the dose gives the
		// quantity when the quantity is empty
		if ((float) $this->area_ha > 0) {
			if ((float) $this->qty_used > 0) {
				$dose = price2num((float) $this->qty_used / (float) $this->area_ha, 'MS');
				if ($isempty($this->water_vol_ha) || price2num((float) $this->water_vol_ha, 'MS') != $dose) {
					$this->water_vol_ha = $dose;
					$changed = 1;
				}
			} elseif ($isempty($this->qty_used) && (float) $this->water_vol_ha > 0) {
				$this->qty_used = price2num((float) $this->water_vol_ha * (float) $this->area_ha, 'MS');
				$changed = 1;
			}
		}
		if (!dol_include_once('/dolifarm/lib/dolifarm_costs.lib.php') || !function_exists('dolifarmStandardCost')) {
			return $changed;
		}
		$area = (float) $this->area_ha;
		$date = $this->date_op;
		if ($date !== null && $date !== '' && !is_numeric($date)) {
			$date = dol_stringtotime($date);
		}
		$rate = ($area > 0 ? dolifarmStandardCost($this->db, (string) $this->fk_operation_type, ($cropplan ? (int) $cropplan->fk_soc : 0), (empty($date) ? null : (int) $date)) : null);
		if ($rate) {
			foreach (array('cost_manpower' => 'manpower', 'cost_energy' => 'machine', 'cost_service' => 'service') as $field => $item) {
				if ($force || $isempty($this->$field)) {
					$this->$field = price2num($rate[$item] * $area, 'MT');
					$changed = 1;
				}
			}
			if ($isempty($this->duration_min) && $rate['duration'] > 0) {
				$this->duration_min = (int) round($rate['duration'] * $area);
				$changed = 1;
			}
		}
		if (($force || $isempty($this->cost_material)) && $this->fk_product > 0 && (float) $this->qty_used > 0) {
			$unitcost = dolifarmProductUnitCost($this->db, (int) $this->fk_product);
			if ($unitcost !== null) {
				$this->cost_material = price2num($unitcost * (float) $this->qty_used, 'MT');
				$changed = 1;
			}
		}
		return $changed;
	}

	/**
	 * Before an update: empty the costs computed automatically when the data they come from changed (area, type, date,
	 * production plan, product, quantity), so that fillCosts() computes them again. A cost is automatic when it is the
	 * one fillCosts() gives for the record as saved; a cost written by the user, or changed in this update, is kept.
	 *
	 * @return	int		Number of values emptied
	 */
	public function clearAutoCosts()
	{
		if ($this->id <= 0) {
			return 0;
		}
		$old = new self($this->db);
		if ($old->fetch($this->id) <= 0) {
			return 0;
		}
		$time = function ($value) {
			return (empty($value) ? 0 : (is_numeric($value) ? (int) $value : (int) dol_stringtotime($value)));
		};
		$same = function ($a, $b) {
			return (($a === null || $a === '') ? (($b === null || $b === '') ? true : false) : (($b === null || $b === '') ? false : price2num((float) $a, 'MT') == price2num((float) $b, 'MT')));
		};
		$ratechanged = (!$same($old->area_ha, $this->area_ha) || (string) $old->fk_operation_type !== (string) $this->fk_operation_type
			|| (int) $old->fk_cropplan != (int) $this->fk_cropplan || dol_print_date($time($old->date_op), '%Y-%m-%d') !== dol_print_date($time($this->date_op), '%Y-%m-%d'));
		$materialchanged = ((int) $old->fk_product != (int) $this->fk_product || !$same($old->qty_used, $this->qty_used));
		if (!$ratechanged && !$materialchanged) {
			return 0;
		}
		// Costs that fillCosts() gives for the record as saved
		$calc = clone $old;
		foreach (array('cost_manpower', 'cost_energy', 'cost_service', 'cost_material', 'duration_min') as $field) {
			$calc->$field = null;
		}
		$calc->fillCosts(true);
		$fields = ($ratechanged ? array('cost_manpower', 'cost_energy', 'cost_service') : array());
		if ($materialchanged) {
			$fields[] = 'cost_material';
		}
		$cleared = 0;
		foreach ($fields as $field) {
			if ($old->$field !== null && $old->$field !== '' && $same($old->$field, $calc->$field) && $same($old->$field, $this->$field)) {
				$this->$field = null;
				$cleared++;
			}
		}
		if ($ratechanged && $old->duration_min !== null && $calc->duration_min !== null && (int) $old->duration_min == (int) $calc->duration_min && (int) $this->duration_min == (int) $old->duration_min) {
			$this->duration_min = null;
			$cleared++;
		}
		return $cleared;
	}

	/**
	 * Total cost of the operation
	 *
	 * @return	float
	 */
	public function getTotalCost()
	{
		return (float) $this->cost_material + (float) $this->cost_manpower + (float) $this->cost_energy + (float) $this->cost_service;
	}

	/**
	 * Check the data of the register of the crop events and of the irrigations before saving
	 *
	 * Irrigation data only on irrigations; the fertigation is linked to a fertilization record of the same farm.
	 *
	 * @return	int		Return integer <0 if KO, >0 if OK
	 */
	public function checkData()
	{
		global $langs;

		$langs->load('dolitrace@dolitrace');
		$start = $this->date_op;
		$end = $this->date_op_end;
		if ($start !== null && $start !== '' && !is_numeric($start)) {
			$start = dol_stringtotime($start);
		}
		if ($end !== null && $end !== '' && !is_numeric($end)) {
			$end = dol_stringtotime($end);
		}
		if (!empty($start) && !empty($end) && $end < $start) {
			$this->error = $langs->trans('ErrorOperationDateEnd');
			return -1;
		}
		// Plant protection treatments and fertilizations go in the register (only the types already saved are kept)
		if (isset(self::$registerTypes[(string) $this->fk_operation_type])) {
			$oldtype = '';
			if ($this->id > 0) {
				$resql = $this->db->query("SELECT fk_operation_type FROM ".$this->db->prefix().$this->table_element." WHERE rowid = ".((int) $this->id));
				$obj = ($resql ? $this->db->fetch_object($resql) : null);
				$oldtype = ($obj ? (string) $obj->fk_operation_type : '');
			}
			if ($oldtype !== (string) $this->fk_operation_type) {
				$this->error = $langs->trans('ErrorOperationUseRegister');
				return -1;
			}
		}
		// Time spent: from the start and the end when not written
		if (empty($this->duration_min) && !empty($start) && !empty($end) && $end > $start) {
			$this->duration_min = (int) round(($end - $start) / 60);
		}
		// Inside the period of the production plan
		$period = dolitraceRecordPeriodError($this->db, (int) $this->fk_cropplan, $start, $end, true);
		if ($period !== '') {
			$this->error = $period;
			return -1;
		}
		// Weather observed in the field near the operation
		$obs = dolitraceWeatherObsCheck($this, $start, $end);
		if ($obs !== '') {
			$this->error = $obs;
			return -1;
		}
		// Machine of the farm of the plan
		if ((int) $this->fk_machine > 0 && (int) $this->fk_cropplan > 0) {
			$resql = $this->db->query("SELECT m.fk_soc as machinefarm, cp.fk_soc as planfarm FROM ".$this->db->prefix()."dolifarm_machine as m, ".$this->db->prefix()."dolitrace_cropplan as cp WHERE m.rowid = ".((int) $this->fk_machine)." AND cp.rowid = ".((int) $this->fk_cropplan));
			$obj = ($resql ? $this->db->fetch_object($resql) : null);
			if (!$obj || (int) $obj->machinefarm != (int) $obj->planfarm) {
				$this->error = $langs->trans('ErrorOperationMachineFarm');
				return -1;
			}
		}
		if ((int) $this->fk_machine <= 0) {
			$this->fk_machine = null;
		}
		// BBCH code: two digits, the first is the main stage
		// "0" is the empty choice of the drop-down list, not a stage (the stages have two digits: 00 - 99)
		$this->fk_pheno_stage = trim((string) $this->fk_pheno_stage);
		if ($this->fk_pheno_stage === '0') {
			$this->fk_pheno_stage = '';
		}
		if ($this->fk_pheno_stage !== '' && !preg_match('/^[0-9]{1,2}$/', $this->fk_pheno_stage)) {
			$this->error = $langs->trans('ErrorOperationBbch');
			return -1;
		}
		if ($this->fk_pheno_stage === '') {
			$this->fk_pheno_stage = null;
		}
		// Organic status of the reproductive material: only on sowing and planting, copied from the product when empty
		if (!in_array((string) $this->fk_operation_type, self::$seedingTypes)) {
			$this->seed_status = null;
			$this->bdsb_ref = null;
			$this->bdsb_date = null;
		} else {
			if (!in_array((string) $this->seed_status, array('BIO', 'INCONV', 'NONBIO'))) {
				$this->seed_status = $this->productSeedStatus();
			}
			// The derogation is for non organic material only
			if ($this->seed_status != 'NONBIO') {
				$this->bdsb_ref = null;
				$this->bdsb_date = null;
			}
		}
		$isirrigation = ($this->fk_operation_type == self::TYPE_IRRIGATION);
		if (!$isirrigation) {
			// Irrigation data left by a change of type are not kept
			$this->irrigation_method = null;
			$this->water_volume = null;
			$this->irrigated_area = null;
			$this->fertigation = 0;
			$this->fk_treatment = null;
			return 1;
		}
		foreach (array('water_volume', 'irrigated_area') as $key) {
			if ($this->$key !== null && $this->$key !== '' && (float) $this->$key < 0) {
				$this->error = $langs->trans('ErrorValueMustBePositive', $langs->transnoentitiesnoconv($this->fields[$key]['label']));
				return -1;
			}
		}
		if (empty($this->fertigation)) {
			$this->fk_treatment = null;
		} elseif (!empty($this->fk_treatment)) {
			$sql = "SELECT t.kind, t.fk_soc, cp.fk_soc as cropplan_soc FROM ".$this->db->prefix()."dolitrace_treatment as t";
			$sql .= " LEFT JOIN ".$this->db->prefix()."dolitrace_cropplan as cp ON cp.rowid = ".((int) $this->fk_cropplan);
			$sql .= " WHERE t.rowid = ".((int) $this->fk_treatment);
			$resql = $this->db->query($sql);
			$obj = $resql ? $this->db->fetch_object($resql) : null;
			if (!$obj || (int) $obj->kind != 2 || (int) $obj->fk_soc != (int) $obj->cropplan_soc) {
				$this->error = $langs->trans('ErrorOperationFertigationRecord');
				return -1;
			}
		}
		return 1;
	}

	/**
	 * Irrigation with fertigation and no record of the register: a draft fertilization record of the plan is created
	 * and linked (dates, machine; product, dose and quantity when the product is a fertilizer of doliFarm). The user
	 * completes and validates it in the register.
	 *
	 * @param	User	$user	User
	 * @return	int				<0 if KO, 0 if nothing to do, id of the record if created
	 */
	public function createFertigationDraft(User $user)
	{
		global $langs;

		if ($this->fk_operation_type != self::TYPE_IRRIGATION || empty($this->fertigation) || !empty($this->fk_treatment)
			|| empty($this->fk_cropplan) || empty($this->id) || !$user->hasRight('dolitrace', 'dolitracetreatment', 'write')) {
			return 0;
		}
		dol_include_once('/dolitrace/class/dolitracetreatment.class.php');
		dol_include_once('/dolitrace/lib/dolitrace_treatment.lib.php');
		$langs->load('dolitrace@dolitrace');
		$plan = dolitraceTreatmentCropPlan($this->db, (int) $this->fk_cropplan);
		if (!$plan) {
			return 0;
		}
		$todate = static function ($value) {
			return (is_numeric($value) ? (int) $value : (int) dol_stringtotime((string) $value));
		};
		$record = new DoliTraceTreatment($this->db);
		$record->kind = DoliTraceTreatment::KIND_FERTILIZATION;
		$record->technical_type = DoliTraceTreatmentTarget::TYPE_PLOT;
		$record->fk_soc = (int) $plan->fk_soc;
		$record->fk_cropplan = (int) $plan->rowid;
		$record->date_start = $todate($this->date_op);
		$record->date_end = (!empty($this->date_op_end) ? $todate($this->date_op_end) : null);
		$record->fk_machine = ((int) $this->fk_machine > 0 ? (int) $this->fk_machine : null);
		$record->note_private = $langs->transnoentities('FertigationDraftNote', $this->ref);
		$record->status = DoliTraceTreatment::STATUS_DRAFT;
		if ($record->create($user) < 0) {
			setEventMessages($langs->trans('FertigationDraftFailed', $record->error), $record->errors, 'warnings');
			return -1;
		}

		// Product line: the fertilizer of doliFarm with the product of the irrigation, dose in the unit of the product
		if ((int) $this->fk_product > 0) {
			$fertilizer = null;
			$resql = $this->db->query("SELECT rowid, label, registration_number, n_content, p2o5_content, k2o_content FROM ".$this->db->prefix()."dolifarm_fertilizer WHERE fk_product = ".((int) $this->fk_product)." AND entity IN (".getEntity('dolifarmfertilizer').")".$this->db->plimit(1));
			if ($resql) {
				$fertilizer = $this->db->fetch_object($resql);
				$this->db->free($resql);
			}
			$unit = null;
			if ($fertilizer) {
				require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
				$prod = new Product($this->db);
				$short = ($prod->fetch((int) $this->fk_product) > 0 && $prod->fk_unit > 0 ? strtolower((string) $prod->getLabelOfUnit('short', $langs, 1)) : 'kg');
				foreach (dolitraceTreatmentDoseUnits($this->db, DoliTraceTreatment::KIND_FERTILIZATION, DoliTraceTreatmentTarget::TYPE_PLOT) as $candidate) {
					if ($candidate->basis == 'HA' && strtolower((string) $candidate->qty_unit) == $short && (float) $candidate->factor == 1) {
						$unit = $candidate;
						break;
					}
				}
			}
			$area = (float) $this->area_ha;
			$dose = ((float) $this->water_vol_ha > 0 ? (float) $this->water_vol_ha : ($area > 0 && (float) $this->qty_used > 0 ? (float) $this->qty_used / $area : 0));
			if ($fertilizer && $unit && $dose > 0) {
				$line = new DoliTraceTreatmentProduct($this->db);
				$line->fk_treatment = $record->id;
				$line->rang = 1;
				$line->fk_product = (int) $this->fk_product;
				$line->product_label = $fertilizer->label;
				$line->fk_fertilizer = (int) $fertilizer->rowid;
				$line->reg_number = $fertilizer->registration_number;
				$line->n_content = $fertilizer->n_content;
				$line->p2o5_content = $fertilizer->p2o5_content;
				$line->k2o_content = $fertilizer->k2o_content;
				$line->dose = price2num($dose, 'MS');
				$line->fk_dose_unit = (int) $unit->rowid;
				$line->dose_unit_label = $unit->label;
				$line->qty_unit = $unit->qty_unit;
				$line->qty_auto = ((float) $this->qty_used > 0 ? 0 : 1);
				$line->qty_total = ((float) $this->qty_used > 0 ? (float) $this->qty_used : null);
				$line->batch = (string) $this->batch_input;
				$line->stock_status = DoliTraceTreatmentProduct::STOCK_NONE;
				if ($line->create($user) < 0 || $record->fetchLines() < 0 || $record->updateAutoQuantities($user) < 0) {
					dol_syslog(__METHOD__.' product line: '.$line->error.$record->error, LOG_ERR);
				}
			}
		}

		$this->db->query("UPDATE ".$this->db->prefix().$this->table_element." SET fk_treatment = ".((int) $record->id)." WHERE rowid = ".((int) $this->id));
		$this->fk_treatment = (int) $record->id;
		setEventMessages($langs->trans('FertigationDraftCreated', $record->getNomUrl(1)), null, 'mesgs');
		return (int) $record->id;
	}

	/**
	 * Organic status of the reproductive material from the product (extrafield of doliFarm)
	 *
	 * @return	string|null		BIO, INCONV, NONBIO, null when not set
	 */
	private function productSeedStatus()
	{
		if (!($this->fk_product > 0)) {
			return null;
		}
		$sql = "SELECT dolifarm_seed_status FROM ".$this->db->prefix()."product_extrafields WHERE fk_object = ".((int) $this->fk_product);
		$resql = $this->db->query($sql);
		if (!$resql) {
			// The extrafield is created by the activation of doliFarm: not there yet on older installations
			return null;
		}
		$obj = $this->db->fetch_object($resql);
		$this->db->free($resql);
		return ($obj && in_array((string) $obj->dolifarm_seed_status, array('BIO', 'INCONV', 'NONBIO')) ? (string) $obj->dolifarm_seed_status : null);
	}

	/**
	 * Warnings of the organic production on a sowing or planting (they do not block the saving)
	 *
	 * On a plot in conversion or organic at the date of the operation (Reg. EU 2018/848, annex II part I point 1.8;
	 * DM 15130/2017): the status of the material must be given, and non organic material needs a derogation of the BDSB.
	 *
	 * @return	string[]	Warnings, translated
	 */
	public function getOrganicWarnings()
	{
		global $langs;

		$warnings = array();
		if (!in_array((string) $this->fk_operation_type, self::$seedingTypes) || empty($this->fk_cropplan) || empty($this->date_op)
			|| !dol_include_once('/dolifarm/lib/dolifarm_bio.lib.php') || !function_exists('dolifarmBioStatusAt')) {
			return $warnings;
		}
		$langs->loadLangs(array('dolitrace@dolitrace', 'dolifarm@dolifarm'));
		$sql = "SELECT cp.fk_plot, p.ref FROM ".$this->db->prefix()."dolitrace_cropplan as cp";
		$sql .= " INNER JOIN ".$this->db->prefix()."dolifarm_plot as p ON p.rowid = cp.fk_plot";
		$sql .= " WHERE cp.rowid = ".((int) $this->fk_cropplan);
		$resql = $this->db->query($sql);
		$plot = $resql ? $this->db->fetch_object($resql) : null;
		if (!$plot) {
			return $warnings;
		}
		$date = (is_numeric($this->date_op) ? (int) $this->date_op : dol_stringtotime($this->date_op));
		$status = dolifarmBioStatusAt($this->db, (int) $plot->fk_plot, $date);
		if (!dolifarmBioIsOrganic($status)) {
			return $warnings;
		}
		if ((string) $this->seed_status === '') {
			$warnings[] = $langs->transnoentities('WarningOperationSeedStatusMissing', $plot->ref);
		} elseif ($this->seed_status == 'NONBIO' && trim((string) $this->bdsb_ref) === '') {
			$warnings[] = $langs->transnoentities('WarningOperationSeedNoDerogation', $plot->ref);
		}
		return $warnings;
	}

	/**
	 * Delete object in database
	 *
	 * @param	User		$user		User that deletes
	 * @param	int<0,1> 	$notrigger	0=launch triggers, 1=disable triggers
	 * @return	int<-1,1>				Return integer <0 if KO, >0 if OK
	 */
	public function delete(User $user, $notrigger = 0)
	{
		// Registers frozen by a closed inspection of the organic control body
		if (dolitraceFrozenCheck($this) < 0) {
			return -1;
		}
		$plans = dolitraceRecordCropPlans($this->db, $this->element, (int) $this->id);
		$result = $this->deleteCommon($user, $notrigger);
		if ($result > 0) {
			// The seed taken out goes back to the warehouse
			$this->reverseStock($user);
			// Costs of the plan without the operation (the trigger runs before the deletion)
			dolitraceSyncRecordCosts($this->db, $this->element, (int) $this->id, $plans);
		}
		return $result;
	}

	/**
	 *  Delete a line of object in database
	 *
	 *	@param	User		$user		User that delete
	 *  @param	int			$idline		Id of line to delete
	 *  @param	int<0,1>	$notrigger	0=launch triggers after, 1=disable triggers
	 *  @return	int<-2,1>				>0 if OK, <0 if KO
	 */
	public function deleteLine(User $user, $idline, $notrigger = 0)
	{
		if ($this->status < 0) {
			$this->error = 'ErrorDeleteLineNotAllowedByObjectStatus';
			return -2;
		}

		return $this->deleteLineCommon($user, $idline, $notrigger);
	}


	/**
	 *	Validate object
	 *
	 *	@param	User		$user		User making status change
	 *  @param	int<0,1>	$notrigger	1=Does not execute triggers, 0= execute triggers
	 *	@return	int<-1,1>				Return integer <=0 if OK, 0=Nothing done, >0 if KO
	 */
	public function validate($user, $notrigger = 0)
	{
		// Registers frozen by a closed inspection of the organic control body
		if (dolitraceFrozenCheck($this) < 0) {
			return -1;
		}
		global $conf;

		require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

		$error = 0;

		// Protection
		if ($this->status == self::STATUS_VALIDATED) {
			dol_syslog(get_class($this)."::validate action abandoned: already validated", LOG_WARNING);
			return 0;
		}

		/* if (! ((!getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('dolitrace', 'dolitraceoperation', 'write'))
		 || (getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('dolitrace', 'dolitraceoperation_advance', 'validate')))
		 {
		 $this->error='NotEnoughPermissions';
		 dol_syslog(get_class($this)."::valid ".$this->error, LOG_ERR);
		 return -1;
		 }*/

		$now = dol_now();

		$this->db->begin();

		// Define new ref
		if (preg_match('/^[\(]?PROV/i', $this->ref) || empty($this->ref)) { // empty should not happened, but when it occurs, the test save life
			$num = $this->getNextNumRef();
		} else {
			$num = (string) $this->ref;
		}
		$this->newref = $num;

		if (!empty($num)) {
			// Validate
			$sql = "UPDATE ".$this->db->prefix().$this->table_element;
			$sql .= " SET ";
			if (!empty($this->fields['ref'])) {
				$sql .= " ref = '".$this->db->escape($num)."',";
			}
			$sql .= " status = ".self::STATUS_VALIDATED;
			// Weather conditions of the plot copied from doliField when not typed
			if (trim((string) $this->weather_cond) === '') {
				$weather = dolitraceWeatherText(dolitraceWeatherConditions($this->db, (int) $this->fk_cropplan, (int) $this->date_op, (int) $this->date_op_end), 128);
				if ($weather !== '') {
					$this->weather_cond = $weather;
					$sql .= ", weather_cond = '".$this->db->escape($weather)."'";
				}
			}
			// Date and user of the validation (the table has date_valid, not date_validation)
			$sql .= ", date_valid = '".$this->db->idate($now)."', fk_user_valid = ".((int) $user->id);
			$this->date_valid = $now;
			$this->fk_user_valid = (int) $user->id;
			$sql .= " WHERE rowid = ".((int) $this->id);

			dol_syslog(get_class($this)."::validate()", LOG_DEBUG);
			$resql = $this->db->query($sql);
			if (!$resql) {
				dol_print_error($this->db);
				$this->error = $this->db->lasterror();
				$error++;
			}

			if (!$error && !$notrigger) {
				// Call trigger
				$result = $this->call_trigger('DOLITRACE_OPERATION_VALIDATE', $user);
				if ($result < 0) {
					$error++;
				}
				// End call triggers
			}
		}

		if (!$error) {
			$this->oldref = $this->ref;

			// Rename directory if dir was a temporary ref
			if (preg_match('/^[\(]?PROV/i', $this->ref)) {
				// Now we rename also files into index
				$sql = 'UPDATE '.$this->db->prefix()."ecm_files set filename = CONCAT('".$this->db->escape($this->newref)."', SUBSTR(filename, ".(strlen($this->ref) + 1).")), filepath = CONCAT(SUBSTR(filepath, 1, LENGTH(filepath) - ".strlen($this->ref)."), '".$this->db->escape($this->newref)."')";
				$sql .= " WHERE filename LIKE '".$this->db->escape($this->ref)."%' AND filepath IN ('dolitrace/dolitraceoperation/".$this->db->escape($this->ref)."', 'dolitraceoperation/".$this->db->escape($this->ref)."') and entity = ".$conf->entity;
				$resql = $this->db->query($sql);
				if (!$resql) {
					$error++;
					$this->error = $this->db->lasterror();
				}
				$sql = 'UPDATE '.$this->db->prefix()."ecm_files set filepath = CONCAT(SUBSTR(filepath, 1, LENGTH(filepath) - ".strlen($this->ref)."), '".$this->db->escape($this->newref)."')";
				$sql .= " WHERE filepath IN ('dolitrace/dolitraceoperation/".$this->db->escape($this->ref)."', 'dolitraceoperation/".$this->db->escape($this->ref)."') and entity = ".$conf->entity;
				$resql = $this->db->query($sql);
				if (!$resql) {
					$error++;
					$this->error = $this->db->lasterror();
				}

				// We rename directory ($this->ref = old ref, $num = new ref) in order not to lose the attachments
				$oldref = dol_sanitizeFileName($this->ref);
				$newref = dol_sanitizeFileName($num);
				$dirsource = $conf->dolitrace->dir_output.'/dolitraceoperation/'.$oldref;
				$dirdest = $conf->dolitrace->dir_output.'/dolitraceoperation/'.$newref;
				if (!$error && file_exists($dirsource)) {
					dol_syslog(get_class($this)."::validate() rename dir ".$dirsource." into ".$dirdest);

					if (@rename($dirsource, $dirdest)) {
						dol_syslog("Rename ok");
						// Rename docs starting with $oldref with $newref
						$listoffiles = dol_dir_list($conf->dolitrace->dir_output.'/dolitraceoperation/'.$newref, 'files', 1, '^'.preg_quote($oldref, '/'));
						foreach ($listoffiles as $fileentry) {
							$dirsource = $fileentry['name'];
							$dirdest = preg_replace('/^'.preg_quote($oldref, '/').'/', $newref, $dirsource);
							$dirsource = $fileentry['path'].'/'.$dirsource;
							$dirdest = $fileentry['path'].'/'.$dirdest;
							@rename($dirsource, $dirdest);
						}
					}
				}
			}
		}

		// Set new ref and current status
		if (!$error) {
			$this->ref = $num;
			$this->status = self::STATUS_VALIDATED;
		}

		if (!$error) {
			$this->db->commit();
			$this->moveStock($user);
			return 1;
		} else {
			$this->db->rollback();
			return -1;
		}
	}


	/**
	 *	Set draft status
	 *
	 *	@param	User		$user		Object user that modify
	 *  @param	int<0,1>	$notrigger	1=Does not execute triggers, 0=Execute triggers
	 *	@return	int<0,1>				Return integer <0 if KO, >0 if OK
	 */
	public function setDraft($user, $notrigger = 0)
	{
		// Registers frozen by a closed inspection of the organic control body
		if (dolitraceFrozenCheck($this) < 0) {
			return -1;
		}
		// Protection
		if ($this->status <= self::STATUS_DRAFT) {
			return 0;
		}

		/* if (! ((!getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('dolitrace','write'))
		 || (getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('dolitrace','dolitrace_advance','validate'))))
		 {
		 $this->error='Permission denied';
		 return -1;
		 }*/

		$result = $this->setStatusCommon($user, self::STATUS_DRAFT, $notrigger, 'DOLITRACE_OPERATION_UNVALIDATE');
		if ($result > 0) {
			$this->reverseStock($user);
		}
		return $result;
	}

	/**
	 *	Set cancel status
	 *
	 *	@param	User		$user		Object user that modify
	 *  @param	int<0,1>	$notrigger	1=Does not execute triggers, 0=Execute triggers
	 *	@return	int<-1,1>				Return integer <0 if KO, 0=Nothing done, >0 if OK
	 */
	public function cancel($user, $notrigger = 0)
	{
		// Registers frozen by a closed inspection of the organic control body
		if (dolitraceFrozenCheck($this) < 0) {
			return -1;
		}
		// Protection
		if ($this->status != self::STATUS_VALIDATED) {
			return 0;
		}

		/* if (! ((!getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('dolitrace','write'))
		 || (getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('dolitrace','dolitrace_advance','validate'))))
		 {
		 $this->error='Permission denied';
		 return -1;
		 }*/

		$result = $this->setStatusCommon($user, self::STATUS_CANCELED, $notrigger, 'DOLITRACE_OPERATION_CANCEL');
		if ($result > 0) {
			$this->reverseStock($user);
		}
		return $result;
	}

	/**
	 *	Set back to validated status
	 *
	 *	@param	User		$user			Object user that modify
	 *  @param	int<0,1>	$notrigger		1=Does not execute triggers, 0=Execute triggers
	 *	@return	int<-1,1>					Return integer <0 if KO, 0=Nothing done, >0 if OK
	 */
	public function reopen($user, $notrigger = 0)
	{
		// Registers frozen by a closed inspection of the organic control body
		if (dolitraceFrozenCheck($this) < 0) {
			return -1;
		}
		// Protection
		if ($this->status == self::STATUS_VALIDATED) {
			return 0;
		}

		/*if (! ((!getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('dolitrace','write'))
		 || (getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('dolitrace','dolitrace_advance','validate'))))
		 {
		 $this->error='Permission denied';
		 return -1;
		 }*/

		$result = $this->setStatusCommon($user, self::STATUS_VALIDATED, $notrigger, 'DOLITRACE_OPERATION_REOPEN');
		if ($result > 0) {
			$this->moveStock($user);
		}
		return $result;
	}

	/**
	 * getTooltipContentArray
	 *
	 * @param	array<string,string> 	$params 	Params to construct tooltip data
	 * @since 	v18
	 * @return	array{optimize?:string,picto?:string,ref?:string}
	 */
	public function getTooltipContentArray($params)
	{
		global $langs;

		$datas = [];

		if (getDolGlobalInt('MAIN_OPTIMIZEFORTEXTBROWSER')) {
			return ['optimize' => $langs->trans("ShowDoliTraceOperation")];
		}
		$datas['picto'] = img_picto('', $this->picto).' <u>'.$langs->trans("DoliTraceOperation").'</u>';
		if (isset($this->status)) {
			$datas['picto'] .= ' '.$this->getLibStatut(5);
		}
		if (property_exists($this, 'ref')) {
			$datas['ref'] = '<br><b>'.$langs->trans('Ref').':</b> '.dolitraceRefHtml((string) $this->ref);
		}
		if (property_exists($this, 'label')) {
			$datas['label'] = '<br>'.$langs->trans('Label').':</b> '.$this->label;
		}

		return $datas;
	}

	/**
	 *  Return a link to the object card (with optionally the picto)
	 *
	 *  @param	int     $withpicto                  Include picto in link (0=No picto, 1=Include picto into link, 2=Only picto)
	 *  @param	string  $option                     On what the link point to ('nolink', ...)
	 *  @param	int     $notooltip                  1=Disable tooltip
	 *  @param	string  $morecss                    Add more css on link
	 *  @param	int     $save_lastsearch_value      -1=Auto, 0=No save of lastsearch_values when clicking, 1=Save lastsearch_values whenclicking
	 *  @return	string                              String with URL
	 */
	public function getNomUrl($withpicto = 0, $option = '', $notooltip = 0, $morecss = '', $save_lastsearch_value = -1)
	{
		global $conf, $langs, $hookmanager;

		if (!empty($conf->dol_no_mouse_hover)) {
			$notooltip = 1; // Force disable tooltips
		}

		$result = '';
		$params = [
			'id' => (string) $this->id,
			'objecttype' => $this->element.($this->module ? '@'.$this->module : ''),
			'option' => $option,
		];
		$classfortooltip = 'classfortooltip';
		$dataparams = '';
		if (getDolGlobalInt('MAIN_ENABLE_AJAX_TOOLTIP')) {
			$classfortooltip = 'classforajaxtooltip';
			$dataparams = ' data-params="'.dol_escape_htmltag(json_encode($params)).'"';
			$label = '';
		} else {
			$label = implode($this->getTooltipContentArray($params));
		}

		$baseurl = dol_buildpath('/dolitrace/dolitraceoperation_card.php', 1);
		$query = ['id' => $this->id];
		if ($option !== 'nolink') {
			// Add param to save lastsearch_values or not
			$add_save_lastsearch_values = ($save_lastsearch_value == 1 ? 1 : 0);
			if ($save_lastsearch_value == -1 && isset($_SERVER["PHP_SELF"]) && preg_match('/list\.php/', $_SERVER["PHP_SELF"])) {
				$add_save_lastsearch_values = 1;
			}
			if ($add_save_lastsearch_values) {
				$query = array_merge($query, ['save_lastsearch_values' => 1]);
			}
		}
		$url = dolBuildUrl($baseurl, $query);

		$linkclose = '';
		if (empty($notooltip)) {
			if (getDolGlobalInt('MAIN_OPTIMIZEFORTEXTBROWSER')) {
				$label = $langs->trans("ShowDoliTraceOperation");
				$linkclose .= ' alt="'.dolPrintHTMLForAttribute($label).'"';
			}
			$linkclose .= ($label ? ' title="'.dolPrintHTMLForAttribute($label).'"' : ' title="tocomplete"');
			$linkclose .= $dataparams.' class="'.$classfortooltip.($morecss ? ' '.$morecss : '').'"';
		} else {
			$linkclose = ($morecss ? ' class="'.$morecss.'"' : '');
		}

		if ($option == 'nolink') {
			$linkstart = '<span';
		} else {
			$linkstart = '<a href="'.$url.'"';
		}
		$linkstart .= $linkclose.'>';
		if ($option == 'nolink') {
			$linkend = '</span>';
		} else {
			$linkend = '</a>';
		}

		$result .= $linkstart;

		if (empty($this->showphoto_on_popup)) {
			if ($withpicto) {
				$result .= img_object(($notooltip ? '' : $label), ($this->picto ? $this->picto : 'generic'), (($withpicto != 2) ? 'class="paddingright"' : ''), 0, 0, $notooltip ? 0 : 1);
			}
		} else {
			if ($withpicto) {
				require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

				list($class, $module) = explode('@', $this->picto);
				$upload_dir = $conf->$module->multidir_output[$conf->entity]."/$class/".dol_sanitizeFileName($this->ref);
				$filearray = dol_dir_list($upload_dir, "files");
				$filename = $filearray[0]['name'];
				if (!empty($filename)) {
					$pospoint = strpos($filearray[0]['name'], '.');

					$pathtophoto = $class.'/'.$this->ref.'/thumbs/'.substr($filename, 0, $pospoint).'_mini'.substr($filename, $pospoint);
					if (!getDolGlobalString(strtoupper($module.'_'.$class).'_FORMATLISTPHOTOSASUSERS')) {
						$result .= '<div class="floatleft inline-block valignmiddle divphotoref"><div class="photoref"><img class="photo'.$module.'" alt="No photo" border="0" src="'.DOL_URL_ROOT.'/viewimage.php?modulepart='.$module.'&entity='.$conf->entity.'&file='.urlencode($pathtophoto).'"></div></div>';
					} else {
						$result .= '<div class="floatleft inline-block valignmiddle divphotoref"><img class="photouserphoto userphoto" alt="No photo" border="0" src="'.DOL_URL_ROOT.'/viewimage.php?modulepart='.$module.'&entity='.$conf->entity.'&file='.urlencode($pathtophoto).'"></div>';
					}

					$result .= '</div>';
				} else {
					$result .= img_object(($notooltip ? '' : $label), ($this->picto ? $this->picto : 'generic'), ($notooltip ? (($withpicto != 2) ? 'class="paddingright"' : '') : 'class="'.(($withpicto != 2) ? 'paddingright ' : '').'"'), 0, 0, $notooltip ? 0 : 1);
				}
			}
		}

		if ($withpicto != 2) {
			$result .= dolitraceRefHtml((string) $this->ref);
		}

		$result .= $linkend;
		// Link shown in the cards (showOutputField() uses 3): the label after the reference
		if ($withpicto == 3 && !empty($this->label) && $this->label != $this->ref) {
			$result .= ' - '.dol_escape_htmltag((string) $this->label);
		}
		//if ($withpicto != 2) $result.=(($addlabel && $this->label) ? $sep . dol_trunc($this->label, ($addlabel > 1 ? $addlabel : 0)) : '');

		global $action, $hookmanager;
		$hookmanager->initHooks(array($this->element.'dao'));
		$parameters = array('id' => $this->id, 'getnomurl' => &$result);
		$reshook = $hookmanager->executeHooks('getNomUrl', $parameters, $this, $action); // Note that $action and $object may have been modified by some hooks
		if ($reshook > 0) {
			$result = $hookmanager->resPrint;
		} else {
			$result .= $hookmanager->resPrint;
		}

		return $result;
	}

	/**
	 *	Return a thumb for kanban views
	 *
	 *	@param	string	    			$option		Where point the link (0=> main card, 1,2 => shipment, 'nolink'=>No link)
	 *  @param	?array<string,mixed>	$arraydata	Array of data
	 *  @return	string								HTML Code for Kanban thumb.
	 */
	public function getKanbanView($option = '', $arraydata = null)
	{
		global $conf, $langs;

		$selected = (empty($arraydata['selected']) ? 0 : $arraydata['selected']);

		$return = '<div class="box-flex-item box-flex-grow-zero">';
		$return .= '<div class="info-box info-box-sm">';
		$return .= '<span class="info-box-icon bg-infobox-action">';
		$return .= img_picto('', $this->picto);
		$return .= '</span>';
		$return .= '<div class="info-box-content">';
		$return .= '<span class="info-box-ref inline-block tdoverflowmax150 valignmiddle">'.(method_exists($this, 'getNomUrl') ? $this->getNomUrl() : $this->ref).'</span>';
		if ($selected >= 0) {
			$return .= '<input id="cb'.$this->id.'" class="flat checkforselect fright" type="checkbox" name="toselect[]" value="'.$this->id.'"'.($selected ? ' checked="checked"' : '').'>';
		}
		if (property_exists($this, 'label')) {
			$return .= ' <div class="inline-block opacitymedium valignmiddle tdoverflowmax100">'.$this->label.'</div>';
		}
		if (property_exists($this, 'thirdparty') && is_object($this->thirdparty)) {
			$return .= '<br><div class="info-box-ref tdoverflowmax150">'.$this->thirdparty->getNomUrl(1).'</div>';
		}
		if (property_exists($this, 'amount')) {
			$return .= '<br>';
			$return .= '<span class="info-box-label amount">'.price($this->amount, 0, $langs, 1, -1, -1, $conf->currency).'</span>';
		}
		if (method_exists($this, 'getLibStatut')) {
			$return .= '<br><div class="info-box-status">'.$this->getLibStatut(3).'</div>';
		}
		$return .= '</div>';
		$return .= '</div>';
		$return .= '</div>';

		return $return;
	}

	/**
	 *  Return the label of the status
	 *
	 *  @param	int<0,6>	$mode          0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 *  @return	string 			       Label of status
	 */
	public function getLabelStatus($mode = 0)
	{
		return $this->LibStatut($this->status, $mode);
	}

	/**
	 *  Return the label of the status
	 *
	 *  @param	int<0,6>	$mode	0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 *  @return	string				Label of status
	 */
	public function getLibStatut($mode = 0)
	{
		return $this->LibStatut($this->status, $mode);
	}

	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	/**
	 *  Return the label of a given status
	 *
	 *  @param	int			$status		Id status
	 *  @param	int<0,6>	$mode		0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 *  @return	string					Label of status
	 */
	public function LibStatut($status, $mode = 0)
	{
		// phpcs:enable
		if (is_null($status)) {
			return '';
		}

		$paramsBadge = array('badgeParams' => array('attr' => array(
			'data-status-element' => $this->element,
			'data-status' => (int) $status
		)));


		if (empty($this->labelStatus) || empty($this->labelStatusShort)) {
			global $langs;
			//$langs->load("dolitrace@dolitrace");
			$this->labelStatus[self::STATUS_DRAFT] = $langs->transnoentitiesnoconv('Draft');
			$this->labelStatus[self::STATUS_VALIDATED] = $langs->transnoentitiesnoconv('Validated');
			$this->labelStatus[self::STATUS_CANCELED] = $langs->transnoentitiesnoconv('Canceled');
			$this->labelStatusShort[self::STATUS_DRAFT] = $langs->transnoentitiesnoconv('Draft');
			$this->labelStatusShort[self::STATUS_VALIDATED] = $langs->transnoentitiesnoconv('Validated');
			$this->labelStatusShort[self::STATUS_CANCELED] = $langs->transnoentitiesnoconv('Canceled');
		}

		// Same colours as the register of treatments and fertilizations (plan A+, step 4)
		$statusType = 'status'.$status;
		if ($status == self::STATUS_VALIDATED) {
			$statusType = 'status4';
		} elseif ($status == self::STATUS_CANCELED) {
			$statusType = 'status9';
		}

		return dolGetStatus($this->labelStatus[$status], $this->labelStatusShort[$status], '', $statusType, $mode, '', $paramsBadge);
	}

	/**
	 *	Load the info information in the object
	 *
	 *	@param	int		$id       Id of object
	 *	@return	void
	 */
	public function info($id)
	{
		// The table of the operations has the columns datec and date_valid (not date_creation and date_validation)
		$sql = "SELECT t.rowid, t.datec, t.fk_user_creat, t.fk_user_modif";
		if (!empty($this->isextrafieldmanaged) && $this->isextrafieldmanaged == 1) {
			$sql .= ", GREATEST(t.tms, te.tms) as datem";
		} else {
			$sql .= ", t.tms as datem";
		}
		if (!empty($this->fields['date_valid'])) {
			$sql .= ", t.date_valid as datev";
		}
		if (!empty($this->fields['fk_user_creat'])) {
			$sql .= ", t.fk_user_creat";
		}
		if (!empty($this->fields['fk_user_modif'])) {
			$sql .= ", t.fk_user_modif";
		}
		if (!empty($this->fields['fk_user_valid'])) {
			$sql .= ", t.fk_user_valid";
		}
		$sql .= " FROM ".$this->db->prefix().$this->table_element." as t";
		if (!empty($this->isextrafieldmanaged) && $this->isextrafieldmanaged == 1) {
			$sql .= " LEFT JOIN ".$this->db->prefix().$this->table_element."_extrafields as te ON te.fk_object = t.rowid";
		}
		$sql .= " WHERE t.rowid = ".((int) $id);

		$result = $this->db->query($sql);
		if ($result) {
			if ($this->db->num_rows($result)) {
				$obj = $this->db->fetch_object($result);

				$this->id = $obj->rowid;

				if (!empty($this->fields['fk_user_creat'])) {
					$this->user_creation_id = $obj->fk_user_creat;
				}
				if (!empty($this->fields['fk_user_modif'])) {
					$this->user_modification_id = $obj->fk_user_modif;
				}
				if (!empty($this->fields['fk_user_valid'])) {
					$this->user_validation_id = $obj->fk_user_valid;
				}
				$this->date_creation = $this->db->jdate($obj->datec);
				$this->date_modification = empty($obj->datem) ? '' : $this->db->jdate($obj->datem);
				if (!empty($obj->datev)) {
					$this->date_validation = empty($obj->datev) ? '' : $this->db->jdate($obj->datev);
				}
			}

			$this->db->free($result);
		} else {
			dol_print_error($this->db);
		}
	}

	/**
	 * Initialize object with example values
	 * Id must be 0 if object instance is a specimen
	 *
	 * @return	int
	 */
	public function initAsSpecimen()
	{
		// Set here init that are not commonf fields
		// $this->property1 = ...
		// $this->property2 = ...

		return $this->initAsSpecimenCommon();
	}

	/**
	 * 	Create an array of lines
	 *
	 * 	@return	CommonObjectLine[]|int		array of lines if OK, <0 if KO
	 */
	public function getLinesArray()
	{
		$this->lines = array();

		$objectline = new DoliTraceOperationLine($this->db);
		$result = $objectline->fetchAll('ASC', 'position', 0, 0, '(fk_dolitraceoperation:=:'.((int) $this->id).')');

		if (is_numeric($result)) {
			$this->setErrorsFromObject($objectline);
			return $result;
		} else {
			$this->lines = $result;
			return $this->lines;
		}
	}

	/**
	 *  Returns the reference to the following non used object depending on the active numbering module.
	 *
	 *  @return	string      		Object free reference
	 */
	public function getNextNumRef()
	{
		global $langs, $conf;
		$langs->load("dolitrace@dolitrace");

		if (!getDolGlobalString('DOLITRACE_OPERATION_ADDON')) {
			$conf->global->DOLITRACE_OPERATION_ADDON = 'mod_dolitraceoperation_standard';
		}

		if (getDolGlobalString('DOLITRACE_OPERATION_ADDON')) {
			$mybool = false;

			$file = getDolGlobalString('DOLITRACE_OPERATION_ADDON').".php";
			$classname = getDolGlobalString('DOLITRACE_OPERATION_ADDON');

			// Include file with class
			$dirmodels = array_merge(array('/'), (array) $conf->modules_parts['models']);
			foreach ($dirmodels as $reldir) {
				$dir = dol_buildpath($reldir."core/modules/dolitrace/");

				// Load file with numbering class (if found)
				$mybool = $mybool || @include_once $dir.$file;
			}

			if (!$mybool) {
				dol_print_error(null, "Failed to include file ".$file);
				return '';
			}

			if (class_exists($classname)) {
				$obj = new $classname();
				'@phan-var-force ModeleNumRefDoliTraceOperation $obj';
				$numref = $obj->getNextValue($this);

				if ($numref != '' && $numref != '-1') {
					return $numref;
				} else {
					$this->error = $obj->error;
					//dol_print_error($this->db,get_class($this)."::getNextNumRef ".$obj->error);
					return "";
				}
			} else {
				print $langs->trans("Error")." ".$langs->trans("ClassNotFound").' '.$classname;
				return "";
			}
		} else {
			print $langs->trans("ErrorNumberingModuleNotSetup", $this->element);
			return "";
		}
	}

	/**
	 *  Create a document onto disk according to template module.
	 *
	 *  @param	string		$modele			Force template to use ('' to not force)
	 *  @param	Translate	$outputlangs	object lang a utiliser pour traduction
	 *  @param	int<0,1>	$hidedetails    Hide details of lines
	 *  @param	int<0,1>	$hidedesc       Hide description
	 *  @param	int<0,1>	$hideref        Hide ref
	 *  @param	?array<string,string>  $moreparams     Array to provide more information
	 *  @return	int         				0 if KO, 1 if OK
	 */
	public function generateDocument($modele, $outputlangs, $hidedetails = 0, $hidedesc = 0, $hideref = 0, $moreparams = null)
	{
		global $langs;

		$result = 0;
		$includedocgeneration = 1;

		$langs->load("dolitrace@dolitrace");

		if (!dol_strlen($modele)) {
			if (!empty($this->model_pdf)) {
				$modele = $this->model_pdf;
			} else {
				$modele = getDolGlobalString('OPERATION_ADDON_PDF', 'scheda_dolitraceoperation');
			}
		}

		$modelpath = "core/modules/dolitrace/doc/";

		if ($includedocgeneration && !empty($modele)) {
			$result = $this->commonGenerateDocument($modelpath, $modele, $outputlangs, $hidedetails, $hidedesc, $hideref, $moreparams);
		}

		return $result;
	}

	/**
	 * Return validation test result for a field.
	 * Need MAIN_ACTIVATE_VALIDATION_RESULT to be called.
	 *
	 * @param   array<string,array{type:string,label:string,enabled:int<0,2>|string,position:int,notnull?:int,visible:int<-2,5>|string,noteditable?:int<0,1>,default?:int<0,1>|string,index?:int,foreignkey?:string,searchall?:int<0,1>,isameasure?:int<0,1>,css?:string,csslist?:string,help?:string,showoncombobox?:int<0,2>,disabled?:int<0,1>,arrayofkeyval?:array<int|string,string>,comment?:string,validate?:int<0,1>}>  $fields Array of properties of field to show
	 * @param	string  $fieldKey            Key of attribute
	 * @param	string  $fieldValue          value of attribute
	 * @return	bool 						Return false if fail, true on success, set $this->error for error message
	 */
	public function validateField($fields, $fieldKey, $fieldValue)
	{
		// Add your own validation rules here.
		// ...

		return parent::validateField($fields, $fieldKey, $fieldValue);
	}

	/**
	 * Action executed by scheduler
	 * CAN BE A CRON TASK. In such a case, parameters come from the schedule job setup field 'Parameters'
	 * Use public function doScheduledJob($param1, $param2, ...) to get parameters
	 *
	 * @return	int			0 if OK, <>0 if KO (this function is used also by cron so only 0 is OK)
	 */
	public function doScheduledJob()
	{
		//global $conf, $langs;

		//$conf->global->SYSLOG_FILE = 'DOL_DATA_ROOT/dolibarr_mydedicatedlogfile.log';

		$error = 0;
		$this->output = '';
		$this->error = '';

		dol_syslog(__METHOD__." start", LOG_INFO);

		$now = dol_now();

		$this->db->begin();

		// ...

		$this->db->commit();

		dol_syslog(__METHOD__." end", LOG_INFO);

		return $error;
	}
}


require_once DOL_DOCUMENT_ROOT.'/core/class/commonobjectline.class.php';

/**
 * Class DoliTraceOperationLine. You can also remove this and generate a CRUD class for lines objects.
 */
class DoliTraceOperationLine extends CommonObjectLine
{
	// To complete with content of an object DoliTraceOperationLine
	// We should have a field rowid, fk_dolitraceoperation and position

	/**
	 * To overload
	 * @see CommonObjectLine
	 */
	public $parent_element = '';		// Example: '' or 'dolitraceoperation'

	/**
	 * To overload
	 * @see CommonObjectLine
	 */
	public $fk_parent_attribute = '';	// Example: '' or 'fk_dolitraceoperation'

	/**
	 * @var int<0,1>	Does object support extrafields ? 0=No, 1=Yes
	 */
	public $isextrafieldmanaged = 0;

	/**
	 * @var int<0,1>|string|null  	Does this object support multicompany module ?
	 * 								0=No test on entity, 1=Test with field entity in local table, 'field@table'=Test entity into the field@table (example 'fk_soc@societe')
	 */
	public $ismultientitymanaged = 0;


	/**
	 * Constructor
	 *
	 * @param	DoliDB $db Database handler
	 */
	public function __construct(DoliDB $db)
	{
		$this->db = $db;
	}
}
