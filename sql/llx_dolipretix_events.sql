-- Copyright (C) 2026 Opendsi <contact@open-dsi.fr>
--
-- This program is free software: you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program.  If not, see <https://www.gnu.org/licenses/>.

CREATE TABLE IF NOT EXISTS llx_dolipretix_events (
    rowid           integer AUTO_INCREMENT PRIMARY KEY,
    pretix_event_slug varchar(128) NOT NULL,
    pretix_event_name varchar(255),
    pretix_item_id    integer NULL,
    pretix_item_name  varchar(255) NULL,
    fk_category     integer NOT NULL,
    last_sync       datetime,
    date_creation   datetime NOT NULL,
    tms             timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fk_user_creat   integer
) ENGINE=InnoDB;
