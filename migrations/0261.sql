CREATE TABLE family_calendar_groups (
	id INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT UNIQUE,
	name TEXT NOT NULL,
	sort_order INTEGER NOT NULL DEFAULT 0,
	row_created_timestamp DATETIME DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE family_calendars (
	id INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT UNIQUE,
	name TEXT NOT NULL,
	description TEXT,
	group_id INTEGER NOT NULL,
	owner_user_id INTEGER NOT NULL,
	color TEXT,
	row_created_timestamp DATETIME DEFAULT (datetime('now', 'localtime')),
	FOREIGN KEY (group_id) REFERENCES family_calendar_groups(id),
	FOREIGN KEY (owner_user_id) REFERENCES users(id)
);

CREATE TABLE family_calendar_shares (
	id INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT UNIQUE,
	calendar_id INTEGER NOT NULL,
	user_id INTEGER NOT NULL,
	permission_level TEXT NOT NULL DEFAULT 'read' CHECK(permission_level IN ('read', 'write', 'admin')),
	row_created_timestamp DATETIME DEFAULT (datetime('now', 'localtime')),
	UNIQUE(calendar_id, user_id),
	FOREIGN KEY (calendar_id) REFERENCES family_calendars(id) ON DELETE CASCADE,
	FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE family_calendar_events (
	id INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT UNIQUE,
	calendar_id INTEGER NOT NULL,
	title TEXT NOT NULL,
	description TEXT,
	start DATETIME NOT NULL,
	end DATETIME,
	all_day TINYINT NOT NULL DEFAULT 0 CHECK(all_day IN (0, 1)),
	created_by_user_id INTEGER NOT NULL,
	row_created_timestamp DATETIME DEFAULT (datetime('now', 'localtime')),
	FOREIGN KEY (calendar_id) REFERENCES family_calendars(id) ON DELETE CASCADE,
	FOREIGN KEY (created_by_user_id) REFERENCES users(id)
);

INSERT INTO family_calendar_groups
	(id, name, sort_order)
VALUES
	(1, 'Default', 0);
