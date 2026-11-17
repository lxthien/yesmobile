-- Bổ sung nhà cung cấp thứ 2 & giá linh kiện thứ 2 cho bảng tasks
ALTER TABLE `tasks`
    ADD COLUMN `manufactory2` VARCHAR(255) NOT NULL DEFAULT '' AFTER `manufactory`,
    ADD COLUMN `accessoryPrice2` INT(11) NOT NULL DEFAULT 0 AFTER `accessoryPrice`;
