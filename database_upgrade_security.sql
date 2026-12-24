USE autoboutique_db;

-- Exécuter une seule fois sur une base existante, après database_upgrade_admin.sql
-- et database_upgrade_client.sql. Importer database.sql suffit pour une base neuve.
ALTER TABLE users ADD COLUMN username VARCHAR(50) NULL AFTER name;
UPDATE users SET username=CONCAT('user', id) WHERE username IS NULL OR username='';
ALTER TABLE users MODIFY username VARCHAR(50) NOT NULL;
ALTER TABLE users ADD UNIQUE KEY uq_users_username (username);
ALTER TABLE users CHANGE COLUMN password password_hash VARCHAR(255) NOT NULL;

CREATE TABLE IF NOT EXISTS cart (
  cart_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  UNIQUE KEY uq_cart_user_product (user_id, product_id),
  CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CHECK (quantity > 0)
) ENGINE=InnoDB;
