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
 * \file    lib/dolitrace_weather.lib.php
 * \ingroup dolitrace
 * \brief   Weather conditions of treatments and operations, from doliField (only when doliField is enabled)
 *
 * The conditions of the plot of the production plan in the period of the record are read from the weather point of
 * doliField (observed, reanalysis or the last forecast of each hour). They are proposed on the draft and copied as
 * text in the record at the validation when the field is empty: the validated record does not depend on data that
 * change later (a forecast replaced by the reanalysis).
 */

/**
 * Tell if the weather of doliField can be used
 *
 * @return	bool
 */
function dolitraceWeatherAvailable(): bool
{
	return isModEnabled('dolifield') && dol_include_once('/dolifield/class/dolifieldweather.class.php') && class_exists('DoliFieldWeather');
}

/**
 * Weather conditions of the plot of a production plan in a period
 *
 * @param	DoliDB	$db				Database handler
 * @param	int		$fk_cropplan	Id of the production plan
 * @param	int		$from			Start (timestamp)
 * @param	int		$to				End (timestamp, 0 = one hour)
 * @return	?array<string,mixed>	Conditions (DoliFieldWeather::getConditions()), null if not available
 */
function dolitraceWeatherConditions(DoliDB $db, int $fk_cropplan, int $from, int $to = 0): ?array
{
	if ($fk_cropplan <= 0 || $from <= 0 || !dolitraceWeatherAvailable()) {
		return null;
	}
	$resql = $db->query("SELECT fk_plot FROM ".$db->prefix()."dolitrace_cropplan WHERE rowid = ".((int) $fk_cropplan));
	$obj = ($resql ? $db->fetch_object($resql) : null);
	if (!$obj || !($obj->fk_plot > 0)) {
		return null;
	}
	$weather = new DoliFieldWeather($db);
	return $weather->getConditions((int) $obj->fk_plot, $from, $to);
}

/**
 * Text of the weather conditions to copy in a record
 *
 * @param	?array<string,mixed>	$conditions		Conditions (dolitraceWeatherConditions())
 * @param	int						$maxlength		Size of the field
 * @return	string									'' if no conditions
 */
function dolitraceWeatherText(?array $conditions, int $maxlength): string
{
	global $conf, $langs, $mysoc;

	if ($conditions === null || !class_exists('DoliFieldWeather')) {
		return '';
	}
	// The text is saved in the record: in the language of the installation (or, when it is automatic, of the
	// company or of its country), not in the one of who validates (a user, the field app or a job), so all the
	// records of the register read the same (audit 02, CAMPO-01)
	$code = getDolGlobalString('MAIN_LANG_DEFAULT');
	if (($code === '' || $code === 'auto') && is_object($mysoc)) {
		$code = (string) ($mysoc->default_lang ?? '');
		if (($code === '' || $code === 'auto') && !empty($mysoc->country_code)) {
			$code = strtolower($mysoc->country_code).'_'.strtoupper($mysoc->country_code);
		}
	}
	if (!preg_match('/^[a-z]{2}_[A-Z]{2}$/', $code) || !is_dir(DOL_DOCUMENT_ROOT.'/langs/'.$code) || !is_object($langs) || $langs->defaultlang === $code) {
		return DoliFieldWeather::formatConditions($conditions, $maxlength);
	}
	$userlangs = $langs;
	$langs = new Translate('', $conf);
	$langs->setDefaultLang($code);
	$langs->loadLangs(array('main', 'dolifield@dolifield'));
	try {
		return DoliFieldWeather::formatConditions($conditions, $maxlength);
	} finally {
		$langs = $userlangs;
	}
}

/**
 * Warnings on the weather of a treatment of plant protection (wind, rain, temperature over the thresholds of doliField)
 *
 * @param	?array<string,mixed>	$conditions		Conditions (dolitraceWeatherConditions())
 * @return	string[]								Translated warnings
 */
function dolitraceWeatherWarnings(?array $conditions): array
{
	if ($conditions === null || !class_exists('DoliFieldWeather')) {
		return array();
	}
	return DoliFieldWeather::conditionWarnings($conditions);
}

/**
 * Number of a field of the weather observed (typed with comma or point), null if empty
 *
 * @param	mixed	$value	Value
 * @return	?float
 */
function dolitraceWeatherObsNumber($value): ?float
{
	if ($value === null || $value === '') {
		return null;
	}
	if (is_string($value)) {
		$value = str_replace(',', '.', trim($value));
		if ($value === '' || !is_numeric($value)) {
			return null;
		}
	}
	return (float) $value;
}

/**
 * Check the weather observed in the field of a record and complete it: without a time of the reading the start of the
 * record; without values no time
 *
 * @param	object		$object		Record (properties weather_obs_date, weather_obs_temp, weather_obs_wind, weather_obs_rh)
 * @param	mixed		$start		Start of the record (timestamp or string)
 * @param	mixed		$end		End of the record (timestamp or string, empty = start)
 * @return	string					Error, '' if OK
 */
