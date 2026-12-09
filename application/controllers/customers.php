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

        /** Quy đổi tham số lọc "chưa quay lại" / "đã quay lại" thành mốc thời gian & hậu tố tên file */
        private function _parseCustomerReturnFilters($timeBack, $timeReturned) {
            $inactiveSince = null;
            $returnedSince = null;
            $suffix = '';

            if (!empty($timeBack) && $timeBack >= 1) {
                $datetime = new DateTime(date('Y-m-d H:i:s', time()));
                $datetime->sub(new DateInterval($timeBack == 1 ? 'P1Y' : 'P2Y'));
                $inactiveSince = $datetime->format('Y-m-d H:i:s');
                $suffix = ($timeBack == 1) ? '_chua-quay-lai-1-nam' : '_chua-quay-lai-2-nam';
            } elseif (in_array($timeReturned, array('6m', '1y', '2y'), true)) {
                $datetime = new DateTime(date('Y-m-d H:i:s', time()));
                $map = array(
                    '6m' => array('P6M', '_da-quay-lai-6-thang'),
                    '1y' => array('P1Y', '_da-quay-lai-1-nam'),
                    '2y' => array('P2Y', '_da-quay-lai-2-nam'),
                );
                $datetime->sub(new DateInterval($map[$timeReturned][0]));
                $returnedSince = $datetime->format('Y-m-d H:i:s');
                $suffix = $map[$timeReturned][1];
            }

            return array($inactiveSince, $returnedSince, $suffix);
        }

        public function customersPage() {
            // Datatables Variables
            $draw = intval($this->input->get("sEcho"));
            $start = max(0, intval($this->input->get("iDisplayStart")));
            $length = intval($this->input->get("iDisplayLength"));
            if ($length <= 0 || $length > 200) {
                $length = 50;
            }
            $isAdmin = $this->ion_auth->in_group('admin_shop');
            $timeBack = $isAdmin ? intval($this->input->get("customer_back")) : 0;
            $timeReturned = $isAdmin ? trim((string) $this->input->get("customer_returned")) : '';
            $search = $this->input->get("sSearch");

            list($inactiveSince, $returnedSince) = $this->_parseCustomerReturnFilters($timeBack, $timeReturned);

            // Lọc, đếm và phân trang đều làm trong SQL; khách hàng mới nhất lên đầu trang
            $customers = $this->customer_model->readListForPage($search, $inactiveSince, $start, $length, true, $returnedSince);
            $customersCount = $this->customer_model->countListForPage($search, $inactiveSince, $returnedSince);
            $totalAll = $this->customer_model->get_all_customers();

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
                "recordsTotal" => $totalAll,
                "recordsFiltered" => $customersCount,
                "totalAll" => $totalAll,
                "data" => $data
            );

            echo json_encode($output);
            exit();
        }

        /**
         * Xuất trực tiếp file Excel (.xlsx) toàn bộ khách hàng theo bộ lọc hiện tại (không cần load All lên trình duyệt)
         */
        public function exportExcel() {
            if (!$this->ion_auth->in_group('admin_shop')) {
                echo 'Bạn ko có quyền truy cập vào chức năng này';
                exit();
            }
            $timeBack = intval($this->input->get('customer_back'));
            $timeReturned = trim((string) $this->input->get('customer_returned'));
            $search = trim((string) $this->input->get('search'));

            list($inactiveSince, $returnedSince, $suffix) = $this->_parseCustomerReturnFilters($timeBack, $timeReturned);

            $customers = $this->customer_model->readListForPage($search, $inactiveSince, 0, 0, true, $returnedSince);
            $summaryMap = array();
            $q = $this->db->query('SELECT customer_id, COUNT(*) AS total, SUM(phonePrice) AS price, MIN(created) AS firstCreated FROM tasks WHERE customer_id > 0 GROUP BY customer_id');
            foreach ($q->result() as $s) {
                $summaryMap[(int) $s->customer_id] = $s;
            }

            $rows = array();
            $rows[] = array('Tên', 'Số Điện Thoại', 'Ngày sửa đầu tiên', 'Tổng máy sửa', 'Tổng chi phí', 'Cửa Hàng Sửa');
            foreach ($customers as $r) {
                $cid = (int) $r->id;
                $sum = isset($summaryMap[$cid]) ? $summaryMap[$cid] : null;
                $firstRaw = (!empty($r->created) && $r->created != '0000-00-00 00:00:00')
                    ? $r->created
                    : ($sum && !empty($sum->firstCreated) ? $sum->firstCreated : '');
                $firstFormatted = ($firstRaw !== '' && $firstRaw !== '0000-00-00 00:00:00') ? date('d/m/Y', strtotime($firstRaw)) : '';
                $rows[] = array(
                    (string) $r->name,
                    (string) $r->phone,
                    $firstFormatted,
                    $sum ? (int) $sum->total : 0,
                    $sum ? (float) $sum->price : 0,
                    $r->shop != 2 ? 'Vũng Tàu' : 'Long Sơn',
                );
            }

            $filename = 'danh-sach-khach-hang' . $suffix . '_' . date('Y-m-d');

            if (class_exists('ZipArchive')) {
                $tmpFile = tempnam(sys_get_temp_dir(), 'ymxlsx_');
                $zip = new ZipArchive();
                if ($zip->open($tmpFile, ZipArchive::OVERWRITE) === TRUE) {
                    $esc = function ($s) {
                        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $s), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    };
                    $colsLetters = array('A', 'B', 'C', 'D', 'E', 'F');
                    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
                    foreach ($rows as $rIdx => $rowVals) {
                        $rowNum = $rIdx + 1;
                        $sheetXml .= '<row r="' . $rowNum . '">';
                        foreach ($rowVals as $cIdx => $val) {
                            $cellRef = $colsLetters[$cIdx] . $rowNum;
                            // Dòng tiêu đề hoặc cột chuỗi (Tên, SĐT, Ngày, Cửa hàng) lưu inlineStr để không mất số 0 đầu SĐT
                            if ($rIdx === 0 || ($cIdx !== 3 && $cIdx !== 4)) {
                                $sheetXml .= '<c r="' . $cellRef . '" t="inlineStr"><is><t>' . $esc($val) . '</t></is></c>';
                            } else {
                                $sheetXml .= '<c r="' . $cellRef . '"><v>' . (0 + $val) . '</v></c>';
                            }
                        }
                        $sheetXml .= '</row>';
                    }
                    $sheetXml .= '</sheetData></worksheet>';

                    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
                    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
                    $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="KhachHang" sheetId="1" r:id="rId1"/></sheets></workbook>');
                    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
                    $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
                    $zip->close();

                    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                    header('Content-Disposition: attachment; filename="' . $filename . '.xlsx"');
                    header('Content-Length: ' . filesize($tmpFile));
                    readfile($tmpFile);
                    @unlink($tmpFile);
                    exit();
                }
            }

            // Fallback CSV UTF-8 BOM nếu máy chủ thiếu ZipArchive
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $rowVals) {
                $rowVals[1] = '="' . $rowVals[1] . '"';
                fputcsv($out, $rowVals);
            }
            fclose($out);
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