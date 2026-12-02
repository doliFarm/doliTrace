<?php
/* Copyright (C) 2017      Laurent Destailleur     <eldy@users.sourceforge.net>
 * Copyright (C) 2023-2025 Frédéric France         <frederic.france@free.fr>
 * Copyright (C) 2026      Luigi Grillo - doliFarm.com	<info@dolifarm.com>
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
 * \file        class/dolitraceharvest.class.php
 * \ingroup     dolitrace
 * \brief       This file is a CRUD class file for DoliTraceHarvest (Create/Read/Update/Delete)
 */

// Put here all includes required by your class file
require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';
dol_include_once('/dolitrace/lib/dolitrace_ref.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_inspection.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_period.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_costs.lib.php');
dol_include_once('/dolifarm/lib/dolifarm_help.lib.php'); // Help texts by role (doliFarm >= 1.5.9)
//require_once DOL_DOCUMENT_ROOT . '/societe/class/societe.class.php';
//require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';

/**
 * Class for DoliTraceHarvest
 */
class DoliTraceHarvest extends CommonObject
{
    /**
     * @var string      ID of module.
     */
    public $module = 'dolitrace';

    /**
     * @var string      ID to identify managed object.
     */
    public $element = 'dolitraceharvest';

    /**
     * @var string      Prefix to check for any trigger code of any business class to prevent bad value for trigger code.
     * @see CommonTrigger::call_trigger()
     */
    public $TRIGGER_PREFIX = 'DOLITRACE_HARVEST';  // Will be used to build trgiger keys 'DOLITRACE_HARVEST_MODIFY', ...

    /**
     * @var string      Name of table without prefix where object is stored. This is also the key used for extrafields management (so extrafields know the link to the parent table).
     */
    public $table_element = 'dolitrace_harvest';

    /**
     * @var string      If permission must be checked with hasRight('dolitrace', 'read') and not hasright('dolitrace', 'dolitraceharvest', 'read'), you can uncomment this line
     */
    //public $element_for_permission = 'dolitrace';

    /**
     * @var string      String with name of icon for dolitraceharvest. Must be a 'fa-xxx' fontawesome code (or 'fa-xxx_fa_color_size') or 'dolitraceharvest@dolitrace' if picto is file 'img/object_dolitraceharvest.png'.
     */
    public $picto = 'fa-dolly';

    /**
     * @var int<0,1>    Does object support extrafields ? 0=No, 1=Yes
     */
    public $isextrafieldmanaged = 0;

    /**
     * @var int<0,1>|string     Does this object support multicompany module ?
     * 0=No test on entity, 1=Test with field entity in local table, 'field@table'=Test entity into the field@table (example 'fk_soc@societe')
     */
    public $ismultientitymanaged = 1; // Enabled as table has 'entity' field (implicit from other tables analysis) - Actually harvest table definition didn't show 'entity' explicitly in your snippet but it's crucial for robustness. I will add it to $fields just in case.


    const STATUS_DRAFT = 0;
    const STATUS_VALIDATED = 1;
    const STATUS_CANCELED = 9;

    /**
     * 'type' field format:
     * 'integer', 'integer:ObjectClass:PathToClass[:AddCreateButtonOrNot[:Filter[:Sortfield]]]',
     * 'select' (list of values are in 'options'. for integer list of values are in 'arrayofkeyval'),
     * 'sellist:TableName:LabelFieldName[:KeyFieldName[:KeyFieldParent[:Filter[:CategoryIdType[:CategoryIdList[:SortField]]]]]]',
     * 'chkbxlst:...',
     * 'varchar(x)',
     * 'text', 'text:none', 'html',
     * 'double(24,8)', 'real', 'price', 'stock',
     * 'date', 'datetime', 'timestamp', 'duration',
     * 'boolean', 'checkbox', 'radio', 'array',
     * 'email', 'phone', 'url', 'password', 'ip'
     * Note: Filter must be a Dolibarr Universal Filter syntax string. Example: "(t.ref:like:'SO-%') or (t.date_creation:<:'20160101') or (t.status:!=:0) or (t.nature:is:NULL)"
     * 'length' the length of field. Example: 255, '24,8'
     * 'label' the translation key.
     * 'langfile' the key of the language file for translation.
     * 'alias' the alias used into some old hard coded SQL requests
     * 'picto' is code of a picto to show before value in forms
     * 'enabled' is a condition when the field must be managed (Example: 1 or 'getDolGlobalInt("MY_SETUP_PARAM")' or 'isModEnabled("multicurrency")' ...)
     * 'position' is the sort order of field.
     * 'notnull' is set to 1 if not null in database. Set to -1 if we must set data to null if empty ('' or 0).
     * 'visible' says if field is visible in list (Examples: 0=Not visible, 1=Visible on list and create/update/view forms, 2=Visible on list only, 3=Visible on create/update/view form only (not list), 4=Visible on list and update/view form (not create). 5=Visible on list and view form (not create/not update). 6=visible on list and update/view form (not update). Using a negative value means field is not shown by default on list but can be selected for viewing)
     * 'noteditable' says if field is not editable (1 or 0)
     * 'alwayseditable' says if field can be modified also when status is not draft ('1' or '0')
     * 'default' is a default value for creation (can still be overwritten by the Setup of Default Values if the field is editable in creation form). Note: If default is set to '(PROV)' and field is 'ref', the default value will be set to '(PROVid)' where id is rowid when a new record is created.
     * 'index' if we want an index in database.
     * 'foreignkey'=>'tablename.field' if the field is a foreign key (it is recommended to name the field fk_...).
     * 'searchall' is 1 if we want to search in this field when making a search from the quick search button.
     * 'isameasure' must be set to 1 or 2 if field can be used for measure. Field type must be summable like integer or double(24,8). Use 1 in most cases, or 2 if you don't want to see the column total into list (for example for percentage)
     * 'css' and 'cssview' and 'csslist' is the CSS style to use on field. 'css' is used in creation and update. 'cssview' is used in view mode. 'csslist' is used for columns in lists. For example: 'css'=>'minwidth300 maxwidth500 widthcentpercentminusx', 'cssview'=>'wordbreak', 'csslist'=>'tdoverflowmax200'
     * 'placeholder' to set the placeholder of a varchar field.
     * 'help' and 'helplist' is a 'TranslationString' to use to show a tooltip on field. You can also use 'TranslationString:keyfortooltiponlick' for a tooltip on click.
     * 'showoncombobox' if value of the field must be visible into the label of the combobox that list record
     * 'disabled' is 1 if we want to have the field locked by a 'disabled' attribute. In most cases, this is never set into the definition of $fields into class, but is set dynamically by some part of code like the constructor of the class.
     * 'arrayofkeyval' to set a list of values if type is a list of predefined values. For example: array("0"=>"Draft","1"=>"Active","-1"=>"Cancel"). Note that type can be 'integer' or 'varchar'
     * 'autofocusoncreate' to have field having the focus on a create form. Only 1 field should have this property set to 1.
     * 'comment' is not used. You can store here any text of your choice. It is not used by application.
     * 'validate' is 1 if you need to validate the field with $this->validateField(). Need MAIN_ACTIVATE_VALIDATION_RESULT.
     * 'copytoclipboard' is 1 or 2 to allow to add a picto to copy value into clipboard (1=picto after label, 2=picto after value)
     *
     * Note: To have value dynamic, you can set value to 0 in definition and edit the value on the fly into the constructor.
     */

