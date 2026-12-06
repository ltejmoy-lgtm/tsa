-- Upgrade an existing TSA Shop database to the schema expected by the PHP app.
-- Back up tsa_shop before running this file in phpMyAdmin.

USE `tsa_shop`;

-- Existing installations may not have a category slug column.
ALTER TABLE `categories`
  ADD COLUMN IF NOT EXISTS `slug` VARCHAR(100) DEFAULT NULL AFTER `name`;

UPDATE `categories`
SET `slug` = LOWER(REPLACE(TRIM(`name`), ' ', '-'))
WHERE `slug` IS NULL OR `slug` = '';

ALTER TABLE `categories`
  MODIFY COLUMN `slug` VARCHAR(100) NOT NULL,
  ADD UNIQUE INDEX IF NOT EXISTS `uq_categories_slug` (`slug`);

-- Expand text fields without removing existing product or order data.
ALTER TABLE `products`
  MODIFY COLUMN `name` VARCHAR(255) NOT NULL,
  MODIFY COLUMN `image` VARCHAR(500) DEFAULT NULL;

-- Guests can place orders, so user references must allow NULL.
ALTER TABLE `addresses`
  MODIFY COLUMN `user_id` INT DEFAULT NULL,
  MODIFY COLUMN `house_no` VARCHAR(150) DEFAULT NULL,
  MODIFY COLUMN `street` VARCHAR(255) DEFAULT NULL;

-- The app supports pending/processing and refund_pending statuses.
ALTER TABLE `orders`
  MODIFY COLUMN `user_id` INT DEFAULT NULL,
  MODIFY COLUMN `payment_status` VARCHAR(30) NOT NULL DEFAULT 'pending',
  MODIFY COLUMN `order_status` VARCHAR(30) NOT NULL DEFAULT 'confirmed';

ALTER TABLE `order_items`
  MODIFY COLUMN `product_name` VARCHAR(255) NOT NULL;

-- Repeatable indexes for production queries.
ALTER TABLE `users`
  ADD INDEX IF NOT EXISTS `idx_users_phone` (`phone`),
  ADD INDEX IF NOT EXISTS `idx_users_role` (`role`);

ALTER TABLE `addresses`
  ADD INDEX IF NOT EXISTS `idx_addresses_user` (`user_id`),
  ADD INDEX IF NOT EXISTS `idx_addresses_pincode` (`pincode`);

ALTER TABLE `products`
  ADD INDEX IF NOT EXISTS `idx_products_category_status` (`category_id`, `status`),
  ADD INDEX IF NOT EXISTS `idx_products_status_stock` (`status`, `stock`);

ALTER TABLE `orders`
  ADD INDEX IF NOT EXISTS `idx_orders_user_created` (`user_id`, `created_at`),
  ADD INDEX IF NOT EXISTS `idx_orders_status_created` (`order_status`, `created_at`),
  ADD INDEX IF NOT EXISTS `idx_orders_payment_status` (`payment_status`);

ALTER TABLE `order_items`
  ADD INDEX IF NOT EXISTS `idx_order_items_order` (`order_id`),
  ADD INDEX IF NOT EXISTS `idx_order_items_product` (`product_id`);

-- Immutable lifecycle record for order and refund workflows.
CREATE TABLE IF NOT EXISTS `order_status_history` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `order_status` VARCHAR(30) NOT NULL,
  `payment_status` VARCHAR(30) NOT NULL,
  `note` VARCHAR(255) DEFAULT NULL,
  `changed_by_user_id` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`changed_by_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_order_status_history_order_created` (`order_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `payments`
  ADD COLUMN IF NOT EXISTS `gateway_order_id` VARCHAR(150) DEFAULT NULL AFTER `payment_id`,
  ADD COLUMN IF NOT EXISTS `gateway_signature` VARCHAR(255) DEFAULT NULL AFTER `gateway_order_id`,
  ADD COLUMN IF NOT EXISTS `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
  ADD COLUMN IF NOT EXISTS `refunded_amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
  ADD UNIQUE INDEX IF NOT EXISTS `uq_payments_payment_id` (`payment_id`),
  ADD UNIQUE INDEX IF NOT EXISTS `uq_payments_gateway_order_id` (`gateway_order_id`);

ALTER TABLE `orders`
  ADD COLUMN IF NOT EXISTS `shipping_status` VARCHAR(30) NOT NULL DEFAULT 'not_required',
  ADD COLUMN IF NOT EXISTS `shipping_tracking_id` VARCHAR(150) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `shipping_courier` VARCHAR(100) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `shipping_label_url` VARCHAR(500) DEFAULT NULL,
  ADD INDEX IF NOT EXISTS `idx_orders_tracking` (`shipping_tracking_id`);

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `channel` VARCHAR(20) NOT NULL,
  `recipient` VARCHAR(255) NOT NULL,
  `subject` VARCHAR(255) DEFAULT NULL,
  `message` TEXT NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `provider_reference` VARCHAR(255) DEFAULT NULL,
  `attempts` INT NOT NULL DEFAULT 0,
  `last_error` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `sent_at` TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_notifications_status_created` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `shipments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `provider` VARCHAR(50) NOT NULL DEFAULT 'shiprocket',
  `provider_order_id` VARCHAR(150) DEFAULT NULL,
  `shipment_id` VARCHAR(150) DEFAULT NULL,
  `awb_code` VARCHAR(150) DEFAULT NULL,
  `courier_name` VARCHAR(100) DEFAULT NULL,
  `tracking_url` VARCHAR(500) DEFAULT NULL,
  `label_url` VARCHAR(500) DEFAULT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `uq_shipments_shipment_id` (`shipment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
