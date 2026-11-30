<?php
/**
 * @name		CodeIgniter Advanced Images
 * @author		Jens Segers
 * @link		http://www.jenssegers.be
 * @license		MIT License Copyright (c) 2012 Jens Segers
 * 
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 * 
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 * 
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 */

/**
 * Image
 *
 * Generates a modified image source to work with the advanced images controller
 *
 * @access	public
 * @param	mixed
 * @return	string
 */
if (!function_exists('image')) {
    function image($image_path, $preset,$noimage = "") {
        $ci = &get_instance();
        
        // load the allowed image presets
        if($image_path == "")
        {
            if($noimage == "")
            {
                $image_path = 'assets/images/hinh-dai-dien-2.png';
            }
            else
            {
                if($noimage == "logo")
                {
                    $image_path = 'assets/images/hinh-dai-dien-2.png';
                }
                else
                {
                    $image_path = $noimage;
                }
            }
                
        }
        $ci->load->config("images");
        $sizes = $ci->config->item("image_sizes");
        
        $pathinfo = pathinfo($image_path);
        $new_path = $image_path;
        // check if requested preset exists
        if (isset($sizes[$preset]) ) {
            $new_path = base_url().'media/'.$pathinfo["dirname"] . "/" . $pathinfo["filename"] . "-crop-" . implode("x", $sizes[$preset]) . "." . $pathinfo["extension"];
        }
        
        return $new_path;
    }
}


function getCategory($id) {
    $ci = &get_instance();

    $ci->load->model('News_category_model', 'category_model');
    $category = $ci->category_model->read_by_id($id);

    return $category->link_rewrite;
}

function &_customerRowCache() {
    static $cache = array();
    return $cache;
}

/** Nạp trước tên & SĐT khách hàng bằng 1 query IN (...) để tránh N+1 trên trang danh sách phiếu */
function prefetchCustomers($customerIDs) {
    $ids = array_values(array_unique(array_filter(array_map('intval', (array) $customerIDs))));
    if (!$ids) {
        return;
    }
    $cache = &_customerRowCache();
    $missing = array();
    foreach ($ids as $id) {
        if (!array_key_exists($id, $cache)) {
            $missing[] = $id;
        }
    }
    if (!$missing) {
        return;
    }
    $ci = &get_instance();
    foreach (array_chunk($missing, 500) as $chunk) {
        $rows = $ci->db->select('id, name, phone')->from('customers')->where_in('id', $chunk)->get()->result();
        foreach ($rows as $row) {
            $cache[(int) $row->id] = $row;
        }
    }
    foreach ($missing as $id) {
        if (!array_key_exists($id, $cache)) {
            $cache[$id] = null;
        }
    }
}

function _getCachedCustomer($customerID) {
    $id = (int) $customerID;
    if ($id <= 0) {
        return null;
    }
    $cache = &_customerRowCache();
    if (!array_key_exists($id, $cache)) {
        $ci = &get_instance();
        $ci->load->model('customer_model', 'customer_model');
        $cache[$id] = $ci->customer_model->read_by_id($id);
    }
    return $cache[$id];
}

function getCustomerName($customerID) {
    $customer = _getCachedCustomer($customerID);
    return $customer ? $customer->name : null;
}

function getCustomerPhone($customerID) {
    $customer = _getCachedCustomer($customerID);
    return $customer ? $customer->phone : null;
}

function &_userRowCache() {
    static $cache = array();
    return $cache;
}

/** Nạp trước tên nhân viên bằng 1 query IN (...) để tránh N+1 trên trang danh sách phiếu */
function prefetchUsers($userIDs) {
    $ids = array_values(array_unique(array_filter(array_map('intval', (array) $userIDs))));
    if (!$ids) {
        return;
    }
    $cache = &_userRowCache();
    $missing = array();
    foreach ($ids as $id) {
        if (!array_key_exists($id, $cache)) {
            $missing[] = $id;
        }
    }
    if (!$missing) {
        return;
    }
    $ci = &get_instance();
    foreach (array_chunk($missing, 200) as $chunk) {
        $rows = $ci->db->select('id, first_name, last_name')->from('users')->where_in('id', $chunk)->get()->result();
        foreach ($rows as $row) {
            $cache[(int) $row->id] = $row;
        }
    }
    foreach ($missing as $id) {
        if (!array_key_exists($id, $cache)) {
            $cache[$id] = null;
        }
    }
}

