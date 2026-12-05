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
 * \file        class/dolitracecropplan.class.php
 * \ingroup     dolitrace
 * \brief       This file is a CRUD class file for DoliTraceCropplan (Create/Read/Update/Delete)
 */

// Put here all includes required by your class file
require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';
dol_include_once('/dolitrace/lib/dolitrace_ref.lib.php');
//require_once DOL_DOCUMENT_ROOT . '/societe/class/societe.class.php';
//require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';
dol_include_once('/dolifarm/lib/dolifarm.lib.php');
dol_include_once('/dolitrace/lib/dolitrace_period.lib.php');


/**
 * Class for DoliTraceCropplan
 */
class DoliTraceCropplan extends CommonObject
{
    /**
     * @var string      ID of module.
     */
    public $module = 'dolitrace';

    /**
     * @var string      ID to identify managed object.
     */
    public $element = 'dolitracecropplan';

    /**
     * @var string      Prefix to check for any trigger code of any business class to prevent bad value for trigger code.
     * @see CommonTrigger::call_trigger()
     */
    public $TRIGGER_PREFIX = 'DOLITRACE_CROPPLAN';  // Will be used to build trgiger keys 'DOLITRACE_CROPPLAN_MODIFY', ...

    /**
     * @var string      Name of table without prefix where object is stored. This is also the key used for extrafields management (so extrafields know the link to the parent table).
     */
    public $table_element = 'dolitrace_cropplan';

    /**
     * @var string      If permission must be checked with hasRight('dolitrace', 'read') and not hasright('dolitrace', 'dolitracecropplan', 'read'), you can uncomment this line
     */
    //public $element_for_permission = 'dolitrace';

    /**
     * @var string      String with name of icon for dolitracecropplan. Must be a 'fa-xxx' fontawesome code (or 'fa-xxx_fa_color_size') or 'dolitracecropplan@dolitrace' if picto is file 'img/object_dolitracecropplan.png'.
     */
    public $picto = 'fa-seedling';

    /**
     * @var int<0,1>    Does object support extrafields ? 0=No, 1=Yes
     */
    public $isextrafieldmanaged = 0;

    /**
     * @var int<0,1>|string     Does this object support multicompany module ?
     * 0=No test on entity, 1=Test with field entity in local table, 'field@table'=Test entity into the field@table (example 'fk_soc@societe')
     */
    public $ismultientitymanaged = 1;


    const STATUS_DRAFT = 0;
    const STATUS_VALIDATED = 1;
    const STATUS_CLOSED = 2;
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
        "ref" => array("type" => "varchar(128)", "label" => "Ref", 'searchall' => 1, "enabled" => "1", 'position' => 15, 'notnull' => 0, "visible" => "5", "csslist" => "tdoverflowmax150", "showoncombobox" => "1",),
        "entity" => array("type" => "integer", "label" => "Entity", "enabled" => "1", 'position' => 16, 'notnull' => 1, "visible" => 0, 'default' => 1),
        "uuid" => array("type" => "varchar(36)", "label" => "Uuid", "enabled" => "1", 'position' => 20, 'notnull' => 0, "visible" => "0",),
        "label" => array("showoncombobox" => 2, "type" => "varchar(255)", "label" => "Label", 'searchall' => 1, "enabled" => "1", 'position' => 25, 'notnull' => 0, "visible" => "1", "alwayseditable" => "1", "css" => "minwidth300", "cssview" => "wordbreak", "csslist" => "tdoverflowmax150",),
        
        "fk_soc" => array("type" => "integer:Societe:societe/class/societe.class.php:1", "label" => "ThirdParty", "picto" => "company", "enabled" => "1", 'position' => 30, 'notnull' => 1, "visible" => "-1", "css" => "maxwidth500 widthcentpercentminusxx", "csslist" => "tdoverflowmax150",),
        "fk_dossier" => array("type" => "integer:DoliFarmFarmDossier:dolifarm/class/dolifarmfarmdossier.class.php:0", "label" => "FarmDossier", "enabled" => "1", "position" => 32, "notnull" => 1, "visible" => "1", "index" => 1,),
        "fk_plot" => array("type" => "integer:DoliFarmPlot:custom/dolifarm/class/dolifarmplot.class.php:1", "label" => "Fkplot", "enabled" => "1", 'position' => 35, 'notnull' => 1, "visible" => "-1", "css" => "maxwidth500 widthcentpercentminusxx",),
        "pcg_ref" => array("type" => "varchar(64)", "label" => "CropPlanPcgRef", "enabled" => "1", 'position' => 36, 'notnull' => 0, "visible" => "-1", "alwayseditable" => "1", "help" => "CropPlanPcgRefHelp", "css" => "maxwidth200",),

