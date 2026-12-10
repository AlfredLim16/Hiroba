CREATE DATABASE hiroba;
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

-- CREATE UPLOADED FILES TABLE (PERSISTENT BLOB MIRROR FOR EPHEMERAL HOSTS)
CREATE TABLE uploaded_files (
  relative_path VARCHAR(255) NOT NULL PRIMARY KEY,
  mime_type VARCHAR(50) NOT NULL,
  file_data MEDIUMBLOB NOT NULL,
  file_size INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- CREATE ACCOUNT RECOVERY REQUESTS TABLE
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

-- CREATE VIEW FOR PLAZA SERVICES
CREATE VIEW plaza_services AS
SELECT 
  s.id AS service_id,
  s.title,
  s.slug,
  s.description,
  s.price,
  s.delivery_days,
  c.id AS category_id,
  c.name AS category_name,
  c.slug AS category_slug,
  u.id AS seller_id,
  u.name AS seller_name,
  sp.photo_path AS seller_photo,
  sp.student_id,
  img.image_path AS primary_image_path,
  s.created_at
FROM services s
JOIN categories c ON s.category_id = c.id
JOIN users u ON s.seller_id = u.id
JOIN seller_profiles sp ON u.id = sp.user_id
LEFT JOIN service_images img ON s.id = img.service_id AND img.is_primary = 1
WHERE s.status = 'active' AND sp.status = 'approved' AND c.status = 'active';

-- CREATE VIEW FOR ORDER DETAILS
CREATE VIEW order_details AS
SELECT 
  o.id AS order_id,
  o.order_number,
  o.title_at_order,
  o.price_at_order,
  o.delivery_days_at_order,
  o.status,
  o.revision_count,
  o.created_at,
  o.updated_at,
  buyer.id AS buyer_id,
  buyer.name AS buyer_name,
  buyer.email AS buyer_email,
  seller.id AS seller_id,
  seller.name AS seller_name,
  seller.email AS seller_email,
  sp.contact_handle AS seller_contact
FROM orders o
JOIN users buyer ON o.buyer_id = buyer.id
JOIN users seller ON o.seller_id = seller.id
LEFT JOIN seller_profiles sp ON seller.id = sp.user_id;

-- CREATE VIEW FOR ADMIN PENDING SELLERS
CREATE VIEW admin_pending_sellers AS
SELECT 
  sp.id AS profile_id,
  u.id AS user_id,
  u.name,
  u.email,
  sp.student_id,
  sp.id_card_path,
  sp.bio,
  sp.portfolio_url,
  sp.created_at AS applied_at
FROM seller_profiles sp
JOIN users u ON sp.user_id = u.id
WHERE sp.status = 'pending';

-- CREATE VIEW FOR ADMIN REGISTERED USERS LIST
CREATE VIEW admin_users_list AS
SELECT 
  u.id AS user_id,
  u.name,
  u.email,
  u.is_admin,
  u.is_active,
  u.failed_attempts,
  u.locked_until,
  u.created_at AS registered_at,
  sp.id AS seller_profile_id,
  sp.student_id,
  sp.status AS seller_status,
  sp.verified_at
FROM users u
LEFT JOIN seller_profiles sp ON u.id = sp.user_id;

-- CREATE TRIGGER FOR AUDIT ORDER STATUS CHANGE
DELIMITER $$
CREATE TRIGGER audit_order_status_change
AFTER UPDATE ON orders
FOR EACH ROW
BEGIN
  IF OLD.status != NEW.status THEN
    INSERT INTO order_status_history (
      order_id,
      changed_by,
      from_status,
      to_status,
      reason,
      created_at
    ) VALUES (
      NEW.id,
      COALESCE(NEW.last_changed_by, NEW.seller_id),
      OLD.status,
      NEW.status,
      COALESCE(NEW.cancelled_reason, 'Status updated via order workflow'),
      NOW()
    );
  END IF;
END$$
DELIMITER ;

-- CREATE TRIGGER FOR INCREMENT REVISION COUNT
DELIMITER $$
CREATE TRIGGER increment_revision_count
AFTER INSERT ON order_messages
FOR EACH ROW
BEGIN
  IF NEW.message_type = 'revision_note' THEN
    UPDATE orders 
    SET revision_count = revision_count + 1 
    WHERE id = NEW.order_id;
  END IF;
END$$
DELIMITER ;

-- CREATE STORED PROCEDURE FOR PLACE ORDER
DELIMITER $$
CREATE PROCEDURE place_order(
  IN p_service_id INT,
  IN p_buyer_id INT,
  IN p_initial_brief TEXT,
  OUT p_new_order_id INT,
  OUT p_order_number VARCHAR(32)
)
BEGIN
  DECLARE v_seller_id INT;
  DECLARE v_title VARCHAR(80);
  DECLARE v_price DECIMAL(10,2);
  DECLARE v_delivery_days INT;
  DECLARE v_generated_num VARCHAR(32);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT seller_id, title, price, delivery_days
    INTO v_seller_id, v_title, v_price, v_delivery_days
    FROM services
   WHERE id = p_service_id AND status = 'active'
   LIMIT 1;

  IF v_seller_id IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Service not found or is currently inactive.';
  END IF;

  IF v_seller_id = p_buyer_id THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Sellers cannot purchase their own services.';
  END IF;

  SET v_generated_num = CONCAT('HRB-', YEAR(NOW()), '-', LPAD(FLOOR(RAND() * 9000) + 1000, 4, '0'));

  INSERT INTO orders (
    order_number, service_id, buyer_id, seller_id, last_changed_by,
    title_at_order, price_at_order, delivery_days_at_order,
    status, revision_count, created_at
  ) VALUES (
    v_generated_num, p_service_id, p_buyer_id, v_seller_id, p_buyer_id,
    v_title, v_price, v_delivery_days,
    'pending', 0, NOW()
  );

  SET p_new_order_id = LAST_INSERT_ID();
  SET p_order_number = v_generated_num;

  IF p_initial_brief IS NOT NULL AND CHAR_LENGTH(TRIM(p_initial_brief)) > 0 THEN
    INSERT INTO order_messages (
      order_id, sender_id, message_type, content, created_at
    ) VALUES (
      p_new_order_id, p_buyer_id, 'initial_brief', p_initial_brief, NOW()
    );
  END IF;

  COMMIT;
END$$
DELIMITER ;

-- CREATE STORED PROCEDURE FOR SUBMIT ORDER DELIVERABLE
DELIMITER $$
CREATE PROCEDURE submit_order_deliverable(
  IN p_order_id INT,
  IN p_seller_id INT,
  IN p_deliverable_url VARCHAR(500),
  IN p_notes TEXT
)
BEGIN
  DECLARE v_current_status VARCHAR(20);
  DECLARE v_authorized_seller INT;
  DECLARE v_next_version INT;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT status, seller_id 
    INTO v_current_status, v_authorized_seller
    FROM orders 
   WHERE id = p_order_id
   LIMIT 1;

  IF v_authorized_seller IS NULL OR v_authorized_seller != p_seller_id THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Unauthorized: User is not the seller of this order.';
  END IF;

  IF v_current_status != 'in_progress' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Deliverables can only be submitted for in-progress orders.';
  END IF;

  SELECT COALESCE(MAX(version), 0) + 1
    INTO v_next_version
    FROM order_deliverables
   WHERE order_id = p_order_id;

  INSERT INTO order_deliverables (
    order_id, seller_id, version, deliverable_url, notes, created_at
  ) VALUES (
    p_order_id, p_seller_id, v_next_version, p_deliverable_url, p_notes, NOW()
  );

  UPDATE orders 
     SET status = 'submitted', last_changed_by = p_seller_id, updated_at = NOW() 
   WHERE id = p_order_id;

  COMMIT;
END$$
DELIMITER ;

-- CREATE STORED PROCEDURE FOR RECORD LOGIN ATTEMPT
DELIMITER $$
CREATE PROCEDURE record_login_attempt(
  IN p_email VARCHAR(190),
  IN p_ip_address VARCHAR(45),
  IN p_user_agent VARCHAR(255),
  IN p_status VARCHAR(20),
  IN p_failure_reason VARCHAR(100)
)
BEGIN
  DECLARE v_user_id INT;
  DECLARE v_current_attempts INT;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT id, failed_attempts 
    INTO v_user_id, v_current_attempts
    FROM users 
   WHERE email = p_email
   LIMIT 1;

  INSERT INTO login_logs (
    user_id, email_attempted, ip_address, user_agent, status, failure_reason, created_at
  ) VALUES (
    v_user_id, p_email, p_ip_address, p_user_agent, p_status, p_failure_reason, NOW()
  );

  IF v_user_id IS NOT NULL THEN
    IF p_status = 'failed' THEN
      SET v_current_attempts = v_current_attempts + 1;
      IF v_current_attempts >= 5 THEN
        UPDATE users 
           SET failed_attempts = v_current_attempts,
               locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE)
         WHERE id = v_user_id;
      ELSE
        UPDATE users 
           SET failed_attempts = v_current_attempts
         WHERE id = v_user_id;
      END IF;
    ELSEIF p_status = 'success' THEN
      UPDATE users 
         SET failed_attempts = 0,
             locked_until = NULL
       WHERE id = v_user_id;
    END IF;
  END IF;

  COMMIT;
END$$
DELIMITER ;