function getUserFullName($userID) {
    $id = (int) $userID;
    if ($id <= 0) {
        return 'Không xác định';
    }
    $cache = &_userRowCache();
    if (!array_key_exists($id, $cache)) {
        $ci = &get_instance();
        $cache[$id] = $ci->ion_auth->user($id)->row();
    }
    $u = $cache[$id];
    return $u ? ($u->first_name . ' ' . $u->last_name) : 'Không xác định';
}

function &_inventoryNameCache() {
    static $cache = array();
    return $cache;
}

/** Nạp trước tên mặt hàng trong kho bằng 1 query IN (...) để hiển thị ở cột Ghi chú /tasks/listTask */
function prefetchInventoryNames($inventoryIDs) {
    $ids = array_values(array_unique(array_filter(array_map('intval', (array) $inventoryIDs))));
    if (!$ids) {
        return;
    }
    $cache = &_inventoryNameCache();
    $missing = array();
    foreach ($ids as $id) {
        if (!array_key_exists($id, $cache)) {
            $missing[] = $id;
        }
    }
    if (!$missing) {
        return;
    }
    $ci = &get_instance();
    if (!$ci->db->table_exists('inventory_items')) {
        return;
    }
    foreach (array_chunk($missing, 200) as $chunk) {
        $rows = $ci->db->select('id, name')->from('inventory_items')->where_in('id', $chunk)->get()->result();
        foreach ($rows as $row) {
            $cache[(int) $row->id] = (string) $row->name;
        }
    }
    foreach ($missing as $id) {
        if (!array_key_exists($id, $cache)) {
            $cache[$id] = '';
        }
    }
}

function getInventoryItemName($inventoryID) {
    $id = (int) $inventoryID;
    if ($id <= 0) {
        return '';
    }
    $cache = &_inventoryNameCache();
    if (!array_key_exists($id, $cache)) {
        $ci = &get_instance();
        if ($ci->db->table_exists('inventory_items')) {
            $row = $ci->db->select('name')->from('inventory_items')->where('id', $id)->get()->row();
            $cache[$id] = $row ? (string) $row->name : '';
        } else {
            $cache[$id] = '';
        }
    }
    return $cache[$id];
}

/** Hiển thị thông tin LK/SN (NCC 1, NCC 2) và Linh kiện trong kho ở cột Ghi chú trang /tasks/listTask */
function taskAccessoriesNoteHtml($row) {
    $parts = array();
    $m1 = isset($row->manufactory) ? trim((string) $row->manufactory) : '';
    $m2 = isset($row->manufactory2) ? trim((string) $row->manufactory2) : '';
    if ((int) $row->useAccessories === 1) {
        $parts[] = '<b style="display:block;color:#000080;"><u>Đặt linh kiện</u></b>';
    }
    if ((int) $row->useAccessories === 2 || $m1 !== '' || $m2 !== '') {
        $suppliers = array();
        if ($m1 !== '') $suppliers[] = htmlspecialchars($m1, ENT_QUOTES, 'UTF-8');
        if ($m2 !== '') $suppliers[] = htmlspecialchars($m2, ENT_QUOTES, 'UTF-8');
        $parts[] = '<p style="display:block;color:#007802;margin:0;">LK/SN: <b>' . implode(' + ', $suppliers) . '</b></p>';
    }
    $invId = isset($row->inventoryId) ? (int) $row->inventoryId : 0;
    if ($invId > 0) {
        $invName = getInventoryItemName($invId);
        $label = $invName !== '' ? htmlspecialchars($invName, ENT_QUOTES, 'UTF-8') : ('#' . $invId);
        $parts[] = '<p style="display:block;color:#007802;margin:0;">Kho: <b>' . $label . '</b></p>';
    }
    if (!$parts) {
        return '';
    }
    return taskNoteGap($row, 'accessories') . implode('', $parts);
}