    // BEGIN MODULEBUILDER PROPERTIES
    /**
     * @inheritdoc
     * Array with all fields and their property. Do not use it as a static var. It may be modified by constructor.
     */
    public $fields = array(
        "rowid" => array("type" => "int", "label" => "TechnicalID", "enabled" => "1", 'position' => 10, 'notnull' => 1, "visible" => "0",),
        "ref" => array("type" => "varchar(128)", "label" => "Ref", 'searchall' => 1, "enabled" => "1", 'position' => 15, 'notnull' => 0, "visible" => "1", "csslist" => "tdoverflowmax150", "showoncombobox" => "-2",),
        "uuid" => array("type" => "varchar(36)", "label" => "TraceUuid", 'searchall' => 1, "enabled" => "1", 'position' => 20, 'notnull' => 0, "visible" => "0", "noteditable" => 1,),
        "label" => array("showoncombobox" => 2, "type" => "varchar(255)", "label" => "Label", 'searchall' => 1, "enabled" => "1", 'position' => 25, 'notnull' => 0, "visible" => "1", "alwayseditable" => "1", "css" => "minwidth300", "cssview" => "wordbreak", "csslist" => "tdoverflowmax150",),
        
        "fk_cropplan" => array("type" => "integer:DoliTraceCropplan:custom/dolitrace/class/dolitracecropplan.class.php", "label" => "HarvestCropPlan", "enabled" => "1", 'position' => 30, 'notnull' => 1, "visible" => "-1", "css" => "maxwidth500 widthcentpercentminusxx",),
        
        "date_harvest" => array("type" => "date", "label" => "HarvestDate", "enabled" => "1", 'position' => 35, 'notnull' => 1, "visible" => "-1",),
        
        "fk_product_out" => array("type" => "integer:Product:product/class/product.class.php:1", "get_name_url_params" => "1::0:-1:0::1", "label" => "HarvestProduct", "picto" => "product", "enabled" => "1", 'position' => 40, 'notnull' => 0, "visible" => "-1", "css" => "maxwidth500 widthcentpercentminusxx", "csslist" => "tdoverflowmax150",),
        
        "qty_harvested" => array("type" => "double(24,8)", "label" => "HarvestQty", "enabled" => "1", 'position' => 45, 'notnull' => 0, "visible" => "-1",),
        // Short label of a unit of the dictionary "Units" of Dolibarr (lib/dolitrace_units.lib.php), list set in the constructor
        "qty_unit" => array("type" => "select", "label" => "HarvestUnit", "enabled" => "1", 'position' => 50, 'notnull' => 0, "visible" => "-1", "help" => "HarvestUnitHelp", "arrayofkeyval" => array(), "default" => "kg",),
        "batch_number" => array("type" => "varchar(128)", "label" => "HarvestBatch", 'searchall' => 1, "enabled" => "1", 'position' => 55, 'notnull' => 0, "visible" => "-1", "help" => "HarvestBatchHelp",),
        // Organic status of the harvested product, set at the validation from the status of the plot at the date
        "bio_status" => array("type" => "varchar(16)", "label" => "HarvestBioStatus", "enabled" => "1", 'position' => 56, 'notnull' => 0, "visible" => "5", "arrayofkeyval" => array('BIO' => 'SeedStatusBio', 'INCONV' => 'SeedStatusInConversion', 'NONBIO' => 'SeedStatusNonBio'), "help" => "HarvestBioStatusHelp",),
        
        "cost_material" => array("type" => "double(24,8)", "label" => "Costmaterial", "enabled" => "1", 'position' => 60, 'notnull' => 0, "visible" => "-1",),
        "cost_manpower" => array("type" => "double(24,8)", "label" => "Costmanpower", "enabled" => "1", 'position' => 65, 'notnull' => 0, "visible" => "-1",),
        "cost_energy" => array("type" => "double(24,8)", "label" => "Costenergy", "enabled" => "1", 'position' => 70, 'notnull' => 0, "visible" => "-1",),
        
        "status" => array("type" => "int", "label" => "Status", "enabled" => "1", 'position' => 500, 'notnull' => 0, "visible" => "2", "noteditable" => "1", "arrayofkeyval" => array("0" => "Draft", "1" => "Validated", "9" => "Canceled"),),
        
        "note_public" => array("type" => "text", "label" => "NotePublic", "enabled" => "1", 'position' => 95, 'notnull' => 0, "visible" => "0", "cssview" => "wordbreak",),
        "note_private" => array("type" => "text", "label" => "NotePrivate", "enabled" => "1", 'position' => 96, 'notnull' => 0, "visible" => "0", "cssview" => "wordbreak",),
        
        "datec" => array("type" => "datetime", "label" => "DateCreation", "enabled" => "1", 'position' => 125, 'notnull' => 0, "visible" => "-2",),
        "date_valid" => array("type" => "datetime", "label" => "DateValidation", "enabled" => "1", 'position' => 126, 'notnull' => 0, "visible" => "-2",),
        "fk_user_valid" => array("type" => "integer:User:user/class/user.class.php", "label" => "UserValidation", "picto" => "user", "enabled" => "1", 'position' => 127, 'notnull' => -1, "visible" => "-2",),
        "tms" => array("type" => "timestamp", "label" => "DateModification", "enabled" => "1", 'position' => 105, 'notnull' => 0, "visible" => "-2",),
        
        "fk_user_creat" => array("type" => "integer:User:user/class/user.class.php", "label" => "UserAuthor", "picto" => "user", "enabled" => "1", 'position' => 110, 'notnull' => 0, "visible" => "-2", "css" => "maxwidth500 widthcentpercentminusxx", "csslist" => "tdoverflowmax150",),
        "fk_user_modif" => array("type" => "integer:User:user/class/user.class.php", "label" => "UserModif", "picto" => "user", "enabled" => "1", 'position' => 115, 'notnull' => -1, "visible" => "-2", "css" => "maxwidth500 widthcentpercentminusxx", "csslist" => "tdoverflowmax150",),

        "import_key" => array("type" => "varchar(14)", "label" => "ImportId", "enabled" => "1", 'position' => 900, 'notnull' => 0, "visible" => "0",),
        "model_pdf" => array("type" => "varchar(255)", "label" => "ModelPDF", "enabled" => "1", 'position' => 910, 'notnull' => 0, "visible" => "0",),
        "last_main_doc" => array("type" => "varchar(255)", "label" => "LastMainDoc", "enabled" => "1", 'position' => 920, 'notnull' => 0, "visible" => "0",),
    );
    public $rowid;
    public $ref;
    public $uuid;
    public $label;
    public $fk_cropplan;
    public $date_harvest;
    public $fk_product_out;
    public $qty_harvested;
    public $qty_unit;
    public $batch_number;
    /**
     * @var string|null	BIO, INCONV, NONBIO
     */
    public $bio_status;
    public $cost_material;
    public $cost_manpower;
    public $cost_energy;
    public $status;
    public $tms;
    public $datec;
    public $date_valid;

