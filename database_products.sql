-- TSA Shop product additions adapted from:
-- https://github.com/Abdulrehman1108/ecommerce-website
-- Source database.sql at commit 5edac8debef5b22acb6721f5c881fea7c3799017.
-- Source product prices are used as INR per the shop owner's instruction.
-- Clothing and Accessories map to TSA Shop's existing Fashion category.
-- Run after database.sql (new installs) or database_upgrade.sql (existing installs).

USE `tsa_shop`;

CREATE TEMPORARY TABLE `tsa_reference_products` (
  `category_name` VARCHAR(100) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `stock` INT NOT NULL,
  `image` VARCHAR(500) NOT NULL
);

INSERT INTO `tsa_reference_products`
  (`category_name`, `name`, `description`, `price`, `stock`, `image`)
VALUES
  ('Electronics', 'Wireless Bluetooth Headphones',
   'Wireless headphones with noise cancellation and up to 20 hours of battery life.',
   79.99, 50,
   'https://raw.githubusercontent.com/Abdulrehman1108/ecommerce-website/5edac8debef5b22acb6721f5c881fea7c3799017/assets/images/products/headphones.jpg'),
  ('Electronics', 'Smart Watch Pro',
   'Smartwatch with fitness tracking, heart-rate monitoring, and smartphone notifications.',
   199.99, 30,
   'https://raw.githubusercontent.com/Abdulrehman1108/ecommerce-website/5edac8debef5b22acb6721f5c881fea7c3799017/assets/images/products/smartwatch.jpg'),
  ('Electronics', '4K Webcam',
   'Webcam for high-resolution video calls and streaming.',
   89.99, 25,
   'https://raw.githubusercontent.com/Abdulrehman1108/ecommerce-website/5edac8debef5b22acb6721f5c881fea7c3799017/assets/images/products/webcam.jpg'),
  ('Fashion', 'Classic Denim Jacket',
   'Durable denim jacket with a classic everyday fit.',
   59.99, 40,
   'https://raw.githubusercontent.com/Abdulrehman1108/ecommerce-website/5edac8debef5b22acb6721f5c881fea7c3799017/assets/images/products/denim-jacket.jpg'),
  ('Fashion', 'Summer Floral Dress',
   'Lightweight floral dress suited to warm-weather occasions.',
   45.99, 35,
   'https://raw.githubusercontent.com/Abdulrehman1108/ecommerce-website/5edac8debef5b22acb6721f5c881fea7c3799017/assets/images/products/floral-dress.jpg'),
  ('Fashion', 'Casual Cotton T-Shirt',
   'Soft, breathable cotton T-shirt for everyday wear.',
   24.99, 100,
   'https://raw.githubusercontent.com/Abdulrehman1108/ecommerce-website/5edac8debef5b22acb6721f5c881fea7c3799017/assets/images/products/tshirt.jpg'),
  ('Fashion', 'Leather Crossbody Bag',
   'Leather crossbody bag with an adjustable shoulder strap.',
   89.99, 20,
   'https://raw.githubusercontent.com/Abdulrehman1108/ecommerce-website/5edac8debef5b22acb6721f5c881fea7c3799017/assets/images/products/leather-bag.jpg'),
  ('Fashion', 'Designer Sunglasses',
   'UV-protective sunglasses with a versatile frame design.',
   129.99, 15,
   'https://raw.githubusercontent.com/Abdulrehman1108/ecommerce-website/5edac8debef5b22acb6721f5c881fea7c3799017/assets/images/products/sunglasses.jpg'),
  ('Fashion', 'Minimalist Watch',
   'Minimalist watch with clean styling and precise movement.',
   149.99, 25,
   'https://raw.githubusercontent.com/Abdulrehman1108/ecommerce-website/5edac8debef5b22acb6721f5c881fea7c3799017/assets/images/products/minimalist-watch.jpg');

START TRANSACTION;

UPDATE `products` AS p
JOIN `tsa_reference_products` AS seed ON seed.`name` = p.`name`
JOIN `categories` AS c ON c.`name` = seed.`category_name`
SET p.`category_id` = c.`id`,
    p.`description` = seed.`description`,
    p.`brand` = NULL,
    p.`price` = seed.`price`,
    p.`mrp` = seed.`price`,
    p.`discount` = 0,
    p.`stock` = seed.`stock`,
    p.`image` = seed.`image`,
    p.`rating` = 0,
    p.`status` = 'active';

INSERT INTO `products`
  (`category_id`, `name`, `description`, `brand`, `price`, `mrp`, `discount`, `stock`, `image`, `rating`, `status`)
SELECT c.`id`, seed.`name`, seed.`description`, NULL, seed.`price`, seed.`price`, 0,
       seed.`stock`, seed.`image`, 0, 'active'
FROM `tsa_reference_products` AS seed
JOIN `categories` AS c ON c.`name` = seed.`category_name`
WHERE NOT EXISTS (
  SELECT 1
  FROM `products` AS existing
  WHERE existing.`name` = seed.`name`
);

COMMIT;

DROP TEMPORARY TABLE `tsa_reference_products`;
