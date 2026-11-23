-- Bổ sung cột phân loại (1 = Linh kiện, 2 = Phụ kiện) cho bảng inventory_items
ALTER TABLE `inventory_items`
    ADD COLUMN `itemType` TINYINT(2) NOT NULL DEFAULT 1 AFTER `categoryId`;
