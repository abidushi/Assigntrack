CREATE DATABASE IF NOT EXISTS assigntrack
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE assigntrack;

-- 1. USERS
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('student','admin') NOT NULL DEFAULT 'student',
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- 2. COURSES
CREATE TABLE courses (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  course_code VARCHAR(20)  NOT NULL,
  course_name VARCHAR(150) NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_course_user_code (user_id, course_code),
  CONSTRAINT fk_courses_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. CATEGORIES
CREATE TABLE categories (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED NOT NULL,
  category_name VARCHAR(60)  NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_category_user_name (user_id, category_name),
  CONSTRAINT fk_categories_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. ASSIGNMENTS
CREATE TABLE assignments (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NOT NULL,
  course_id    INT UNSIGNED NULL,
  category_id  INT UNSIGNED NULL,
  title        VARCHAR(150) NOT NULL,
  description  TEXT NULL,
  deadline     DATETIME NOT NULL,
  priority     ENUM('High','Medium','Low') NOT NULL DEFAULT 'Medium',
  status       ENUM('Pending','In Progress','Completed') NOT NULL DEFAULT 'Pending',
  completed_at DATETIME NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                         ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_assign_user_status   (user_id, status),
  KEY idx_assign_user_deadline (user_id, deadline),
  CONSTRAINT fk_assign_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_assign_course FOREIGN KEY (course_id)
    REFERENCES courses(id) ON DELETE SET NULL,
  CONSTRAINT fk_assign_category FOREIGN KEY (category_id)
    REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. ACTIVITY LOGS
CREATE TABLE activity_logs (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED NOT NULL,
  assignment_id INT UNSIGNED NULL,
  action        ENUM('created','updated','status_changed','deleted') NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_log_user_created (user_id, created_at),
  CONSTRAINT fk_log_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_log_assignment FOREIGN KEY (assignment_id)
    REFERENCES assignments(id) ON DELETE SET NULL
) ENGINE=InnoDB;