function customerRequest ($customerID) {
    $ci = & get_instance();
    $ci->load->model('task_model', 'task_model');
    $customer = $ci->task_model->countRequest($customerID);
    return $customer;
}

function countPriceCustomerRequest ($customerID) {
    $ci = & get_instance();
    $ci->load->model('task_model', 'task_model');
    $customer = $ci->task_model->countPriceCustomerRequest($customerID);
    return $customer;
}

function formatTime($time, $created = false, $sub = false) {
    if ($time == "" || $time == "0000-00-00 00:00:00")
        return "";
    
    $date = new DateTime($time, new DateTimeZone('Asia/Ho_Chi_Minh'));
    
    if ($created && date_default_timezone_get() == "Asia/Ho_Chi_Minh") {
        $date->add(new DateInterval("PT420M"));
    }

    if ($sub == true) {
        $date->sub(new DateInterval("PT420M"));
    }

    return $date->format('d/m/Y H:i:s');
}

function formatTimeLineBreak($time, $created = false, $sub = false) {
    if ($time == "" || $time == "0000-00-00 00:00:00")
        return "";
    
    $date = new DateTime($time, new DateTimeZone('Asia/Ho_Chi_Minh'));
    
    if ($created && date_default_timezone_get() == "Asia/Ho_Chi_Minh") {
        $date->add(new DateInterval("PT420M"));
    }

    if ($sub == true) {
        $date->sub(new DateInterval("PT420M"));
    }

    return nl2br($date->format('d/m/Y<\b\r/>H:i:s'), false);
}

function formatDate($time) {
    if($time == "" || $time == "0000-00-00 00:00:00") return "";
    $date = new DateTime($time);
    return $date->format('d/m/Y');
}

function formatTimeInForm($time) {
    if($time == "") return "";
    $date = new DateTime($time);
    return $date->format('Y-m-d');
}

function formatTimeInForm2($time) {
    if($time == "") return "";
    $date = new DateTime($time);
    return $date->format('h:i A');
}

function lastDoing($customerID) {
    $ci = & get_instance();
    $ci->load->model('task_model', 'task_model');
    $lastDoing = $ci->task_model->customerRequestOne($customerID);
    if(count($lastDoing) > 0) {
        return $lastDoing[0]->phoneType;
    }
    return "";
}

function customerRequestImei ($customerID) {
    $ci = & get_instance();
    $ci->load->model('task_model', 'task_model');
    $lastDoing = $ci->task_model->customerRequestOne($customerID);
    if (count($lastDoing) > 0) {
        return $lastDoing[0]->phoneImei;
    }
    return "";
}

function customerRequestTimeReceive ($customerID) {
    $ci = & get_instance();
    $ci->load->model('task_model', 'task_model');
    $lastDoing = $ci->task_model->customerRequestOne($customerID);
    if (count($lastDoing) > 0) {
        return formatTime($lastDoing[0]->timeClosedTask);
    }
    return "";
}

function customerRequestPrice ($customerID) {
    $ci = & get_instance();
    $ci->load->model('task_model', 'task_model');
    $lastDoing = $ci->task_model->customerRequestOne($customerID);
    if (count($lastDoing) > 0) {
        return is_numeric($lastDoing[0]->phonePrice) ? number_format($lastDoing[0]->phonePrice) : ($lastDoing[0]->phonePrice == '' ? 'Kiểm tra, báo giá trước khi sửa chữa' : $lastDoing[0]->phonePrice);
        //return is_numeric($lastDoing[0]->phonePrice) ? number_format($lastDoing[0]->phonePrice) : ($lastDoing[0]->phonePrice == '' ? "Kiểm tra, báo giá trước khi sửa chữa" : $lastDoing[0]->phonePrice);
    }
    return "";
}