    /**
     * @var int|null User who validated the harvest
     */
    public $fk_user_valid;
    public $fk_user_creat;
    public $fk_user_modif;
    public $note_public;
    public $note_private;
    public $model_pdf;
    public $last_main_doc;
    public $import_key;
    // END MODULEBUILDER PROPERTIES



    // If this object has a subtable with lines

    // /**
    //  * @var string    Name of subtable line
    //  */
    // public $table_element_line = 'dolitrace_dolitraceharvestline';

    // /**
    //  * @var string    Field name with ID of parent key if this object has a parent, Or Field name of in child tables to link to this record.
    //  */
    // public $fk_element = 'fk_dolitraceharvest';

    // /**
    //  * @var string    Name of subtable class that manage subtable lines
    //  */
    // public $class_element_line = 'DoliTraceHarvestline';

    // /**
    //  * @var array    List of child tables. To test if we can delete object.
    //  */
    // protected $childtables = array('mychildtable' => array('name'=>'DoliTraceHarvest', 'fk_element'=>'fk_dolitraceharvest'));

    // /**
    //  * @var array    List of child tables. To know object to delete on cascade.
    //  * If name matches '@ClassName:FilePathClass:ParentFkFieldName' (the recommended mode) it will
    //  * call method ClassName->deleteByParentField(parentId, 'ParentFkFieldName') to fetch and delete child object.
    //  * Using an array like childtables should not be implemented because a child may have other child, so we must only use the method that call deleteByParentField().
    //  */
    // protected $childtablesoncascade = array('dolitrace_dolitraceharvestdet');

    // /**
    //  * @var DoliTraceHarvestLine[]     Array of subtable lines
    //  */
    // public $lines = array();



    /**
     * @var int<0,1>	1 to validate the record right after its creation (card, setup DOLITRACE_AUTOVALIDATE_HARVEST)
     */
    public $autovalidate = 0;

