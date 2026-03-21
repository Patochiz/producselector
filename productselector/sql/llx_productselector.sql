-- Copyright (C) 2024 Patrick
--
-- This program is free software; you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation; either version 3 of the License, or
-- (at your option) any later version.
--

-- ========================================================================
-- Module: ProductSelector
-- Description: SQL initialization file for ProductSelector module
-- ========================================================================

-- Note: This module doesn't require custom tables as it uses existing 
-- Dolibarr tables for products, categories and prices.

-- This file is kept for potential future extensions.

-- Example of table creation if needed in future:
-- CREATE TABLE IF NOT EXISTS llx_productselector_log (
--     rowid INTEGER AUTO_INCREMENT PRIMARY KEY,
--     fk_user INTEGER NOT NULL,
--     fk_product INTEGER NOT NULL,
--     fk_document INTEGER,
--     document_type VARCHAR(50),
--     action VARCHAR(50),
--     datec DATETIME NOT NULL,
--     tms TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
--     entity INTEGER DEFAULT 1,
--     KEY idx_productselector_log_user (fk_user),
--     KEY idx_productselector_log_product (fk_product),
--     KEY idx_productselector_log_date (datec)
-- ) ENGINE=InnoDB;

-- ALTER TABLE llx_productselector_log ADD CONSTRAINT fk_productselector_log_user FOREIGN KEY (fk_user) REFERENCES llx_user(rowid);
-- ALTER TABLE llx_productselector_log ADD CONSTRAINT fk_productselector_log_product FOREIGN KEY (fk_product) REFERENCES llx_product(rowid);
