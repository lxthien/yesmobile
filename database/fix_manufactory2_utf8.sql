-- Đổi charset cột manufactory2 sang utf8mb4 để lưu được đầy đủ dấu tiếng Việt (Mr Vũ, Mr Tư, Mr Đức, Văn Hiến...)
-- Lý do: bảng tasks gốc đang để DEFAULT CHARSET=latin1 nên cột mới tạo bị kế thừa latin1, gây lỗi Incorrect string value ở Strict Mode.
ALTER TABLE `tasks`
    MODIFY COLUMN `manufactory2` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '';