function customerRequestTimeWarranty($customerID) {
    $ci = & get_instance();
    $ci->load->model('task_model', 'task_model');
    $lastDoing = $ci->task_model->customerRequestOne($customerID);
    if (count($lastDoing) > 0) {
        return $lastDoing[0]->taskStatus == 1 ? formatTime($lastDoing[0]->warrantyPeriod) : 'Không có';
    }
    return "";
}

function customerRequestNote($customerID) {
    $ci = & get_instance();
    $ci->load->model('task_model', 'task_model');
    $lastDoing = $ci->task_model->customerRequestOne($customerID);
    if (count($lastDoing) > 0) {
        return $lastDoing[0]->note;
    }
    return "";
}
function isTaskNotifyCustomerEnd($taskID, $taskRow = null) {
    static $now = null;
    if ($now === null) {
        date_default_timezone_set("Asia/Ho_Chi_Minh");
        $now = new DateTime("now", new DateTimeZone('Asia/Ho_Chi_Minh'));
    }

    if (is_object($taskRow)) {
        $task = $taskRow;
    } else {
        $ci = & get_instance();
        $ci->load->model('task_model', 'task_model');
        $task = $ci->task_model->read_by_id($taskID);
    }

    if ($task && !empty($task->warrantyPeriodEnd)) {
        $d1 = new DateTime($task->warrantyPeriodEnd);
        if (($d1 < $now) && (int) $task->notificationCustomer === 0) {
            return true;
        }
    }

    return false;
}

/* ------------------------------------------------------------------
 * Phiếu sửa chữa: tình trạng "không sửa", mục Cập nhật, thanh toán
 * ------------------------------------------------------------------ */

/** Các tình trạng kỹ thuật mà máy không được sửa (technicalFinish) */
function taskNoRepairStatuses() {
    return array(
        2 => 'Không sửa được',
        3 => 'Tư vấn không sửa',
        4 => 'Không có linh kiện',
        5 => 'Khách đổi ý, không sửa',
    );
}

/** Tình trạng "Sửa hỗ trợ, không tính phí": máy có sửa nhưng không thu tiền */
if (!defined('TASK_FREE_REPAIR')) {
    define('TASK_FREE_REPAIR', 6);
}

/** Tình trạng "Bảo hành, không mất phí": máy bảo hành, có sửa nhưng không thu tiền */
if (!defined('TASK_WARRANTY_REPAIR')) {
    define('TASK_WARRANTY_REPAIR', 7);
}

/**
 * Các tình trạng hiện CHỮ thay cho số tiền ở cột Chi phí / Báo giá, và không bắt buộc chọn thanh toán khi giao máy:
 * 4 tình trạng không sửa + "Sửa hỗ trợ, không tính phí" + "Bảo hành, không mất phí"
 */
function taskPriceTextStatuses() {
    return taskNoRepairStatuses() + array(
        TASK_FREE_REPAIR => 'Sửa hỗ trợ, không tính phí',
        TASK_WARRANTY_REPAIR => 'Bảo hành, không mất phí',
    );
}

/** Tất cả tình trạng kỹ thuật (technicalFinish) => nhãn */
function taskTechnicalStatuses() {
    return array(0 => 'Chưa sửa xong', 1 => 'Đã sửa xong') + taskPriceTextStatuses();
}

/**
 * Chữ hiển thị thay cho chi phí (máy không sửa hoặc sửa hỗ trợ không tính phí); '' nếu là máy sửa có tính tiền.
 * Cũng dùng để miễn bắt buộc chọn hình thức thanh toán khi giao máy.
 */
function taskNoRepairLabel($technicalFinish) {
    $statuses = taskPriceTextStatuses();
    return isset($statuses[(int) $technicalFinish]) ? $statuses[(int) $technicalFinish] : '';
}

/**
 * Class cho dòng phiếu ở trang Máy đang sửa chữa: ' task-blink' nếu người khác vừa thay đổi phiếu mà mình chưa mở xem
 * (danh sách do Tasks::_prefetchCustomerRequest() tính sẵn), '' nếu không.
 */
function taskBlinkClass($row) {
    $ci = & get_instance();
    return (isset($ci->taskBlinkIds) && isset($row->id) && isset($ci->taskBlinkIds[(int) $row->id])) ? ' task-blink' : '';
}

