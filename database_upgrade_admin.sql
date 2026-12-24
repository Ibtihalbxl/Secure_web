USE autoboutique_db;

-- Exécuter une seule fois après avoir importé database.sql.
ALTER TABLE orders
  ADD COLUMN delivery_status ENUM('pending','preparing','in_transit','delivered','cancelled') NOT NULL DEFAULT 'pending',
  ADD COLUMN tracking_code VARCHAR(80) NULL,
  ADD COLUMN shipped_at DATETIME NULL,
  ADD COLUMN delivered_at DATETIME NULL;

CREATE TABLE IF NOT EXISTS stock_movements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  admin_id INT NOT NULL,
  movement_type ENUM('in','out','correction') NOT NULL,
  quantity INT NOT NULL,
  stock_before INT NOT NULL,
  stock_after INT NOT NULL,
  note VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_movement_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_movement_admin FOREIGN KEY (admin_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE INDEX idx_orders_delivery_status ON orders(delivery_status);
CREATE INDEX idx_stock_movements_created ON stock_movements(created_at);
