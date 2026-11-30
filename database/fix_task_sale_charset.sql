-- Sửa CHARSET cho các cột dùng trong form Bán máy & Sửa phần cứng (phoneImei, phonePass đang là latin1; features mở rộng lên TEXT utf8mb4)
-- Tạm tắt NO_ZERO_DATE trong phiên chạy ALTER vì bảng tasks cũ có các dòng năm trước chứa '0000-00-00 00:00:00'.

SET @old_sql_mode = @@SESSION.sql_mode;
SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';

ALTER TABLE `tasks`
    MODIFY COLUMN `phoneImei` VARCHAR(225) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
    MODIFY COLUMN `phonePass` VARCHAR(225) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
    MODIFY COLUMN `features` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

SET SESSION sql_mode = @old_sql_mode;
