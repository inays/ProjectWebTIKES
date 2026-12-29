USE campuswell_db;

SET @campuswell_sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='campuswell_db' AND TABLE_NAME='student_profiles' AND COLUMN_NAME='daily_sleep_target_minutes') = 0,
  'ALTER TABLE student_profiles ADD COLUMN daily_sleep_target_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 480',
  'SELECT 1'
);
PREPARE campuswell_stmt FROM @campuswell_sql;
EXECUTE campuswell_stmt;
DEALLOCATE PREPARE campuswell_stmt;

SET @campuswell_sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='campuswell_db' AND TABLE_NAME='student_profiles' AND COLUMN_NAME='weekly_activity_target_minutes') = 0,
  'ALTER TABLE student_profiles ADD COLUMN weekly_activity_target_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 150',
  'SELECT 1'
);
PREPARE campuswell_stmt FROM @campuswell_sql;
EXECUTE campuswell_stmt;
DEALLOCATE PREPARE campuswell_stmt;

SET @campuswell_sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='campuswell_db' AND TABLE_NAME='student_profiles' AND COLUMN_NAME='daily_screen_target_minutes') = 0,
  'ALTER TABLE student_profiles ADD COLUMN daily_screen_target_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 240',
  'SELECT 1'
);
PREPARE campuswell_stmt FROM @campuswell_sql;
EXECUTE campuswell_stmt;
DEALLOCATE PREPARE campuswell_stmt;

SET @campuswell_sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='campuswell_db' AND TABLE_NAME='student_profiles' AND COLUMN_NAME='weekly_meal_logging_target') = 0,
  'ALTER TABLE student_profiles ADD COLUMN weekly_meal_logging_target SMALLINT UNSIGNED NOT NULL DEFAULT 14',
  'SELECT 1'
);
PREPARE campuswell_stmt FROM @campuswell_sql;
EXECUTE campuswell_stmt;
DEALLOCATE PREPARE campuswell_stmt;
