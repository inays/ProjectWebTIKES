CREATE DATABASE IF NOT EXISTS campuswell_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campuswell_db;

CREATE TABLE IF NOT EXISTS regions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  province VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_regions_name_province (name, province),
  INDEX idx_regions_province (province)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS universities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  region_id INT UNSIGNED NULL,
  name VARCHAR(150) NOT NULL,
  city VARCHAR(100) NOT NULL,
  province VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_universities_name (name),
  INDEX idx_universities_region (region_id),
  CONSTRAINT fk_universities_region FOREIGN KEY (region_id) REFERENCES regions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  university_id INT UNSIGNED NULL,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','admin') NOT NULL DEFAULT 'student',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  INDEX idx_users_role_status (role, status),
  INDEX idx_users_university (university_id),
  CONSTRAINT fk_users_university FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS student_profiles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  cohort_year SMALLINT UNSIGNED NULL,
  date_of_birth DATE NULL,
  gender ENUM('prefer_not_to_say','female','male','non_binary','other') NOT NULL DEFAULT 'prefer_not_to_say',
  height_cm DECIMAL(5,2) NULL,
  weight_kg DECIMAL(5,2) NULL,
  daily_sleep_target_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 480,
  weekly_activity_target_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 150,
  daily_screen_target_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 240,
  weekly_meal_logging_target SMALLINT UNSIGNED NOT NULL DEFAULT 14,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_student_profiles_user (user_id),
  CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wellness_checkins (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  checkin_date DATE NOT NULL,
  water_ml SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  overall_feeling TINYINT UNSIGNED NULL,
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_checkins_user_date (user_id, checkin_date),
  INDEX idx_checkins_date (checkin_date),
  CONSTRAINT fk_checkins_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sleep_records (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  sleep_date DATE NOT NULL,
  bedtime DATETIME NOT NULL,
  wake_time DATETIME NOT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL,
  sleep_quality TINYINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sleep_user_date (user_id, sleep_date),
  INDEX idx_sleep_date (sleep_date),
  CONSTRAINT fk_sleep_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_records (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  activity_date DATE NOT NULL,
  activity_type VARCHAR(100) NOT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL,
  intensity ENUM('light','moderate','vigorous') NOT NULL DEFAULT 'moderate',
  target_minutes SMALLINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_activity_user_date (user_id, activity_date),
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS meal_records (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  meal_date DATE NOT NULL,
  meal_type ENUM('breakfast','lunch','dinner','snack') NOT NULL,
  food_description VARCHAR(255) NOT NULL,
  estimated_cost DECIMAL(10,2) NULL,
  nutrition_note TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_meals_user_date (user_id, meal_date),
  CONSTRAINT fk_meals_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mood_records (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  mood_date DATE NOT NULL,
  mood_score TINYINT UNSIGNED NOT NULL,
  stress_level TINYINT UNSIGNED NOT NULL,
  private_journal TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_mood_user_date (user_id, mood_date),
  INDEX idx_mood_date (mood_date),
  CONSTRAINT fk_mood_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS digital_records (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  record_date DATE NOT NULL,
  screen_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  study_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  entertainment_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_digital_user_date (user_id, record_date),
  INDEX idx_digital_date (record_date),
  CONSTRAINT fk_digital_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wellness_scores (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  sleep_balance DECIMAL(5,2) NULL,
  physical_activity DECIMAL(5,2) NULL,
  nutrition_habit DECIMAL(5,2) NULL,
  digital_balance DECIMAL(5,2) NULL,
  emotional_wellness DECIMAL(5,2) NULL,
  total_score DECIMAL(5,2) NULL,
  calculation_note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_wellness_period (user_id, period_start, period_end),
  CONSTRAINT fk_wellness_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS challenges (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  category VARCHAR(80) NOT NULL,
  duration_days SMALLINT UNSIGNED NOT NULL,
  points SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('draft','active','archived') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_challenges_status (status),
  INDEX idx_challenges_category (category)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS challenge_participants (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  challenge_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  progress_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  current_streak SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  points_earned SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  completed_at DATETIME NULL,
  UNIQUE KEY uq_challenge_participant (challenge_id, user_id),
  INDEX idx_participants_user (user_id),
  CONSTRAINT fk_participant_challenge FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE,
  CONSTRAINT fk_participant_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS challenge_daily_progress (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  participant_id BIGINT UNSIGNED NOT NULL,
  progress_date DATE NOT NULL,
  reflection VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_progress_day (participant_id, progress_date),
  INDEX idx_challenge_progress_date (progress_date),
  CONSTRAINT fk_daily_progress_participant FOREIGN KEY (participant_id) REFERENCES challenge_participants(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS health_reports (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  category VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  photo_path VARCHAR(255) NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  location_description VARCHAR(255) NULL,
  report_date DATE NOT NULL,
  status ENUM('pending','in_review','in_progress','resolved') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_reports_status_date (status, report_date),
  INDEX idx_reports_category (category),
  CONSTRAINT fk_reports_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS article_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_article_categories_slug (slug)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS health_articles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NULL,
  author_id BIGINT UNSIGNED NULL,
  title VARCHAR(180) NOT NULL,
  slug VARCHAR(200) NOT NULL,
  summary VARCHAR(255) NOT NULL,
  content LONGTEXT NOT NULL,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  published_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_articles_slug (slug),
  INDEX idx_articles_status (status),
  CONSTRAINT fk_articles_category FOREIGN KEY (category_id) REFERENCES article_categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_articles_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS report_updates (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  report_id BIGINT UNSIGNED NOT NULL,
  admin_id BIGINT UNSIGNED NULL,
  status ENUM('pending','in_review','in_progress','resolved') NOT NULL,
  note TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_report_updates_report (report_id),
  CONSTRAINT fk_report_updates_report FOREIGN KEY (report_id) REFERENCES health_reports(id) ON DELETE CASCADE,
  CONSTRAINT fk_report_updates_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(100) NULL,
  entity_id BIGINT UNSIGNED NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_activity_logs_user (user_id),
  INDEX idx_activity_logs_action (action),
  CONSTRAINT fk_activity_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO regions (name, province) VALUES
  ('Bandung', 'Jawa Barat'),
  ('Jakarta', 'DKI Jakarta'),
  ('Yogyakarta', 'D.I. Yogyakarta')
ON DUPLICATE KEY UPDATE name=VALUES(name);

INSERT INTO universities (region_id, name, city, province) VALUES
  ((SELECT id FROM regions WHERE name='Bandung'), 'Institut Teknologi Bandung', 'Bandung', 'Jawa Barat'),
  ((SELECT id FROM regions WHERE name='Jakarta'), 'Universitas Indonesia', 'Depok', 'Jawa Barat'),
  ((SELECT id FROM regions WHERE name='Yogyakarta'), 'Universitas Gadjah Mada', 'Yogyakarta', 'D.I. Yogyakarta')
ON DUPLICATE KEY UPDATE city=VALUES(city);

INSERT INTO users (university_id, name, email, password_hash, role) VALUES
  (NULL, 'CampusWell Admin', 'admin@campuswell.id', '$2y$10$gEX1RzrE.1XLBx5AJ4WduuSIHUTeUX03HuGM7gLSAaPkXa/Kv6rsK', 'admin'),
  ((SELECT id FROM universities WHERE name='Institut Teknologi Bandung'), 'Demo Mahasiswa', 'student@campuswell.id', '$2y$10$gEX1RzrE.1XLBx5AJ4WduuSIHUTeUX03HuGM7gLSAaPkXa/Kv6rsK', 'student')
ON DUPLICATE KEY UPDATE name=VALUES(name);

INSERT INTO student_profiles (user_id, cohort_year)
SELECT id, 2026 FROM users WHERE email='student@campuswell.id'
ON DUPLICATE KEY UPDATE cohort_year=VALUES(cohort_year);

INSERT INTO article_categories (name, slug) VALUES
  ('Kesehatan Fisik', 'kesehatan-fisik'),
  ('Kesehatan Mental', 'kesehatan-mental'),
  ('Nutrisi', 'nutrisi'),
  ('Sleep Hygiene', 'sleep-hygiene'),
  ('Digital Wellness', 'digital-wellness'),
  ('Lingkungan Kampus', 'lingkungan-kampus')
ON DUPLICATE KEY UPDATE name=VALUES(name);

INSERT INTO challenges (title, description, category, duration_days, points, status) VALUES
  ('7 Days Better Sleep', 'Bangun rutinitas tidur yang lebih konsisten selama tujuh hari.', 'Sleep', 7, 700, 'active'),
  ('5 Days Healthy Eating', 'Catat tiga waktu makan dan pilih pilihan bergizi selama lima hari.', 'Nutrition', 5, 500, 'active'),
  ('10 Minutes Daily Movement', 'Luangkan minimal sepuluh menit untuk bergerak setiap hari.', 'Activity', 10, 600, 'active'),
  ('7 Days Digital Balance', 'Pantau screen time dan sisihkan waktu tanpa layar.', 'Digital', 7, 700, 'active')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT INTO challenges (title,description,category,duration_days,points,status)
SELECT 'Deadline Survival','Catat satu kebiasaan pemulihan kecil pada hari belajar padat.','Study wellness',7,70,'active'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM challenges WHERE title='Deadline Survival');
INSERT INTO challenges (title,description,category,duration_days,points,status)
SELECT 'Healthy During Exam Week','Pilih kebiasaan sederhana untuk mendukung rutinitas selama pekan ujian.','Study wellness',7,70,'active'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM challenges WHERE title='Healthy During Exam Week');
INSERT INTO challenges (title,description,category,duration_days,points,status)
SELECT 'Digital Reset Weekend','Amati screen time dan catat satu jeda digital yang kamu pilih.','Digital',2,20,'active'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM challenges WHERE title='Digital Reset Weekend');
INSERT INTO challenges (title,description,category,duration_days,points,status)
SELECT 'Better Sleep Journey','Bangun pengamatan rutinitas tidur melalui catatan harian.','Sleep',7,70,'active'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM challenges WHERE title='Better Sleep Journey');
INSERT INTO challenges (title,description,category,duration_days,points,status)
SELECT 'Move Between Classes','Catat gerak ringan yang terjadi di sela kegiatan belajar.','Activity',5,50,'active'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM challenges WHERE title='Move Between Classes');
INSERT INTO challenges (title,description,category,duration_days,points,status)
SELECT 'Budget Friendly Nutrition','Catat pilihan makan dan pengeluaran berdasarkan data yang kamu punya.','Nutrition',5,50,'active'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM challenges WHERE title='Budget Friendly Nutrition');
