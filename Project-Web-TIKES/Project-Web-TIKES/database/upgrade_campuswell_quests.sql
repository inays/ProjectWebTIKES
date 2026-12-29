USE campuswell_db;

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
