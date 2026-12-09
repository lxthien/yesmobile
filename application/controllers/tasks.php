<?php
    class Tasks extends Admin_Controller {
        /** Phiếu nhấp nháy ở trang Máy đang sửa chữa: array(task_id => true) */
        public $taskBlinkIds = array();
        /** Mọi phiếu đang hiện trên trang Máy đang sửa chữa (để trang tự kiểm tra nhấp nháy mỗi phút) */
        public $taskPageIds = array();

        public function __construct() {
            parent::__construct();
            $this->load->model('task_model', 'task_model');
            $this->load->model('customer_model', 'customer_model');
            $this->load->model('tasks_histories_model', 'tasks_histories_model');
            $this->load->model('task_category_model', 'task_category_model');
            $this->load->model('inventory_model', 'inventory_model');
            $this->load->helper(array('form', 'form'));
            $this->load->helper('myhelper');
        }

        public function index() {
            $data['countTasks'] = $this->task_model->countTask();
            $data['countCustomer'] = $this->customer_model->get_all_customers();
            
            $this->load->view('customer/dashboard', $data);
        }

        public function listTask() {
            date_default_timezone_set("Asia/Ho_Chi_Minh");
            
            $shop = 0;
            if ($this->ion_auth->in_group('members_shopA')) {
                $shop = 1;
            } else if ($this->ion_auth->in_group('members_shopB')) {
                $shop = 2;
            }

            $data = $this->task_model->readListTaskBuckets($shop);
            $data['view'] = ($shop != 0) ? 'customer/task/index' : 'customer/task/indexAdmin';
            $this->_prefetchCustomerRequest($data);
            $this->load->view('customer', $data);
        }

        public function listStale() {
            date_default_timezone_set("Asia/Ho_Chi_Minh");

            $shop = 0;
            if ($this->ion_auth->in_group('members_shopA')) {
                $shop = 1;
            } else if ($this->ion_auth->in_group('members_shopB')) {
                $shop = 2;
            }

            $data = $this->task_model->readListStaleBuckets($shop);
            $data['isAdminView'] = ($shop == 0);
            $data['view'] = 'customer/task/stale';
            $this->_prefetchCustomerRequest($data);
            $this->load->view('customer', $data);
        }

        /**
         * View gọi customerRequest() (số máy đã sửa), tên/SĐT khách và tên nhân viên cho từng dòng phiếu.
         * Đếm/nạp trước cho tất cả khách, nhân viên trên trang bằng 1 query mỗi bảng để tránh N+1.
         */
        private function _prefetchCustomerRequest($data) {
            $customerIDs = array();
            $userIDs = array();
            $inventoryIDs = array();
            $taskIDs = array();
            foreach ($data as $key => $rows) {
                if (!is_array($rows)) {
                    continue;
                }
                // Box "Các máy đã giao cho khách hàng" (kể cả > 300k): không cảnh báo nhấp nháy khi có thay đổi
                $noBlink = strpos((string) $key, 'tasksCustomerReceived') === 0;
                foreach ($rows as $row) {
                    if (is_object($row) && isset($row->customer_id)) {
                        $customerIDs[] = $row->customer_id;
                    }
                    if (is_object($row) && isset($row->createdBy) && $row->createdBy > 0) {
                        $userIDs[] = $row->createdBy;
                    }
                    if (is_object($row) && isset($row->inventoryId) && $row->inventoryId > 0) {
                        $inventoryIDs[] = $row->inventoryId;
                    }
                    if (!$noBlink && is_object($row) && isset($row->id)) {
                        $taskIDs[] = $row->id;
                    }
                }
            }
            $this->task_model->prefetchCountRequest($customerIDs);
            prefetchCustomers($customerIDs);
            prefetchUsers($userIDs);
            prefetchInventoryNames($inventoryIDs);
            // Phiếu người khác vừa thay đổi mà mình chưa mở xem: nhấp nháy (xem taskBlinkClass() trong myhelper)
            $this->taskPageIds = array_values(array_unique(array_map('intval', $taskIDs)));
            $this->taskBlinkIds = $this->task_model->changedTaskIds($this->ion_auth->user()->row()->id, $this->taskPageIds);
        }

        function listToday() {
            if (!$this->ion_auth->in_group('admin_shop')) {
                echo 'Bạn ko có quyền truy cập vào chức năng này'; die;
            }

            $timeSearch = $this->input->get("time");
            if (empty($timeSearch)) {
                //$datetime = new DateTime(date('Y-m-d H:i:s', time()));
                $datetime = new DateTime("now", new DateTimeZone('Asia/Ho_Chi_Minh') );
            } else {
                $datetime = new DateTime($timeSearch);
                //$datetime->add(new DateInterval("PT420M"));
            }

            $timeFrom = $datetime->format('Y-m-d 00:00:00');
            $timeTo = $datetime->format('Y-m-d 23:59:59');

            $data['date'] = $datetime->format('Y-m-d');
            $data['tasks'] = $this->task_model->getAllTask($timeFrom, $timeTo);
            $data['tasksVT'] = $this->task_model->getAllTaskVT($timeFrom, $timeTo);
            $data['tasksLS'] = $this->task_model->getAllTaskLS($timeFrom, $timeTo);
            $data['timeSearch'] = $timeSearch;
            $data['suppliers'] = $this->task_category_model->readByType('supplier');
            $invMap = array();
            foreach ($this->inventory_model->readItems() as $inv) {
                $invMap[(int) $inv->id] = $inv;
            }
            $data['inventoryMap'] = $invMap;

            $data['view'] = 'customer/task/total';
            $this->load->view('customer', $data);
        }

        public function add() {
            $customer_id = $this->uri->rsegment(3);

            $task = new stdClass();
            $task->id = '';
            $task->taskName = '';
            $task->taskType = '';
            $task->customer_id = '';
            
            if (trim($customer_id) !== "") {
                $task->customer_id = $customer_id;
                $taskRequest = customerRequest($customer_id);

                if ($taskRequest >= 2) {
                    $task->isCustomerVip = 1;
                }
            }
            
            $task->phoneType = '';
            $task->phoneTypeCategory = '';
            $task->phoneImei = '';
            $task->notePrivate = '';
            $task->phonePass = '';
            $task->phonePrice = '';
            $task->phoneStatus = '';
            $task->warrantyPeriod = '';
            $task->warrantyPeriodEnd = '';
            $task->phoneSim = '';
            $task->technicalFinish = '';
            $task->notificationCustomer = '';
            $task->timeNotificationCustomer = '';
            $task->quickStatus = '';
            $task->taskStatus = '';
            $task->timeClosedTask = '';
            $task->timeWarranty = '';
            $task->useAccessories = 0;
            $task->note = '';
            $task->manufactory = '';
            $task->accessoryPrice = 0;
            $task->manufactory2 = '';
            $task->accessoryPrice2 = 0;
            $task->inventoryId = 0;
            $task->inventoryPrice = 0;
            $task->inventoryQty = 0;
            $task->features = '';
            $task->phieu = '';
            $task->khachMuonMay = '';
            $task->updateNote = '';
            $task->updateFlags = '';
            $task->paymentMethod = '';
            $task->brandId = 0;
            $task->repairCategoryId = 0;

            // "Sửa lại" từ Lịch sử sửa chữa (tasks/add/customer/{khách}/{phiếu cũ}):
            // phiếu mới, mã mới, chỉ lấy sẵn Thiết bị, Mật khẩu, Imei của phiếu cũ (cùng khách)
            $fromTaskId = $this->uri->rsegment(4);
            if (trim($customer_id) !== '' && ctype_digit((string) $fromTaskId)) {
                $fromTask = $this->task_model->read_by_id((int) $fromTaskId);
                if ($fromTask && $fromTask->customer_id == $customer_id) {
                    $task->phoneType = $fromTask->phoneType;
                    $task->phonePass = $fromTask->phonePass;
                    $task->phoneImei = $fromTask->phoneImei;
                }
            }

            $data['task'] = $task;
            $data['view'] = 'customer/task/add';
            $data['customers'] = $this->customer_model->read_all();
            $this->_categoryFormData($data);
            $this->load->view('customer', $data);
        }

        public function edit() {
            $id = $this->uri->rsegment(3);
            $task = $this->task_model->read_by_id($id);
            $data['customers'] = $this->customer_model->read_all();
            if (!isset($task) || !$task) {
                show_error("Connot find item id " . $id . ' in system');
            } else {
                $data['task'] = $task;
                $data['view'] = 'customer/task/add';
                $this->_categoryFormData($data);
                // Đã mở xem phiếu: hết nhấp nháy ở trang Máy đang sửa chữa (với tài khoản này)
                $this->task_model->markTaskSeen($this->ion_auth->user()->row()->id, $task->id);
                $this->load->view('customer', $data);
            }
        }

        public function save() {
            if (isset($_POST['action'])) {
                if (isset($_POST['id'])) {
                    $id = $this->input->post('id');
                    $currentTask = $this->task_model->read_by_id($id);
                } else {
                    $id = "";
                }

                $task['taskName'] = (string) $this->input->post('taskName');
                $task['taskType'] = (int) $this->input->post('taskType');
                $task['customer_id'] = (int) $this->input->post('customer_id');
                $task['phoneType'] = (string) $this->input->post('phoneType');
                $task['phoneTypeCategory'] = (int) $this->input->post('phoneTypeCategory');
                $task['phoneImei'] = (string) $this->input->post('phoneImei');
                $task['notePrivate'] = (string) $this->input->post('notePrivate');
                $task['phonePass'] = (string) $this->input->post('phonePass');
                $task['phonePrice'] = str_replace(',', '', (string) $this->input->post('phonePrice'));
                $task['phoneStatus'] = (string) $this->input->post('phoneStatus');
                $task['phoneSim'] = (string) $this->input->post('phoneSim');
                $task['technicalFinish'] = (int) $this->input->post('technicalFinish');
                $task['notificationCustomer'] = (int) $this->input->post('notificationCustomer');
                $task['quickStatus'] = (int) $this->input->post('quickStatus');
                $task['isCustomerVip'] = (int) $this->input->post('isCustomerVip');
                $task['taskStatus'] = (int) $this->input->post('taskStatus');
                $task['timeWarranty'] = $this->input->post('timeWarranty') ? (int) $this->input->post('timeWarranty') : 0;
                $task['useAccessories'] = (int) $this->input->post('useAccessories');
                $task['note'] = (string) $this->input->post('note');
                $task['manufactory'] = (string) $this->input->post('manufactory');
                // Giá linh kiện (tổng giá LK + phí ship): chỉ giữ chữ số, bỏ dấu phẩy/chấm
                $accessoryPrice = preg_replace('/[^\d]/', '', (string) $this->input->post('accessoryPrice'));
                $task['accessoryPrice'] = $accessoryPrice === '' ? 0 : (int) $accessoryPrice;
                $task['manufactory2'] = trim((string) $this->input->post('manufactory2'));
                $accessoryPrice2 = preg_replace('/[^\d]/', '', (string) $this->input->post('accessoryPrice2'));
                $task['accessoryPrice2'] = $accessoryPrice2 === '' ? 0 : (int) $accessoryPrice2;
                $inventoryId = (int) $this->input->post('inventoryId');
                $invItem = $inventoryId > 0 ? $this->inventory_model->readItem($inventoryId) : null;
                if ((int) $task['taskType'] === 4) {
                    if (trim((string) $task['phoneStatus']) === '') {
                        $task['phoneStatus'] = 'Bán phụ kiện';
                    }
                    if (trim((string) $task['phoneType']) === '' && $invItem) {
                        $task['phoneType'] = $invItem->name;
                    }
                    if (trim($id) === '') {
                        $task['taskStatus'] = 1;
                        $task['technicalFinish'] = 1;
                    }
                } elseif ((int) $task['taskType'] === 5) {
                    if (trim((string) $task['phoneStatus']) === '') {
                        $task['phoneStatus'] = 'Khách mua máy';
                    }
                    if (trim($id) === '') {
                        $task['taskStatus'] = 1;
                        $task['technicalFinish'] = 1;
                    }
                }
                if (trim((string) $task['manufactory']) !== '' && (int) $task['useAccessories'] === 0) {
                    $task['useAccessories'] = 2;
                }
                $task['features'] = taskMergeFeatures($this->input->post('features'), $this->input->post('featureFlags'));
                $task['phieu'] = (int) $this->input->post('phieu');
                $task['khachMuonMay'] = (int) $this->input->post('khachMuonMay');

                // Mục Cập nhật: chữ tự nhập + các ô tick (chỉ nhận mã hợp lệ)
                $task['updateNote'] = (string) $this->input->post('updateNote');
                $updateFlags = $this->input->post('updateFlags');
                $updateFlags = is_array($updateFlags) ? array_intersect(array_keys(taskUpdateFlagOptions()), $updateFlags) : array();
                $task['updateFlags'] = implode(',', $updateFlags);

                // Hình thức thanh toán khi giao máy (chỉ 1)
                $paymentMethod = (string) $this->input->post('paymentMethod');
                $task['paymentMethod'] = array_key_exists($paymentMethod, taskPaymentOptions()) ? $paymentMethod : '';

                // Thống kê: Thương hiệu + Hạng mục sửa (1 hạng mục chính). Để trống thì tự đoán từ Tên thiết bị / Tình trạng.
                $task['brandId'] = $this->task_category_model->validId('brand', $this->input->post('brandId'));
                if (!$task['brandId']) {
                    $task['brandId'] = $this->task_category_model->guessBrand($task['phoneType'], $task['phoneTypeCategory']);
                }
                $task['repairCategoryId'] = $this->task_category_model->validId('repair', $this->input->post('repairCategoryId'));
                if (!$task['repairCategoryId']) {
                    $task['repairCategoryId'] = $this->task_category_model->guessRepair($task['phoneStatus'], $task['note']);
                    if (!$task['repairCategoryId'] && (int) $task['taskType'] === 4) {
                        $task['repairCategoryId'] = $this->task_category_model->guess('repair', $task['phoneType'], false);
                    }
                }

                // Form đã kiểm tra bằng JS; đây là chốt chặn cuối nếu JS không chạy.
                $errors = array();
                // Bắt buộc: khách hàng có thật, tên thiết bị, tình trạng
                $customerId = (int) $task['customer_id'];
                if ($customerId <= 0 || !$this->customer_model->read_by_id($customerId)) {
                    $errors[] = 'Chưa chọn <b>Khách hàng</b>.';
                }
                if (trim((string) $task['phoneType']) === '') {
                    $errors[] = 'Chưa nhập <b>Tên thiết bị</b>.';
                }
                if (trim((string) $task['phoneStatus']) === '') {
                    $errors[] = 'Chưa nhập <b>Tình trạng</b> máy.';
                }
                if ((int) $task['taskType'] === 5) {
                    if (trim((string) $task['phoneImei']) === '') {
                        $errors[] = 'Chưa nhập <b>Imei/Serial</b>.';
                    }
                    if (trim((string) $task['phonePrice']) === '') {
                        $errors[] = 'Chưa nhập <b>Báo giá</b>.';
                    }
                }
                // Báo giá: chỉ nhập số (cho phép số âm: cửa hàng chi tiền mua máy/xác) hoặc để trống.
                // Phiếu cũ đã lưu chữ (VD "Bảo hành không tính phí") mà không sửa ô này thì vẫn lưu được.
                $phonePrice = trim((string) $task['phonePrice']);
                if ($phonePrice === '' || preg_match('/^-?\d+$/', $phonePrice)) {
                    $task['phonePrice'] = $phonePrice;
                } elseif (!(isset($currentTask) && $currentTask && (string) $currentTask->phonePrice === (string) $task['phonePrice'])) {
                    $errors[] = '<b>Báo giá</b> chỉ được nhập số. Máy bảo hành / hỗ trợ không tính phí: để trống Báo giá và chọn Tình trạng kỹ thuật "Bảo hành, không mất phí" hoặc "Sửa hỗ trợ, không tính phí".';
                }
                // Đã giao máy (trừ các tình trạng không thu tiền) thì bắt buộc có hình thức thanh toán.
                if ($task['taskStatus'] == 1 && taskNoRepairLabel($task['technicalFinish']) == '' && $task['paymentMethod'] == '') {
                    $errors[] = 'Phiếu đã giao máy phải chọn hình thức thanh toán: <b>Chuyển khoản</b> hoặc <b>Tiền mặt</b>.';
                }
                // Kiểm tra tồn kho nếu chọn mới hoặc đổi sang mặt hàng kho khác
                $oldInvIdCheck = (trim($id) !== '' && isset($currentTask->inventoryId)) ? (int) $currentTask->inventoryId : 0;
                if ($inventoryId > 0 && $inventoryId !== $oldInvIdCheck) {
                    if (!$invItem) {
                        $errors[] = 'Linh kiện / phụ kiện trong kho không tồn tại.';
                    } elseif ((int) $invItem->quantity <= 0) {
                        $errors[] = 'Mặt hàng <b>' . htmlspecialchars($invItem->name, ENT_QUOTES, 'UTF-8') . '</b> trong kho đã hết hàng (số lượng = 0).';
                    }
                }
                if ($errors) {
                    // Không dùng show_error(): dự án thiếu thư mục application/errors nên trang lỗi sẽ trắng
                    set_status_header(400);
                    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Phiếu chưa được lưu</title></head>'
                        . '<body style="font-family:Arial,sans-serif;padding:30px;">'
                        . '<h3 style="color:red;">Phiếu CHƯA được lưu</h3>'
                        . '<ul><li>' . implode('</li><li>', $errors) . '</li></ul>'
                        . '<p><a href="javascript:history.back()">&laquo; Quay lại form</a></p>'
                        . '</body></html>';
                    exit;
                }

                if ($this->input->post('warrantyPeriodEnd') != '') {
                    $dateAndTime = $this->input->post('warrantyPeriodEnd').' '.$this->input->post('warrantyPeriodTimeEnd');
                    $warrantyPeriodEnd = new DateTime($dateAndTime);
                    $task['warrantyPeriodEnd'] = $warrantyPeriodEnd->format('Y-m-d H:i:s');
                } elseif (trim($id) === '') {
                    $task['warrantyPeriodEnd'] = date('Y-m-d H:i:s');
                }

                $result = '';

                if (trim($id) !== "") {
                    $task['code'] = $this->createCode($id, $this->input->post('taskType'), 7);
                    $task['id'] = $id;
                    $task['updated'] = date('Y-m-d H:i:s');
                    $task['updatedBy'] = $this->ion_auth->user()->row()->id;
                    if ($this->input->post('taskStatus') == 1) {
                        $task['timeClosedTask'] = date('Y-m-d H:i:s');
                        
                        $dateWarrantyPerios = new DateTime(date('Y-m-d H:i:s', time()));
                        // Ô bảo hành để trống = 0 ngày (trước đây để trống sẽ lỗi DateInterval 'PD')
                        $dateWarrantyPerios->add(new DateInterval('P'.max(0, (int) $task['timeWarranty']).'D'));
                        $task['warrantyPeriod'] = $dateWarrantyPerios->format('Y-m-d H:i:s');
                    }

                    if ($this->input->post('notificationCustomer') == 1 && $currentTask->notificationCustomer == 0) {
                        $task['timeNotificationCustomer'] = date('Y-m-d H:i:s');
                    }

                    $tracks = array();
                    if ($currentTask->taskType != $task['taskType']) {
                        $tracks['taskType'] = array('from'=>$currentTask->taskType, 'to'=>$task['taskType']);
                    }
                    if ($currentTask->phoneType != $task['phoneType']) {
                        $tracks['phoneType'] = array('from'=>$currentTask->phoneType, 'to'=>$task['phoneType']);
                    }
                    if ($currentTask->phoneImei != $task['phoneImei']) {
                        $tracks['phoneImei'] = array('from'=>$currentTask->phoneImei, 'to'=>$task['phoneImei']);
                    }
                    if ($currentTask->notePrivate != $task['notePrivate']) {
                        $tracks['notePrivate'] = array('from'=>$currentTask->notePrivate, 'to'=>$task['notePrivate']);
                    }
                    if ($currentTask->phonePass != $task['phonePass']) {
                        $tracks['phonePass'] = array('from'=>$currentTask->phonePass, 'to'=>$task['phonePass']);
                    }
                    if ($currentTask->phoneStatus != $task['phoneStatus']) {
                        $tracks['phoneStatus'] = array('from'=>$currentTask->phoneStatus, 'to'=>$task['phoneStatus']);
                    }
                    if ($currentTask->phoneSim != $task['phoneSim']) {
                        $tracks['phoneSim'] = array('from'=>$currentTask->phoneSim, 'to'=>$task['phoneSim']);
                    }
                    if ($currentTask->phonePrice != $task['phonePrice']) {
                        $tracks['phonePrice'] = array('from'=>$currentTask->phonePrice, 'to'=>$task['phonePrice']);
                    }
                    if ($currentTask->useAccessories != $task['useAccessories']) {
                        $tracks['useAccessories'] = array('from'=>$currentTask->useAccessories, 'to'=>$task['useAccessories']);
                    }
                    if ($currentTask->technicalFinish != $task['technicalFinish']) {
                        $tracks['technicalFinish'] = array('from'=>$currentTask->technicalFinish, 'to'=>$task['technicalFinish']);
                    }
                    if ($currentTask->notificationCustomer != $task['notificationCustomer']) {
                        $tracks['notificationCustomer'] = array('from'=>$currentTask->notificationCustomer, 'to'=>$task['notificationCustomer']);
                    }
                    if ($currentTask->quickStatus != $task['quickStatus']) {
                        $tracks['quickStatus'] = array('from'=>$currentTask->quickStatus, 'to'=>$task['quickStatus']);
                    }
                    if ($currentTask->isCustomerVip != $task['isCustomerVip']) {
                        $tracks['isCustomerVip'] = array('from'=>$currentTask->isCustomerVip, 'to'=>$task['isCustomerVip']);
                    }
                    if ($currentTask->taskStatus != $task['taskStatus']) {
                        $tracks['taskStatus'] = array('from'=>$currentTask->taskStatus, 'to'=>$task['taskStatus']);
                    }
                    if ($currentTask->timeWarranty != $task['timeWarranty']) {
                        $tracks['timeWarranty'] = array('from'=>$currentTask->timeWarranty, 'to'=>$task['timeWarranty']);
                    }
                    if ($currentTask->note != $task['note']) {
                        $tracks['note'] = array('from'=>$currentTask->note, 'to'=>$task['note']);
                    }
                    foreach (array('manufactory', 'manufactory2', 'features', 'updateNote', 'updateFlags', 'paymentMethod', 'accessoryPrice', 'accessoryPrice2') as $newField) {
                        $oldValue = isset($currentTask->$newField) ? (string) $currentTask->$newField : '';
                        if ($oldValue != $task[$newField]) {
                            $tracks[$newField] = array('from'=>$oldValue, 'to'=>$task[$newField]);
                        }
                    }
                    // Cập nhật tồn kho nếu đổi / bỏ chọn linh kiện trong kho (trừ món mới trước; hết hàng thì báo lỗi)
                    $oldInvId = isset($currentTask->inventoryId) ? (int) $currentTask->inventoryId : 0;
                    $oldInvQty = isset($currentTask->inventoryQty) ? (int) $currentTask->inventoryQty : 0;
                    if ($inventoryId !== $oldInvId) {
                        if ($invItem) {
                            if (!$this->inventory_model->deductStock($invItem->id, 1)) {
                                set_status_header(400);
                                echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Phiếu chưa được lưu</title></head>'
                                    . '<body style="font-family:Arial,sans-serif;padding:30px;">'
                                    . '<h3 style="color:red;">Phiếu CHƯA được lưu</h3>'
                                    . '<ul><li>Mặt hàng <b>' . htmlspecialchars($invItem->name, ENT_QUOTES, 'UTF-8') . '</b> trong kho vừa hết hàng (số lượng = 0).</li></ul>'
                                    . '<p><a href="javascript:history.back()">&laquo; Quay lại form</a></p>'
                                    . '</body></html>';
                                exit;
                            }
                            $task['inventoryId'] = (int) $invItem->id;
                            $task['inventoryPrice'] = (int) $invItem->importPrice;
                            $task['inventoryQty'] = 1;
                        } else {
                            $task['inventoryId'] = 0;
                            $task['inventoryPrice'] = 0;
                            $task['inventoryQty'] = 0;
                        }
                        if ($oldInvId > 0 && $oldInvQty > 0) {
                            $this->inventory_model->adjustStock($oldInvId, $oldInvQty);
                        }
                        $tracks['inventoryId'] = array('from' => (string) $oldInvId, 'to' => (string) $task['inventoryId']);
                    } else {
                        $task['inventoryId'] = $oldInvId;
                        $task['inventoryPrice'] = isset($currentTask->inventoryPrice) ? (int) $currentTask->inventoryPrice : 0;
                        $task['inventoryQty'] = $oldInvQty;
                    }
                    if (sizeof($tracks) > 0) {
                        $tasks_histories['tracks'] = json_encode($tracks);
                        $tasks_histories['user_id'] = $this->ion_auth->user()->row()->id;
                        $tasks_histories['task_id'] = $id;
                        $createDate = new DateTime(date('Y-m-d H:i:s'));
                        $createDate->setTimezone(new DateTimeZone('UTC'));
                        $tasks_histories['created'] = $createDate->format('Y-m-d H:i:s');
                        $this->tasks_histories_model->add($tasks_histories);
                    }

                    $this->task_model->update($task);
                    redirect(base_url().'tasks/listTask');
                } else {
                    // Convert time to UTC
                    $createDate = new DateTime(date('Y-m-d H:i:s'));
                    $createDate->setTimezone(new DateTimeZone('UTC'));
                    $task['created'] = $createDate->format('Y-m-d H:i:s');
                    $task['createdBy'] = $this->ion_auth->user()->row()->id;
                    $task['shop'] = 1;
                    
                    $groupShop = array('admin_shop', 'members_shopA');
                    if (!$this->ion_auth->in_group($groupShop)) {
                        $task['shop'] = 2;
                    }
                    if ($task['taskStatus'] == 1) {
                        $task['timeClosedTask'] = date('Y-m-d H:i:s');
                        $dateWarrantyPerios = new DateTime(date('Y-m-d H:i:s', time()));
                        $dateWarrantyPerios->add(new DateInterval('P'.max(0, (int) $task['timeWarranty']).'D'));
                        $task['warrantyPeriod'] = $dateWarrantyPerios->format('Y-m-d H:i:s');
                    }
                    if ($invItem) {
                        if (!$this->inventory_model->deductStock($invItem->id, 1)) {
                            set_status_header(400);
                            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Phiếu chưa được lưu</title></head>'
                                . '<body style="font-family:Arial,sans-serif;padding:30px;">'
                                . '<h3 style="color:red;">Phiếu CHƯA được lưu</h3>'
                                . '<ul><li>Mặt hàng <b>' . htmlspecialchars($invItem->name, ENT_QUOTES, 'UTF-8') . '</b> trong kho vừa hết hàng (số lượng = 0).</li></ul>'
                                . '<p><a href="javascript:history.back()">&laquo; Quay lại form</a></p>'
                                . '</body></html>';
                            exit;
                        }
                        $task['inventoryId'] = (int) $invItem->id;
                        $task['inventoryPrice'] = (int) $invItem->importPrice;
                        $task['inventoryQty'] = 1;
                    } else {
                        $task['inventoryId'] = 0;
                        $task['inventoryPrice'] = 0;
                        $task['inventoryQty'] = 0;
                    }
                    
                    $result = $this->task_model->add($task);
                    if (is_numeric($result)) {
                        $task['id'] = $result;
                        $task['code'] = $this->createCode($result, $this->input->post('taskType'), 7);
                        $this->task_model->update($task);
                        redirect(base_url('tasks/listTask'));
                    } else {
                        set_status_header(500);
                        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Lỗi lưu phiếu</title></head>'
                            . '<body style="font-family:Arial,sans-serif;padding:30px;">'
                            . '<h3 style="color:red;">Không thể lưu phiếu</h3>'
                            . '<p>' . htmlspecialchars((string) $result, ENT_QUOTES, 'UTF-8') . '</p>'
                            . '<p><a href="javascript:history.back()">&laquo; Quay lại form</a></p>'
                            . '</body></html>';
                        exit;
                    }
                }
            } else {
                redirect(base_url('customers/list'));
            }
        }

        public function printTask() {
            $id = $this->uri->rsegment(3);
            $task = $this->task_model->read_by_id($id);
            $data['task'] = $task;
            $data['view'] = 'customer/task/print';
            $this->load->view('customer', $data);
        }

        private function createCode($id, $typeTask, $number) {
            if($typeTask == 1) {
                $text = 'YMS';
            } else {
                $text = 'YM';
            }

            $count = strlen($id);
            for($i=1; $i <= ($number-$count); $i++) {
                $text .= '0';
            }
            return $text.$id;
        }

        public function delete($id) {
            $id = $this->uri->rsegment(3);
            $task = $this->task_model->read_by_id($id);
            if ($task && !empty($task->inventoryId) && !empty($task->inventoryQty)) {
                $this->inventory_model->adjustStock((int) $task->inventoryId, (int) $task->inventoryQty);
            }
            $this->task_model->delete(array('id' => $id));
            redirect(base_url() . 'tasks/listTask');
        }

        public function histories($taskID) {
            $taskID = $this->uri->rsegment(3);
            $data['tasks'] = $this->tasks_histories_model->read_by_task_id($taskID);
            $this->load->view('customer/task/histories', $data);
        }

        /* ================= Thống kê tháng theo Thương hiệu / Hạng mục sửa ================= */

        private function _requireAdminShop() {
            if (!$this->ion_auth->in_group('admin_shop')) {
                echo 'Bạn ko có quyền truy cập vào chức năng này'; die;
            }
        }

        /** Danh sách chọn + từ khoá tự đoán cho form phiếu */
        private function _categoryFormData(&$data) {
            $data['brands'] = $this->task_category_model->readByType('brand');
            $data['repairs'] = $this->task_category_model->readByType('repair');
            $data['suppliers'] = $this->task_category_model->readByType('supplier');
            $invMap = array();
            foreach ($this->inventory_model->readItems() as $inv) {
                $invMap[(int) $inv->id] = $inv;
            }
            $data['inventoryMap'] = $invMap;
            $data['inventoryCategories'] = $this->task_category_model->readByType('inventory', true);
            $data['inventoryItems'] = $this->inventory_model->readItems(null, null, true);
            $data['currentShop'] = $this->ion_auth->in_group(array('admin_shop', 'members_shopA')) ? 1 : 2;
            $data['categoryGuess'] = array(
                'brand' => $this->task_category_model->guessData('brand'),
                'repair' => $this->task_category_model->guessData('repair'),
            );
        }

        /**
         * Thống kê tháng: số máy + doanh thu theo hạng mục, thương hiệu và bảng chéo.
         * Cùng điều kiện với trang Doanh thu theo ngày (phiếu sửa chữa đã giao, tính theo ngày giao máy),
         * gồm cả phiếu không sửa được / khách đổi ý.
         */
        public function statistics() {
            $this->_requireAdminShop();

            // Xem theo tháng (?month=2026-10) hoặc cả năm (?year=2026)
            $year = (string) $this->input->get('year');
            $month = (string) $this->input->get('month');
            if (preg_match('/^\d{4}$/', $year)) {
                $from = new DateTime($year . '-01-01 00:00:00');
                $to = clone $from;
                $to->modify('+1 year');
                $data['period'] = 'year';
                $data['prevPeriod'] = (string) ((int) $year - 1);
                $data['nextPeriod'] = (string) ((int) $year + 1);
                $month = $year . '-01'; // để ô chọn tháng có giá trị khi chuyển về xem tháng
            } else {
                if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
                    $now = new DateTime('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
                    $month = $now->format('Y-m');
                }
                $year = '';
                $from = new DateTime($month . '-01 00:00:00');
                $to = clone $from;
                $to->modify('+1 month');
                $data['period'] = 'month';
            }
            $prev = clone $from;
            $prev->modify('-1 month');
            $data['year'] = $year;

            $shop = (string) $this->input->get('shop');
            $shop = in_array($shop, array('1', '2'), true) ? (int) $shop : '';

            $brandNames = array(0 => 'Chưa phân loại') + $this->task_category_model->namesByType('brand');
            $repairNames = array(0 => 'Chưa phân loại') + $this->task_category_model->namesByType('repair');
            $supplierNames = array(0 => 'Khác') + $this->task_category_model->namesByType('supplier');
            $otherSupplierId = $this->task_category_model->otherId('supplier');

            $empty = array('total' => 0, 'revenue' => 0, 'accessory' => 0, 'noRepair' => 0);
            $summary = $empty + array('transferRevenue' => 0, 'cashRevenue' => 0);
            $byBrand = array();
            $byRepair = array();
            $matrix = array();
            $rows = $this->task_model->statsByCategory($from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s'), $shop);
            foreach ($rows as $row) {
                $b = isset($brandNames[$row->brandId]) ? (int) $row->brandId : 0;
                $r = isset($repairNames[$row->repairCategoryId]) ? (int) $row->repairCategoryId : 0;
                $summary['transferRevenue'] += (float) $row->transferRevenue;
                $summary['cashRevenue'] += (float) $row->cashRevenue;
                foreach (array('total', 'revenue', 'accessory', 'noRepair') as $key) {
                    $value = (float) $row->$key;
                    $summary[$key] += $value;
                    if (!isset($byBrand[$b])) $byBrand[$b] = $empty;
                    if (!isset($byRepair[$r])) $byRepair[$r] = $empty;
                    if (!isset($matrix[$b][$r])) $matrix[$b][$r] = $empty;
                    $byBrand[$b][$key] += $value;
                    $byRepair[$r][$key] += $value;
                    $matrix[$b][$r][$key] += $value;
                }
            }
            // Nhiều máy lên trước; "Chưa phân loại" luôn ở cuối
            $sorter = function ($list) {
                uksort($list, function ($a, $b) use ($list) {
                    if (($a == 0) != ($b == 0)) return $a == 0 ? 1 : -1;
                    if ($list[$a]['total'] != $list[$b]['total']) return $list[$a]['total'] < $list[$b]['total'] ? 1 : -1;
                    return $list[$a]['revenue'] < $list[$b]['revenue'] ? 1 : -1;
                });
                return $list;
            };

            // Theo tình trạng kỹ thuật (Đã sửa xong, Không sửa được, Bảo hành...), theo thứ tự trên form
            $technicalNames = taskTechnicalStatuses();
            $byTechnical = array();
            foreach ($this->task_model->statsByTechnical($from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s'), $shop) as $row) {
                $t = (int) $row->technicalFinish;
                if (!isset($byTechnical[$t])) $byTechnical[$t] = array('total' => 0, 'revenue' => 0);
                $byTechnical[$t]['total'] += (float) $row->total;
                $byTechnical[$t]['revenue'] += (float) $row->revenue;
            }
            ksort($byTechnical);

            // Nhà cung cấp linh kiện: tổng số lần lấy hàng (số máy) và tổng tiền linh kiện từng nhà cung cấp
            $bySupplier = array();
            $supplierSummary = array('total' => 0, 'accessory' => 0);
            foreach ($this->task_model->statsBySupplier($from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s'), $shop) as $row) {
                $sid = $this->task_category_model->resolveSupplierId($row->manufactory);
                if (!isset($supplierNames[$sid])) {
                    $sid = $otherSupplierId;
                }
                if (!isset($bySupplier[$sid])) {
                    $bySupplier[$sid] = array('total' => 0, 'accessory' => 0);
                }
                $bySupplier[$sid]['total'] += (float) $row->total;
                $bySupplier[$sid]['accessory'] += (float) $row->accessory;
                $supplierSummary['total'] += (float) $row->total;
                $supplierSummary['accessory'] += (float) $row->accessory;
            }
            uksort($bySupplier, function ($a, $b) use ($bySupplier, $otherSupplierId) {
                $aOther = ($a == 0 || $a == $otherSupplierId);
                $bOther = ($b == 0 || $b == $otherSupplierId);
                if ($aOther != $bOther) return $aOther ? 1 : -1;
                if ($bySupplier[$a]['total'] != $bySupplier[$b]['total']) return $bySupplier[$a]['total'] < $bySupplier[$b]['total'] ? 1 : -1;
                return $bySupplier[$a]['accessory'] < $bySupplier[$b]['accessory'] ? 1 : -1;
            });

            // Bấm vào 1 ô: danh sách phiếu (để kiểm tra / sửa phân loại)
            $detailBrand = $this->input->get('brand');
            $detailRepair = $this->input->get('cat');
            $detailTechnical = $this->input->get('tech');
            $detailSupplier = $this->input->get('supplier');
            $detailBrand = ($detailBrand !== false && $detailBrand !== '' && ctype_digit((string) $detailBrand)) ? (int) $detailBrand : null;
            $detailRepair = ($detailRepair !== false && $detailRepair !== '' && ctype_digit((string) $detailRepair)) ? (int) $detailRepair : null;
            $detailTechnical = ($detailTechnical !== false && $detailTechnical !== '' && ctype_digit((string) $detailTechnical)) ? (int) $detailTechnical : null;
            $detailSupplier = ($detailSupplier !== false && $detailSupplier !== '' && ctype_digit((string) $detailSupplier)) ? (int) $detailSupplier : null;
            $data['detailTasks'] = null;
            if ($detailSupplier !== null) {
                $allSupplierTasks = $this->task_model->statsSupplierTasks($from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s'), $shop);
                $filtered = array();
                foreach ($allSupplierTasks as $row) {
                    $matched = false;
                    $supplierAcc = 0;
                    $hasSup1 = ((int) $row->useAccessories === 2 || trim((string) $row->manufactory) !== '');
                    if ($hasSup1) {
                        $sid1 = $this->task_category_model->resolveSupplierId($row->manufactory);
                        if (!isset($supplierNames[$sid1])) $sid1 = $otherSupplierId;
                        if ($sid1 === $detailSupplier) {
                            $matched = true;
                            $supplierAcc += (float) $row->accessoryPrice;
                        }
                    }
                    $hasSup2 = (trim((string) $row->manufactory2) !== '' || (int) $row->accessoryPrice2 > 0);
                    if ($hasSup2) {
                        $sid2 = $this->task_category_model->resolveSupplierId($row->manufactory2);
                        if (!isset($supplierNames[$sid2])) $sid2 = $otherSupplierId;
                        if ($sid2 === $detailSupplier) {
                            $matched = true;
                            $supplierAcc += (float) $row->accessoryPrice2;
                        }
                    }
                    if ($matched) {
                        $row->supplierAccessoryPrice = $supplierAcc;
                        $filtered[] = $row;
                    }
                }
                $data['detailTasks'] = $filtered;
            } elseif ($detailBrand !== null || $detailRepair !== null || $detailTechnical !== null) {
                $data['detailTasks'] = $this->task_model->statsTasks($from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s'), $shop, $detailBrand, $detailRepair, $detailTechnical);
            }
            $data['byTechnical'] = $byTechnical;
            $data['technicalNames'] = $technicalNames;
            $data['detailTechnical'] = $detailTechnical;
            $data['bySupplier'] = $bySupplier;
            $data['supplierNames'] = $supplierNames;
            $data['supplierSummary'] = $supplierSummary;
            $data['detailSupplier'] = $detailSupplier;
            $data['otherSupplierId'] = $otherSupplierId;

            // Kho linh kiện / Phụ kiện: số lượng và tổng giá trị tồn kho theo danh mục
            $invCategoryNames = $this->task_category_model->namesByType('inventory');
            $byInventory = array();
            foreach ($invCategoryNames as $cid => $cname) {
                $byInventory[(int) $cid] = array('totalQty' => 0, 'totalValue' => 0);
            }
            $inventorySummary = array('totalQty' => 0, 'totalValue' => 0);
            foreach ($this->inventory_model->statsByCategory($shop) as $row) {
                $cid = (int) $row->categoryId;
                if (!isset($byInventory[$cid])) {
                    $byInventory[$cid] = array('totalQty' => 0, 'totalValue' => 0);
                    if (!isset($invCategoryNames[$cid])) $invCategoryNames[$cid] = 'Khác';
                }
                $byInventory[$cid]['totalQty'] += (int) $row->totalQty;
                $byInventory[$cid]['totalValue'] += (float) $row->totalValue;
                $inventorySummary['totalQty'] += (int) $row->totalQty;
                $inventorySummary['totalValue'] += (float) $row->totalValue;
            }
            $detailInvCat = $this->input->get('invCat');
            $detailInvCat = ($detailInvCat !== false && $detailInvCat !== '' && ctype_digit((string) $detailInvCat)) ? (int) $detailInvCat : null;
            $detailInvItems = $detailInvCat !== null ? $this->inventory_model->statsItemsByCategory($detailInvCat, $shop) : null;
            $data['byInventory'] = $byInventory;
            $data['invCategoryNames'] = $invCategoryNames;
            $data['inventorySummary'] = $inventorySummary;
            $data['detailInvCat'] = $detailInvCat;
            $data['detailInvItems'] = $detailInvItems;
            // Danh sách phiếu: sửa phân loại ngay tại chỗ (không mở form phiếu, không đổi ngày giao)
            $data['brands'] = $this->task_category_model->readByType('brand');
            $data['repairs'] = $this->task_category_model->readByType('repair');

            // Biểu đồ doanh thu & lợi nhuận: theo 12 tháng (xem năm) hoặc từng ngày trong tháng (xem tháng)
            $chartMap = array();
            foreach ($this->task_model->statsTimeSeries($from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s'), $shop, $data['period']) as $row) {
                $rev = (float) $row->revenue;
                $acc = (float) $row->accessory;
                $chartMap[(int) $row->bucket] = array(
                    'total' => (int) $row->total,
                    'revenue' => $rev,
                    'accessory' => $acc,
                    'profit' => $rev - $acc,
                );
            }
            $chartSeries = array();
            if ($data['period'] === 'year') {
                for ($m = 1; $m <= 12; $m++) {
                    $point = isset($chartMap[$m]) ? $chartMap[$m] : array('total' => 0, 'revenue' => 0, 'accessory' => 0, 'profit' => 0);
                    $chartSeries[] = array(
                        'label' => 'T' . $m,
                        'title' => 'Tháng ' . $m . '/' . $year,
                    ) + $point;
                }
            } else {
                $daysInMonth = (int) $from->format('t');
                $monthLabel = $from->format('m/Y');
                for ($d = 1; $d <= $daysInMonth; $d++) {
                    $point = isset($chartMap[$d]) ? $chartMap[$d] : array('total' => 0, 'revenue' => 0, 'accessory' => 0, 'profit' => 0);
                    $chartSeries[] = array(
                        'label' => (string) $d,
                        'title' => sprintf('Ngày %02d/%s', $d, $monthLabel),
                    ) + $point;
                }
            }

            $data['chartSeries'] = $chartSeries;
            $data['month'] = $month;
            $data['prevMonth'] = $prev->format('Y-m');
            $data['nextMonth'] = $to->format('Y-m');
            $data['shop'] = $shop;
            $data['newCustomersCount'] = $this->customer_model->countNewCustomers($from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s'), $shop);
            $data['summary'] = $summary;
            $data['byBrand'] = $sorter($byBrand);
            $data['byRepair'] = $sorter($byRepair);
            $data['matrix'] = $matrix;
            $data['brandNames'] = $brandNames;
            $data['repairNames'] = $repairNames;
            $data['detailBrand'] = $detailBrand;
            $data['detailRepair'] = $detailRepair;
            $data['view'] = 'customer/task/statistics';
            $this->load->view('customer', $data);
        }

        /** Quản lý danh sách Thương hiệu / Hạng mục sửa / Nhà cung cấp linh kiện + tự phân loại phiếu cũ */
        public function categories() {
            $this->_requireAdminShop();
            $data['brands'] = $this->task_category_model->readByType('brand');
            $data['repairs'] = $this->task_category_model->readByType('repair');
            $data['suppliers'] = $this->task_category_model->readByType('supplier');
            $invMap = array();
            foreach ($this->inventory_model->readItems() as $inv) {
                $invMap[(int) $inv->id] = $inv;
            }
            $data['inventoryMap'] = $invMap;
            $data['unclassified'] = $this->task_model->countUnclassified();
            $data['done'] = (string) $this->input->get('done');
            $data['view'] = 'customer/task/categories';
            $this->load->view('customer', $data);
        }

        public function saveCategory() {
            $this->_requireAdminShop();
            $type = (string) $this->input->post('type');
            $name = trim((string) $this->input->post('name'));
            $types = Task_category_model::types();
            if ($this->input->server('REQUEST_METHOD') === 'POST' && isset($types[$type]) && $name !== '') {
                $id = (int) $this->input->post('id');
                if ($id && !$this->task_category_model->validId($type, $id)) {
                    $id = 0;
                }
                if ($id || $this->input->post('isNew')) {
                    $this->task_category_model->save(array(
                        'id' => $id,
                        'type' => $type,
                        'name' => mb_substr($name, 0, 100, 'UTF-8'),
                        'keywords' => trim((string) $this->input->post('keywords')),
                        'sortOrder' => (int) $this->input->post('sortOrder'),
                        'active' => $this->input->post('active') ? 1 : 0,
                    ));
                }
            }
            if ($this->input->post('returnTo') === 'inventory') {
                redirect(base_url('tasks/inventory') . '#inv-cats');
            }
            redirect(base_url('tasks/categories') . '#' . $type);
        }

        /** Trang Quản lý kho: danh mục kho + nhập/sửa mặt hàng linh kiện / phụ kiện theo cửa hàng */
        public function inventory() {
            $this->_requireAdminShop();
            $shop = (string) $this->input->get('shop');
            $shop = in_array($shop, array('1', '2'), true) ? (int) $shop : '';
            $catId = (int) $this->input->get('cat');
            $itemType = (string) $this->input->get('type');
            $itemType = in_array($itemType, array('1', '2'), true) ? (int) $itemType : '';

            $data['invCategories'] = $this->task_category_model->readByType('inventory');
            $data['activeInvCategories'] = $this->task_category_model->readByType('inventory', true);
            $data['items'] = $this->inventory_model->readItems($catId > 0 ? $catId : null, $shop !== '' ? $shop : null, false, $itemType !== '' ? $itemType : null);
            $data['filterShop'] = $shop;
            $data['filterCat'] = $catId;
            $data['filterType'] = $itemType;
            $data['done'] = (string) $this->input->get('done');
            $data['view'] = 'customer/task/inventory';
            $this->load->view('customer', $data);
        }

        public function saveInventoryItem() {
            $this->_requireAdminShop();
            if ($this->input->server('REQUEST_METHOD') === 'POST') {
                $id = (int) $this->input->post('id');
                $name = trim((string) $this->input->post('name'));
                if ($name !== '' && ($id > 0 || $this->input->post('isNew'))) {
                    $importPrice = (int) preg_replace('/[^\d]/', '', (string) $this->input->post('importPrice'));
                    $sellPrice = (int) preg_replace('/[^\d]/', '', (string) $this->input->post('sellPrice'));
                    $this->inventory_model->saveItem($id, array(
                        'categoryId' => (int) $this->input->post('categoryId'),
                        'itemType' => (int) $this->input->post('itemType'),
                        'name' => mb_substr($name, 0, 255, 'UTF-8'),
                        'quantity' => (int) $this->input->post('quantity'),
                        'importPrice' => $importPrice,
                        'sellPrice' => $sellPrice,
                        'shop' => (int) $this->input->post('shop'),
                        'active' => $this->input->post('active') ? 1 : 0,
                    ));
                }
            }
            $qs = array('done' => '1');
            $fShop = (string) $this->input->post('filterShop');
            $fCat = (int) $this->input->post('filterCat');
            $fType = (string) $this->input->post('filterType');
            if ($fShop !== '') $qs['shop'] = $fShop;
            if ($fCat > 0) $qs['cat'] = $fCat;
            if ($fType !== '') $qs['type'] = $fType;
            redirect(base_url('tasks/inventory') . '?' . http_build_query($qs));
        }

        /** Danh sách phiếu chưa phân loại: chọn thương hiệu / hạng mục ngay trên từng dòng (lưu bằng setCategory) */
        public function unclassified() {
            $this->_requireAdminShop();
            $missing = (string) $this->input->get('missing');
            $missing = in_array($missing, array('brand', 'repair'), true) ? $missing : '';
            $data['missing'] = $missing;
            $data['tasks'] = $this->task_model->readUnclassifiedList($missing);
            $data['brands'] = $this->task_category_model->readByType('brand');
            $data['repairs'] = $this->task_category_model->readByType('repair');
            $data['view'] = 'customer/task/unclassified';
            $this->load->view('customer', $data);
        }

        /** Lưu nhanh 1 ô phân loại (AJAX). Trả JSON {ok, message} */
        /**
         * Trang Máy đang sửa chữa tự gọi mỗi phút (AJAX, POST ids=1,2,3):
         * trả về các phiếu người khác vừa thay đổi mà tài khoản này chưa mở xem, để bật/tắt nhấp nháy không cần tải lại trang.
         */
        public function blinkStatus() {
            $ids = array();
            if ($this->input->server('REQUEST_METHOD') === 'POST') {
                $ids = array_slice(array_filter(array_map('intval', explode(',', (string) $this->input->post('ids')))), 0, 2000);
            }
            $changed = $this->task_model->changedTaskIds($this->ion_auth->user()->row()->id, $ids);
            $this->output->set_content_type('application/json');
            echo json_encode(array('ok' => true, 'ids' => array_keys($changed)));
        }

        /**
         * Trang Doanh thu theo ngày: sửa Giá LK tại chỗ (AJAX). Chỉ đổi cột accessoryPrice,
         * không đổi ngày giao máy / bảo hành như khi lưu form phiếu; có ghi lịch sử chỉnh sửa.
         */
        public function setAccessoryPrice() {
            $this->_requireAdminShop();
            $id = (int) $this->input->post('id');
            $field = (string) $this->input->post('field');
            if (!in_array($field, array('accessoryPrice', 'accessoryPrice2'), true)) {
                $field = 'accessoryPrice';
            }
            $value = (int) preg_replace('/[^\d]/', '', (string) $this->input->post('value'));
            $ok = false;
            if ($this->input->server('REQUEST_METHOD') === 'POST' && $id > 0) {
                $task = $this->task_model->read_by_id($id);
                if ($task) {
                    $old = isset($task->$field) ? (int) $task->$field : 0;
                    $ok = $this->task_model->setAccessoryPrice($id, $value, $field);
                    if ($ok && $old !== $value) {
                        $createDate = new DateTime(date('Y-m-d H:i:s'));
                        $createDate->setTimezone(new DateTimeZone('UTC'));
                        $this->tasks_histories_model->add(array(
                            'user_id' => $this->ion_auth->user()->row()->id,
                            'task_id' => $id,
                            'tracks' => json_encode(array($field => array('from' => (string) $old, 'to' => $value))),
                            'created' => $createDate->format('Y-m-d H:i:s'),
                        ));
                    }
                }
            }
            $this->output->set_content_type('application/json');
            echo json_encode(array('ok' => (bool) $ok, 'value' => $value, 'field' => $field));
        }

        /**
         * Trang Doanh thu theo ngày: bổ sung / đổi nhà cung cấp linh kiện tại chỗ (AJAX).
         * Chỉ đổi manufactory & useAccessories (hoặc manufactory2), không đổi ngày giao máy hay bảo hành; có ghi lịch sử chỉnh sửa.
         */
        public function setSupplier() {
            $this->_requireAdminShop();
            $id = (int) $this->input->post('id');
            $field = (string) $this->input->post('field');
            if (!in_array($field, array('manufactory', 'manufactory2'), true)) {
                $field = 'manufactory';
            }
            $value = trim((string) $this->input->post('value'));
            if (function_exists('mb_substr')) {
                $value = mb_substr($value, 0, 255, 'UTF-8');
            } else {
                $value = substr($value, 0, 255);
            }
            $ok = false;
            if ($this->input->server('REQUEST_METHOD') === 'POST' && $id > 0) {
                $task = $this->task_model->read_by_id($id);
                if ($task) {
                    $oldManufactory = isset($task->$field) ? (string) $task->$field : '';
                    $oldUseAccessories = (int) $task->useAccessories;
                    $newUseAccessories = $oldUseAccessories;
                    if ($field === 'manufactory') {
                        $newUseAccessories = $value !== '' ? 2 : ($oldUseAccessories === 2 ? 0 : $oldUseAccessories);
                    }
                    $ok = $this->task_model->setSupplier($id, $value, $newUseAccessories, $field);
                    if ($ok && ($oldManufactory !== $value || $oldUseAccessories !== $newUseAccessories)) {
                        $tracks = array();
                        if ($oldManufactory !== $value) {
                            $tracks[$field] = array('from' => $oldManufactory, 'to' => $value);
                        }
                        if ($oldUseAccessories !== $newUseAccessories) {
                            $tracks['useAccessories'] = array('from' => (string) $oldUseAccessories, 'to' => (string) $newUseAccessories);
                        }
                        $createDate = new DateTime(date('Y-m-d H:i:s'));
                        $createDate->setTimezone(new DateTimeZone('UTC'));
                        $this->tasks_histories_model->add(array(
                            'user_id' => $this->ion_auth->user()->row()->id,
                            'task_id' => $id,
                            'tracks' => json_encode($tracks),
                            'created' => $createDate->format('Y-m-d H:i:s'),
                        ));
                    }
                }
            }
            $this->output->set_content_type('application/json');
            echo json_encode(array('ok' => (bool) $ok, 'value' => $value, 'field' => $field));
        }

        public function setCategory() {
            $this->_requireAdminShop();
            $types = array('brandId' => 'brand', 'repairCategoryId' => 'repair');
            $id = (int) $this->input->post('id');
            $column = (string) $this->input->post('column');
            $ok = false;
            if ($this->input->server('REQUEST_METHOD') === 'POST' && $id > 0 && isset($types[$column])) {
                $value = (int) $this->input->post('value');
                if ($value === 0 || $this->task_category_model->validId($types[$column], $value)) {
                    $ok = $this->task_model->setCategory($id, $column, $value);
                }
            }
            $this->output->set_content_type('application/json');
            echo json_encode(array('ok' => (bool) $ok));
        }

        /** Tự phân loại các phiếu sửa chữa còn trống thương hiệu / hạng mục (không đè lựa chọn đã có) */
        public function classifyOld() {
            $this->_requireAdminShop();
            if ($this->input->server('REQUEST_METHOD') !== 'POST') {
                redirect(base_url('tasks/categories'));
            }
            $brandGroups = array();
            $repairGroups = array();
            foreach ($this->task_model->readUnclassified() as $row) {
                if (!$row->brandId) {
                    $id = $this->task_category_model->guessBrand($row->phoneType, $row->phoneTypeCategory);
                    if ($id) $brandGroups[$id][] = $row->id;
                }
                if (!$row->repairCategoryId) {
                    $id = $this->task_category_model->guessRepair($row->phoneStatus, $row->note);
                    if ($id) $repairGroups[$id][] = $row->id;
                }
            }
            $brandCount = 0;
            $repairCount = 0;
            foreach ($brandGroups as $id => $ids) {
                $brandCount += $this->task_model->setCategoryWhereEmpty('brandId', $id, $ids);
            }
            foreach ($repairGroups as $id => $ids) {
                $repairCount += $this->task_model->setCategoryWhereEmpty('repairCategoryId', $id, $ids);
            }
            redirect(base_url('tasks/categories') . '?done=' . $brandCount . '-' . $repairCount);
        }

        public function up()
        {
            $this->load->database();
            $this->db->query("ALTER TABLE `tasks` ADD `features` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL AFTER `manufactory`;");
        }
    }