function dolitraceWeatherObsCheck($object, $start, $end): string
{
	global $langs;

	$langs->load('dolitrace@dolitrace');
	$time = function ($value) {
		if ($value === null || $value === '') {
			return null;
		}
		return (is_numeric($value) ? (int) $value : (int) dol_stringtotime($value));
	};
	$limits = array('weather_obs_temp' => array(-30, 55, 'WeatherObsTemp'), 'weather_obs_wind' => array(0, 60, 'WeatherObsWind'), 'weather_obs_rh' => array(0, 100, 'WeatherObsRh'));
	$values = 0;
	foreach ($limits as $field => $limit) {
		if (is_string($object->$field) && trim($object->$field) !== '' && !is_numeric(str_replace(',', '.', trim($object->$field)))) {
			return $langs->transnoentities('ErrorWeatherObsValue', $langs->transnoentities($limit[2]), $limit[0], $limit[1]);
		}
		$value = dolitraceWeatherObsNumber($object->$field);
		if ($value !== null && ($value < $limit[0] || $value > $limit[1])) {
			return $langs->transnoentities('ErrorWeatherObsValue', $langs->transnoentities($limit[2]), $limit[0], $limit[1]);
		}
		$object->$field = $value;
		$values += ($value !== null ? 1 : 0);
	}
	$start = $time($start);
	$end = $time($end);
	$obsdate = $time($object->weather_obs_date);
	if (!$values) {
		$object->weather_obs_date = null;
		return '';
	}
	if (empty($obsdate)) {
		$obsdate = $start;
	}
	// Reading near the record: from 12 hours before the start to 12 hours after the end, not in the future
	if (!empty($start) && !empty($obsdate)) {
		$last = (!empty($end) ? $end : $start) + 12 * 3600;
		if ($obsdate < $start - 12 * 3600 || $obsdate > $last || $obsdate > dol_now() + 3600) {
			return $langs->transnoentities('ErrorWeatherObsDate', dol_print_date($obsdate, 'dayhour', 'tzuserrel'));
		}
	}
	$object->weather_obs_date = $obsdate;
	return '';
}

/**
 * Warnings on the weather observed in the field with a treatment of plant protection: wind and temperature over the
 * thresholds of doliField (5 m/s and 30 degrees C without doliField)
 *
 * @param	object	$object		Record
 * @return	string[]			Translated warnings
 */
function dolitraceWeatherObsWarnings($object): array
{
	global $langs;

	$langs->load('dolitrace@dolitrace');
	$limit = (dolitraceWeatherAvailable() ? DoliFieldWeather::thresholds() : array('wind' => 5.0, 'temp' => 30.0));
	$warnings = array();
	$wind = dolitraceWeatherObsNumber($object->weather_obs_wind ?? null);
	if ($wind !== null && $wind > $limit['wind']) {
		$warnings[] = $langs->transnoentities('WarningWeatherObsWind', price($wind, 0, $langs, 0, 0, 1), price($limit['wind'], 0, $langs, 0, 0, 1));
	}
	$temp = dolitraceWeatherObsNumber($object->weather_obs_temp ?? null);
	if ($temp !== null && $temp > $limit['temp']) {
		$warnings[] = $langs->transnoentities('WarningWeatherObsTemp', price($temp, 0, $langs, 0, 0, 1), price($limit['temp'], 0, $langs, 0, 0, 1));
	}
	return $warnings;
}

/**
 * Short text of the weather observed in the field ("12/05/2026 08:30: 18 °C, wind 2.5 m/s, RH 60%")
 *
 * @param	object	$object		Record
 * @return	string				'' without values
 */
function dolitraceWeatherObsText($object): string
{
	global $langs;

	$langs->load('dolitrace@dolitrace');
	$parts = array();
	$temp = dolitraceWeatherObsNumber($object->weather_obs_temp ?? null);
	$wind = dolitraceWeatherObsNumber($object->weather_obs_wind ?? null);
	$rh = dolitraceWeatherObsNumber($object->weather_obs_rh ?? null);
	if ($temp !== null) {
		$parts[] = price($temp, 0, $langs, 0, 0, 1).' °C';
	}
	if ($wind !== null) {
		$parts[] = $langs->transnoentities('WeatherObsWindShort', price($wind, 0, $langs, 0, 0, 1));
	}
	if ($rh !== null) {
		$parts[] = $langs->transnoentities('WeatherObsRhShort', price($rh, 0, $langs, 0, 0, 0));
	}
	if (!count($parts)) {
		return '';
	}
	return (!empty($object->weather_obs_date) ? dol_print_date($object->weather_obs_date, 'dayhour', 'tzuserrel').': ' : '').implode(', ', $parts);
}

