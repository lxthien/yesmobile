-- Quản lý kho linh kiện / phụ kiện (tách riêng theo cửa hàng) & liên kết phiếu sửa chữa / bán phụ kiện
CREATE TABLE IF NOT EXISTS `inventory_items` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `categoryId` INT(11) NOT NULL DEFAULT 0,
    `itemType` TINYINT(2) NOT NULL DEFAULT 1,
    `name` VARCHAR(255) NOT NULL,
    `quantity` INT(11) NOT NULL DEFAULT 0,
    `importPrice` INT(11) NOT NULL DEFAULT 0,
    `sellPrice` INT(11) NOT NULL DEFAULT 0,
    `shop` TINYINT(2) NOT NULL DEFAULT 1,
    `active` TINYINT(1) NOT NULL DEFAULT 1,
    `created` DATETIME NULL DEFAULT NULL,
    `updated` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_inv_cat_shop` (`categoryId`, `shop`, `active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `tasks`
    ADD COLUMN `inventoryId` INT(11) NOT NULL DEFAULT 0 AFTER `accessoryPrice2`,
    ADD COLUMN `inventoryPrice` INT(11) NOT NULL DEFAULT 0 AFTER `inventoryId`,
    ADD COLUMN `inventoryQty` INT(11) NOT NULL DEFAULT 0 AFTER `inventoryPrice`;
