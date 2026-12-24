USE autoboutique_db;
-- Migration client AutoBoutique : exécuter une seule fois après database.sql et database_upgrade_admin.sql.
CREATE TABLE IF NOT EXISTS favorites (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 product_id INT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_favorite_user_product(user_id,product_id),
 CONSTRAINT fk_favorite_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_favorite_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;
ALTER TABLE orders
 ADD COLUMN delivery_name VARCHAR(120) NULL,
 ADD COLUMN delivery_phone VARCHAR(30) NULL,
 ADD COLUMN delivery_address VARCHAR(255) NULL,
 ADD COLUMN delivery_city VARCHAR(100) NULL;
