-- PlayBuddy tournament module: its own tables (all prefixed pb_). Run once in phpMyAdmin.
-- Your old tables (tournaments, tournament_teams, tournament_matches) are NOT touched or used any more.

CREATE TABLE IF NOT EXISTS pb_tournaments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  sport VARCHAR(60) NOT NULL,
  city VARCHAR(100) NOT NULL,
  location VARCHAR(190) NOT NULL,
  lat DECIMAL(10,7) NULL,
  lng DECIMAL(10,7) NULL,
  map_link VARCHAR(500) NULL,
  start_date DATE NOT NULL,
  end_date DATE NULL,
  max_teams INT NOT NULL,
  entry_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
  prize_winner DECIMAL(10,2) NOT NULL DEFAULT 0,
  prize_runner DECIMAL(10,2) NOT NULL DEFAULT 0,
  rules TEXT NULL,
  awards TEXT NULL,
  contact VARCHAR(120) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'open',        -- open | ongoing | completed
  winner_team_id INT NULL,
  runner_team_id INT NULL,
  created_by INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_creator (created_by),
  KEY idx_dates (start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pb_teams (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tournament_id INT NOT NULL,
  captain_user_id INT NOT NULL,
  team_name VARCHAR(120) NOT NULL,
  team_size INT NOT NULL,
  players TEXT NULL,
  contact VARCHAR(120) NULL,
  message VARCHAR(500) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending',     -- pending | accepted
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_team_captain (tournament_id, captain_user_id),
  KEY idx_captain (captain_user_id),
  CONSTRAINT fk_pbteams_t FOREIGN KEY (tournament_id) REFERENCES pb_tournaments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pb_fixtures (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tournament_id INT NOT NULL,
  round_no TINYINT NOT NULL,                         -- 1 = first round ... last = final
  match_no SMALLINT NOT NULL,
  team1_id INT NULL,                                 -- pb_teams.id
  team2_id INT NULL,
  score1 INT NULL,
  score2 INT NULL,
  winner_team_id INT NULL,
  next_match_id INT NULL,
  next_slot TINYINT NULL,
  scheduled_date DATE NULL,
  scheduled_time TIME NULL,
  venue VARCHAR(190) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'scheduled',   -- scheduled | live | completed | bye
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_fx_t (tournament_id),
  CONSTRAINT fk_pbfx_t FOREIGN KEY (tournament_id) REFERENCES pb_tournaments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pb_scorecards (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fixture_id INT NOT NULL,
  tournament_id INT NOT NULL,
  breakdown1 VARCHAR(255) NULL,                      -- e.g. "180/4 (20 ov)" or "21-18, 19-21, 21-15"
  breakdown2 VARCHAR(255) NULL,
  man_of_match VARCHAR(120) NULL,
  summary VARCHAR(500) NULL,
  updated_by INT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sc_fixture (fixture_id),
  KEY idx_sc_t (tournament_id),
  CONSTRAINT fk_pbsc_fx FOREIGN KEY (fixture_id) REFERENCES pb_fixtures(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- OPTIONAL: copy tournaments + teams you already have into the new tables (run only if you want to keep them).
-- INSERT INTO pb_tournaments (id,title,sport,city,location,lat,lng,map_link,start_date,end_date,max_teams,entry_fee,prize_winner,prize_runner,rules,contact,created_by,created_at)
--   SELECT id,title,sport,city,location,lat,lng,map_link,start_date,end_date,max_teams,entry_fee,prize_winner,prize_runner,rules,contact,created_by,created_at FROM tournaments;
-- INSERT INTO pb_teams (id,tournament_id,captain_user_id,team_name,team_size,players,contact,message,status,created_at)
--   SELECT id,tournament_id,captain_user_id,team_name,team_size,players,contact,message,status,created_at FROM tournament_teams;

/* ==================== SQUADS + CRICKET SCORING (run these too) ==================== */

-- Team squad (captain fills this after the host accepts the team, max 15 players)
CREATE TABLE IF NOT EXISTS pb_players (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tournament_id INT NOT NULL,
  team_id INT NOT NULL,                              -- pb_teams.id
  name VARCHAR(60) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'Player',
  jersey_no SMALLINT NULL,
  is_captain TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pl_team (team_id),
  KEY idx_pl_t (tournament_id),
  CONSTRAINT fk_pbpl_team FOREIGN KEY (team_id) REFERENCES pb_teams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Match set-up: overs, toss, umpires, scorer (one row per fixture; officials also work for non-cricket sports)
CREATE TABLE IF NOT EXISTS pb_match_setup (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fixture_id INT NOT NULL,
  tournament_id INT NOT NULL,
  overs_limit SMALLINT NULL,
  players_per_side TINYINT NOT NULL DEFAULT 11,
  toss_winner_team_id INT NULL,
  toss_decision VARCHAR(4) NULL,                     -- bat | bowl
  umpire1 VARCHAR(80) NULL,
  umpire2 VARCHAR(80) NULL,
  third_umpire VARCHAR(80) NULL,
  scorer VARCHAR(80) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'setup',       -- setup | innings1 | innings2 | done
  winner_team_id INT NULL,
  result_text VARCHAR(190) NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_setup_fixture (fixture_id),
  CONSTRAINT fk_pbsu_fx FOREIGN KEY (fixture_id) REFERENCES pb_fixtures(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pb_innings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fixture_id INT NOT NULL,
  innings_no TINYINT NOT NULL,
  batting_team_id INT NOT NULL,
  bowling_team_id INT NOT NULL,
  status VARCHAR(8) NOT NULL DEFAULT 'live',         -- live | done
  UNIQUE KEY uq_inn (fixture_id, innings_no),
  CONSTRAINT fk_pbinn_fx FOREIGN KEY (fixture_id) REFERENCES pb_fixtures(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ball-by-ball record
CREATE TABLE IF NOT EXISTS pb_balls (
  id INT AUTO_INCREMENT PRIMARY KEY,
  innings_id INT NOT NULL,
  fixture_id INT NOT NULL,
  seq INT NOT NULL,                                  -- order inside the innings
  over_no SMALLINT NOT NULL,                         -- 0-based over
  ball_in_over TINYINT NOT NULL,                     -- 1..6 (illegal balls repeat the number)
  batter_id INT NOT NULL,
  non_striker_id INT NOT NULL,
  bowler_id INT NOT NULL,
  runs_bat TINYINT NOT NULL DEFAULT 0,
  extra_type VARCHAR(8) NULL,                        -- wide | noball | bye | legbye
  extra_runs TINYINT NOT NULL DEFAULT 0,
  is_wicket TINYINT(1) NOT NULL DEFAULT 0,
  wicket_type VARCHAR(16) NULL,
  out_player_id INT NULL,
  fielder VARCHAR(80) NULL,
  new_batter_id INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ball_inn (innings_id, seq),
  KEY idx_ball_fx (fixture_id),
  CONSTRAINT fk_pbball_inn FOREIGN KEY (innings_id) REFERENCES pb_innings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


/* ==================== TOURNAMENT IMAGE (host-uploaded banner) ====================
   The app adds this column automatically the first time it is needed.
   You can also run it yourself once in phpMyAdmin (ignore the error if it already exists): */
ALTER TABLE pb_tournaments ADD COLUMN image VARCHAR(255) NULL;
