CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description BLOB NULL
);

CREATE TABLE labs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  location VARCHAR(150) NOT NULL,
  bay_capacity INT NOT NULL DEFAULT 10
);

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(30) NOT NULL DEFAULT 'borrower',
  verification_code VARCHAR(20) NULL,
  session_token VARCHAR(255) NULL,
  session_expires_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  is_verified TINYINT(1) NOT NULL DEFAULT 0
);

CREATE TABLE equipment (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description BLOB NULL,
  category_id INT NOT NULL,
  lab_id INT NOT NULL,
  total_stock INT NOT NULL DEFAULT 1,
  CONSTRAINT fk_equipment_category FOREIGN KEY (category_id) REFERENCES categories(id),
  CONSTRAINT fk_equipment_lab FOREIGN KEY (lab_id) REFERENCES labs(id)
);

CREATE TABLE loans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  equipment_id INT NOT NULL,
  borrower_id INT NOT NULL,
  pickup_time DATETIME NOT NULL,
  return_time DATETIME NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'upcoming',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_loans_equipment FOREIGN KEY (equipment_id) REFERENCES equipment(id),
  CONSTRAINT fk_loans_borrower FOREIGN KEY (borrower_id) REFERENCES users(id)
);

INSERT INTO categories (id, name, description) VALUES
(1, 'Electronics', 'Microcontrollers, sensors, and circuit tools'),
(2, 'Measurement', 'Multimeters, oscilloscopes, and power supplies'),
(3, 'Robotics', 'Motors, servos, and chassis kits');

INSERT INTO labs (id, name, location, bay_capacity) VALUES
(1, 'Maker Space', 'Building A - Room 101', 15),
(2, 'Electronics Lab', 'Building B - Room 204', 20);

INSERT INTO users (
  id, full_name, email, password_hash, role,
  verification_code, session_token, session_expires_at, created_at, is_verified
) VALUES
(
  1, 'borrower', 'test@lab.com',
  '$2y$10$5jo7Iw3449iT3lsKWqOX9uvGaMK984Y1eAQF6NDAW1NjfGZtta6CO',
  'borrower', '826408',
  'f3d1b21c3084248ca5131de23328fddf0e6387be02d3374c07e9206e6eb4cb8c',
  '2026-12-30 11:00:59', '2026-12-29 09:33:55', 1
),
(
  2, 'attendant', 'attendant@lab.com',
  '$2y$10$edeRtHC0We7z2JEwHtLs7.uKDDGvs64srxGBBF6/YR7Z8lUfkKBhi',
  'attendant', '373804',
  '179e46d60877ac4789f8cf11c5ea3789907de33e3d156f7f90575aeb670f925b',
  '2026-12-30 11:14:29', '2026-12-29 10:33:12', 1
),
(
  3, 'admin', 'admin@lab.com',
  '$2y$10$5om0PGdU9tuI9lmv4C/KQunPQjgO34tbxTuB2t/jluJ7LpPYRtE8K',
  'admin', '806550',
  '4ae5d60bf29d3d55f651116cd62828b24a2a24f0c370a5433726cf72a54301e0',
  '2026-12-30 11:31:38', '2026-12-29 10:34:06', 1
);

INSERT INTO equipment (id, name, description, category_id, lab_id, total_stock) VALUES
(1, 'Arduino Uno R3 Kit', 'Includes board, breadboard, LEDs, and jumper wires', 1, 1, 10),
(2, 'Digital Multimeter', 'Auto-ranging AC/DC voltage and current meter', 2, 2, 8),
(3, 'Raspberry Pi 4', '4GB RAM single-board computer with power adapter', 1, 1, 5),
(4, 'Servo Motor Pack', 'Set of 5 micro servo motors SG90', 3, 1, 6);

INSERT INTO loans (
  id, equipment_id, borrower_id, pickup_time, return_time, status, created_at
) VALUES
(1, 1, 1, '2026-12-29 12:40:00', '2026-12-29 16:40:00', 'upcoming', '2026-12-29 09:40:57'),
(2, 3, 1, '2026-12-30 12:42:00', '2026-12-31 16:42:00', 'upcoming', '2026-12-29 09:43:01'),
(3, 2, 1, '2027-01-01 13:27:00', '2027-01-02 17:27:00', 'upcoming', '2026-12-29 10:28:17');
