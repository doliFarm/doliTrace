-- Copyright (C) 2026		Luigi Grillo - doliFarm.com	<info@dolifarm.com>
--
-- This program is free software: you can redistribute it and/or modify
-- it under the terms of the GNU Affero General Public License as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU Affero General Public License for more details.
--
-- You should have received a copy of the GNU Affero General Public License
-- along with this program.  If not, see <https://www.gnu.org/licenses/>.

-- Date and user of the validation of operations and harvests (doliTrace 1.8.0, audit 02 CAMPO-06): the date was not
-- saved before, the user had no column. The error "duplicate column" of a second run is ignored.
ALTER TABLE llx_dolitrace_operation ADD COLUMN fk_user_valid integer DEFAULT NULL;
ALTER TABLE llx_dolitrace_harvest ADD COLUMN fk_user_valid integer DEFAULT NULL;