        // Link to Crop (DoliTrace) - Note: Assuming you will create this class
        "fk_output_product" => array("type" => "integer:Product:product/class/product.class.php:1","get_name_url_params" => "1::0:-1:0::1","label" => "ProductOut","picto" => "product","enabled" => "1","position" => 41,"notnull" => 0,"visible" => "-1","index" => 1,"css" => "maxwidth500 widthcentpercentminusxx","help" => "ProductOutHelp",),
        "fk_crop" => array("type" => "sellist:dolifarm_crops:label:rowid::status=1","label" => "CropPlanCrop","enabled" => "1","position" => 40,"notnull" => 1,"visible" => "-1", "css" => "minwidth300",),        
        "fk_project" => array("type" => "integer:Project:projet/class/project.class.php", "label" => "Fkproject", "help" => "CropPlanProjectHelp", "picto" => "project", "enabled" => "isModEnabled('project')", 'position' => 45, 'notnull' => 0, "visible" => "-1", "css" => "maxwidth500 widthcentpercentminusxx", "csslist" => "tdoverflowmax150",),
        "season" => array("type" => "int", "label" => "Season", "enabled" => "1", 'position' => 50, 'notnull' => 1, "visible" => "0",),
        "date_start" => array("type" => "date", "label" => "Datestart", "enabled" => "1", 'position' => 55, 'notnull' => 1, "visible" => "-1",),
        "date_end" => array("type" => "date", "label" => "Dateend", "enabled" => "1", 'position' => 60, 'notnull' => 1, "visible" => "-1",),
        
        "estimated_yield" => array("type" => "double(24,8)", "label" => "Estimatedyield", "help" => "EstimatedyieldHelp", "css" => "maxwidth100", "enabled" => "1", 'position' => 65, 'notnull' => 0, "visible" => "-1",),
        "yield_unit" => array("type" => "select", "label" => "CropPlanYieldUnit", "enabled" => "1", 'position' => 66, 'notnull' => 0, "visible" => "-1", "arrayofkeyval" => array(), "default" => "q", "help" => "CropPlanYieldUnitHelp",),
        "cost_material" => array("type" => "double(24,8)", "label" => "Costmaterial", "enabled" => "1", 'position' => 70, 'notnull' => 0, "visible" => "-1", "noteditable" => "1",),
        "cost_manpower" => array("type" => "double(24,8)", "label" => "Costmanpower", "enabled" => "1", 'position' => 75, 'notnull' => 0, "visible" => "-1", "noteditable" => "1",),
        "cost_energy" => array("type" => "double(24,8)", "label" => "Costenergy", "enabled" => "1", 'position' => 80, 'notnull' => 0, "visible" => "-1", "noteditable" => "1",),
        "cost_service" => array("type" => "double(24,8)", "label" => "Costservice", "enabled" => "1", 'position' => 82, 'notnull' => 0, "visible" => "-1", "noteditable" => "1",),
        "actual_cost" => array("type" => "double(24,8)", "label" => "Actualcost", "enabled" => "1", 'position' => 85, 'notnull' => 0, "visible" => "-1", "noteditable" => "1",),
        
        "status" => array("type" => "int", "label" => "Status", "enabled" => "1", 'position' => 500, 'notnull' => 0, "visible" => "2", "noteditable" => "1", "arrayofkeyval" => array("0" => "Draft", "1" => "Enabled", "2" => "Closed", "9" => "Disabled"),),
        "note_public" => array("type" => "text", "label" => "NotePublic", "enabled" => "1", 'position' => 95, 'notnull' => 0, "visible" => "0", "cssview" => "wordbreak",),
        
