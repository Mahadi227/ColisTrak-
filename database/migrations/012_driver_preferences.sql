-- ColisTrak — Driver app preferences

SET @pref_col = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'driver_preferences'
);

SET @sql_pref = IF(@pref_col = 0,
    'ALTER TABLE users ADD COLUMN driver_preferences JSON NULL COMMENT ''Driver portal prefs''',
    'SELECT ''driver_preferences column already exists'' AS info'
);

PREPARE stmt FROM @sql_pref;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @locale_col = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'locale'
);

SET @sql_locale = IF(@locale_col = 0,
    'ALTER TABLE users ADD COLUMN locale CHAR(2) NOT NULL DEFAULT ''fr'' AFTER phone',
    'SELECT ''locale column already exists'' AS info'
);

PREPARE stmt FROM @sql_locale;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