/**
 * Treatments and fertilizations planned in the next days with a forecast over the thresholds of doliField (wind,
 * rain during or after, temperature), on the plots they target, with the first window suited to the treatments
 *
 * A record without a time (00:00) is checked on the working hours of its day (7:00-19:00). Only the records not
 * replaced or canceled, from now on.
 *
 * @param	DoliDB	$db		Database handler
 * @param	int[]	$socids	Farms
 * @param	int		$days	Days from now
 * @param	int		$max	Records checked at most
 * @return	array<int,array{id:int,ref:string,status:int,date:int,fk_soc:int,allday:bool,warnings:string[],window:?array{from:int,to:int}}>
 */
function dolitraceWeatherPlannedAlerts(DoliDB $db, array $socids, int $days = 3, int $max = 30): array
{
	$socids = array_filter(array_map('intval', $socids));
	if (empty($socids) || !dolitraceWeatherAvailable()) {
		return array();
	}
	$now = dol_now();
	$sql = "SELECT t.rowid, t.ref, t.status, t.date_start, t.date_end, t.fk_soc, c.fk_plot as cp_plot";
	$sql .= " FROM ".$db->prefix()."dolitrace_treatment as t LEFT JOIN ".$db->prefix()."dolitrace_cropplan as c ON c.rowid = t.fk_cropplan";
	$sql .= " WHERE t.fk_soc IN (".$db->sanitize(implode(',', $socids)).") AND t.entity IN (".getEntity('dolitracetreatment').") AND t.status IN (0, 1)";
	$sql .= " AND t.date_start >= '".$db->idate(dol_get_first_hour($now))."' AND t.date_start < '".$db->idate(dol_time_plus_duree(dol_get_first_hour($now), $days + 1, 'd'))."'";
	$sql .= " ORDER BY t.date_start".$db->plimit($max);
	$resql = $db->query($sql);
	if (!$resql) {
		dol_syslog(__FUNCTION__.' '.$db->lasterror(), LOG_ERR);
		return array();
	}
	$records = array();
	while ($obj = $db->fetch_object($resql)) {
		$records[(int) $obj->rowid] = $obj;
	}
	$db->free($resql);
	if (empty($records)) {
		return array();
	}
	// Plots targeted by each record (else the plot of the production plan)
	$plots = array();
	$resql = $db->query("SELECT fk_treatment, fk_plot FROM ".$db->prefix()."dolitrace_treatment_target WHERE fk_plot > 0 AND fk_treatment IN (".$db->sanitize(implode(',', array_keys($records))).") ORDER BY fk_treatment, rang");
	if ($resql) {
		while ($obj = $db->fetch_object($resql)) {
			$plots[(int) $obj->fk_treatment][(int) $obj->fk_plot] = (int) $obj->fk_plot;
		}
		$db->free($resql);
	}

	$weather = new DoliFieldWeather($db);
	$result = array();
	foreach ($records as $id => $obj) {
		$from = (int) $db->jdate($obj->date_start);
		$to = ($obj->date_end ? (int) $db->jdate($obj->date_end) : 0);
		// Without a time: the working hours of the day
		$allday = (dol_print_date($from, '%H:%M', 'tzuserrel') === '00:00' && ($to <= $from || dol_print_date($to, '%H:%M', 'tzuserrel') === '00:00'));
		if ($allday) {
			$to = max($from, $to) + 19 * 3600;
			$from += 7 * 3600;
		}
		if (max($from, $to) < $now) {
			continue;
		}
		$from = max($from, (int) (floor($now / 3600) * 3600));
		$targets = array_slice($plots[$id] ?? ($obj->cp_plot > 0 ? array((int) $obj->cp_plot) : array()), 0, 5);
		$warnings = array();
		$window = null;
		foreach ($targets as $plotid) {
			$c = $weather->getConditions($plotid, $from, $to);
			if ($c === null || empty($c['kinds'][DoliFieldWeather::KIND_FORECAST])) {
				continue;
			}
			foreach (DoliFieldWeather::conditionWarnings($c) as $warning) {
				$warnings[$warning] = $warning;
			}
			if (count($warnings) && $window === null) {
				$windows = $weather->getTreatmentWindows((int) $c['station']['id'], 48);
				$window = ($windows[0] ?? null);
			}
		}
		if (count($warnings)) {
			$result[] = array('id' => $id, 'ref' => (string) $obj->ref, 'status' => (int) $obj->status, 'date' => (int) $db->jdate($obj->date_start),
				'fk_soc' => (int) $obj->fk_soc, 'allday' => $allday, 'warnings' => array_values($warnings), 'window' => $window);
		}
	}
	return $result;
}
