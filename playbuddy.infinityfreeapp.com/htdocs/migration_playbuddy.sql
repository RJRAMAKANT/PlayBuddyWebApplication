-- PlayBuddy: tournament upgrade. Run once in phpMyAdmin (InfinityFree) on your database.
-- If a column already exists, MySQL will say "Duplicate column" - just skip that line.

ALTER TABLE tournaments ADD COLUMN awards TEXT NULL AFTER rules;
ALTER TABLE tournaments ADD COLUMN status VARCHAR(12) NOT NULL DEFAULT 'open' AFTER awards;          -- open | ongoing | completed
ALTER TABLE tournaments ADD COLUMN winner_team_id INT NULL AFTER status;
ALTER TABLE tournaments ADD COLUMN runner_team_id INT NULL AFTER winner_team_id;

CREATE TABLE IF NOT EXISTS tournament_matches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tournament_id INT NOT NULL,
  round_no TINYINT NOT NULL,                 -- 1 = first round ... last = final
  match_no SMALLINT NOT NULL,                -- position inside the round (1-based)
  team1_id INT NULL,                         -- tournament_teams.id
  team2_id INT NULL,
  score1 INT NULL,
  score2 INT NULL,
  winner_team_id INT NULL,
  next_match_id INT NULL,
  next_slot TINYINT NULL,                    -- 1 or 2: which side of next match the winner goes to
  scheduled_date DATE NULL,
  scheduled_time TIME NULL,
  venue VARCHAR(190) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'scheduled',   -- scheduled | live | completed | bye
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_t (tournament_id),
  CONSTRAINT fk_tm_t FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