/**
 * Script cuối trang Máy đang sửa chữa: mỗi 1 phút hỏi server (tasks/blinkStatus) phiếu nào vừa đổi,
 * bật/tắt nhấp nháy ngay trên trang (không tải lại). Tab đang ẩn thì tạm dừng, mở lại tab thì kiểm tra ngay.
 * Dòng phiếu cần thuộc tính data-task-id; gồm cả các dòng DataTables đang ở trang khác.
 */
function taskBlinkScript() {
    $ci = & get_instance();
    if (empty($ci->taskPageIds)) {
        return '';
    }
    $ids = json_encode(array_values($ci->taskPageIds));
    $url = json_encode(base_url('tasks/blinkStatus'));
    return <<<HTML
<script>
(function () {
    var ids = $ids, url = $url, busy = false;
    function allRows() {
        var list = [].slice.call(document.querySelectorAll('tr[data-task-id]'));
        try {
            if (window.jQuery && jQuery.fn.dataTable) {
                jQuery.fn.dataTable.tables().forEach(function (table) {
                    jQuery(table).DataTable().rows().nodes().each(function (node) {
                        if (node.hasAttribute && node.hasAttribute('data-task-id') && list.indexOf(node) < 0) list.push(node);
                    });
                });
            }
        } catch (e) {}
        return list;
    }
    function check() {
        if (busy || document.hidden) return;
        busy = true;
        var xhr = new XMLHttpRequest();
        xhr.open('POST', url);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function () {
            busy = false;
            var res = null;
            try { res = xhr.status === 200 ? JSON.parse(xhr.responseText) : null; } catch (e) {}
            if (!res || !res.ok) return;
            var changed = {};
            res.ids.forEach(function (id) { changed[String(id)] = true; });
            allRows().forEach(function (tr) {
                tr.classList.toggle('task-blink', !!changed[tr.getAttribute('data-task-id')]);
            });
        };
        xhr.onerror = function () { busy = false; };
        xhr.send('ids=' + ids.join(','));
    }
    setInterval(check, 60000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) check(); });
})();
</script>
HTML;
}

/**
 * Cột Ghi chú (trang Máy đang sửa chữa): khoảng cách nhỏ trước "Đặt linh kiện / LK/SN" ($item = 'accessories'),
 * "Không phiếu" ('phieu'), "Khách mượn máy" ('khachMuonMay'). Chỉ chèn khi phía trên đã có nội dung, để ô không bị hở đầu.
 * Các dòng này là khối (display:block) nên tự xuống dòng; khoảng cách xem .task-note-gap trong admin-custom.css.
 */
function taskNoteGap($row, $item) {
    $hasAbove = trim(strip_tags((string) $row->notePrivate)) != '';
    if ($item == 'phieu' || $item == 'khachMuonMay') {
        $hasAbove = $hasAbove || in_array((int) $row->useAccessories, array(1, 2));
    }
    if ($item == 'khachMuonMay') {
        $hasAbove = $hasAbove || $row->phieu == 1;
    }
    if (!$hasAbove) {
        return '';
    }
    return '<span class="task-note-gap"></span>';
}

/** Các ô tick nhanh của mục Đặc điểm (lưu trong tasks.features, cách nhau bằng dấu .) */
function taskFeatureOptions() {
    return array(
        'Không kiểm tra được chức năng.',
        'LL qua Zalo.',
        'Không giữ máy của Khách.',
        'Khách đã đồng ý rủi ro mất hết dữ liệu.',
        'Khách đã đồng ý rủi ro mất nguồn.',
    );
}

/** Kiểm tra chuỗi Đặc điểm có chứa tùy chọn $option (dạng câu ngăn cách bởi dấu .) hay chưa */
function taskHasFeature($features, $option) {
    $base = rtrim(trim((string) $option), '.');
    if ($base === '') {
        return false;
    }
    return (bool) preg_match('/(?:^|\.\s*)' . preg_quote($base, '/') . '(?:\.\s*|\s*$)/iu', (string) $features);
}

