<?php
    class Inventory_model extends MY_Model {

        var $primary_table = 'inventory_items';
        var $fields = array('id', 'categoryId', 'itemType', 'name', 'quantity', 'importPrice', 'sellPrice', 'shop', 'active', 'created', 'updated');
        var $required_fields = array('name');
        var $primary_key = 'id';

        function __construct() {
            parent::__construct();
            $this->ensureSchema();
        }

        /** Tự tạo bảng inventory_items & danh mục kho mặc định nếu chưa có */
        public function ensureSchema() {
            static $checked = false;
            if ($checked) {
                return;
            }
            $checked = true;
            if (!$this->db->table_exists($this->primary_table)) {
                $this->db->query("CREATE TABLE IF NOT EXISTS `{$this->primary_table}` (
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            } elseif (!$this->db->field_exists('itemType', $this->primary_table)) {
                $this->db->query("ALTER TABLE `{$this->primary_table}` ADD COLUMN `itemType` TINYINT(2) NOT NULL DEFAULT 1 AFTER `categoryId`");
            }
            if ($this->db->table_exists('task_categories')) {
                $count = (int) $this->db->where('type', 'inventory')->count_all_results('task_categories');
                if ($count === 0) {
                    $defaults = array(
                        array('Pin Android', 10),
                        array('Pin Samsung', 20),
                        array('Pin iPhone', 30),
                        array('Sạc cáp Pisen', 40),
                        array('Sạc / Cáp Baseus', 50),
                    );
                    foreach ($defaults as $row) {
                        $this->db->insert('task_categories', array(
                            'type' => 'inventory',
                            'name' => $row[0],
                            'keywords' => '',
                            'sortOrder' => $row[1],
                            'active' => 1,
                        ));
                    }
                }
            }
        }

        /** Danh sách mặt hàng trong kho (kèm tên danh mục) */
        public function readItems($categoryId = null, $shop = null, $onlyActive = false, $itemType = null) {
            $this->db->select('i.*, c.name AS categoryName, c.sortOrder AS catSort', FALSE);
            $this->db->from($this->primary_table . ' i');
            $this->db->join('task_categories c', 'c.id = i.categoryId', 'left');
            if ($categoryId !== null && (int) $categoryId > 0) {
                $this->db->where('i.categoryId', (int) $categoryId);
            }
            if ($shop !== null && $shop !== '') {
                $this->db->where('i.shop', (int) $shop);
            }
            if ($itemType !== null && (int) $itemType > 0) {
                $this->db->where('i.itemType', (int) $itemType);
            }
            if ($onlyActive) {
                $this->db->where('i.active', 1);
            }
            $this->db->order_by('c.sortOrder', 'asc');
            $this->db->order_by('i.shop', 'asc');
            $this->db->order_by('i.name', 'asc');
            $this->db->order_by('i.id', 'asc');
            $rows = $this->db->get()->result();
            usort($rows, function ($a, $b) {
                if ((int) $a->catSort !== (int) $b->catSort) return (int) $a->catSort - (int) $b->catSort;
                if ((int) $a->shop !== (int) $b->shop) return (int) $a->shop - (int) $b->shop;
                return strnatcasecmp((string) $a->name, (string) $b->name);
            });
            return $rows;
        }

        public function readItem($id) {
            return $this->db->where('id', (int) $id)->get($this->primary_table)->row();
        }

        public function saveItem($id, $data) {
            $now = date('Y-m-d H:i:s');
            $row = array(
                'categoryId' => (int) $data['categoryId'],
                'itemType' => (isset($data['itemType']) && (int) $data['itemType'] === 2) ? 2 : 1,
                'name' => trim((string) $data['name']),
                'quantity' => max(0, (int) $data['quantity']),
                'importPrice' => max(0, (int) $data['importPrice']),
                'sellPrice' => max(0, (int) $data['sellPrice']),
                'shop' => ((int) $data['shop'] === 2) ? 2 : 1,
                'active' => empty($data['active']) ? 0 : 1,
                'updated' => $now,
            );
            if ((int) $id > 0) {
                $this->db->where('id', (int) $id)->update($this->primary_table, $row);
                return (int) $id;
            }
            $row['created'] = $now;
            $this->db->insert($this->primary_table, $row);
            return (int) $this->db->insert_id();
        }

        /** Điều chỉnh tồn kho (+/- delta), không cho âm */
        public function adjustStock($id, $delta) {
            $id = (int) $id;
            $delta = (int) $delta;
            if ($id <= 0 || $delta === 0) {
                return false;
            }
            $this->db->query(
                "UPDATE `{$this->primary_table}` SET `quantity` = GREATEST(0, `quantity` + ?), `updated` = ? WHERE `id` = ?",
                array($delta, date('Y-m-d H:i:s'), $id)
            );
            return true;
        }

        /** Trừ kho an toàn khi chọn cho phiếu: chỉ trừ khi còn đủ số lượng (>= $qty), tránh âm / vượt tồn */
        public function deductStock($id, $qty = 1) {
            $id = (int) $id;
            $qty = max(1, (int) $qty);
            if ($id <= 0) {
                return false;
            }
            $this->db->query(
                "UPDATE `{$this->primary_table}` SET `quantity` = `quantity` - ?, `updated` = ? WHERE `id` = ? AND `quantity` >= ?",
                array($qty, date('Y-m-d H:i:s'), $id, $qty)
            );
            return $this->db->affected_rows() > 0;
        }

        /** Thống kê kho theo danh mục: tổng số lượng còn lại và tổng giá trị tồn kho */
        public function statsByCategory($shop = '') {
            $this->db->select('i.categoryId, COUNT(*) AS itemCount, SUM(i.quantity) AS totalQty, SUM(i.quantity * i.importPrice) AS totalValue', FALSE);
            $this->db->from($this->primary_table . ' i');
            $this->db->where('i.active', 1);
            if ($shop == 1) {
                $this->db->where('i.shop', 1);
            } else if ($shop == 2) {
                $this->db->where('i.shop', 2);
            }
            $this->db->group_by('i.categoryId');
            return $this->db->get()->result();
        }

        /** Chi tiết các mặt hàng của 1 danh mục kho cho bảng đối chiếu trên /tasks/statistics */
        public function statsItemsByCategory($categoryId, $shop = '') {
            $this->db->select('i.*, (i.quantity * i.importPrice) AS totalValue', FALSE);
            $this->db->from($this->primary_table . ' i');
            $this->db->where('i.active', 1);
            $this->db->where('i.categoryId', (int) $categoryId);
            if ($shop == 1) {
                $this->db->where('i.shop', 1);
            } else if ($shop == 2) {
                $this->db->where('i.shop', 2);
            }
            $this->db->order_by('i.shop', 'asc');
            $this->db->order_by('i.name', 'asc');
            $rows = $this->db->get()->result();
            usort($rows, function ($a, $b) {
                if ((int) $a->shop !== (int) $b->shop) return (int) $a->shop - (int) $b->shop;
                return strnatcasecmp((string) $a->name, (string) $b->name);
            });
            return $rows;
        }
    }
?>
