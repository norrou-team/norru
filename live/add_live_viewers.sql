-- Migration: create tbl_live_viewers for live viewer tracking
CREATE TABLE IF NOT EXISTS tbl_live_viewers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  live_id INT NOT NULL,
  cust_id INT NOT NULL,
  name VARCHAR(255) DEFAULT '',
  ip VARCHAR(45) DEFAULT '',
  user_agent TEXT,
  joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY live_cust (live_id, cust_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