        "datec" => array("type" => "datetime", "label" => "DateCreation", "enabled" => "1", 'position' => 125, 'notnull' => 0, "visible" => "-2",),
        "date_valid" => array("type" => "datetime", "label" => "DateValidation", "enabled" => "1", 'position' => 126, 'notnull' => 0, "visible" => "-2",),
        "tms" => array("type" => "timestamp", "label" => "DateModification", "enabled" => "1", 'position' => 105, 'notnull' => 0, "visible" => "-2",),
        "fk_user_creat" => array("type" => "integer:User:user/class/user.class.php", "label" => "UserAuthor", "picto" => "user", "enabled" => "1", 'position' => 110, 'notnull' => 0, "visible" => "-2", "css" => "maxwidth500 widthcentpercentminusxx", "csslist" => "tdoverflowmax150",),
        "fk_user_modif" => array("type" => "integer:User:user/class/user.class.php", "label" => "UserModif", "picto" => "user", "enabled" => "1", 'position' => 115, 'notnull' => -1, "visible" => "-2", "css" => "maxwidth500 widthcentpercentminusxx", "csslist" => "tdoverflowmax150",),
        "import_key" => array("type" => "varchar(14)", "label" => "ImportId", "enabled" => "1", 'position' => 900, 'notnull' => 0, "visible" => "-2",),
        "model_pdf" => array("type" => "varchar(255)", "label" => "ModelPDF", "enabled" => "1", 'position' => 910, 'notnull' => 0, "visible" => "0",),
        "last_main_doc" => array("type" => "varchar(255)", "label" => "LastMainDoc", "enabled" => "1", 'position' => 920, 'notnull' => 0, "visible" => "0",),
    );
    public $rowid;
    public $ref;
    public $entity;
    public $uuid;
    public $label;
    public $fk_soc;
    public $fk_dossier;
    public $fk_plot;
    public $pcg_ref;
    public $fk_crop;
    public $fk_project;
    public $fk_output_product;

    /**
     * @var int	Plan whose need of technical inputs was copied at the creation (0 none)
     */
    public $need_copied_from = 0;
    public $season;
    public $date_start;
    public $date_end;
    public $estimated_yield;
    /**
     * @var string	Unit of the estimated production (short label of the dictionary of the units, as the harvests)
     */
    public $yield_unit;
    public $cost_material;
    public $cost_manpower;
    public $cost_energy;
    /**
     * @var float|string|null Services of third parties (computed)
     */
    public $cost_service;
    public $actual_cost;
    public $status;
    public $note_public;
    public $datec;
    public $date_valid;
    public $tms;
    public $fk_user_creat;
    public $fk_user_modif;
    public $import_key;
    public $model_pdf;
    public $last_main_doc;
    // END MODULEBUILDER PROPERTIES



    // If this object has a subtable with lines

    // /**
    //  * @var string    Name of subtable line
    //  */
    // public $table_element_line = 'dolitrace_dolitracecropplanline';

    // /**
    //  * @var string    Field name with ID of parent key if this object has a parent, Or Field name of in child tables to link to this record.
    //  */
    // public $fk_element = 'fk_dolitracecropplan';

    // /**
    //  * @var string    Name of subtable class that manage subtable lines
    //  */
    // public $class_element_line = 'DoliTraceCropplanline';

    // /**
    //  * @var array    List of child tables. To test if we can delete object.
    //  */
    // protected $childtables = array('mychildtable' => array('name'=>'DoliTraceCropplan', 'fk_element'=>'fk_dolitracecropplan'));

    // /**
    //  * @var array    List of child tables. To know object to delete on cascade.
    //  * If name matches '@ClassName:FilePathClass:ParentFkFieldName' (the recommended mode) it will
    //  * call method ClassName->deleteByParentField(parentId, 'ParentFkFieldName') to fetch and delete child object.
    //  * Using an array like childtables should not be implemented because a child may have other child, so we must only use the method that call deleteByParentField().
    //  */
    // protected $childtablesoncascade = array('dolitrace_dolitracecropplandet');

    // /**
    //  * @var DoliTraceCropplanLine[]     Array of subtable lines
    //  */
    // public $lines = array();



    /**
     * @var int<0,1>	1 to validate the record right after its creation (card, setup DOLITRACE_AUTOVALIDATE_CROPPLAN)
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
		// Unit of the estimated production: the units of the harvests
		if (dol_include_once('/dolitrace/lib/dolitrace_units.lib.php')) {
			$this->fields['yield_unit']['arrayofkeyval'] = dolitraceUnitOptions($db);
		}
		$this->picto = dolifarm_get_fa_icon('cropplan');

        if (!getDolGlobalInt('MAIN_SHOW_TECHNICAL_ID') && isset($this->fields['rowid']) && !empty($this->fields['ref'])) {
            $this->fields['rowid']['visible'] = 0;
        }
        if (!isModEnabled('multicompany') && isset($this->fields['entity'])) {
            $this->fields['entity']['enabled'] = 0;
        }

        // Example to show how to set values of fields definition dynamically
        /*if ($user->hasRight('dolitrace', 'dolitracecropplan', 'read')) {
            $this->fields['myfield']['visible'] = 1;
            $this->fields['myfield']['noteditable'] = 0;
        }*/
        
        // Costruzione Filtro. Nota: Non iniziamo con AND.
        $farm_type_id = getFarmTypeId($this->db);
        if ($farm_type_id > 0) {
            // Filtro attivo: Aziende attive che hanno il tipo Farm
            $filter_farm = "(status:=:1) and (fk_typent:=:" . ((int)$farm_type_id) . ")";
        } else {
            // Fallback sicuro se il dizionario non è ancora configurato
            $filter_farm = "(status:=:1)";
        }
        // Filtriamo le aziende agricole
        $this->fields['fk_soc']['type'] = "integer:Societe:societe/class/societe.class.php:1:$filter_farm";
		// Drop-down lists only with the farms the user can see, farm only among the managed farms (doliFarm)
		dol_include_once('/dolifarm/lib/dolifarm_access.lib.php');
		if (function_exists('dolifarmRestrictLinkFields')) {
			dolifarmRestrictLinkFields($this, array('fk_dossier', 'fk_plot'));
		}
      //   $this->fields['fk_plot']['type'] = "integer:DoliFarmPlot:custom/dolifarm/class/dolifarmplot.class.php:1:(fk_soc:=:13)";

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
     * Create object into database
     *
     * @param   User        $user       User that creates
     * @param   int<0,1>    $notrigger  0=launch triggers after, 1=disable triggers
     * @return  int<-1,max>             Return integer <0 if KO, Id of created object if OK
     */
    public function create(User $user, $notrigger = 0)
    {
        // Add automatic value for entity if not set
        if (! isset($this->entity)) {
            global $conf;
            $this->entity = $conf->entity;
        } 
        // Generazione UUID: sarà il codice di tracciabilità del piano di produzione associato a tutte le raccolte e alle operazioni
        // Ci assicuriamo che UUID sia univoco- 
        if (empty($this->uuid)) {
            $uuid_is_unique = false;
            
            // Ciclo finché non trovo un UUID libero
            while (!$uuid_is_unique) {
                // A. Generazione Candidato
                $candidate_uuid = dol_hash(uniqid(mt_rand(), true), 'md5');
                
                // B. Verifica esistenza nel DB
                $sql_check = "SELECT rowid FROM " . $this->db->prefix() . $this->table_element . " WHERE uuid = '" . $this->db->escape($candidate_uuid) . "'";
                $res_check = $this->db->query($sql_check);
                if (!$res_check) {
                    // Without the check the plan is not created: an error of the database is not a free code
                    $this->error = $this->db->lasterror();
                    return -1;
                }
                
                if ($this->db->num_rows($res_check) == 0) {
                    // C. Trovato! È unico.
                    $this->uuid = $candidate_uuid;
                    $uuid_is_unique = true;
                }
                // Se num_rows > 0, il ciclo si ripete e ne genera un altro
            }
        }
        if ($this->checkPeriod() < 0) {
            return -1;
        }
        // Harvested product: when empty, the one of the latest plan of the farm with the same crop
        if (empty($this->fk_output_product) && (int) $this->fk_crop > 0) {
            $this->fk_output_product = self::outputProductForCrop($this->db, (int) $this->fk_crop, (int) $this->fk_soc);
        }
        // Draft: provisional ref unique until the id is known, then "(PROV<id>)" as the core does (the ref is a unique key)
        $provisional = false;
        if (empty($this->ref) || $this->ref == '(PROV)') {
            $this->ref = '(PROV-'.bin2hex(random_bytes(6)).')';
            $provisional = true;
        }

        $result = $this->createCommon($user, $notrigger);
        if ($result > 0 && $provisional) {
            $sql = "UPDATE ".$this->db->prefix().$this->table_element." SET ref = '(PROV".((int) $this->id).")' WHERE rowid = ".((int) $this->id);
            if ($this->db->query($sql)) {
                $this->ref = '(PROV'.((int) $this->id).')';
            } else {
                $this->error = $this->db->lasterror();
                return -1;
            }
        }

        // Need of technical inputs: the lines of the latest plan with the same crop (same farm first)
        if ($result > 0 && empty($this->context['createfromclone'])) {
            dol_include_once('/dolitrace/lib/dolitrace_need.lib.php');
            $sourceid = dolitraceNeedSourcePlan($this->db, (int) $this->fk_crop, (int) $this->fk_soc, (int) $this->id);
            if ($sourceid > 0 && dolitraceNeedCopy($this->db, $user, $sourceid, (int) $this->id) > 0) {
                $this->need_copied_from = $sourceid;
                global $langs;
                $langs->load('dolitrace@dolitrace');
                $source = new self($this->db);
                if ($source->fetch($sourceid) > 0) {
                    setEventMessages($langs->trans('CropPlanNeedCopied', $source->ref), null, 'mesgs');
                }
            }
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

        // Clear fields
        if (property_exists($object, 'ref')) {
            $object->ref = empty($this->fields['ref']['default']) ? "Copy_Of_".$object->ref : $this->fields['ref']['default'];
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

        // Need of technical inputs of the plan copied
        if (!$error) {
            dol_include_once('/dolitrace/lib/dolitrace_need.lib.php');
            if (dolitraceNeedCopy($this->db, $user, (int) $fromid, (int) $object->id) < 0) {
                $error++;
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
        if ($this->checkPeriod() < 0) {
            return -1;
        }
        return $this->updateCommon($user, $notrigger);
    }

    /**
     * Farm dossiers of a farm that are not canceled (normally one for each farm)
     *
     * @param   DoliDB  $db     Database handler
     * @param   int     $socid  Farm
     * @return  array<int,string>   Id => ref
     */
    public static function farmDossiers($db, $socid)
    {
        $dossiers = array();
        $resql = $db->query("SELECT rowid, ref FROM ".$db->prefix()."dolifarm_farmdossier WHERE fk_soc = ".((int) $socid)." AND entity IN (".getEntity('dolifarmfarmdossier').") AND status <> 9 ORDER BY rowid DESC");
        if ($resql) {
            while ($obj = $db->fetch_object($resql)) {
                $dossiers[(int) $obj->rowid] = (string) $obj->ref;
            }
            $db->free($resql);
        }
        return $dossiers;
    }

    /**
     * Harvested product of the latest plan with this crop: of the same farm first, then of any farm of the entity
     *
     * @param	DoliDB	$db			Database handler
     * @param	int		$cropid		Crop (dictionary dolifarm_crops)
     * @param	int		$socid		Farm (third party), 0 for any
     * @return	int|null			Product, null if none
     */
    public static function outputProductForCrop($db, int $cropid, int $socid = 0)
    {
        $sql = "SELECT fk_output_product FROM ".$db->prefix()."dolitrace_cropplan";
        $sql .= " WHERE entity IN (".getEntity('dolitracecropplan').") AND fk_crop = ".((int) $cropid)." AND fk_output_product > 0";
        $sql .= " ORDER BY ".($socid > 0 ? "CASE WHEN fk_soc = ".((int) $socid)." THEN 0 ELSE 1 END, " : "")."date_start DESC, rowid DESC";
        $sql .= $db->plimit(1);
        $resql = $db->query($sql);
        if ($resql && ($obj = $db->fetch_object($resql))) {
            return (int) $obj->fk_output_product;
        }
        return null;
    }

    /**
     * Check the period of the plan: end not before the start, operations, treatments and harvests inside it
     *
     * @return  int     <0 if KO, >0 if OK
     */
    public function checkPeriod()
    {
        global $langs;

        $start = dolitracePeriodDay($this->date_start, false);
        $end = dolitracePeriodDay($this->date_end, false);
        if ($start !== '' && $end !== '' && $end < $start) {
            $langs->load('dolitrace@dolitrace');
            $this->error = $langs->trans('ErrorCropPlanDateEnd');
            return -1;
        }
        // Dossier: the one of the farm of the plan, set automatically when the farm has only one
        if (empty($this->fk_dossier) && (int) $this->fk_soc > 0) {
            $dossiers = self::farmDossiers($this->db, (int) $this->fk_soc);
            if (count($dossiers) == 1) {
                $this->fk_dossier = (int) array_key_first($dossiers);
            } elseif (count($dossiers) == 0) {
                $langs->loadLangs(array('dolitrace@dolitrace'));
                $this->error = $langs->trans('ErrorCropPlanNoDossier');
                return -1;
            }
        }
        // Dossier and plot of the farm of the plan
        $prefix = $this->db->prefix();
        foreach (array('fk_dossier' => array('dolifarm_farmdossier', 'FarmDossier'), 'fk_plot' => array('dolifarm_plot', 'Fkplot')) as $field => $link) {
            if (empty($this->$field) || empty($this->fk_soc)) {
                continue;
            }
            $resql = $this->db->query("SELECT fk_soc FROM ".$prefix.$link[0]." WHERE rowid = ".((int) $this->$field));
            $obj = ($resql ? $this->db->fetch_object($resql) : null);
            if ($obj && (int) $obj->fk_soc > 0 && (int) $obj->fk_soc != (int) $this->fk_soc) {
                $langs->loadLangs(array('dolitrace@dolitrace', 'dolifarm@dolifarm'));
                $this->error = $langs->trans('ErrorCropPlanOtherFarm', $langs->transnoentitiesnoconv($link[1]));
                return -1;
            }
        }
        if ($this->id > 0) {
            $error = dolitracePlanRecordsOutsideError($this->db, (int) $this->id, $start, $end);
            if ($error !== '') {
                $this->error = $error;
                return -1;
            }
        }
        return 1;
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
        $result = $this->deleteCommon($user, $notrigger);
        if ($result > 0) {
            $this->db->query("DELETE FROM ".$this->db->prefix()."dolitrace_cropplan_need WHERE fk_cropplan = ".((int) $this->id));
        }
        return $result;
        //return $this->deleteCommon($user, $notrigger, 1);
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
            if (!empty($this->fields['date_validation'])) {
                $sql .= ", date_validation = '".$this->db->idate($now)."'";
            }
            if (!empty($this->fields['fk_user_valid'])) {
                $sql .= ", fk_user_valid = ".((int) $user->id);
            }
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
                $result = $this->call_trigger('DOLITRACE_CROPPLAN_VALIDATE', $user);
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
                $sql .= " WHERE filename LIKE '".$this->db->escape($this->ref)."%' AND filepath IN ('dolitrace/dolitracecropplan/".$this->db->escape($this->ref)."', 'dolitracecropplan/".$this->db->escape($this->ref)."') and entity = ".$conf->entity;
                $resql = $this->db->query($sql);
                if (!$resql) {
                    $error++;
                    $this->error = $this->db->lasterror();
                }
                $sql = 'UPDATE '.$this->db->prefix()."ecm_files set filepath = CONCAT(SUBSTR(filepath, 1, LENGTH(filepath) - ".strlen($this->ref)."), '".$this->db->escape($this->newref)."')";
                $sql .= " WHERE filepath IN ('dolitrace/dolitracecropplan/".$this->db->escape($this->ref)."', 'dolitracecropplan/".$this->db->escape($this->ref)."') and entity = ".$conf->entity;
                $resql = $this->db->query($sql);
                if (!$resql) {
                    $error++;
                    $this->error = $this->db->lasterror();
                }

                // We rename directory ($this->ref = old ref, $num = new ref) in order not to lose the attachments
                $oldref = dol_sanitizeFileName($this->ref);
                $newref = dol_sanitizeFileName($num);
                $dirsource = $conf->dolitrace->dir_output.'/dolitracecropplan/'.$oldref;
                $dirdest = $conf->dolitrace->dir_output.'/dolitracecropplan/'.$newref;
                if (!$error && file_exists($dirsource)) {
                    dol_syslog(get_class($this)."::validate() rename dir ".$dirsource." into ".$dirdest);

                    if (@rename($dirsource, $dirdest)) {
                        dol_syslog("Rename ok");
                        // Rename docs starting with $oldref with $newref
                        $listoffiles = dol_dir_list($conf->dolitrace->dir_output.'/dolitracecropplan/'.$newref, 'files', 1, '^'.preg_quote($oldref, '/'));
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

        return $this->setStatusCommon($user, self::STATUS_DRAFT, $notrigger, 'DOLITRACE_CROPPLAN_UNVALIDATE');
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

        return $this->setStatusCommon($user, self::STATUS_CANCELED, $notrigger, 'DOLITRACE_CROPPLAN_CANCEL');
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

        return $this->setStatusCommon($user, self::STATUS_VALIDATED, $notrigger, 'DOLITRACE_CROPPLAN_REOPEN');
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
            return ['optimize' => $langs->trans("ShowDoliTraceCropplan")];
        }
        $datas['picto'] = img_picto('', $this->picto).' <u>'.$langs->trans("DoliTraceCropplan").'</u>';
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

        $baseurl = dol_buildpath('/dolitrace/dolitracecropplan_card.php', 1);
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
                $label = $langs->trans("ShowDoliTraceCropplan");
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
            $this->labelStatus[self::STATUS_VALIDATED] = $langs->transnoentitiesnoconv('CropPlanStatusInProgress');
            
            // [FIX] Aggiunta gestione Stato 2 (Closed/Archived)
            $this->labelStatus[self::STATUS_CLOSED] = $langs->transnoentitiesnoconv('Closed');
            
            $this->labelStatus[self::STATUS_CANCELED] = $langs->transnoentitiesnoconv('Disabled');
            
            $this->labelStatusShort[self::STATUS_DRAFT] = $langs->transnoentitiesnoconv('Draft');
            $this->labelStatusShort[self::STATUS_VALIDATED] = $langs->transnoentitiesnoconv('CropPlanStatusInProgress');
            
            // [FIX] Aggiunta gestione Stato 2 Short
            $this->labelStatusShort[self::STATUS_CLOSED] = $langs->transnoentitiesnoconv('Closed');
            
            $this->labelStatusShort[self::STATUS_CANCELED] = $langs->transnoentitiesnoconv('Disabled');
        }

        $statusType = 'status'.$status;
        // Assegniamo un colore specifico per lo stato Chiuso (status6 è grigio/chiuso in Dolibarr standard)
        if ($status == self::STATUS_CLOSED) {
            $statusType = 'status6';
        }
        $statusType = 'status'.$status;
       if ($status == self::STATUS_VALIDATED) $statusType = 'status1';
       if ($status == self::STATUS_CANCELED) {
            $statusType = 'status9'; // O status4 a seconda del tema, status9 è spesso rosso/errore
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
     * @return DoliTraceCropplanLine[]|int      array of lines if OK, <0 if KO
     */
    public function getLinesArray()
    {
        $this->lines = array();

        $objectline = new DoliTraceCropplanLine($this->db);
        $result = $objectline->fetchAll('ASC', 'position', 0, 0, '(fk_dolitracecropplan:=:'.((int) $this->id).')');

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

        if (!getDolGlobalString('DOLITRACE_CROPPLAN_ADDON')) {
            $conf->global->DOLITRACE_CROPPLAN_ADDON = 'mod_dolitracecropplan_standard';
        }

        if (getDolGlobalString('DOLITRACE_CROPPLAN_ADDON')) {
            $mybool = false;

            $file = getDolGlobalString('DOLITRACE_CROPPLAN_ADDON').".php";
            $classname = getDolGlobalString('DOLITRACE_CROPPLAN_ADDON');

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
                '@phan-var-force ModeleNumRefDoliTraceCropplan $obj';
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
                $modele = getDolGlobalString('CROPPLAN_ADDON_PDF', 'scheda_dolitracecropplan');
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
 * Class DoliTraceCropplanLine. You can also remove this and generate a CRUD class for lines objects.
 */
class DoliTraceCropplanLine extends CommonObjectLine
{
    // To complete with content of an object DoliTraceCropplanLine
    // We should have a field rowid, fk_dolitracecropplan and position

    /**
     * To overload
     * @see CommonObjectLine
     */
    public $parent_element = '';        // Example: '' or 'dolitracecropplan'

    /**
     * To overload
     * @see CommonObjectLine
     */
    public $fk_parent_attribute = '';   // Example: '' or 'fk_dolitracecropplan'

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