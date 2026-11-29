-- Bổ sung nhà cung cấp thứ 2 & giá linh kiện thứ 2 cho bảng tasks (chỉ định rõ utf8mb4 vì bảng tasks gốc có DEFAULT CHARSET=latin1)
ALTER TABLE `tasks`
    ADD COLUMN `manufactory2` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' AFTER `manufactory`,
    ADD COLUMN `accessoryPrice2` INT(11) NOT NULL DEFAULT 0 AFTER `accessoryPrice`;