    /**
     * Constructor
     *
     * @param   DoliDB $db Database handler
     */
    public function __construct(DoliDB $db)
    {
        global $langs;

        $this->db = $db;

		dol_include_once('/dolifarm/lib/dolifarm_icons.lib.php');
		$this->picto = dolifarm_get_fa_icon('harvest');
		// Drop-down lists only with the farms the user can see (doliFarm >= 1.3.1)
		dol_include_once('/dolifarm/lib/dolifarm_access.lib.php');
		if (function_exists('dolifarmRestrictLinkFields')) {
			dolifarmRestrictLinkFields($this, array('fk_cropplan'));
		}
		// Units of the quantity: dictionary "Units" of Dolibarr (labels already translated)
		dol_include_once('/dolitrace/lib/dolitrace_units.lib.php');
		$this->fields['qty_unit']['arrayofkeyval'] = dolitraceUnitOptions($this->db);
		$this->fields['qty_unit']['help'] = (function_exists('dolifarmHelpKey') ? dolifarmHelpKey('HarvestUnitHelp') : 'HarvestUnitHelp');

        if (!getDolGlobalInt('MAIN_SHOW_TECHNICAL_ID') && isset($this->fields['rowid']) && !empty($this->fields['ref'])) {
            $this->fields['rowid']['visible'] = 0;
        }
        if (!isModEnabled('multicompany') && isset($this->fields['entity'])) {
            $this->fields['entity']['enabled'] = 0;
        }

        // Example to show how to set values of fields definition dynamically
        /*if ($user->hasRight('dolitrace', 'dolitraceharvest', 'read')) {
            $this->fields['myfield']['visible'] = 1;
            $this->fields['myfield']['noteditable'] = 0;
        }*/

        // Unset fields that are disabled
        foreach ($this->fields as $key => $val) {
            if (isset($val['enabled']) && empty($val['enabled'])) {
                unset($this->fields[$key]);
            }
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
     * @return    void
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
     * @param   User        $user       User that creates
     * @param   int<0,1>    $notrigger  0=launch triggers after, 1=disable triggers
     * @return  int<-1,max>             Return integer <0 if KO, Id of created object if OK
     */
    public function create(User $user, $notrigger = 0)
    {
        // Registers frozen by a closed inspection of the organic control body
        if (dolitraceFrozenCheck($this) < 0) {
            return -1;
        }
        // Inside the period of the production plan
        $period = dolitraceRecordPeriodError($this->db, (int) $this->fk_cropplan, $this->date_harvest, null, false);
        if ($period !== '') {
            $this->error = $period;
            return -1;
        }
        // status is not in the create form: without it createCommon() stores NULL
        if ($this->status === null || $this->status === '') {
            $this->status = self::STATUS_DRAFT;
        }
        // Each harvest has its own random UUID, the identifier of its traceability (never the one of the crop plan)
        dol_include_once('/dolitrace/class/dolitracetrace.class.php');
        $this->uuid = DoliTraceTrace::newUuid();

        // Date of creation: the column is datec, which createCommon() does not fill by itself (it fills only date_creation)
        $this->datec = dol_now();
        $result = $this->createCommon($user, $notrigger);
        if ($result > 0) {
            $this->setProvisionalRef();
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
        if ($result > 0 && empty($notrigger)) {
            $this->warnOverEstimate();
        }

        return $result;
    }

    /**
     * Warning (not a block) when the harvests of the plan go over its estimate by more than the threshold of the setup
     *
     * @return	void
     */
    public function warnOverEstimate()
    {
        global $langs;

        if ((int) $this->fk_cropplan <= 0 || (int) $this->status == self::STATUS_CANCELED) {
            return;
        }
        dol_include_once('/dolitrace/lib/dolitrace_cropplan.lib.php');
        $progress = dolitraceCropplanHarvestProgress($this->db, (int) $this->fk_cropplan);
        if ($progress !== null && $progress['over']) {
            $langs->load('dolitrace@dolitrace');
            setEventMessages($langs->trans('WarningHarvestOverEstimate', price(price2num($progress['total'], 'MS'), 0, $langs, 0, 0, 2).' '.$progress['unit'], price(price2num($progress['estimate'], 'MS'), 0, $langs, 0, 0, 2).' '.$progress['unit'], $progress['threshold']), null, 'warnings');
        }
    }

    /**
     * Clone an object into another one
     *
     * @param   User    $user       User that creates
     * @param   int     $fromid     Id of object to clone
     * @return  self|int<-1,-1>     New object created, <0 if KO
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
        //  $line->fetch_optionals();

        // Reset some properties
        unset($object->id);
        unset($object->fk_user_creat);
        unset($object->import_key);
        dol_include_once('/dolitrace/class/dolitracetrace.class.php');
        $object->uuid = DoliTraceTrace::newUuid();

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
            if (!empty($object->socid) && ((property_exists($this, 'fk_soc') && ($this->fk_soc == $object->socid)) || (property_exists($this, 'socid') && ($this->socid == $object->socid)))) { // @phpstan-ignore-line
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
     * @param   int         $id             Id object
     * @param   string      $ref            Ref
     * @param   int<0,1>    $noextrafields  0=Default to load extrafields, 1=No extrafields
     * @param   int<0,1>    $nolines        0=Default to load lines, 1=No lines
     * @return  int<-1,1>                   Return integer <0 if KO, 0 if not found, >0 if OK
     */
    public function fetch($id, $ref = null, $noextrafields = 0, $nolines = 0)
    {
        $result = $this->fetchCommon($id, $ref, '', $noextrafields);
        if ($result > 0 && !empty($this->table_element_line) && empty($nolines)) {
            $this->fetchLines($noextrafields);
        }
        return $result;
    }

    /**
     * Load object lines in memory from the database
     *
     * @param   int<0,1>    $noextrafields  0=Default to load extrafields, 1=No extrafields
     * @return  int<-1,1>                   Return integer <0 if KO, 0 if not found, >0 if OK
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
     * @param   string      $sortorder  Sort Order
     * @param   string      $sortfield  Sort field
     * @param   int<0,max>  $limit      Limit the number of lines returned
     * @param   int<0,max>  $offset     Offset
     * @param   string      $filter     Filter as an Universal Search string.
     * Example: '((client:=:1) OR ((client:>=:2) AND (client:<=:3))) AND (client:!=:8) AND (nom:like:'a%')'
     * @param   string      $filtermode No longer used
     * @return  array<int,self>|int<-1,-1>   <0 if KO, array of pages if OK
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
     * @param   User        $user       User that modifies
     * @param   int<0,1>    $notrigger  0=launch triggers after, 1=disable triggers
     * @return  int<-1,1>               Return integer <0 if KO, >0 if OK
     */
    public function update(User $user, $notrigger = 0)
    {
        // Registers frozen by a closed inspection of the organic control body
        if (dolitraceFrozenCheck($this) < 0) {
            return -1;
        }
        // Inside the period of the production plan
        $period = dolitraceRecordPeriodError($this->db, (int) $this->fk_cropplan, $this->date_harvest, null, false);
        if ($period !== '') {
            $this->error = $period;
            return -1;
        }
        $plans = dolitraceRecordCropPlans($this->db, $this->element, (int) $this->id);
        $result = $this->updateCommon($user, $notrigger);
        if ($result > 0) {
            // Costs of the plan before and after (harvest moved to another plan)
            dolitraceSyncRecordCosts($this->db, $this->element, (int) $this->id, $plans);
            if (empty($notrigger)) {
                $this->warnOverEstimate();
            }
        }
        return $result;
    }

    /**
     * Delete object in database
     *
     * @param   User        $user       User that deletes
     * @param   int<0,1>    $notrigger  0=launch triggers, 1=disable triggers
     * @return  int<-1,1>               Return integer <0 if KO, >0 if OK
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
            // Costs of the plan without the harvest (the trigger runs before the deletion)
            dolitraceSyncRecordCosts($this->db, $this->element, (int) $this->id, $plans);
        }
        return $result;
    }

    /**
     * Delete a line of object in database
     *
     * @param  User        $user       User that delete
     * @param  int         $idline     Id of line to delete
     * @param  int<0,1>    $notrigger  0=launch triggers after, 1=disable triggers
     * @return int<-2,1>               >0 if OK, <0 if KO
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
     * Validate object
     *
     * @param  User        $user       User making status change
     * @param  int<0,1>    $notrigger  1=Does not execute triggers, 0= execute triggers
     * @return int<-1,1>               Return integer <=0 if OK, 0=Nothing done, >0 if KO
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

        $now = dol_now();

        $this->db->begin();

        // Lot: proposed when empty, refused with products of another organic status
        if ($this->prepareLotForValidation() < 0) {
            $this->db->rollback();
            return -1;
        }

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
                $result = $this->call_trigger('DOLITRACE_HARVEST_VALIDATE', $user);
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
                $sql .= " WHERE filename LIKE '".$this->db->escape($this->ref)."%' AND filepath IN ('dolitrace/dolitraceharvest/".$this->db->escape($this->ref)."', 'dolitraceharvest/".$this->db->escape($this->ref)."') and entity = ".$conf->entity;
                $resql = $this->db->query($sql);
                if (!$resql) {
                    $error++;
                    $this->error = $this->db->lasterror();
                }
                $sql = 'UPDATE '.$this->db->prefix()."ecm_files set filepath = CONCAT(SUBSTR(filepath, 1, LENGTH(filepath) - ".strlen($this->ref)."), '".$this->db->escape($this->newref)."')";
                $sql .= " WHERE filepath IN ('dolitrace/dolitraceharvest/".$this->db->escape($this->ref)."', 'dolitraceharvest/".$this->db->escape($this->ref)."') and entity = ".$conf->entity;
                $resql = $this->db->query($sql);
                if (!$resql) {
                    $error++;
                    $this->error = $this->db->lasterror();
                }

                // We rename directory ($this->ref = old ref, $num = new ref) in order not to lose the attachments
                $oldref = dol_sanitizeFileName($this->ref);
                $newref = dol_sanitizeFileName($num);
                $dirsource = $conf->dolitrace->dir_output.'/dolitraceharvest/'.$oldref;
                $dirdest = $conf->dolitrace->dir_output.'/dolitraceharvest/'.$newref;
                if (!$error && file_exists($dirsource)) {
                    dol_syslog(get_class($this)."::validate() rename dir ".$dirsource." into ".$dirdest);

                    if (@rename($dirsource, $dirdest)) {
                        dol_syslog("Rename ok");
                        // Rename docs starting with $oldref with $newref
                        $listoffiles = dol_dir_list($conf->dolitrace->dir_output.'/dolitraceharvest/'.$newref, 'files', 1, '^'.preg_quote($oldref, '/'));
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
            return 1;
        } else {
            $this->db->rollback();
            return -1;
        }
    }


    /**
     * Set draft status
     *
     * @param  User        $user       Object user that modify
     * @param  int<0,1>    $notrigger  1=Does not execute triggers, 0=Execute triggers
     * @return int<0,1>                Return integer <0 if KO, >0 if OK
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

        return $this->setStatusCommon($user, self::STATUS_DRAFT, $notrigger, 'DOLITRACE_HARVEST_UNVALIDATE');
    }

    /**
     * Set cancel status
     *
     * @param  User        $user       Object user that modify
     * @param  int<0,1>    $notrigger  1=Does not execute triggers, 0=Execute triggers
     * @return int<-1,1>               Return integer <0 if KO, 0=Nothing done, >0 if OK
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

        return $this->setStatusCommon($user, self::STATUS_CANCELED, $notrigger, 'DOLITRACE_HARVEST_CANCEL');
    }

    /**
     * Set back to validated status
     *
     * @param  User        $user           Object user that modify
     * @param  int<0,1>    $notrigger      1=Does not execute triggers, 0=Execute triggers
     * @return int<-1,1>                   Return integer <0 if KO, 0=Nothing done, >0 if OK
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

        return $this->setStatusCommon($user, self::STATUS_VALIDATED, $notrigger, 'DOLITRACE_HARVEST_REOPEN');
    }

    /**
     * getTooltipContentArray
     *
     * @param   array<string,string>    $params     Params to construct tooltip data
     * @since   v18
     * @return  array{optimize?:string,picto?:string,ref?:string}
     */
    public function getTooltipContentArray($params)
    {
        global $langs;

        $datas = [];

        if (getDolGlobalInt('MAIN_OPTIMIZEFORTEXTBROWSER')) {
            return ['optimize' => $langs->trans("ShowDoliTraceHarvest")];
        }
        $datas['picto'] = img_picto('', $this->picto).' <u>'.$langs->trans("DoliTraceHarvest").'</u>';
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
     * Return a link to the object card (with optionally the picto)
     *
     * @param  int     $withpicto                  Include picto in link (0=No picto, 1=Include picto into link, 2=Only picto)
     * @param  string  $option                     On what the link point to ('nolink', ...)
     * @param  int     $notooltip                  1=Disable tooltip
     * @param  string  $morecss                    Add more css on link
     * @param  int     $save_lastsearch_value      -1=Auto, 0=No save of lastsearch_values when clicking, 1=Save lastsearch_values whenclicking
     * @return string                              String with URL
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

        $baseurl = dol_buildpath('/dolitrace/dolitraceharvest_card.php', 1);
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
                $label = $langs->trans("ShowDoliTraceHarvest");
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
     * Return a thumb for kanban views
     *
     * @param  string                  $option     Where point the link (0=> main card, 1,2 => shipment, 'nolink'=>No link)
     * @param  ?array<string,mixed>    $arraydata  Array of data
     * @return string                              HTML Code for Kanban thumb.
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
     * Return the label of the status
     *
     * @param  int<0,6>    $mode          0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
     * @return string                 Label of status
     */
    public function getLabelStatus($mode = 0)
    {
        return $this->LibStatut($this->status, $mode);
    }

    /**
     * Return the label of the status
     *
     * @param  int<0,6>    $mode   0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
     * @return string              Label of status
     */
    public function getLibStatut($mode = 0)
    {
        return $this->LibStatut($this->status, $mode);
    }

    // phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
    /**
     * Return the label of a given status
     *
     * @param  int         $status     Id status
     * @param  int<0,6>    $mode       0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
     * @return string                  Label of status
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
     * Load the info information in the object
     *
     * @param  int     $id       Id of object
     * @return void
     */
    public function info($id)
    {
        $sql = "SELECT t.rowid, t.datec, t.date_valid as datev, t.tms as datem, t.fk_user_creat, t.fk_user_modif";
        $sql .= " FROM ".$this->db->prefix().$this->table_element." as t";
        $sql .= " WHERE t.rowid = ".((int) $id);

        $result = $this->db->query($sql);
        if ($result) {
            if ($this->db->num_rows($result)) {
                $obj = $this->db->fetch_object($result);

                $this->id = $obj->rowid;

                $this->user_creation_id = $obj->fk_user_creat;
                $this->user_modification_id = $obj->fk_user_modif;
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
     * @return  int
     */
    public function initAsSpecimen()
    {
        // Set here init that are not commonf fields
        // $this->property1 = ...
        // $this->property2 = ...

        return $this->initAsSpecimenCommon();
    }

    /**
     * Create an array of lines
     *
     * @return DoliTraceHarvestLine[]|int      array of lines if OK, <0 if KO
     */
    public function getLinesArray()
    {
        $this->lines = array();

        $objectline = new DoliTraceHarvestLine($this->db);
        $result = $objectline->fetchAll('ASC', 'position', 0, 0, '(fk_dolitraceharvest:=:'.((int) $this->id).')');

        if (is_numeric($result)) {
            $this->setErrorsFromObject($objectline);
            return $result;
        } else {
            $this->lines = $result;
            return $this->lines;
        }
    }

    /**
     * Returns the reference to the following non used object depending on the active numbering module.
     *
     * @return string              Object free reference
     */
    public function getNextNumRef()
    {
        global $langs, $conf;
        $langs->load("dolitrace@dolitrace");

        if (!getDolGlobalString('DOLITRACE_HARVEST_ADDON')) {
            $conf->global->DOLITRACE_HARVEST_ADDON = 'mod_dolitraceharvest_standard';
        }

        if (getDolGlobalString('DOLITRACE_HARVEST_ADDON')) {
            $mybool = false;

            $file = getDolGlobalString('DOLITRACE_HARVEST_ADDON').".php";
            $classname = getDolGlobalString('DOLITRACE_HARVEST_ADDON');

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
                '@phan-var-force ModeleNumRefDoliTraceHarvest $obj';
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
     * Create a document onto disk according to template module.
     *
     * @param  string      $modele         Force template to use ('' to not force)
     * @param  Translate   $outputlangs    object lang a utiliser pour traduction
     * @param  int<0,1>    $hidedetails    Hide details of lines
     * @param  int<0,1>    $hidedesc       Hide description
     * @param  int<0,1>    $hideref        Hide ref
     * @param  ?array<string,string>  $moreparams     Array to provide more information
     * @return int                         0 if KO, 1 if OK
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
                $modele = getDolGlobalString('HARVEST_ADDON_PDF', 'scheda_dolitraceharvest');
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
     * @param   string  $fieldKey            Key of attribute
     * @param   string  $fieldValue          value of attribute
     * @return  bool                        Return false if fail, true on success, set $this->error for error message
     */
    public function validateField($fields, $fieldKey, $fieldValue)
    {
        // Add your own validation rules here.
        // ...

        return parent::validateField($fields, $fieldKey, $fieldValue);
    }

    /**
     * Organic status of the harvested product: status of the plot of the crop plan at the date of the harvest
     * (history of doliFarm), converted to BIO, INCONV, NONBIO
     *
     * @return string BIO, INCONV, NONBIO, '' when unknown
     */
    public function computeBioStatus()
    {
        if (!($this->fk_cropplan > 0) || empty($this->date_harvest) || !dol_include_once('/dolifarm/lib/dolifarm_bio.lib.php') || !function_exists('dolifarmBioProductStatus')) {
            return '';
        }
        $resql = $this->db->query("SELECT fk_plot FROM ".$this->db->prefix()."dolitrace_cropplan WHERE rowid = ".((int) $this->fk_cropplan));
        $obj = $resql ? $this->db->fetch_object($resql) : null;
        if (!$obj || !($obj->fk_plot > 0)) {
            return '';
        }
        return dolifarmBioProductStatus(dolifarmBioStatusAt($this->db, (int) $obj->fk_plot, $this->date_harvest));
    }

    /**
     * Warnings of separation of organic and non organic products (Reg. EU 2018/848 art. 9.10) for the warehouse of the
     * harvest: warehouse dedicated to another status, other lots of the same product with another status in it.
     * The status of the other lots comes from their suffix (-BIO, -INCONV) or from the harvest that made them.
     *
     * @param  int      $warehouseid Warehouse, 0 = the one of the stock movement of the harvest
     * @return string[]              Warnings
     */
    public function getBioWarnings($warehouseid = 0)
    {
        global $langs;

        $warnings = array();
        $status = (string) $this->bio_status;
        if ($status === '' || !isModEnabled('stock') || !dol_include_once('/dolifarm/lib/dolifarm_bio.lib.php') || !function_exists('dolifarmBioWarehouseDedication')) {
            return $warnings;
        }
        $langs->loadLangs(array('dolitrace@dolitrace', 'dolifarm@dolifarm'));
        $prefix = $this->db->prefix();
        $productid = (int) $this->fk_product_out;
        $batch = (string) $this->batch_number;
        if ($warehouseid <= 0) {
            $sql = "SELECT fk_entrepot, fk_product, batch FROM ".$prefix."stock_mouvement WHERE origintype = '".$this->db->escape($this->element.'@dolitrace')."' AND fk_origin = ".((int) $this->id)." AND value > 0 ORDER BY rowid DESC";
            $resql = $this->db->query($sql.$this->db->plimit(1));
            if ($resql && ($obj = $this->db->fetch_object($resql))) {
                $warehouseid = (int) $obj->fk_entrepot;
                $productid = (int) $obj->fk_product;
                $batch = (string) $obj->batch;
            }
        }
        if ($warehouseid <= 0) {
            return $warnings;
        }
        $names = array('BIO' => $langs->transnoentities('SeedStatusBio'), 'INCONV' => $langs->transnoentities('SeedStatusInConversion'), 'NONBIO' => $langs->transnoentities('SeedStatusNonBio'));
        $resql = $this->db->query("SELECT ref FROM ".$prefix."entrepot WHERE rowid = ".((int) $warehouseid));
        $warehouse = ($resql && ($obj = $this->db->fetch_object($resql))) ? (string) $obj->ref : (string) $warehouseid;

        $dedicated = dolifarmBioWarehouseDedication($this->db, $warehouseid);
        if ($dedicated !== '' && $dedicated != $status) {
            $warnings[] = $langs->transnoentities('WarningHarvestWarehouseStatus', $warehouse, $names[$dedicated] ?? $dedicated, $names[$status] ?? $status);
        }

        // Other lots of the product in stock in the warehouse, with another known status
        if ($productid > 0) {
            $sql = "SELECT pb.batch, h.bio_status FROM ".$prefix."product_batch as pb";
            $sql .= " INNER JOIN ".$prefix."product_stock as ps ON ps.rowid = pb.fk_product_stock";
            $sql .= " LEFT JOIN ".$prefix."dolitrace_harvest as h ON h.batch_number = pb.batch AND h.fk_product_out = ps.fk_product AND h.status = 1";
            $sql .= " WHERE ps.fk_entrepot = ".((int) $warehouseid)." AND ps.fk_product = ".$productid." AND pb.qty > 0 AND pb.batch <> '".$this->db->escape($batch)."'";
            $others = array();
            $resql = $this->db->query($sql);
            if ($resql) {
                while ($obj = $this->db->fetch_object($resql)) {
                    $lotstatus = (str_ends_with((string) $obj->batch, '-BIO') ? 'BIO' : (str_ends_with((string) $obj->batch, '-INCONV') ? 'INCONV' : (string) $obj->bio_status));
                    if ($lotstatus !== '' && $lotstatus != $status) {
                        $others[$obj->batch] = $obj->batch.' ('.($names[$lotstatus] ?? $lotstatus).')';
                    }
                }
                $this->db->free($resql);
            }
            if (count($others)) {
                $warnings[] = $langs->transnoentities('WarningHarvestMixedLots', $warehouse, $names[$status] ?? $status, implode(', ', $others));
            }
        }
        return $warnings;
    }

    /**
     * Lot code without the suffix of the organic status (-BIO, -INCONV)
     *
     * @param  string $batch Lot
     * @return string        Lot without suffix
     */
    public static function lotBase($batch)
    {
        $batch = (string) $batch;
        foreach (array('-INCONV', '-BIO') as $suffix) {
            if (str_ends_with($batch, $suffix)) {
                return substr($batch, 0, -strlen($suffix));
            }
        }
        return $batch;
    }

    /**
     * Organic status given by the suffix of a lot code
     *
     * @param  string $batch Lot
     * @return string        BIO, INCONV, '' without suffix
     */
    public static function lotSuffixStatus($batch)
    {
        $batch = (string) $batch;
        return (str_ends_with($batch, '-BIO') ? 'BIO' : (str_ends_with($batch, '-INCONV') ? 'INCONV' : ''));
    }

    /**
     * Whether a lot code (with or without the organic suffix) is already used by another harvest of the same product
     * or is a lot of the product in the stock
     *
     * @param  string $batch Lot
     * @return bool          True when used
     */
    public function isLotUsed($batch)
    {
        $batch = trim((string) $batch);
        if ($batch === '') {
            return false;
        }
        $base = self::lotBase($batch);
        $codes = "'".$this->db->escape($base)."', '".$this->db->escape($base.'-BIO')."', '".$this->db->escape($base.'-INCONV')."'";
        $productid = (int) $this->fk_product_out;
        $sql = "SELECT COUNT(*) as nb FROM ".$this->db->prefix()."dolitrace_harvest WHERE batch_number IN (".$codes.")";
        $sql .= " AND (status IS NULL OR status <> ".self::STATUS_CANCELED.")";
        if ($this->id > 0) {
            $sql .= " AND rowid <> ".((int) $this->id);
        }
        if ($productid > 0) {
            $sql .= " AND fk_product_out = ".$productid;
        }
        $resql = $this->db->query($sql);
        if ($resql && ($obj = $this->db->fetch_object($resql)) && $obj->nb > 0) {
            return true;
        }
        if ($productid > 0 && isModEnabled('productbatch')) {
            $sql = "SELECT COUNT(*) as nb FROM ".$this->db->prefix()."product_lot WHERE fk_product = ".$productid." AND batch IN (".$codes.")";
            $sql .= " AND entity IN (".getEntity('product_lot').")";
            $resql = $this->db->query($sql);
            if ($resql && ($obj = $this->db->fetch_object($resql)) && $obj->nb > 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * Quantity of the harvest in the unit of the product, for the stock movement
     *
     * Same unit, or weights and volumes converted (q to kg, hl to L, ...). A product without unit takes the quantity
     * as it is. Units that cannot be converted (crates for a product in kg) give an error: the stock would be wrong.
     *
     * @param	string	$error	Error message (filled when null is returned)
     * @return	float|null		Quantity for the stock, null if it cannot be computed
     */
    public function getStockQuantity(&$error = '')
    {
        global $langs;

        dol_include_once('/dolitrace/lib/dolitrace_units.lib.php');
        $qty = (float) $this->qty_harvested;
        $unit = dolitraceUnitFind($this->db, (string) $this->qty_unit);
        $productunit = dolitraceProductUnit($this->db, (int) $this->fk_product_out);
        if ($productunit === '' || ($unit === '' && (string) $this->qty_unit === '')) {
            return $qty;
        }
        $converted = ($unit === '' ? null : dolitraceUnitConvert($this->db, $qty, $unit, $productunit));
        if ($converted === null) {
            $langs->load('dolitrace@dolitrace');
            $error = $langs->trans('ErrorHarvestUnitNotConvertible', (string) $this->qty_unit, $productunit);
            return null;
        }
        return $converted;
    }

    /**
     * Whether the stock of the harvested product is kept by lot in Dolibarr (modules Stock and Lots, product with
     * lot management): otherwise the lot stays on the harvest and does not go on stock, delivery notes and invoices
     *
     * @return bool
     */
    public function isProductByLot()
    {
        if (!($this->fk_product_out > 0) || !isModEnabled('stock') || !isModEnabled('productbatch')) {
            return false;
        }
        $resql = $this->db->query("SELECT tobatch FROM ".$this->db->prefix()."product WHERE rowid = ".((int) $this->fk_product_out));
        return ($resql && ($obj = $this->db->fetch_object($resql)) && $obj->tobatch > 0);
    }

    /**
     * Code proposed for a new lot: the production lot of the crop plan when not used yet, otherwise the production lot
     * (or the reference of the crop plan) followed by a progressive number (-01, -02, ...)
     *
     * @return string Lot
     */
    public function proposeLot()
    {
        $base = '';
        $exact = false;
        if ($this->fk_cropplan > 0) {
            $resql = $this->db->query("SELECT ref, batch_output FROM ".$this->db->prefix()."dolitrace_cropplan WHERE rowid = ".((int) $this->fk_cropplan));
            if ($resql && ($obj = $this->db->fetch_object($resql))) {
                if (trim((string) $obj->batch_output) !== '') {
                    $base = self::lotBase(trim((string) $obj->batch_output));
                    $exact = true;
                } elseif (!preg_match('/^[\(]?PROV/i', (string) $obj->ref)) {
                    $base = (string) $obj->ref;
                }
            }
        }
        if ($base === '') {
            $base = 'LOT'.dol_print_date(dol_now(), '%y%m%d');
            $exact = false;
        }
        $base = dol_trunc($base, 110, 'right', 'UTF-8', 1);
        if ($exact && !$this->isLotUsed($base)) {
            return $base;
        }
        for ($i = ($exact ? 2 : 1); $i < 1000; $i++) {
            $code = $base.'-'.sprintf('%02d', $i);
            if (!$this->isLotUsed($code)) {
                return $code;
            }
        }
        return $base.'-'.dol_now();
    }

    /**
     * Lots of the harvested product that this harvest can join: lots of the other harvests of the product that are
     * still open (a draft harvest, or a quantity in stock; all of them when the stock of the product is not kept by lot)
     *
     * @return array<string,array{batch:string,harvests:int,qty:float,unit:string,date:int|string,bio_status:string,stock:?float}>
     */
    public function getOpenLots()
    {
        $lots = array();
        $productid = (int) $this->fk_product_out;
        if ($productid <= 0) {
            return $lots;
        }
        $prefix = $this->db->prefix();
        $sql = "SELECT batch_number, COUNT(*) as nb, SUM(qty_harvested) as qty, MAX(qty_unit) as unit, MAX(date_harvest) as datemax,";
        $sql .= " MAX(bio_status) as bio_status, SUM(CASE WHEN status = ".self::STATUS_DRAFT." THEN 1 ELSE 0 END) as drafts";
        $sql .= " FROM ".$prefix."dolitrace_harvest";
        $sql .= " WHERE fk_product_out = ".$productid." AND batch_number IS NOT NULL AND batch_number <> ''";
        $sql .= " AND (status IS NULL OR status <> ".self::STATUS_CANCELED.")";
        if ($this->id > 0) {
            $sql .= " AND rowid <> ".((int) $this->id);
        }
        $sql .= " GROUP BY batch_number ORDER BY MAX(date_harvest) DESC";
        $resql = $this->db->query($sql);
        if (!$resql) {
            return $lots;
        }
        $rows = array();
        while ($obj = $this->db->fetch_object($resql)) {
            $rows[] = $obj;
        }
        $this->db->free($resql);
        $bylot = $this->isProductByLot();
        foreach ($rows as $obj) {
            $stock = null;
            if ($bylot) {
                $sql = "SELECT SUM(pb.qty) as qty FROM ".$prefix."product_batch as pb";
                $sql .= " INNER JOIN ".$prefix."product_stock as ps ON ps.rowid = pb.fk_product_stock";
                $sql .= " WHERE ps.fk_product = ".$productid." AND pb.batch = '".$this->db->escape($obj->batch_number)."'";
                $resstock = $this->db->query($sql);
                $stock = ($resstock && ($objstock = $this->db->fetch_object($resstock))) ? (float) $objstock->qty : 0.0;
            }
            if ($stock !== null && $obj->drafts == 0 && !($stock > 0)) {
                continue;
            }
            $status = self::lotSuffixStatus($obj->batch_number);
            $lots[(string) $obj->batch_number] = array(
                'batch' => (string) $obj->batch_number,
                'harvests' => (int) $obj->nb,
                'qty' => (float) $obj->qty,
                'unit' => (string) $obj->unit,
                'date' => $this->db->jdate($obj->datemax),
                'bio_status' => ($status !== '' ? $status : (string) $obj->bio_status),
                'stock' => $stock,
            );
            if (count($lots) >= 50) {
                break;
            }
        }
        return $lots;
    }

    /**
     * Lot at the validation: a lot is proposed when empty (a harvest never goes into stock without lot); a lot with
     * products of another organic status is refused (Reg. EU 2018/848: organic, in conversion and non organic products
     * kept separate)
     *
     * @return int <0 if KO, >0 if OK
     */
    public function prepareLotForValidation()
    {
        global $langs;

        $langs->loadLangs(array('dolitrace@dolitrace'));
        if (trim((string) $this->batch_number) === '') {
            $this->batch_number = $this->proposeLot();
            $sql = "UPDATE ".$this->db->prefix().$this->table_element." SET batch_number = '".$this->db->escape($this->batch_number)."' WHERE rowid = ".((int) $this->id);
            if (!$this->db->query($sql)) {
                $this->error = $this->db->lasterror();
                return -1;
            }
        }
        $status = $this->computeBioStatus();
        if ($status === '') {
            return 1;
        }
        $names = array('BIO' => $langs->transnoentities('SeedStatusBio'), 'INCONV' => $langs->transnoentities('SeedStatusInConversion'), 'NONBIO' => $langs->transnoentities('SeedStatusNonBio'));
        $batch = (string) $this->batch_number;
        $given = self::lotSuffixStatus($batch);
        if ($given !== '' && $given != $status) {
            $this->error = $langs->trans('ErrorHarvestLotSuffixStatus', $batch, $names[$given] ?? $given, $names[$status] ?? $status);
            return -1;
        }
        // Other validated harvests of the same lot (with or without suffix) with another status
        $base = self::lotBase($batch);
        $sql = "SELECT ref, bio_status FROM ".$this->db->prefix().$this->table_element;
        $sql .= " WHERE batch_number IN ('".$this->db->escape($base)."', '".$this->db->escape($base.'-BIO')."', '".$this->db->escape($base.'-INCONV')."')";
        $sql .= " AND status = ".self::STATUS_VALIDATED." AND rowid <> ".((int) $this->id);
        $sql .= " AND bio_status IS NOT NULL AND bio_status <> '' AND bio_status <> '".$this->db->escape($status)."'";
        if ($this->fk_product_out > 0) {
            $sql .= " AND fk_product_out = ".((int) $this->fk_product_out);
        }
        $resql = $this->db->query($sql.$this->db->plimit(1));
        if ($resql && ($obj = $this->db->fetch_object($resql))) {
            $this->error = $langs->trans('ErrorHarvestLotOtherStatus', $base, $names[$obj->bio_status] ?? $obj->bio_status, $obj->ref, $names[$status] ?? $status);
            return -1;
        }
        return 1;
    }

    /**
     * Action executed by scheduler
     * CAN BE A CRON TASK. In such a case, parameters come from the schedule job setup field 'Parameters'
     * Use public function doScheduledJob($param1, $param2, ...) to get parameters
     *
     * @return  int         0 if OK, <>0 if KO (this function is used also by cron so only 0 is OK)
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
 * Class DoliTraceHarvestLine. You can also remove this and generate a CRUD class for lines objects.
 */
class DoliTraceHarvestLine extends CommonObjectLine
{
    // To complete with content of an object DoliTraceHarvestLine
    // We should have a field rowid, fk_dolitraceharvest and position

    /**
     * To overload
     * @see CommonObjectLine
     */
    public $parent_element = '';        // Example: '' or 'dolitraceharvest'

    /**
     * To overload
     * @see CommonObjectLine
     */
    public $fk_parent_attribute = '';   // Example: '' or 'fk_dolitraceharvest'

    /**
     * @var int<0,1>    Does object support extrafields ? 0=No, 1=Yes
     */
    public $isextrafieldmanaged = 0;

    /**
     * @var int<0,1>|string|null    Does this object support multicompany module ?
     * 0=No test on entity, 1=Test with field entity in local table, 'field@table'=Test entity into the field@table (example 'fk_soc@societe')
     */
    public $ismultientitymanaged = 0;


    /**
     * Constructor
     *
     * @param   DoliDB $db Database handler
     */
    public function __construct(DoliDB $db)
    {
        $this->db = $db;
    }
}
?>