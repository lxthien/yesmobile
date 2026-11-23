<?php
    class Customers extends Admin_Controller {
        public function __construct() {
            parent::__construct();
            $this->load->model('customer_model', 'customer_model');
            $this->load->model('task_model', 'task_model');
            $this->load->helper(array('form', 'form'));
            $this->load->helper('myhelper');
        }

        public function index() {
            $data['view'] = 'customer/information/index';
            $this->load->view('customer', $data);
        }

        public function customersPage() {
            // Datatables Variables
            $draw = intval($this->input->get("sEcho"));
            $start = intval($this->input->get("iDisplayStart"));
            $length = intval($this->input->get("iDisplayLength"));
            $timeBack = intval($this->input->get("customer_back"));
            $search = $this->input->get("sSearch");

            // "Khách hàng chưa quay lại": không có phiếu nào tạo trong 1 năm / 2 năm gần đây
            $inactiveSince = null;
            if (!empty($timeBack) && $timeBack >= 1) {
                $datetime = new DateTime(date('Y-m-d H:i:s', time()));
                $datetime->sub(new DateInterval($timeBack == 1 ? 'P1Y' : 'P2Y'));
                $inactiveSince = $datetime->format('Y-m-d H:i:s');
            }

            // Lọc, đếm và phân trang đều làm trong SQL; length = -1 là lựa chọn "All"
            $customers = $this->customer_model->readListForPage($search, $inactiveSince, $start, $length);
            $customersCount = $this->customer_model->countListForPage($search, $inactiveSince);

            // Lấy dữ liệu phiếu cho cả trang bằng 2 query thay vì 8 query mỗi khách
            $customerIDs = array();
            foreach ($customers as $r) {
                $customerIDs[] = $r->id;
            }
            $latestTasks = $this->task_model->latestByCustomers($customerIDs);
            $summaries = $this->task_model->summaryByCustomers($customerIDs);

            $data = array();
            foreach ($customers as $r) {
                $last = isset($latestTasks[$r->id]) ? $latestTasks[$r->id] : null;
                $summary = isset($summaries[$r->id]) ? $summaries[$r->id] : null;
                $data[] = $this->_customerRow($r, $last, $summary);
            }

            $output = array(
                "draw" => $draw,
                "recordsTotal" => $customersCount,
                "recordsFiltered" => $customersCount,
                "data" => $data
            );

            echo json_encode($output);
            exit();
        }

        /**
         * Một dòng của bảng khách hàng. Giá trị từng cột giống hệt các helper cũ
         * (lastDoing, customerRequestImei, customerRequestPrice, ...), chỉ khác là
         * dùng dữ liệu đã lấy sẵn thay vì query lại.
         */
        private function _customerRow($r, $last, $summary) {
            $price = '';
            $timeWarranty = '';
            if ($last) {
                $price = is_numeric($last->phonePrice) ? number_format($last->phonePrice) : ($last->phonePrice == '' ? 'Kiểm tra, báo giá trước khi sửa chữa' : $last->phonePrice);
                $timeWarranty = $last->taskStatus == 1 ? formatTime($last->warrantyPeriod) : 'Không có';
            }

            // Ngày sửa đầu tiên: lấy ngày tạo khách hàng (customers.created); khách cũ trước 2021 có created = 0000-00-00 thì lấy ngày phiếu đầu tiên
            $firstDate = (!empty($r->created) && $r->created != '0000-00-00 00:00:00')
                ? $r->created
                : ($summary && !empty($summary->firstCreated) ? $summary->firstCreated : '');

            return array(
                "id" => $r->id,
                "customer1" => $r->name,
                "customer2" => $r->phone,
                "customer3" => $last ? $last->phoneType : "",
                "customer4" => $last ? $last->phoneImei : "",
                "customer5" => $last ? formatTime($last->timeClosedTask) : "",
                "customer6" => $price,
                "customer7" => $timeWarranty,
                "customer8" => $last ? $last->note : "",
                "customer9" => $summary ? (int) $summary->total : 0,
                "customer10" => '<span style="color:red;font-weight:bold;">' . number_format($summary ? $summary->price : 0) . '</span>',
                "customer11" => '<a href="' . base_url().'customers/edit/'.$r->id . '" title="Chỉnh sửa"><i class="fa fa-edit"></i></a>' . '&nbsp;&nbsp;&nbsp;' .
                '<a href="' . base_url().'customers/histories/'.$r->id. '" title="Lịch sử" target="_blank"><i class="fa fa-history"></i></a>',
                "customer12" => $r->shop != 2 ? 'Vũng tàu' : 'Long Sơn',
                "customer13" => '<a href="' . base_url().'tasks/add/customer/'.$r->id . '" title="Thêm máy sửa" target="_blank">+ Thêm máy sửa</a>',
                "customer14" => '<a href="' . base_url().'customers/histories/'.$r->id. '" title="Lịch sử" target="_blank">Xem lịch sử</a>',
                "customer15" => formatDate($firstDate)
            );
        }

        public function add() {
            $customer = new stdClass();
            $customer->id = '';
            // Điền sẵn từ ô "Tìm kiếm Khách hàng" khi không tìm thấy: customers/add?phone=... hoặc ?name=...
            $customer->name = trim((string) $this->input->get('name'));
            $customer->phone = preg_replace('/[^0-9+]/', '', (string) $this->input->get('phone'));
            $data['customer'] = $customer;
            $data['view'] = 'customer/information/add';
            $this->load->view('customer', $data);
        }

        public function save() {
            if (isset($_POST['action'])) {
                if (isset($_POST['id'])) {
                    $id = $this->input->post('id');
                } else {
                    $id = "";
                }

                $customer['name'] = $this->input->post('name');
                $customer['phone'] = $this->input->post('phone');
                $result = '';

                if (trim($id) !== "") {
                    $customer['id'] = $id;
                    $this->customer_model->update($customer);
                    redirect(base_url().'customers/index');
                } else {
                    $groupShop = array('admin_shop', 'members_shopA');
                    if ($this->ion_auth->in_group($groupShop)) {
                        $customer['shop'] = 1;
                    } else {
                        $customer['shop'] = 2;
                    }

                    $result = $this->customer_model->add($customer);
                    if (is_numeric($result)) {
                        redirect(base_url('tasks/add/customer/'.$result));
                    } else {
                        show_error($result);
                    }
                }
            } else {
                redirect(base_url('customers/index'));
            }
        }

        public function edit() {
            $id = $this->uri->rsegment(3);
            $customer = $this->customer_model->read_by_id($id);

            $shop = 0;
            if ($this->ion_auth->in_group('members_shopA')) {
                $shop = 1;
            } else if ($this->ion_auth->in_group('members_shopB')) {
                $shop = 2;
            }

            if (!isset($customer) || !$customer) {
                show_error("Connot find item id " . $id . ' in system');
            } else {
                $data['customer'] = $customer;
                $data['shop'] = $shop;
                $data['view'] = 'customer/information/add';
                $this->load->view('customer', $data);
            }
        }

        public function delete() {
            $id = $this->uri->rsegment(3);
            $this->customer_model->delete(array('id' => $id));
            redirect(base_url() . 'customers/index');
        }

        public function histories() {
            $customerID = $this->uri->rsegment(3);
            $data['tasks'] = $this->task_model->customerRequest($customerID);
            $data['totalPrice'] = $this->task_model->countPriceCustomerRequest($customerID);
            $data['customer'] = $customer = $this->customer_model->read_by_id($customerID);
            $this->load->model('inventory_model');
            $invMap = array();
            foreach ($this->inventory_model->readItems() as $inv) {
                $invMap[(int) $inv->id] = $inv;
            }
            $data['inventoryMap'] = $invMap;
            $data['view'] = 'customer/information/histories';
            $this->load->view('customer', $data);
        }

        /**
         * Ô "Tìm kiếm Khách hàng" ở trang danh sách phiếu, trả JSON:
         *  - tối đa 10 khách khớp tên hoặc SĐT (khớp đúng dấu)
         *  - thêm tối đa 10 khách có máy khớp TÊN MÁY hoặc IMEI (từ 3 ký tự), kèm máy khớp (field "device")
         * GET customers/quickSearch?keyword=...
         * (không dùng tên tham số "q": một số cấu hình nginx dùng ?q= để chuyển đường dẫn vào index.php)
         */
        public function quickSearch() {
            $q = trim((string) $this->input->get('keyword'));
            $result = array();

            $qLength = function_exists('mb_strlen') ? mb_strlen($q, 'UTF-8') : strlen($q);
            if ($qLength >= 2) {
                // Chỉ khách khớp đúng dấu (tìm "Vân" không ra "Vạn", "Văn"), mới nhất trước
                $customers = $this->customer_model->quickSearchList($q, 10);
                $ids = array();
                foreach ($customers as $c) {
                    $ids[] = $c->id;
                }

                // Khách đổi số / quên số: tìm thêm theo tên máy hoặc IMEI trong các phiếu
                $devices = array();
                if ($qLength >= 3) {
                    $devices = $this->task_model->searchCustomersByDevice($q, 10, $ids);
                    if (count($devices) > 0) {
                        $customers = array_merge($customers, $this->customer_model->readByIds(array_keys($devices)));
                        $ids = array_merge($ids, array_keys($devices));
                    }
                }

                $summaries = $this->task_model->summaryByCustomers($ids);
                foreach ($customers as $c) {
                    $device = '';
                    if (isset($devices[$c->id])) {
                        $d = $devices[$c->id];
                        $device = trim($d->phoneType) . (trim($d->phoneImei) != '' ? ' · IMEI ' . trim($d->phoneImei) : '');
                    }
                    $result[] = array(
                        'id' => (int) $c->id,
                        'name' => $c->name,
                        'phone' => $c->phone,
                        'tasks' => isset($summaries[$c->id]) ? (int) $summaries[$c->id]->total : 0,
                        'device' => $device,
                        'historyUrl' => base_url().'customers/histories/'.$c->id,
                        'addTaskUrl' => base_url().'tasks/add/customer/'.$c->id,
                    );
                }
            }

            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($result, defined('JSON_UNESCAPED_UNICODE') ? JSON_UNESCAPED_UNICODE : 0);
            exit();
        }

        function phoneCheckSignup(){
            $phone = $this->input->post('phone');
            $customer = $this->customer_model->read_by_phone($phone);

            if (!isset($customer) || !$customer) {
                echo "true";
            } else {
                echo "false";
            }
            exit;
        }
    }