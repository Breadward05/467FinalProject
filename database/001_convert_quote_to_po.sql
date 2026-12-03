-- Run this migration after the shared users, Quotes, and LineItems tables exist.

SET @column_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'commission'
);
SET @migration_sql = IF(
    @column_exists = 0,
    'ALTER TABLE users ADD COLUMN commission DECIMAL(10,2) NOT NULL DEFAULT 0.00',
    'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @column_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'role'
);
SET @migration_sql = IF(
    @column_exists = 0,
    'ALTER TABLE users ADD COLUMN role ENUM(''sales_associate'', ''hq_quote_reviewer'', ''hq_order_clerk'', ''administrator'') NOT NULL DEFAULT ''sales_associate''',
    'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @column_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'Quotes'
      AND COLUMN_NAME = 'commission'
);
SET @migration_sql = IF(
    @column_exists = 0,
    'ALTER TABLE Quotes ADD COLUMN commission DECIMAL(10,2) NOT NULL DEFAULT 0.00',
    'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

CREATE TABLE IF NOT EXISTS PurchaseOrders (
    po_id INT PRIMARY KEY AUTO_INCREMENT,
    quote_id INT NOT NULL,
    quote_amount DECIMAL(10,2) NOT NULL,
    final_discount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    final_amount DECIMAL(10,2) NOT NULL,
    processing_date DATE NOT NULL,
    commission_rate DECIMAL(7,6) NOT NULL,
    commission_amount DECIMAL(10,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_purchase_order_quote UNIQUE (quote_id),
    CONSTRAINT fk_purchase_order_quote
        FOREIGN KEY (quote_id) REFERENCES Quotes(quote_id)
);

CREATE TABLE IF NOT EXISTS PurchaseOrderLineItems (
    purchase_order_line_item_id INT PRIMARY KEY AUTO_INCREMENT,
    purchase_order_id INT NOT NULL,
    description VARCHAR(300) NOT NULL,
    cost DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_po_line_item_purchase_order
        FOREIGN KEY (purchase_order_id) REFERENCES PurchaseOrders(po_id)
);

-- This is a development-safe email adapter. A real mail sender can process pending rows.
CREATE TABLE IF NOT EXISTS EmailOutbox (
    email_id INT PRIMARY KEY AUTO_INCREMENT,
    purchase_order_id INT NOT NULL,
    recipient VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    delivery_status ENUM('pending', 'sent', 'failed') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at DATETIME NULL,
    CONSTRAINT uq_email_purchase_order UNIQUE (purchase_order_id),
    CONSTRAINT fk_email_purchase_order
        FOREIGN KEY (purchase_order_id) REFERENCES PurchaseOrders(po_id)
);
