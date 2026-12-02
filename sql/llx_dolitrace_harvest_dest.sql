-- Copyright (C) 2026      Luigi Grillo - doliFarm.com	<info@dolifarm.com>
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
-- along with this program.  If not, see https://www.gnu.org/licenses/.

-- Destinations of the lot of a harvest (audit 02, CAMPO-09): sale (customer order), processing (manufacturing order from
-- a bill of materials), delivery to a third party, own use, waste (stock exit of the lot). What is not given a
-- destination stays in the warehouse.
CREATE TABLE IF NOT EXISTS llx_dolitrace_harvest_dest(
	rowid				integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
	entity				integer DEFAULT 1 NOT NULL,
	fk_harvest			integer NOT NULL,
	kind				varchar(16) NOT NULL,				-- sale, process, delivery, selfuse, waste
	date_dest			datetime NOT NULL,
	qty					double(24,8) NOT NULL,				-- in the unit of the stock of the product
	fk_soc				integer DEFAULT NULL,				-- customer, third party of the delivery
	element_type		varchar(32) DEFAULT NULL,			-- commande, mo
	fk_element			integer DEFAULT NULL,
	fk_stock_movement	integer DEFAULT NULL,				-- stock exit of the delivery, own use, waste
	doc_ref				varchar(128) DEFAULT NULL,			-- delivery note
	note				varchar(255) DEFAULT NULL,			-- reason
	datec				datetime NOT NULL,
	fk_user_creat		integer NOT NULL
) ENGINE=innodb;