/** Gộp các tùy chọn Đặc điểm đã tick vào chuỗi features (cách nhau bằng dấu .) */
function taskMergeFeatures($features, $selectedOptions) {
    $text = trim((string) $features);
    if (!is_array($selectedOptions)) {
        return $text;
    }
    $validOptions = taskFeatureOptions();
    foreach ($selectedOptions as $opt) {
        if (!in_array($opt, $validOptions, true) || taskHasFeature($text, $opt)) {
            continue;
        }
        $base = rtrim(trim($opt), '.');
        if ($text === '') {
            $text = $base . '.';
        } else {
            if (substr(rtrim($text), -1) !== '.') {
                $text = rtrim($text) . '.';
            }
            $text .= ' ' . $base . '.';
        }
    }
    return $text;
}

/** Các ô tick của mục Cập nhật (lưu trong tasks.updateFlags) */
function taskUpdateFlagOptions() {
    return array(
        'cho_bao_lai' => 'Chờ Khách báo lại',
        'goi_kbm' => 'Gọi 2 lần KBM',
        'goi_klld' => 'Gọi 2 lần KLLĐ',
        'goi_mang_ra' => 'Đã gọi Khách mang máy ra',
        'da_thanh_toan_du' => 'Khách đã thanh toán đủ',
    );
}

/** Danh sách mã ô tick đã chọn của một phiếu */
function taskUpdateFlags($task) {
    if (!isset($task->updateFlags) || trim($task->updateFlags) == '') {
        return array();
    }
    return array_values(array_intersect(explode(',', $task->updateFlags), array_keys(taskUpdateFlagOptions())));
}

/** Nội dung cột Cập nhật: chữ tự nhập + các ô đã tick, chữ đỏ in đậm */
function taskUpdateHtml($task) {
    $lines = array();
    if (isset($task->updateNote) && trim($task->updateNote) != '') {
        $lines[] = nl2br(htmlspecialchars($task->updateNote, ENT_QUOTES, 'UTF-8'));
    }
    $options = taskUpdateFlagOptions();
    foreach (taskUpdateFlags($task) as $code) {
        $lines[] = $options[$code];
    }
    if (count($lines) == 0) {
        return '';
    }
    // class task-update: dòng có nền màu (quá hạn, gấp, VIP) đổi sang chữ trắng, xem admin-custom.css
    return '<span class="task-update" style="color:red;font-weight:bold;">' . implode('<br>', $lines) . '</span>';
}

/** Hình thức thanh toán khi giao máy (lưu trong tasks.paymentMethod) */
function taskPaymentOptions() {
    return array(
        'chuyen_khoan' => 'Chuyển khoản',
        'tien_mat' => 'Tiền mặt',
    );
}

/** Chữ hình thức thanh toán của phiếu đã giao máy; '' nếu chưa có */
function taskPaymentLabel($task) {
    $options = taskPaymentOptions();
    if (!isset($task->paymentMethod) || !isset($options[$task->paymentMethod]) || $task->taskStatus != 1) {
        return '';
    }
    return $options[$task->paymentMethod];
}

/** Hình thức thanh toán hiển thị dưới số tiền ở cột Báo giá (box Máy đã giao, Doanh thu theo ngày) */
function taskPaymentHtml($task, $prefix = '<br>') {
    $label = taskPaymentLabel($task);
    return $label == '' ? '' : $prefix . '<b style="color:#007802;">' . $label . '</b>';
}

/* ------------------------------------------------------------------
 * Đăng nhập: chia hướng theo nhóm user
 * ------------------------------------------------------------------ */

/** Các nhóm dùng phần mềm sửa chữa (phiếu, khách hàng) thay vì panel quản lý nội dung */
function shopUserGroups() {
    return array('admin_shop', 'members_shopA', 'members_shopB');
}

/** User đang đăng nhập thuộc nhóm phần mềm sửa chữa? */
function isShopUser() {
    $ci = & get_instance();
    return $ci->ion_auth->logged_in() && $ci->ion_auth->in_group(shopUserGroups());
}