-- Your tables and sample data.
-- The server imports this file into YOUR database whenever it changes
-- (that resets the tables, so keep your sample data in here).
-- Do NOT add CREATE DATABASE or USE lines; the server picks the database for you.

DROP TABLE IF EXISTS crew;
DROP TABLE IF EXISTS expenses;
DROP TABLE IF EXISTS trip;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('owner','crew') NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE trip(
  trip_id INT AUTO_INCREMENT PRIMARY KEY,
  trip_date DATE NOT NULL,
  catch_value DECIMAL(10,2) NOT NULL,
  owner_id INT NOT NULL,
  description VARCHAR(150),
  owner_percent DECIMAL(5,2) NOT NULL DEFAULT 50.00,
  FOREIGN KEY (owner_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE expenses(
  expenses_id INT AUTO_INCREMENT PRIMARY KEY,
  trip_id INT NOT NULL,
  expenses_type VARCHAR(150) NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  description VARCHAR(150),
  FOREIGN KEY (trip_id) REFERENCES trip(trip_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE crew(
  id INT AUTO_INCREMENT PRIMARY KEY,
  trip_id INT NOT NULL,
  crew_id INT NOT NULL,
  role VARCHAR(150) NOT NULL,
  share_parts DECIMAL(10,2) NOT NULL,
  share_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (trip_id) REFERENCES trip(trip_id) ON DELETE CASCADE,
  FOREIGN KEY (crew_id) REFERENCES users(id),
  UNIQUE (trip_id, crew_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO users (full_name, username, password_hash, role) VALUES
  ('Boat Owner Demo', 'owner1', '$2y$10$6mEtJoQYkWvKanqD9MM0l.LyF0DsZZ35xFUm.ZCnnTk7/PosYVb7m', 'owner'),
  ('Crew One', 'crew1', '$2y$10$6mEtJoQYkWvKanqD9MM0l.LyF0DsZZ35xFUm.ZCnnTk7/PosYVb7m', 'crew'),
  ('Crew Two', 'crew2', '$2y$10$6mEtJoQYkWvKanqD9MM0l.LyF0DsZZ35xFUm.ZCnnTk7/PosYVb7m', 'crew'),
  ('Crew Three', 'crew3', '$2y$10$6mEtJoQYkWvKanqD9MM0l.LyF0DsZZ35xFUm.ZCnnTk7/PosYVb7m', 'crew');

INSERT INTO trip (trip_date, catch_value, owner_percent, owner_id, description) VALUES
  ('2026-11-02', 50000.00, 50.00, 1, 'Tuna trip'),
  ('2026-11-09', 32000.00, 50.00, 1, 'Weekend trip');

INSERT INTO expenses (trip_id, expenses_type, amount, description) VALUES
  (1, 'fuel', 8000.00, 'Diesel'),
  (1, 'ice', 1500.00, 'Ice blocks'),
  (1, 'food', 2500.00, 'Crew food'),
  (2, 'fuel', 6000.00, 'Diesel');

 INSERT INTO crew (trip_id, crew_id, role, share_parts) VALUES
  (1, 2, 'captain', 1.50),
  (1, 3, 'deckhand', 1.00),
  (1, 4, 'deckhand', 1.00),
  (2, 2, 'captain', 1.50),
  (2, 3, 'deckhand', 1.00); 