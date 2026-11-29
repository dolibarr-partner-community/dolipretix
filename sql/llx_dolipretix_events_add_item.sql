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

ALTER TABLE llx_dolipretix_events ADD COLUMN pretix_item_id integer NULL AFTER pretix_event_name;
ALTER TABLE llx_dolipretix_events ADD COLUMN pretix_item_name varchar(255) NULL AFTER pretix_item_id;
ALTER TABLE llx_dolipretix_events DROP INDEX uk_dolipretix_events;
ALTER TABLE llx_dolipretix_events ADD UNIQUE INDEX uk_dolipretix_events (pretix_event_slug, pretix_item_id);
