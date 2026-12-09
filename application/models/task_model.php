<?php
    class Task_model extends MY_Model {
        
        var $primary_table = 'tasks';
        var $fields = array('id', 'code', 'taskName', 'taskType', 'customer_id', 'phoneType', 'phoneTypeCategory', 'phoneImei', 'notePrivate', 'phonePass', 'phonePrice', 'phoneStatus', 'phoneSim', 'warrantyPeriod', 'warrantyPeriodEnd', 'technicalFinish', 'notificationCustomer', 'timeNotificationCustomer', 'quickStatus', 'taskStatus', 'note', 'isCustomerVip', 'timeClosedTask', 'timeWarranty', 'useAccessories', 'createdBy', 'updatedBy', 'shop', 'manufactory', 'manufactory2', 'features', 'phieu', 'khachMuonMay', 'updateNote', 'updateFlags', 'paymentMethod', 'accessoryPrice', 'accessoryPrice2', 'inventoryId', 'inventoryPrice', 'inventoryQty', 'brandId', 'repairCategoryId', 'created', 'updated');
        var $required_fields = array('taskType', 'customer_id');

        var $primary_key = 'id';

        /**
         * Tình trạng kỹ thuật còn nằm ở box "Máy đang sửa chữa": Chưa sửa xong (0) và các tình trạng không sửa / không thu tiền
         * (2 Không sửa được, 3 Tư vấn không sửa, 4 Không có linh kiện, 5 Khách đổi ý, 6 Sửa hỗ trợ, 7 Bảo hành).
         * Chỉ "Đã sửa xong" (1) mới chuyển xuống box "Máy đã sửa xong".
         */
        public static $doingTechnicalStatuses = array(0, 2, 3, 4, 5, 6, 7);

        /**
         * Tình trạng không thu tiền (2 Không sửa được, 3 Tư vấn không sửa, 4 Không có linh kiện, 5 Khách đổi ý,
         * 6 Sửa hỗ trợ, 7 Bảo hành): không tính doanh thu / lợi nhuận dù ô Báo giá còn số tiền (nhân viên quên xoá).
         * Giữ giống taskPriceTextStatuses() trong myhelper_helper.php.
         */
        public static $noChargeTechnicalStatuses = array(2, 3, 4, 5, 6, 7);

        /** Biểu thức SQL cộng doanh thu: bỏ qua phiếu không thu tiền */
        public static function revenueSql() {
            return 'SUM(IF(technicalFinish IN (' . implode(',', self::$noChargeTechnicalStatuses) . '), 0, phonePrice))';
        }

        /** Biểu thức SQL cộng doanh thu theo hình thức thanh toán (chuyen_khoan / tien_mat), bỏ qua phiếu không thu tiền */
        public static function paymentRevenueSql($method) {
            return "SUM(IF(COALESCE(technicalFinish, 0) NOT IN (" . implode(',', self::$noChargeTechnicalStatuses) . ") AND paymentMethod = '" . $method . "', phonePrice, 0))";
        }

        /**
         * 4 tình trạng không sửa (2 Không sửa được, 3 Tư vấn không sửa, 4 Không có linh kiện, 5 Khách đổi ý, không sửa):
         * trên trang Thống kê tháng/năm không cộng giá linh kiện vào tổng (vẫn hiện gạch ngang ở danh sách chi tiết).
         * Giữ giống taskNoRepairStatuses() trong myhelper_helper.php.
         */
        public static $noRepairTechnicalStatuses = array(2, 3, 4, 5);

        /**
         * Biểu thức SQL cộng giá linh kiện trên trang Thống kê tháng/năm:
         * bỏ qua 4 tình trạng không sửa (2,3,4,5); vẫn cộng 6 (Sửa hỗ trợ) và 7 (Bảo hành).
         */
        public static function accessorySql() {
            return 'SUM(IF(COALESCE(technicalFinish, 0) IN (' . implode(',', self::$noRepairTechnicalStatuses) . '), 0, accessoryPrice + accessoryPrice2 + inventoryPrice))';
        }

        function __construct() {
            parent::__construct();
            $this->ensureSecondSupplierColumns();
        }

        /** Tự bổ sung cột manufactory2, accessoryPrice2, inventory* & nâng cấp charset các cột latin1 nếu DB chưa chạy file SQL */
        private function ensureSecondSupplierColumns() {
            static $checked = false;
            if ($checked) {
                return;
            }
            $checked = true;
            $runSafeAlter = function ($sql) {
                $modeRow = $this->db->query("SELECT @@SESSION.sql_mode AS m")->row();
                $oldMode = $modeRow ? (string) $modeRow->m : '';
                $this->db->query("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
                $this->db->query($sql);
                $this->db->query("SET SESSION sql_mode = " . $this->db->escape($oldMode));
            };
            if (!$this->db->field_exists('manufactory2', $this->primary_table)) {
                $runSafeAlter("ALTER TABLE `{$this->primary_table}` ADD COLUMN `manufactory2` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' AFTER `manufactory`");
            }
            $cols = $this->db->query("SHOW FULL COLUMNS FROM `{$this->primary_table}` WHERE Field IN ('manufactory2', 'phoneImei', 'phonePass', 'features')")->result();
            $alterParts = array();
            foreach ($cols as $col) {
                $collation = isset($col->Collation) ? (string) $col->Collation : '';
                $type = isset($col->Type) ? strtolower((string) $col->Type) : '';
                if ($col->Field === 'manufactory2' && strpos($collation, 'latin1') === 0) {
                    $alterParts[] = "MODIFY COLUMN `manufactory2` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ''";
                } elseif (($col->Field === 'phoneImei' || $col->Field === 'phonePass') && strpos($collation, 'latin1') === 0) {
                    $alterParts[] = "MODIFY COLUMN `{$col->Field}` VARCHAR(225) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ''";
                } elseif ($col->Field === 'features' && (strpos($collation, 'latin1') === 0 || strpos($type, 'varchar') === 0)) {
                    $alterParts[] = "MODIFY COLUMN `features` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL";
                }
            }
            if ($alterParts) {
                $runSafeAlter("ALTER TABLE `{$this->primary_table}` " . implode(', ', $alterParts));
            }
            if (!$this->db->field_exists('accessoryPrice2', $this->primary_table)) {
                $runSafeAlter("ALTER TABLE `{$this->primary_table}` ADD COLUMN `accessoryPrice2` INT(11) NOT NULL DEFAULT 0 AFTER `accessoryPrice`");
            }
            if (!$this->db->field_exists('inventoryId', $this->primary_table)) {
                $runSafeAlter("ALTER TABLE `{$this->primary_table}` ADD COLUMN `inventoryId` INT(11) NOT NULL DEFAULT 0 AFTER `accessoryPrice2`");
            }
            if (!$this->db->field_exists('inventoryPrice', $this->primary_table)) {
                $runSafeAlter("ALTER TABLE `{$this->primary_table}` ADD COLUMN `inventoryPrice` INT(11) NOT NULL DEFAULT 0 AFTER `inventoryId`");
            }
            if (!$this->db->field_exists('inventoryQty', $this->primary_table)) {
                $runSafeAlter("ALTER TABLE `{$this->primary_table}` ADD COLUMN `inventoryQty` INT(11) NOT NULL DEFAULT 0 AFTER `inventoryPrice`");
            }
        }

        public function read_by_id($id) {
            $options = array($this->primary_key => $id);
            $query = $this->get($options);
            return $query;
        }

        /** Mốc thời gian 6 tháng trước (UTC, khớp cột tasks.created) để tách máy tồn trên 6 tháng */
        private static function staleCutoffUtc() {
            $dt = new DateTime('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
            $dt->sub(new DateInterval('P6M'));
            $dt->setTimezone(new DateTimeZone('UTC'));
            return $dt->format('Y-m-d H:i:s');
        }

        /**
         * Danh sách máy tồn trên 6 tháng: đã báo khách đến lấy (notificationCustomer = 1),
         * chưa giao máy (taskStatus = 0), thời gian nhận máy (created) trên 6 tháng.
         */
        public function readListStaleBuckets($shop = 0) {
            $cols = 'id, code, customer_id, phoneType, phoneTypeCategory, phoneStatus, phonePass, phoneImei, phoneSim, phonePrice, notePrivate, note, features, phieu, khachMuonMay, updateNote, updateFlags, paymentMethod, useAccessories, manufactory, manufactory2, inventoryId, inventoryPrice, technicalFinish, notificationCustomer, timeNotificationCustomer, quickStatus, isCustomerVip, taskStatus, warrantyPeriod, warrantyPeriodEnd, timeClosedTask, timeWarranty, createdBy, shop, created';
            $cutoffUtc = self::staleCutoffUtc();

            $this->db->select($cols);
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where('notificationCustomer', 1);
            $this->db->where('created <', $cutoffUtc);
            if ($shop == 1) {
                $this->db->where_in('shop', array(0, 1));
            } else if ($shop == 2) {
                $this->db->where('shop', 2);
            } else {
                $this->db->where_in('shop', array(0, 1, 2));
            }
            $this->db->order_by('timeNotificationCustomer', 'asc');
            $rows = $this->db->get()->result();

            if ($shop != 0) {
                return array('tasksStale' => $rows);
            }
            $res = array('tasksStaleVT' => array(), 'tasksStaleLS' => array());
            foreach ($rows as $row) {
                $sfx = ((int) $row->shop === 2) ? 'LS' : 'VT';
                $res['tasksStale' . $sfx][] = $row;
            }
            return $res;
        }

        /**
         * Gom toàn bộ dữ liệu trang /tasks/listTask từ 14/7 query lẻ xuống chỉ còn 2 query:
         *  - Query 1: toàn bộ phiếu đang mở (taskType = 1 AND taskStatus = 0)
         *  - Query 2: toàn bộ phiếu đã giao trong 2 ngày gần nhất (taskType = 1 AND taskStatus = 1)
         * Giữ nguyên 100% điều kiện lọc và thứ tự sắp xếp của từng box.
         */
        public function readListTaskBuckets($shop = 0) {
            $cols = 'id, code, customer_id, phoneType, phoneTypeCategory, phoneStatus, phonePass, phoneImei, phoneSim, phonePrice, notePrivate, note, features, phieu, khachMuonMay, updateNote, updateFlags, paymentMethod, useAccessories, manufactory, manufactory2, inventoryId, inventoryPrice, technicalFinish, notificationCustomer, timeNotificationCustomer, quickStatus, isCustomerVip, taskStatus, warrantyPeriod, warrantyPeriodEnd, timeClosedTask, timeWarranty, createdBy, shop, created';

            // 1) Toàn bộ phiếu đang mở (đang sửa / đã sửa / đã gọi)
            $this->db->select($cols);
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            if ($shop == 1) {
                $this->db->where_in('shop', array(0, 1));
            } else if ($shop == 2) {
                $this->db->where('shop', 2);
            } else {
                $this->db->where_in('shop', array(0, 1, 2));
            }
            $openRows = $this->db->get()->result();

            // 2) Toàn bộ phiếu đã giao từ đầu ngày cách đây 2 ngày đến nay
            $nowDt = new DateTime(date('Y-m-d H:i:s', time()));
            $twoDaysAgo = clone $nowDt;
            $twoDaysAgo->sub(new DateInterval('P2D'));
            $exact2DaysAgo = $twoDaysAgo->format('Y-m-d H:i:s');
            $dayStart2DaysAgo = $twoDaysAgo->format('Y-m-d 00:00:00');
            $dayEnd2DaysAgo = $twoDaysAgo->format('Y-m-d 23:59:59');

            $this->db->select($cols);
            $this->db->from($this->primary_table);
            $this->db->where_in('taskType', array(1, 4, 5));
            $this->db->where('taskStatus', 1);
            $this->db->where('timeClosedTask >=', $dayStart2DaysAgo);
            if ($shop == 1) {
                $this->db->where_in('shop', array(0, 1));
            } else if ($shop == 2) {
                $this->db->where('shop', 2);
            } else {
                $this->db->where_in('shop', array(0, 1, 2));
            }
            $this->db->order_by('timeClosedTask', 'desc');
            $closedRows = $this->db->get()->result();

            $sortBy = function (&$arr, $field) {
                usort($arr, function ($a, $b) use ($field) {
                    return strcmp((string) $a->$field, (string) $b->$field);
                });
            };

            $cutoffUtc = self::staleCutoffUtc();

            if ($shop != 0) {
                $res = array(
                    'tasks' => array(),
                    'tasksPC' => array(),
                    'tasksXac' => array(),
                    'tasksFinish' => array(),
                    'tasksNotifiedCustomer' => array(),
                    'tasksCustomerReceived' => array(),
                    'tasksCustomerReceivedWithPrice' => array(),
                );
                foreach ($openRows as $row) {
                    if ((int) $row->notificationCustomer === 1) {
                        if ($row->created >= $cutoffUtc) {
                            $res['tasksNotifiedCustomer'][] = $row;
                        }
                    } elseif ((int) $row->technicalFinish === 1) {
                        $res['tasksFinish'][] = $row;
                    } elseif (in_array((int) $row->technicalFinish, self::$doingTechnicalStatuses, true) && $row->phoneTypeCategory !== null && $row->phoneTypeCategory !== '') {
                        $cat = (int) $row->phoneTypeCategory;
                        if ($cat === 0) $res['tasks'][] = $row;
                        elseif ($cat === 1) $res['tasksPC'][] = $row;
                        elseif ($cat === 2) $res['tasksXac'][] = $row;
                    }
                }
                foreach ($closedRows as $row) {
                    if ($row->timeClosedTask >= $exact2DaysAgo) {
                        $res['tasksCustomerReceived'][] = $row;
                    }
                    if ($row->timeClosedTask >= $dayStart2DaysAgo && $row->timeClosedTask <= $dayEnd2DaysAgo && (float) $row->phonePrice >= 300000) {
                        $res['tasksCustomerReceivedWithPrice'][] = $row;
                    }
                }
                $sortBy($res['tasks'], 'warrantyPeriodEnd');
                $sortBy($res['tasksPC'], 'warrantyPeriodEnd');
                $sortBy($res['tasksXac'], 'warrantyPeriodEnd');
                $sortBy($res['tasksFinish'], 'created');
                $sortBy($res['tasksNotifiedCustomer'], 'timeNotificationCustomer');
                return $res;
            }

            $res = array(
                'tasksVT' => array(), 'tasksLS' => array(),
                'tasksPCVT' => array(), 'tasksPCLS' => array(),
                'tasksXacVT' => array(), 'tasksXacLS' => array(),
                'tasksFinishVT' => array(), 'tasksFinishLS' => array(),
                'tasksNotifiedCustomerVT' => array(), 'tasksNotifiedCustomerLS' => array(),
                'tasksCustomerReceivedVT' => array(), 'tasksCustomerReceivedLS' => array(),
                'tasksCustomerReceivedWithPriceVT' => array(), 'tasksCustomerReceivedWithPriceLS' => array(),
            );
            foreach ($openRows as $row) {
                $sfx = ((int) $row->shop === 2) ? 'LS' : 'VT';
                if ((int) $row->notificationCustomer === 1) {
                    if ($row->created >= $cutoffUtc) {
                        $res['tasksNotifiedCustomer' . $sfx][] = $row;
                    }
                } elseif ((int) $row->technicalFinish === 1) {
                    $res['tasksFinish' . $sfx][] = $row;
                } elseif (in_array((int) $row->technicalFinish, self::$doingTechnicalStatuses, true) && $row->phoneTypeCategory !== null && $row->phoneTypeCategory !== '') {
                    $cat = (int) $row->phoneTypeCategory;
                    if ($cat === 0) $res['tasks' . $sfx][] = $row;
                    elseif ($cat === 1) $res['tasksPC' . $sfx][] = $row;
                    elseif ($cat === 2) $res['tasksXac' . $sfx][] = $row;
                }
            }
            foreach ($closedRows as $row) {
                $sfx = ((int) $row->shop === 2) ? 'LS' : 'VT';
                if ($row->timeClosedTask >= $exact2DaysAgo) {
                    $res['tasksCustomerReceived' . $sfx][] = $row;
                }
                if ($row->timeClosedTask >= $dayStart2DaysAgo && $row->timeClosedTask <= $dayEnd2DaysAgo && (float) $row->phonePrice >= 300000) {
                    $res['tasksCustomerReceivedWithPrice' . $sfx][] = $row;
                }
            }
            foreach (array('VT', 'LS') as $sfx) {
                $sortBy($res['tasks' . $sfx], 'warrantyPeriodEnd');
                $sortBy($res['tasksPC' . $sfx], 'warrantyPeriodEnd');
                $sortBy($res['tasksXac' . $sfx], 'warrantyPeriodEnd');
                $sortBy($res['tasksFinish' . $sfx], 'created');
                $sortBy($res['tasksNotifiedCustomer' . $sfx], 'timeNotificationCustomer');
            }
            return $res;
        }

        public function read_list() {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->order_by("created", "asc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListDoing($shop = null) {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where('phoneTypeCategory', 0);
            $this->db->where_in('technicalFinish', self::$doingTechnicalStatuses);
            $this->db->where('notificationCustomer', 0);
            if ($shop == 1) {
                $this->db->where_in('shop', array(0, 1));
            } else if ($shop == 2) {
                $this->db->where('shop', 2);
            } else if ($shop == 0) {
                $this->db->where_in('shop', array(0, 1, 2));
            }
            $this->db->order_by("warrantyPeriodEnd", "asc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListPCDoing($shop = null) {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where_in('phoneTypeCategory', array(1));
            $this->db->where_in('technicalFinish', self::$doingTechnicalStatuses);
            $this->db->where('notificationCustomer', 0);
            if ($shop == 1) {
                $this->db->where_in('shop', array(0, 1));
            } else if ($shop == 2) {
                $this->db->where('shop', 2);
            } else if ($shop == 0) {
                $this->db->where_in('shop', array(0, 1, 2));
            }
            $this->db->order_by("warrantyPeriodEnd", "asc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListXacDoing($shop = null) {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where_in('phoneTypeCategory', array(2));
            $this->db->where_in('technicalFinish', self::$doingTechnicalStatuses);
            $this->db->where('notificationCustomer', 0);
            if ($shop == 1) {
                $this->db->where_in('shop', array(0, 1));
            } else if ($shop == 2) {
                $this->db->where('shop', 2);
            } else if ($shop == 0) {
                $this->db->where_in('shop', array(0, 1, 2));
            }
            $this->db->order_by("warrantyPeriodEnd", "asc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListVTDoing() {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where('phoneTypeCategory', 0);
            $this->db->where_in('technicalFinish', self::$doingTechnicalStatuses);
            $this->db->where('notificationCustomer', 0);
            $this->db->where_in('shop', array(0, 1));
            $this->db->order_by("warrantyPeriodEnd", "asc");
            
            $query = $this->db->get();
            return $query->result();
        }

        public function readListPCVTDoing() {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where('phoneTypeCategory', 1);
            $this->db->where_in('technicalFinish', self::$doingTechnicalStatuses);
            $this->db->where('notificationCustomer', 0);
            $this->db->where_in('shop', array(0, 1));
            $this->db->order_by("warrantyPeriodEnd", "asc");
            
            $query = $this->db->get();
            return $query->result();
        }

        public function readListXacVTDoing() {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where('phoneTypeCategory', 2);
            $this->db->where_in('technicalFinish', self::$doingTechnicalStatuses);
            $this->db->where('notificationCustomer', 0);
            $this->db->where_in('shop', array(0, 1));
            $this->db->order_by("warrantyPeriodEnd", "asc");
            
            $query = $this->db->get();
            return $query->result();
        }

        public function readListLSDoing() {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where('phoneTypeCategory', 0);
            $this->db->where_in('technicalFinish', self::$doingTechnicalStatuses);
            $this->db->where('notificationCustomer', 0);
            $this->db->where_in('shop', array(2));
            $this->db->order_by("warrantyPeriodEnd", "asc");
            
            $query = $this->db->get();
            return $query->result();
        }

        public function readListPCLSDoing() {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where('phoneTypeCategory', 1);
            $this->db->where_in('technicalFinish', self::$doingTechnicalStatuses);
            $this->db->where('notificationCustomer', 0);
            $this->db->where_in('shop', array(2));
            $this->db->order_by("warrantyPeriodEnd", "asc");
            
            $query = $this->db->get();
            return $query->result();
        }

        public function readListXacLSDoing() {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where('phoneTypeCategory', 2);
            $this->db->where_in('technicalFinish', self::$doingTechnicalStatuses);
            $this->db->where('notificationCustomer', 0);
            $this->db->where_in('shop', array(2));
            $this->db->order_by("warrantyPeriodEnd", "asc");
            
            $query = $this->db->get();
            return $query->result();
        }

        public function readListFinish($shop = null) {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where('technicalFinish', 1);
            $this->db->where('notificationCustomer', 0);
            if ($shop == 1) {
                $this->db->where_in('shop', array(0, 1));
            } else if ($shop == 2) {
                $this->db->where('shop', 2);
            } else if ($shop == 0) {
                $this->db->where_in('shop', array(0, 1, 2));
            }
            $this->db->order_by("created", "asc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListVTFinish() {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where('technicalFinish', 1);
            $this->db->where('notificationCustomer', 0);
            $this->db->where_in('shop', array(0, 1));
            $this->db->order_by("created", "asc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListLSFinish() {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where('technicalFinish', 1);
            $this->db->where('notificationCustomer', 0);
            $this->db->where_in('shop', array(2));
            $this->db->order_by("created", "asc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListNotifiedCustomer($shop = null) {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where('notificationCustomer', 1);
            if ($shop == 1) {
                $this->db->where_in('shop', array(0, 1));
            } else if ($shop == 2) {
                $this->db->where('shop', 2);
            } else if ($shop == 0) {
                $this->db->where_in('shop', array(0, 1, 2));
            }
            // Box "Đã báo khách hàng đến lấy máy": báo khách sau cùng nằm dưới cùng
            $this->db->order_by("timeNotificationCustomer", "asc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListVTNotifiedCustomer() {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where('notificationCustomer', 1);
            $this->db->where_in('shop', array(0, 1));
            $this->db->order_by("timeNotificationCustomer", "asc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListLSNotifiedCustomer() {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 0);
            $this->db->where('notificationCustomer', 1);
            $this->db->where_in('shop', array(2));
            $this->db->order_by("timeNotificationCustomer", "asc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListCustomerReceived($shop = null) {
            $datetime = new DateTime(date('Y-m-d H:i:s', time()));
            $datetime->sub(new DateInterval('P2D'));

            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 1);
            $this->db->where('timeClosedTask >=', $datetime->format('Y-m-d H:i:s'));
            if ($shop == 1) {
                $this->db->where_in('shop', array(0, 1));
            } else if ($shop == 2) {
                $this->db->where('shop', 2);
            } else if ($shop == 0) {
                $this->db->where_in('shop', array(0, 1, 2));
            }
            $this->db->order_by("timeClosedTask", "desc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListVTCustomerReceived() {
            $datetime = new DateTime(date('Y-m-d H:i:s', time()));
            $datetime->sub(new DateInterval('P2D'));

            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 1);
            $this->db->where('timeClosedTask >=', $datetime->format('Y-m-d H:i:s'));
            $this->db->where_in('shop', array(0, 1));
            $this->db->order_by("timeClosedTask", "desc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListLSCustomerReceived() {
            $datetime = new DateTime(date('Y-m-d H:i:s', time()));
            $datetime->sub(new DateInterval('P2D'));

            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 1);
            $this->db->where('timeClosedTask >=', $datetime->format('Y-m-d H:i:s'));
            $this->db->where_in('shop', array(2));
            $this->db->order_by("timeClosedTask", "desc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListCustomerReceivedWithPrice($shop = null) {
            $datetime = new DateTime(date('Y-m-d H:i:s', time()));
            $datetime->sub(new DateInterval('P2D'));

            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 1);
            $this->db->where('timeClosedTask >=', $datetime->format('Y-m-d 0:0:0'));
            $this->db->where('timeClosedTask <=', $datetime->format('Y-m-d 23:59:59'));
            $this->db->where('phonePrice >=', 300000);
            if ($shop == 1) {
                $this->db->where_in('shop', array(0, 1));
            } else if ($shop == 2) {
                $this->db->where('shop', 2);
            } else if ($shop == 0) {
                $this->db->where_in('shop', array(0, 1, 2));
            }
            $this->db->order_by("timeClosedTask", "desc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListVTCustomerReceivedWithPrice() {
            $datetime = new DateTime(date('Y-m-d H:i:s', time()));
            $datetime->sub(new DateInterval('P2D'));

            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 1);
            $this->db->where('timeClosedTask >=', $datetime->format('Y-m-d 0:0:0'));
            $this->db->where('timeClosedTask <=', $datetime->format('Y-m-d 23:59:59'));
            $this->db->where('phonePrice >=', 300000);
            $this->db->where_in('shop', array(0, 1));
            $this->db->order_by("timeClosedTask", "desc");
            $query = $this->db->get();
            return $query->result();
        }

        public function readListLSCustomerReceivedWithPrice() {
            $datetime = new DateTime(date('Y-m-d H:i:s', time()));
            $datetime->sub(new DateInterval('P2D'));

            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where('taskType', 1);
            $this->db->where('taskStatus', 1);
            $this->db->where('timeClosedTask >=', $datetime->format('Y-m-d 0:0:0'));
            $this->db->where('timeClosedTask <=', $datetime->format('Y-m-d 23:59:59'));
            $this->db->where('phonePrice >=', 300000);
            $this->db->where_in('shop', array(2));
            $this->db->order_by("timeClosedTask", "desc");
            $query = $this->db->get();
            return $query->result();
        }

        public function getAllTask($timeFrom, $timeTo) {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where_in('taskType', array(1, 4, 5));
            $this->db->where('taskStatus', 1);
            //$this->db->where('phonePrice >=', 0);
            //$this->db->where_in('shop', array(0, 1, 2));
            $this->db->where('timeClosedTask >', $timeFrom);
            $this->db->where('timeClosedTask <', $timeTo);
            $this->db->order_by("timeClosedTask", "asc");
            
            $query = $this->db->get();
            return $query->result();
        }
        
        public function getAllTaskVT($timeFrom, $timeTo) {
            $this->db->select('COUNT(id) as taskVT, ' . self::revenueSql() . ' as totalPriceVT', FALSE);
            $this->db->from($this->primary_table);
            $this->db->where_in('taskType', array(1, 4, 5));
            $this->db->where('taskStatus', 1);
            //$this->db->where('phonePrice >=', 0);
            $this->db->where_in('shop', array(0, 1));
            $this->db->where('timeClosedTask >', $timeFrom);
            $this->db->where('timeClosedTask <', $timeTo);
            $this->db->order_by("timeClosedTask", "asc");
            
            $query = $this->db->get();
            return $query->result();
        }

        public function getAllTaskLS($timeFrom, $timeTo) {
            $this->db->select('COUNT(id) as taskLS, ' . self::revenueSql() . ' as totalPriceLS', FALSE);
            $this->db->from($this->primary_table);
            $this->db->where_in('taskType', array(1, 4, 5));
            $this->db->where('taskStatus', 1);
            //$this->db->where('phonePrice >=', 0);
            $this->db->where('shop', 2);
            $this->db->where('timeClosedTask >', $timeFrom);
            $this->db->where('timeClosedTask <', $timeTo);
            $this->db->order_by("timeClosedTask", "asc");
            
            $query = $this->db->get();
            return $query->result();
        }

        public function delete_by_id($id) {
            $options = array($this->primary_key => $id);
            $this->delete($options);
        }

        /**
         * Ô "Tìm kiếm Khách hàng": tìm khách theo TÊN MÁY hoặc IMEI của các phiếu (khách đổi số, quên số cũ).
         * Trả về array(customer_id => phiếu khớp gần nhất), tối đa $limit khách, phiếu mới nhất trước.
         * $excludeIDs: khách đã tìm thấy theo tên/SĐT, bỏ qua.
         */
        public function searchCustomersByDevice($search, $limit = 10, $excludeIDs = array()) {
            $like = $this->db->escape_like_str($search);
            $conditions = array("phoneType LIKE '%{$like}%'");
            // Cột phoneImei là latin1: chỉ so khi từ khoá không có ký tự ngoài ASCII (IMEI chỉ gồm chữ, số)
            if (!preg_match('/[^\x20-\x7E]/', $search)) {
                $conditions[] = "phoneImei LIKE '%{$like}%'";
            }

            $this->db->select('customer_id, phoneType, phoneImei');
            $this->db->from($this->primary_table);
            $this->db->where('customer_id >', 0);
            $this->db->where('(' . implode(' OR ', $conditions) . ')', NULL, FALSE);
            if (count($excludeIDs) > 0) {
                $this->db->where_not_in('customer_id', $excludeIDs);
            }
            $this->db->order_by('id', 'desc');
            $this->db->limit(300);

            $result = array();
            foreach ($this->db->get()->result() as $row) {
                if (!isset($result[$row->customer_id])) {
                    $result[$row->customer_id] = $row;
                    if (count($result) >= $limit) {
                        break;
                    }
                }
            }
            return $result;
        }

        /**
         * Bộ đệm số phiếu theo khách, chỉ có dữ liệu khi trang gọi prefetchCountRequest()
         * (hiện chỉ dùng ở tasks/listTask). Các trang khác: countRequest() query như cũ.
         */
        private $countRequestCache = array();

        /** Đếm số phiếu của nhiều khách bằng 1 query, lưu vào bộ đệm cho countRequest() */
        public function prefetchCountRequest($customerIDs) {
            $customerIDs = array_values(array_unique($customerIDs));
            if (count($customerIDs) == 0) {
                return;
            }
            foreach ($customerIDs as $id) {
                $this->countRequestCache[(string) $id] = 0;
            }
            $this->db->select('customer_id, COUNT(*) AS total', FALSE);
            $this->db->from($this->primary_table);
            $this->db->where_in('customer_id', $customerIDs);
            $this->db->group_by('customer_id');
            foreach ($this->db->get()->result() as $row) {
                $this->countRequestCache[(string) $row->customer_id] = (int) $row->total;
            }
        }

        public function countRequest($customerID) {
            if (isset($this->countRequestCache[(string) $customerID])) {
                return $this->countRequestCache[(string) $customerID];
            }

            // Đếm bằng COUNT(*) trong MySQL thay vì tải toàn bộ phiếu về PHP rồi num_rows()
            $this->db->from($this->primary_table);
            $this->db->where(array('customer_id'=>$customerID));
            return $this->db->count_all_results();
        }

        public function countPriceCustomerRequest ($customerID) {
            $this->db->select_sum('phonePrice');
            $this->db->from($this->primary_table);
            $this->db->where(array('customer_id'=>$customerID));
            $query = $this->db->get();
            if($query->num_rows() > 0)
                return $query->row()->phonePrice;
            else
                return 0;
        }

        public function customerRequest($customerID) {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where(array('customer_id'=>$customerID));
            $this->db->order_by("created", "desc");
            $query = $this->db->get();
            return $query->result();
        }

        public function customerRequestOne($customerID) {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $this->db->where(array('customer_id'=>$customerID));
            $this->db->order_by("created", "desc");
            $this->db->limit(1);
            $query = $this->db->get();
            return $query->result();
        }

        public function getTaskCustomerAfterTime($customerID, $timeBack) {
            $datetime = new DateTime(date('Y-m-d H:i:s', time()));
            if ($timeBack == 1) {
                $datetime->sub(new DateInterval('P1Y'));
            } else {
                $datetime->sub(new DateInterval('P2Y'));
            }

            $this->db->select('id');
            $this->db->from($this->primary_table);
            $this->db->where(array('customer_id'=>$customerID));
            $this->db->where('created >=', $datetime->format('Y-m-d H:i:s'));
            $query = $this->db->get();
            
            return $query->num_rows();
        }

        public function countTask() {
            $this->db->select('*');
            $this->db->from($this->primary_table);
            $query = $this->db->get();
            return $query->num_rows();
        }

        /**
         * Số phiếu và tổng tiền của nhiều khách trong 1 query
         * (thay cho countRequest() + countPriceCustomerRequest() gọi từng khách).
         * Trả về array(customer_id => object{total, price})
         */
        public function summaryByCustomers($customerIDs) {
            $result = array();
            if (count($customerIDs) == 0) {
                return $result;
            }
            $this->db->select('customer_id, COUNT(*) AS total, SUM(phonePrice) AS price, MIN(created) AS firstCreated', FALSE);
            $this->db->from($this->primary_table);
            $this->db->where_in('customer_id', $customerIDs);
            $this->db->group_by('customer_id');
            foreach ($this->db->get()->result() as $row) {
                $result[$row->customer_id] = $row;
            }
            return $result;
        }

        /**
         * Phiếu mới nhất (theo created) của nhiều khách trong 1 query
         * (thay cho customerRequestOne() gọi từng khách).
         * Trả về array(customer_id => row phiếu)
         */
        public function latestByCustomers($customerIDs) {
            $result = array();
            if (count($customerIDs) == 0) {
                return $result;
            }
            $ids = implode(',', array_map('intval', $customerIDs));
            $sql = "SELECT t.* FROM tasks t
                    JOIN (SELECT customer_id, MAX(created) AS maxCreated FROM tasks
                          WHERE customer_id IN ({$ids}) GROUP BY customer_id) m
                      ON m.customer_id = t.customer_id AND m.maxCreated = t.created
                    ORDER BY t.id ASC";
            foreach ($this->db->query($sql)->result() as $row) {
                // Trùng created thì giữ phiếu id nhỏ nhất
                if (!isset($result[$row->customer_id])) {
                    $result[$row->customer_id] = $row;
                }
            }
            return $result;
        }
    
        /**
         * Thống kê tháng: cùng điều kiện với trang Doanh thu theo ngày (phiếu sửa chữa, đã giao, theo ngày giao máy).
         * $shop: '' = tất cả, 1 = Vũng Tàu (shop 0/1), 2 = Long Sơn.
         */
        private function _statsFilter($timeFrom, $timeTo, $shop) {
            $this->db->from($this->primary_table);
            $this->db->where_in('taskType', array(1, 4, 5));
            $this->db->where('taskStatus', 1);
            $this->db->where('timeClosedTask >=', $timeFrom);
            $this->db->where('timeClosedTask <', $timeTo);
            if ($shop == 1) {
                $this->db->where_in('shop', array(0, 1));
            } else if ($shop == 2) {
                $this->db->where('shop', 2);
            }
        }

        /** Số máy, doanh thu (gồm chuyển khoản / tiền mặt), số máy không sửa theo từng cặp (thương hiệu, hạng mục) */
        public function statsByCategory($timeFrom, $timeTo, $shop) {
            $this->db->select(
                'brandId, repairCategoryId, COUNT(*) AS total, '
                . self::revenueSql() . ' AS revenue, '
                . self::paymentRevenueSql('chuyen_khoan') . ' AS transferRevenue, '
                . self::paymentRevenueSql('tien_mat') . ' AS cashRevenue, '
                . self::accessorySql() . ' AS accessory, '
                . 'SUM(technicalFinish IN (2,3,4,5)) AS noRepair',
                FALSE
            );
            $this->_statsFilter($timeFrom, $timeTo, $shop);
            $this->db->group_by(array('brandId', 'repairCategoryId'));
            return $this->db->get()->result();
        }

        /** Số máy, doanh thu theo tình trạng kỹ thuật */
        public function statsByTechnical($timeFrom, $timeTo, $shop) {
            $this->db->select('technicalFinish, COUNT(*) AS total, ' . self::revenueSql() . ' AS revenue, ' . self::accessorySql() . ' AS accessory', FALSE);
            $this->_statsFilter($timeFrom, $timeTo, $shop);
            $this->db->group_by('technicalFinish');
            return $this->db->get()->result();
        }

        /** Số máy, doanh thu, linh kiện theo từng ngày trong tháng hoặc từng tháng trong năm */
        public function statsTimeSeries($timeFrom, $timeTo, $shop, $period = 'month') {
            $bucketExpr = ($period === 'year') ? 'MONTH(timeClosedTask)' : 'DAY(timeClosedTask)';
            $this->db->select(
                $bucketExpr . ' AS bucket, COUNT(*) AS total, '
                . self::revenueSql() . ' AS revenue, '
                . self::accessorySql() . ' AS accessory',
                FALSE
            );
            $this->_statsFilter($timeFrom, $timeTo, $shop);
            $this->db->group_by($bucketExpr);
            $this->db->order_by('bucket', 'asc');
            return $this->db->get()->result();
        }

        /** Số lần lấy hàng (số máy) và tổng chi phí linh kiện theo nhà cung cấp (gồm cả NCC 1 và NCC 2) */
        public function statsBySupplier($timeFrom, $timeTo, $shop) {
            $shopSql = '';
            if ($shop == 1) {
                $shopSql = ' AND shop IN (0, 1)';
            } else if ($shop == 2) {
                $shopSql = ' AND shop = 2';
            }
            $baseWhere = "taskType IN (1, 4, 5) AND taskStatus = 1 AND timeClosedTask >= ? AND timeClosedTask < ?" . $shopSql;
            $noRepairList = implode(',', self::$noRepairTechnicalStatuses);
            $sql = "SELECT manufactory, COUNT(*) AS total, SUM(accPrice) AS accessory FROM ("
                . " SELECT manufactory, IF(COALESCE(technicalFinish, 0) IN ({$noRepairList}), 0, accessoryPrice) AS accPrice FROM {$this->primary_table}"
                . " WHERE {$baseWhere} AND (useAccessories = 2 OR TRIM(IFNULL(manufactory, '')) <> '')"
                . " UNION ALL"
                . " SELECT manufactory2 AS manufactory, IF(COALESCE(technicalFinish, 0) IN ({$noRepairList}), 0, accessoryPrice2) AS accPrice FROM {$this->primary_table}"
                . " WHERE {$baseWhere} AND (TRIM(IFNULL(manufactory2, '')) <> '' OR accessoryPrice2 > 0)"
                . ") AS s GROUP BY manufactory";
            return $this->db->query($sql, array($timeFrom, $timeTo, $timeFrom, $timeTo))->result();
        }

        /** Danh sách phiếu có lấy linh kiện nhà cung cấp trong kỳ (NCC 1 hoặc NCC 2) */
        public function statsSupplierTasks($timeFrom, $timeTo, $shop) {
            $this->db->select('*');
            $this->_statsFilter($timeFrom, $timeTo, $shop);
            $this->db->where("(useAccessories = 2 OR TRIM(IFNULL(manufactory, '')) <> '' OR TRIM(IFNULL(manufactory2, '')) <> '' OR accessoryPrice2 > 0)", NULL, FALSE);
            $this->db->order_by('timeClosedTask', 'asc');
            return $this->db->get()->result();
        }

        /** Danh sách phiếu của 1 ô thống kê ($brandId / $repairId / $technical = null: không lọc) */
        public function statsTasks($timeFrom, $timeTo, $shop, $brandId, $repairId, $technical = null) {
            $this->db->select('*');
            $this->_statsFilter($timeFrom, $timeTo, $shop);
            if ($brandId !== null) {
                $this->db->where('brandId', (int) $brandId);
            }
            if ($repairId !== null) {
                $this->db->where('repairCategoryId', (int) $repairId);
            }
            if ($technical !== null) {
                $this->db->where('technicalFinish', (int) $technical);
            }
            $this->db->order_by('timeClosedTask', 'asc');
            return $this->db->get()->result();
        }

        /** Phiếu sửa chữa / bán máy / bán phụ kiện còn thiếu thương hiệu hoặc hạng mục (để tự phân loại) */
        public function readUnclassified() {
            $this->db->select('id, phoneType, phoneTypeCategory, phoneStatus, note, brandId, repairCategoryId');
            $this->db->from($this->primary_table);
            $this->db->where_in('taskType', array(1, 4, 5));
            $this->db->where('(brandId = 0 OR repairCategoryId = 0)', NULL, FALSE);
            return $this->db->get()->result();
        }

        public function countUnclassified() {
            $this->db->from($this->primary_table);
            $this->db->where_in('taskType', array(1, 4, 5));
            $this->db->where('(brandId = 0 OR repairCategoryId = 0)', NULL, FALSE);
            return $this->db->count_all_results();
        }

        /**
         * Danh sách phiếu chưa phân loại để phân loại tay.
         * $missing: '' = thiếu 1 trong 2, 'brand' = thiếu thương hiệu, 'repair' = thiếu hạng mục. Phiếu mới lên trước.
         */
        public function readUnclassifiedList($missing = '') {
            $this->db->select('id, code, customer_id, phoneType, phoneStatus, note, phonePrice, technicalFinish, taskStatus, timeClosedTask, created, shop, brandId, repairCategoryId');
            $this->db->from($this->primary_table);
            $this->db->where_in('taskType', array(1, 4, 5));
            if ($missing == 'brand') {
                $this->db->where('brandId', 0);
            } else if ($missing == 'repair') {
                $this->db->where('repairCategoryId', 0);
            } else {
                $this->db->where('(brandId = 0 OR repairCategoryId = 0)', NULL, FALSE);
            }
            $this->db->order_by('id', 'desc');
            return $this->db->get()->result();
        }

        /* ---------- Phiếu nhấp nháy: người khác vừa thay đổi mà mình chưa mở xem (bảng task_views) ---------- */

        private $viewTrackingStart = null;

        /** Mốc bắt đầu theo dõi (dòng user 0 / phiếu 0); false nếu chưa chạy database/task_views.sql */
        private function viewTrackingStart() {
            if ($this->viewTrackingStart === null) {
                $this->viewTrackingStart = false;
                if ($this->db->table_exists('task_views')) {
                    $row = $this->db->query('SELECT seen_at FROM task_views WHERE user_id = 0 AND task_id = 0')->row();
                    $this->viewTrackingStart = $row ? $row->seen_at : false;
                }
            }
            return $this->viewTrackingStart;
        }

        /** Giờ UTC hiện tại, cùng cách ghi với tasks_histories.created */
        private static function utcNow() {
            $now = new DateTime(date('Y-m-d H:i:s'));
            $now->setTimezone(new DateTimeZone('UTC'));
            return $now->format('Y-m-d H:i:s');
        }

        /**
         * Trong các phiếu $taskIds, phiếu nào có thay đổi của NGƯỜI KHÁC (tasks_histories) sau lần cuối $userId mở xem.
         * Trả về array(task_id => true).
         */
        public function changedTaskIds($userId, $taskIds) {
            $start = $this->viewTrackingStart();
            $taskIds = array_values(array_unique(array_filter(array_map('intval', $taskIds))));
            if (!$start || !$userId || !$taskIds) {
                return array();
            }
            $sql = 'SELECT h.task_id FROM tasks_histories h'
                . ' LEFT JOIN task_views v ON v.user_id = ? AND v.task_id = h.task_id'
                . ' WHERE h.task_id IN (' . implode(',', $taskIds) . ') AND h.user_id <> ? AND h.tracks <> \'\' AND h.created > ?'
                . ' GROUP BY h.task_id'
                . ' HAVING MAX(h.created) > IFNULL(MAX(v.seen_at), ?)';
            $result = array();
            foreach ($this->db->query($sql, array((int) $userId, (int) $userId, $start, $start))->result() as $row) {
                $result[(int) $row->task_id] = true;
            }
            return $result;
        }

        /** Ghi nhận $userId đã mở xem phiếu (hết nhấp nháy) */
        public function markTaskSeen($userId, $taskId) {
            if (!$this->viewTrackingStart() || !$userId || !$taskId) {
                return;
            }
            $this->db->query('INSERT INTO task_views (user_id, task_id, seen_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE seen_at = VALUES(seen_at)',
                array((int) $userId, (int) $taskId, self::utcNow()));
        }

        /** Sửa giá linh kiện 1 phiếu (accessoryPrice hoặc accessoryPrice2, không đổi ngày giao máy / ngày sửa) */
        public function setAccessoryPrice($id, $value, $field = 'accessoryPrice') {
            if (!in_array($field, array('accessoryPrice', 'accessoryPrice2'), true)) {
                return false;
            }
            $this->db->where('id', (int) $id);
            $this->db->update($this->primary_table, array($field => max(0, (int) $value)));
            return true;
        }

        /** Sửa nhà cung cấp linh kiện 1 phiếu tại chỗ (manufactory + useAccessories, hoặc manufactory2) */
        public function setSupplier($id, $manufactory, $useAccessories, $field = 'manufactory') {
            if (!in_array($field, array('manufactory', 'manufactory2'), true)) {
                return false;
            }
            $update = array($field => (string) $manufactory);
            if ($field === 'manufactory') {
                $update['useAccessories'] = (int) $useAccessories;
            }
            $this->db->where('id', (int) $id);
            $this->db->update($this->primary_table, $update);
            return true;
        }

        /** Phân loại tay 1 phiếu (chỉ 2 cột brandId / repairCategoryId) */
        public function setCategory($id, $column, $value) {
            if (!in_array($column, array('brandId', 'repairCategoryId'))) {
                return false;
            }
            $this->db->where('id', (int) $id);
            $this->db->where_in('taskType', array(1, 4, 5));
            $this->db->update($this->primary_table, array($column => (int) $value));
            return true;
        }

        /** Gán 1 cột phân loại cho nhiều phiếu, chỉ những phiếu cột đó đang trống (không đè lựa chọn của nhân viên) */
        public function setCategoryWhereEmpty($column, $value, $ids) {
            if (!in_array($column, array('brandId', 'repairCategoryId')) || count($ids) == 0) {
                return 0;
            }
            $updated = 0;
            foreach (array_chunk($ids, 500) as $chunk) {
                $this->db->where_in('id', $chunk);
                $this->db->where($column, 0);
                $this->db->update($this->primary_table, array($column => (int) $value));
                $updated += $this->db->affected_rows();
            }
            return $updated;
        }
    }