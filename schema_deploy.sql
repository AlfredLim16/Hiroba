CREATE DATABASE IF NOT EXISTS hiroba;
USE hiroba;

-- CREATE USERS TABLE
CREATE TABLE users (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  is_admin TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  failed_attempts INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- CREATE SELLER PROFILES TABLE
CREATE TABLE seller_profiles (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  student_id VARCHAR(30) NOT NULL UNIQUE,
  id_card_path VARCHAR(255) NOT NULL,
  bio TEXT NOT NULL,
  photo_path VARCHAR(255) NOT NULL,
  portfolio_url VARCHAR(255) NULL,
  contact_handle VARCHAR(100) NULL,
  status ENUM('pending', 'approved', 'rejected', 'suspended') NOT NULL DEFAULT 'pending',
  admin_feedback VARCHAR(255) NULL,
  verified_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- CREATE CATEGORIES TABLE
CREATE TABLE categories (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  slug VARCHAR(50) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  status ENUM('active', 'hidden') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- CREATE SERVICES TABLE
CREATE TABLE services (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  seller_id INT NOT NULL,
  category_id INT NOT NULL,
  title VARCHAR(80) NOT NULL,
  slug VARCHAR(90) NOT NULL UNIQUE,
  description TEXT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  delivery_days INT NOT NULL DEFAULT 3,
  requirements TEXT NULL,
  status ENUM('active', 'hidden') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (seller_id) REFERENCES users(id),
  FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- CREATE SERVICE IMAGES TABLE
CREATE TABLE service_images (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  service_id INT NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (service_id) REFERENCES services(id)
);

-- CREATE ORDERS TABLE
CREATE TABLE orders (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(32) NOT NULL UNIQUE,
  service_id INT NOT NULL,
  buyer_id INT NOT NULL,
  seller_id INT NOT NULL,
  last_changed_by INT NULL,
  title_at_order VARCHAR(80) NOT NULL,
  price_at_order DECIMAL(10,2) NOT NULL,
  delivery_days_at_order INT NOT NULL,
  status ENUM('pending', 'in_progress', 'submitted', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  revision_count INT NOT NULL DEFAULT 0,
  cancelled_reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (service_id) REFERENCES services(id),
  FOREIGN KEY (buyer_id) REFERENCES users(id),
  FOREIGN KEY (seller_id) REFERENCES users(id),
  FOREIGN KEY (last_changed_by) REFERENCES users(id)
);

-- CREATE ORDER MESSAGES TABLE
CREATE TABLE order_messages (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  sender_id INT NOT NULL,
  message_type ENUM('initial_brief', 'revision_note', 'general') NOT NULL DEFAULT 'general',
  content TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (sender_id) REFERENCES users(id)
);

-- CREATE ORDER DELIVERABLES TABLE
CREATE TABLE order_deliverables (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  seller_id INT NOT NULL,
  version INT NOT NULL DEFAULT 1,
  deliverable_url VARCHAR(500) NOT NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (order_id, version),
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (seller_id) REFERENCES users(id)
);

-- CREATE ORDER STATUS HISTORY TABLE
CREATE TABLE order_status_history (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  changed_by INT NOT NULL,
  from_status VARCHAR(20) NOT NULL DEFAULT '',
  to_status VARCHAR(20) NOT NULL,
  reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (changed_by) REFERENCES users(id)
);

-- CREATE REPORTS TABLE
CREATE TABLE reports (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reporter_id INT NOT NULL,
  service_id INT NOT NULL,
  reason ENUM('academic_dishonesty', 'prohibited_item', 'scam_spam', 'inappropriate_content', 'other') NOT NULL,
  details VARCHAR(500) NULL,
  status ENUM('pending', 'reviewed', 'dismissed', 'action_taken') NOT NULL DEFAULT 'pending',
  admin_notes VARCHAR(255) NULL,
  resolved_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (reporter_id) REFERENCES users(id),
  FOREIGN KEY (service_id) REFERENCES services(id),
  FOREIGN KEY (resolved_by) REFERENCES users(id)
);

-- CREATE LOGIN LOGS TABLE
CREATE TABLE login_logs (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  email_attempted VARCHAR(190) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  user_agent VARCHAR(255) NULL,
  status ENUM('success', 'failed', 'locked') NOT NULL,
  failure_reason VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- CREATE AUDIT LOGS TABLE
CREATE TABLE audit_logs (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  actor_id INT NULL,
  action VARCHAR(50) NOT NULL,
  entity_type VARCHAR(50) NOT NULL,
  entity_id INT NOT NULL,
  details VARCHAR(500) NULL,
  ip_address VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (actor_id) REFERENCES users(id)
);

CREATE TABLE uploaded_files (
  relative_path VARCHAR(255) NOT NULL PRIMARY KEY,
  mime_type VARCHAR(50) NOT NULL,
  file_data MEDIUMBLOB NOT NULL,
  file_size INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE recovery_requests (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  full_name VARCHAR(80) NOT NULL,
  email VARCHAR(190) NOT NULL,
  student_id VARCHAR(30) NULL,
  reason VARCHAR(500) NOT NULL,
  status ENUM('pending', 'resolved', 'dismissed') NOT NULL DEFAULT 'pending',
  resolved_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (resolved_by) REFERENCES users(id)
);

-- CREATE VIEWS
CREATE VIEW plaza_services AS
SELECT 
  s.id AS service_id, s.title, s.slug, s.description, s.price, s.delivery_days,
  c.id AS category_id, c.name AS category_name, c.slug AS category_slug,
  u.id AS seller_id, u.name AS seller_name, sp.photo_path AS seller_photo,
  sp.student_id, img.image_path AS primary_image_path, s.created_at
FROM services s
JOIN categories c ON s.category_id = c.id
JOIN users u ON s.seller_id = u.id
JOIN seller_profiles sp ON u.id = sp.user_id
LEFT JOIN service_images img ON s.id = img.service_id AND img.is_primary = 1
WHERE s.status = 'active' AND sp.status = 'approved' AND c.status = 'active';

CREATE VIEW order_details AS
SELECT 
  o.id AS order_id, o.order_number, o.title_at_order, o.price_at_order, o.delivery_days_at_order, o.status, o.revision_count, o.created_at, o.updated_at,
  buyer.id AS buyer_id, buyer.name AS buyer_name, buyer.email AS buyer_email,
  seller.id AS seller_id, seller.name AS seller_name, seller.email AS seller_email,
  sp.contact_handle AS seller_contact
FROM orders o
JOIN users buyer ON o.buyer_id = buyer.id
JOIN users seller ON o.seller_id = seller.id
LEFT JOIN seller_profiles sp ON seller.id = sp.user_id;

CREATE VIEW admin_pending_sellers AS
SELECT 
  sp.id AS profile_id, u.id AS user_id, u.name, u.email, sp.student_id, sp.id_card_path, sp.bio, sp.portfolio_url, sp.created_at AS applied_at
FROM seller_profiles sp
JOIN users u ON sp.user_id = u.id
WHERE sp.status = 'pending';

CREATE VIEW admin_users_list AS
SELECT 
  u.id AS user_id, u.name, u.email, u.is_admin, u.is_active, u.failed_attempts, u.locked_until, u.created_at AS registered_at,
  sp.id AS seller_profile_id, sp.student_id, sp.status AS seller_status, sp.verified_at
FROM users u
LEFT JOIN seller_profiles sp ON u.id = sp.user_id;