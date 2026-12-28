CREATE DATABASE IF NOT EXISTS ibrahim_hostel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ibrahim_hostel;

CREATE TABLE admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  last_login DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE rooms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_number VARCHAR(20) NOT NULL UNIQUE,
  capacity TINYINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (capacity > 0)
) ENGINE=InnoDB;

CREATE TABLE students (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_name VARCHAR(100) NOT NULL,
  father_name VARCHAR(100) NOT NULL,
  cnic VARCHAR(15) NULL UNIQUE,
  bform_number VARCHAR(15) NULL UNIQUE,
  contact_number VARCHAR(15) NOT NULL,
  guardian_name VARCHAR(100) NOT NULL,
  guardian_contact VARCHAR(15) NOT NULL,
  address VARCHAR(255) NOT NULL,
  photo VARCHAR(255) NULL,
  room_id INT UNSIGNED NULL,
  admission_date DATE NOT NULL,
  monthly_fee DECIMAL(10,2) NOT NULL,
  status ENUM('Active','Inactive','Left') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT,
  CHECK (monthly_fee >= 0)
) ENGINE=InnoDB;

CREATE TABLE fee_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  fee_month DATE NOT NULL,            -- always the 1st of the month
  amount DECIMAL(10,2) NOT NULL,      -- fee at the time of generation
  status ENUM('Unpaid','Paid') NOT NULL DEFAULT 'Unpaid',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY one_fee_per_month (student_id, fee_month),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fee_record_id INT UNSIGNED NOT NULL UNIQUE,  -- one full payment per fee
  amount DECIMAL(10,2) NOT NULL,
  payment_date DATE NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (fee_record_id) REFERENCES fee_records(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
