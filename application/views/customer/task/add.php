<div id="content">
    <div class="outer">
        <div class="inner bg-light lter">
            <!--BEGIN INPUT TEXT FIELDS-->
            <div class="row">
                <div class="col-lg-12">
                    <div class="box dark">
                        <header>
                            <div class="icons"><i class="fa fa-edit"></i></div>
                            <h5>Nhập thông tin yêu cầu</h5>
                        </header>
                        <div id="div-1" class="body">
                            <form class="form-horizontal" action="<?php echo base_url().'tasks/save'; ?>" method="post" id="taskForm">
                                <input type="hidden" name="id" value="<?php echo $task->id; ?>">
                                <input type="hidden" name="action" value="save" />
                                <?php
                                    $curTaskType = (int) ($task->taskType ? $task->taskType : 1);
                                    $isAccessorySale = ($curTaskType === 4);
                                    $isPhoneSale = ($curTaskType === 5);
                                    $isRepairMode = (!$isAccessorySale && !$isPhoneSale);
                                    $salePriceVal = preg_match('/^-?\d+$/', (string) $task->phonePrice) ? number_format($task->phonePrice) : $task->phonePrice;
                                    $invCategoriesList = isset($inventoryCategories) && is_array($inventoryCategories) ? $inventoryCategories : array();
                                    $invItemsList = isset($inventoryItems) && is_array($inventoryItems) ? $inventoryItems : array();
                                    $curInvId = isset($task->inventoryId) ? (int) $task->inventoryId : 0;
                                    $curInvCatId = 0;
                                    foreach ($invItemsList as $it) {
                                        if ((int) $it->id === $curInvId) {
                                            $curInvCatId = (int) $it->categoryId;
                                            break;
                                        }
                                    }
                                    $curShopVal = isset($task->shop) && $task->shop ? (int) $task->shop : (isset($currentShop) ? (int) $currentShop : 1);
                                    $renderInvOptions = function ($selectedId, $onlyItemType = null) use ($invItemsList, $curShopVal) {
                                        foreach ($invItemsList as $it) {
                                            $isSelected = ((int) $it->id === (int) $selectedId);
                                            if ((int) $it->shop !== $curShopVal && !$isSelected) continue;
                                            $itemType = isset($it->itemType) ? (int) $it->itemType : 1;
                                            if ($onlyItemType !== null && $itemType !== (int) $onlyItemType && !$isSelected) continue;
                                            $qty = (int) $it->quantity;
                                            $outOfStock = ($qty <= 0 && !$isSelected);
                                            $qtyText = $qty > 0 ? ('Kho: ' . $qty) : 'Hết hàng';
                                            $suggestPrice = (int) $it->sellPrice;
                                            $meta = '(' . $qtyText . ', giá ' . number_format($suggestPrice) . ')';
                                            $label = htmlspecialchars($it->name, ENT_QUOTES, 'UTF-8') . ' ' . $meta;
                                            echo '<option value="' . (int) $it->id . '"'
                                                . ' data-cat="' . (int) $it->categoryId . '"'
                                                . ' data-shop="' . (int) $it->shop . '"'
                                                . ' data-import="' . (int) $it->importPrice . '"'
                                                . ' data-sell="' . (int) $it->sellPrice . '"'
                                                . ' data-qty="' . $qty . '"'
                                                . ' data-name="' . htmlspecialchars($it->name, ENT_QUOTES, 'UTF-8') . '"'
                                                . ' data-meta="' . htmlspecialchars($meta, ENT_QUOTES, 'UTF-8') . '"'
                                                . ($isSelected ? ' data-current="1" selected' : '')
                                                . ($outOfStock ? ' disabled' : '')
                                                . '>' . $label . '</option>';
                                        }
                                    };
                                    $supplierOptions = isset($suppliers) && is_array($suppliers) ? $suppliers : array();
                                    $renderSupplierSelect = function ($fieldName, $currentVal, $placeholder) use ($supplierOptions) {
                                        $currentVal = trim((string) $currentVal);
                                        $matched = false;
                                        echo '<select class="form-control" name="' . $fieldName . '">';
                                        echo '<option value="">' . $placeholder . '</option>';
                                        foreach ($supplierOptions as $sup) {
                                            $selected = ($currentVal !== '' && mb_strtolower($currentVal, 'UTF-8') === mb_strtolower(trim($sup->name), 'UTF-8'));
                                            if ($selected) $matched = true;
                                            $esc = htmlspecialchars($sup->name, ENT_QUOTES, 'UTF-8');
                                            echo '<option value="' . $esc . '"' . ($selected ? ' selected' : '') . '>' . $esc . '</option>';
                                        }
                                        if ($currentVal !== '' && !$matched) {
                                            $esc = htmlspecialchars($currentVal, ENT_QUOTES, 'UTF-8');
                                            echo '<option value="' . $esc . '" selected>' . $esc . '</option>';
                                        }
                                        echo '</select>';
                                    };
                                ?>
                                <!-- Hàng 1: Loại yêu cầu (radio) + Khách hàng -->
                                <div class="form-group">
                                    <label class="control-label col-lg-2">Loại yêu cầu</label>
                                    <div class="col-lg-10">
                                        <div class="task-form-inline">
                                            <div class="tfi-field task-type-radios">
                                                <label class="radio-inline">
                                                    <input type="radio" name="taskType" value="1" <?php echo ($curTaskType === 1 || !in_array($curTaskType, array(1, 2, 3, 4, 5), true)) ? 'checked' : ''; ?>> Sửa phần cứng
                                                </label>
                                                <?php if ($curTaskType === 2): ?>
                                                <label class="radio-inline"><input type="radio" name="taskType" value="2" checked> Sửa lấy ngay</label>
                                                <?php elseif ($curTaskType === 3): ?>
                                                <label class="radio-inline"><input type="radio" name="taskType" value="3" checked> Sửa phần mềm</label>
                                                <?php endif; ?>
                                                <label class="radio-inline">
                                                    <input type="radio" name="taskType" value="4" <?php echo $curTaskType === 4 ? 'checked' : ''; ?>> Bán phụ kiện
                                                </label>
                                                <label class="radio-inline">
                                                    <input type="radio" name="taskType" value="5" <?php echo $curTaskType === 5 ? 'checked' : ''; ?>> Bán máy
                                                </label>
                                            </div>
                                            <label class="tfi-label">Khách hàng</label>
                                            <div class="tfi-field tfi-customer">
                                                <select class="chzn-select form-control" name="customer_id">
                                                    <option value="">Nhập tên hoặc điện thoại để tìm kiếm khách hàng</option>
                                                    <?php foreach ($customers as $row): ?>
                                                    <option value="<?php echo $row->id ?>" <?php echo $row->id == $task->customer_id ? 'selected="selected"' : ''; ?>><?php echo $row->name.' ('.$row->phone.')' ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="task-accessory-sale-fields" style="<?php echo $isAccessorySale ? '' : 'display:none;'; ?>">
                                    <input type="hidden" name="taskStatus" value="1">
                                    <input type="hidden" name="technicalFinish" value="1">
                                    <input type="hidden" name="phoneType" id="salePhoneType" value="<?php echo htmlspecialchars((string) $task->phoneType, ENT_QUOTES, 'UTF-8'); ?>">
                                    <div class="form-group">
                                        <label class="control-label col-lg-2">Tên thiết bị</label>
                                        <div class="col-lg-10">
                                            <select name="inventoryId" id="saleInvItemSelect" class="chzn-select form-control">
                                                <option value="0">-- Chọn phụ kiện từ kho --</option>
                                                <?php $renderInvOptions($curInvId, 2); ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="control-label col-lg-2">Báo giá</label>
                                        <div class="col-lg-10">
                                            <input name="phonePrice" id="salePhonePrice" class="form-control price-input" type="text" placeholder="Báo giá" value="<?php echo $salePriceVal; ?>"/>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="control-label col-lg-2">&nbsp;</label>
                                        <div class="col-lg-10">
                                            <input type="hidden" name="paymentMethod" value="">
                                            <div class="payment-methods">
                                                <?php foreach (taskPaymentOptions() as $paymentCode => $paymentLabel) { ?>
                                                <label class="checkbox-inline">
                                                    <input class="radio-uncheckable" type="radio" name="paymentMethod" value="<?php echo $paymentCode; ?>" <?php echo isset($task->paymentMethod) && $task->paymentMethod == $paymentCode ? 'checked=""' : ''; ?>> <?php echo $paymentLabel; ?>
                                                </label>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="task-phone-sale-fields" style="<?php echo $isPhoneSale ? '' : 'display:none;'; ?>">
                                    <input type="hidden" name="taskStatus" value="1">
                                    <input type="hidden" name="technicalFinish" value="1">
                                    <div class="form-group">
                                        <label class="control-label col-lg-2">Tên thiết bị <span class="required-star">*</span></label>
                                        <div class="col-lg-10">
                                            <div class="task-form-inline task-phone-sale-inline">
                                                <div class="tfi-field">
                                                    <input name="phoneType" class="form-control" type="text" placeholder="Tên thiết bị" value="<?php echo htmlspecialchars((string) $task->phoneType, ENT_QUOTES, 'UTF-8'); ?>"/>
                                                </div>
                                                <label class="tfi-label">Imei/Serial <span class="required-star">*</span></label>
                                                <div class="tfi-field">
                                                    <input name="phoneImei" class="form-control" type="text" placeholder="Imei/Serial" value="<?php echo htmlspecialchars((string) $task->phoneImei, ENT_QUOTES, 'UTF-8'); ?>"/>
                                                </div>
                                                <label class="tfi-label" style="color: red;">Mật khẩu</label>
                                                <div class="tfi-field">
                                                    <input name="phonePass" class="form-control" type="text" placeholder="Mật khẩu (nếu có)" value="<?php echo htmlspecialchars((string) $task->phonePass, ENT_QUOTES, 'UTF-8'); ?>"/>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="control-label col-lg-2">Đặc điểm</label>
                                        <div class="col-lg-10">
                                            <input name="features" class="form-control" type="text" placeholder="Máy có cấn, móp, màn hình Oled... Tài khoản iCloud đã tạo (Nếu có)" value="<?php echo htmlspecialchars((string) $task->features, ENT_QUOTES, 'UTF-8'); ?>"/>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="control-label col-lg-2">Báo giá <span class="required-star">*</span></label>
                                        <div class="col-lg-10">
                                            <input name="phonePrice" class="form-control price-input" type="text" inputmode="numeric" data-original="<?php echo htmlspecialchars((string) $salePriceVal, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Báo giá" value="<?php echo $salePriceVal; ?>"/>
                                        </div>
                                    </div>
                                    <div class="form-group dat-linh-kien">
                                        <label class="control-label col-lg-2">Nơi nhập máy</label>
                                        <div class="col-lg-10">
                                            <div class="accessories-layout">
                                                <div class="accessories-radios">
                                                    <div class="checkbox no-padding-left">
                                                        <label><input class="uniform" type="radio" name="useAccessories" value="1" <?php echo $task->useAccessories == 1 ? 'checked=""' : ''; ?>>&nbsp; Có</label>
                                                    </div>
                                                    <div class="checkbox no-padding-left">
                                                        <label><input class="uniform" type="radio" name="useAccessories" value="0" <?php echo $task->useAccessories == 0 ? 'checked=""' : ''; ?>>&nbsp; Không</label>
                                                    </div>
                                                    <div class="checkbox no-padding-left">
                                                        <label><input class="uniform" type="radio" name="useAccessories" value="2" <?php echo $task->useAccessories == 2 ? 'checked=""' : ''; ?>>&nbsp; Đã đặt hàng</label>
                                                    </div>
                                                </div>
                                                <div class="accessories-suppliers">
                                                    <div class="supplier-row">
                                                        <span class="supplier-label">NCC 1</span>
                                                        <?php $renderSupplierSelect('manufactory', $task->manufactory, '-- Chọn NCC 1 --'); ?>
                                                        <span class="supplier-price-label">Giá LK 1</span>
                                                        <input class="form-control price-input" type="text" name="accessoryPrice" value="<?php echo !empty($task->accessoryPrice) ? number_format($task->accessoryPrice) : ''; ?>" placeholder="Tổng giá LK và phí ship">
                                                    </div>
                                                    <div class="supplier-row supplier2-row">
                                                        <span class="supplier-label">NCC 2</span>
                                                        <?php $renderSupplierSelect('manufactory2', isset($task->manufactory2) ? $task->manufactory2 : '', '-- Chọn NCC 2 --'); ?>
                                                        <span class="supplier-price-label">Giá LK 2</span>
                                                        <input class="form-control price-input" type="text" name="accessoryPrice2" value="<?php echo !empty($task->accessoryPrice2) ? number_format($task->accessoryPrice2) : ''; ?>" placeholder="Tổng giá LK và phí ship">
                                                    </div>
                                                </div>
                                                <div class="accessories-warehouse">
                                                    <span class="warehouse-label">Linh kiện trong kho</span>
                                                    <select id="phoneSaleInvCatSelect" class="form-control">
                                                        <option value="0">Chọn danh mục LK</option>
                                                        <?php foreach ($invCategoriesList as $cat): ?>
                                                        <option value="<?php echo (int) $cat->id; ?>" <?php echo $curInvCatId === (int) $cat->id ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat->name, ENT_QUOTES, 'UTF-8'); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <span class="warehouse-sep">-</span>
                                                    <select name="inventoryId" id="phoneSaleInvItemSelect" class="chzn-select form-control">
                                                        <option value="0">- Chọn linh kiện -</option>
                                                        <?php $renderInvOptions($curInvId, null); ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="control-label col-lg-2">&nbsp;</label>
                                        <div class="col-lg-10">
                                            <input type="hidden" name="paymentMethod" value="">
                                            <div class="payment-methods">
                                                <?php foreach (taskPaymentOptions() as $paymentCode => $paymentLabel) { ?>
                                                <label class="checkbox-inline">
                                                    <input class="radio-uncheckable" type="radio" name="paymentMethod" value="<?php echo $paymentCode; ?>" <?php echo isset($task->paymentMethod) && $task->paymentMethod == $paymentCode ? 'checked=""' : ''; ?>> <?php echo $paymentLabel; ?>
                                                </label>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="task-repair-fields" style="<?php echo $isRepairMode ? '' : 'display:none;'; ?>">
                                <div class="form-group">
                                    <label for="pass1" class="control-label col-lg-2">Tên thiết bị</label>
                                    <div class="col-lg-10">
                                        <div class="task-form-inline">
                                            <div class="tfi-field tfi-device">
                                                <input name="phoneType" id="taskPhoneType" class="form-control" type="text" placeholder="Tên thiết bị" value="<?php echo $task->phoneType; ?>"/>
                                            </div>
                                            <label class="tfi-label">Thương hiệu</label>
                                            <div class="tfi-field tfi-category">
                                                <?php $this->load->view('customer/task/category_select', array('selectName' => 'brandId', 'items' => $brands, 'selected' => isset($task->brandId) ? $task->brandId : 0)); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="control-label col-lg-2">&nbsp;</label>
                                    <div class="col-lg-10">
                                        <!-- Bỏ chọn cả 2 ô = điện thoại (0) -->
                                        <input type="hidden" name="phoneTypeCategory" value="0">
                                        <div class="checkbox">
                                            <label><input class="uniform radio-uncheckable" type="radio" name="phoneTypeCategory" value="1" <?php echo $task->phoneTypeCategory == 1 ? 'checked=""' : ''; ?>><span style="color: red;">&nbsp; Sửa Laptop</span></label>
                                        </div>
                                        <div class="checkbox">
                                            <label><input class="uniform radio-uncheckable" type="radio" name="phoneTypeCategory" value="2" <?php echo $task->phoneTypeCategory == 2 ? 'checked=""' : ''; ?>><span style="color: red;">&nbsp; Mua xác</span></label>
                                        </div>
                                    </div>
                                </div>
                                <!-- Hàng: Mật khẩu (ô dài nhất) + Imei/Serial + Phụ kiện, Sim -->
                                <div class="form-group">
                                    <label for="pass1" class="control-label col-lg-2" style="color: red;">Mật khẩu</label>
                                    <div class="col-lg-10">
                                        <div class="task-form-inline">
                                            <div class="tfi-field tfi-password">
                                                <input name="phonePass" class="form-control" type="text" placeholder="Mật khẩu (nếu có)" value="<?php echo $task->phonePass; ?>"/>
                                            </div>
                                            <label class="tfi-label">Imei/Serial</label>
                                            <div class="tfi-field">
                                                <input name="phoneImei" class="form-control" type="text" placeholder="Imei/Serial" value="<?php echo $task->phoneImei; ?>"/>
                                            </div>
                                            <label class="tfi-label">Phụ kiện, Sim</label>
                                            <div class="tfi-field">
                                                <input name="phoneSim" class="form-control" type="text" placeholder="Sim, thẻ nhớ, ốp lưng, bộ sạc, cáp..." value="<?php echo $task->phoneSim; ?>"/>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="pass1" class="control-label col-lg-2">Đặc điểm</label>
                                    <div class="col-lg-10">
                                        <input name="features" id="taskFeatures" class="form-control" type="text" placeholder="Không kiểm tra được chức năng, đã từng sửa ở cửa hàng khác, máy trầy, cấn móp, hư chức năng..." value="<?php echo htmlspecialchars((string) $task->features, ENT_QUOTES, 'UTF-8'); ?>"/>
                                        <?php foreach (taskFeatureOptions() as $featureOption) {
                                            $escFeature = htmlspecialchars($featureOption, ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <label class="checkbox-inline feature-flag">
                                            <input type="checkbox" name="featureFlags[]" value="<?php echo $escFeature; ?>" <?php echo taskHasFeature($task->features, $featureOption) ? 'checked=""' : ''; ?>> <?php echo $escFeature; ?>
                                        </label>
                                        <?php } ?>
                                    </div>
                                </div>
                                <div class="task-section-space"></div>
                                <div class="form-group">
                                    <label for="pass1" class="control-label col-lg-2">Tình trạng</label>
                                    <div class="col-lg-10">
                                        <div class="task-form-inline">
                                            <div class="tfi-field tfi-device">
                                                <input name="phoneStatus" id="taskPhoneStatus" class="form-control" type="text" placeholder="Tình trạng" value="<?php echo $task->phoneStatus; ?>"/>
                                            </div>
                                            <label class="tfi-label">Hạng mục sửa</label>
                                            <div class="tfi-field tfi-category">
                                                <?php $this->load->view('customer/task/category_select', array('selectName' => 'repairCategoryId', 'items' => $repairs, 'selected' => isset($task->repairCategoryId) ? $task->repairCategoryId : 0)); ?>
                                            </div>
                                        </div>
                                        <span style="color: red; font-size: 13px; font-weight: bold;">(Máy treo logo, treo phần mềm... Tư vấn trước: "CÓ THỂ" không trả lại được tình trạng ban đầu.)</span>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="pass1" class="control-label col-lg-2">Ghi chú</label>
                                    <div class="col-lg-10">
                                        <textarea class="form-control" name="notePrivate"><?php echo $task->notePrivate; ?></textarea>
                                    </div>
                                </div>
                                <div class="form-group task-flags-group">
                                    <label class="control-label col-lg-2"></label>
                                    <div class="col-lg-10">
                                        <label class="checkbox-inline no-padding-left">
                                            <input class="uniform" type="checkbox" name="phieu" value="1" <?php echo $task->phieu == 1 ? 'checked=""' : ''; ?>><span style="color:red; font-weight: bold;">Không phiếu</span>
                                        </label>
                                        <label class="checkbox-inline no-padding-left">
                                            <input class="uniform" type="checkbox" name="khachMuonMay" value="1" <?php echo $task->khachMuonMay == 1 ? 'checked=""' : ''; ?>><span style="color:red; font-weight: bold;">Khách mượn máy cửa hàng</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="pass1" class="control-label col-lg-2">Báo giá</label>
                                    <div class="col-lg-10">
                                        <?php
                                            // Chỉ nhập số (số âm: cửa hàng chi tiền mua máy/xác). data-original: chữ cũ của phiếu trước đây, giữ nguyên nếu không sửa
                                            $phonePriceValue = preg_match('/^-?\d+$/', (string) $task->phonePrice) ? number_format($task->phonePrice) : $task->phonePrice;
                                        ?>
                                        <div class="task-price-schedule-row">
                                            <div class="tfi-field tfi-price-wrap">
                                                <input name="phonePrice" class="form-control price-input" type="text" inputmode="numeric" data-allow-negative="1" data-original="<?php echo htmlspecialchars((string) $phonePriceValue, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Báo giá" value="<?php echo $phonePriceValue; ?>"/>
                                                <span class="task-price-hint">(Nếu máy kiểm tra, báo giá thì để trống ô này)</span>
                                            </div>
                                            <div class="tfi-appointment-wrap">
                                                <label class="tfi-label" for="datetimepicker4">Thời gian hẹn khách</label>
                                                <div class="input-group date task-time-picker" id="datetimepicker4">
                                                    <input type="text" class="form-control" value="<?php echo $task->warrantyPeriodEnd != '' ? formatTimeInForm2($task->warrantyPeriodEnd) : date('g:i A', time()); ?>" name="warrantyPeriodTimeEnd">
                                                    <span class="input-group-addon">
                                                        <span class="glyphicon glyphicon-time"></span>
                                                    </span>
                                                </div>
                                                <div class="input-group input-append date task-date-picker" id="dp3" data-date="<?php echo date('Y-m-d', time()) ?>" data-date-format="yyyy-mm-dd">
                                                    <input class="form-control" type="text" value="<?php echo $task->warrantyPeriodEnd != '' ? formatTimeInForm($task->warrantyPeriodEnd) : date('Y-m-d', time()); ?>" name="warrantyPeriodEnd">
                                                    <span class="input-group-addon add-on"><i class="fa fa-calendar"></i></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="task-section-space"></div>
                                <div class="form-group">
                                    <label class="control-label col-lg-2"><span style="color: red;">Cập nhật</span></label>
                                    <div class="col-lg-10">
                                        <input name="updateNote" class="form-control" type="text" placeholder="Đã báo khách lỗi trên main, hư CPU..." value="<?php echo isset($task->updateNote) ? htmlspecialchars($task->updateNote, ENT_QUOTES, 'UTF-8') : ''; ?>"/>
                                        <?php $selectedUpdateFlags = taskUpdateFlags($task); ?>
                                        <?php foreach (taskUpdateFlagOptions() as $flagCode => $flagLabel) { ?>
                                        <label class="checkbox-inline update-flag">
                                            <input type="checkbox" name="updateFlags[]" value="<?php echo $flagCode; ?>" <?php echo in_array($flagCode, $selectedUpdateFlags) ? 'checked=""' : ''; ?>> <?php echo $flagLabel; ?>
                                        </label>
                                        <?php } ?>
                                    </div>
                                </div>
                                <div class="form-group dat-linh-kien">
                                    <label class="control-label col-lg-2">Đặt linh kiện mới</label>
                                    <div class="col-lg-10">
                                        <div class="accessories-layout">
                                            <div class="accessories-radios">
                                                <div class="checkbox no-padding-left">
                                                    <label><input class="uniform" type="radio" name="useAccessories" value="1" <?php echo $task->useAccessories == 1 ? 'checked=""' : ''; ?>>&nbsp; Có</label>
                                                </div>
                                                <div class="checkbox no-padding-left">
                                                    <label><input class="uniform" type="radio" name="useAccessories" value="0" <?php echo $task->useAccessories == 0 ? 'checked=""' : ''; ?>>&nbsp; Không</label>
                                                </div>
                                                <div class="checkbox no-padding-left">
                                                    <label><input class="uniform" type="radio" name="useAccessories" value="2" <?php echo $task->useAccessories == 2 ? 'checked=""' : ''; ?>>&nbsp; Đã đặt hàng</label>
                                                </div>
                                            </div>
                                            <div class="accessories-suppliers">
                                                <div class="supplier-row">
                                                    <span class="supplier-label">NCC 1</span>
                                                    <?php $renderSupplierSelect('manufactory', $task->manufactory, '-- Chọn NCC 1 --'); ?>
                                                    <span class="supplier-price-label">Giá LK 1</span>
                                                    <input class="form-control price-input" type="text" name="accessoryPrice" value="<?php echo !empty($task->accessoryPrice) ? number_format($task->accessoryPrice) : ''; ?>" placeholder="Tổng giá LK và phí ship">
                                                </div>
                                                <div class="supplier-row supplier2-row">
                                                    <span class="supplier-label">NCC 2</span>
                                                    <?php $renderSupplierSelect('manufactory2', isset($task->manufactory2) ? $task->manufactory2 : '', '-- Chọn NCC 2 --'); ?>
                                                    <span class="supplier-price-label">Giá LK 2</span>
                                                    <input class="form-control price-input" type="text" name="accessoryPrice2" value="<?php echo !empty($task->accessoryPrice2) ? number_format($task->accessoryPrice2) : ''; ?>" placeholder="Tổng giá LK và phí ship">
                                                </div>
                                            </div>
                                            <div class="accessories-warehouse">
                                                <span class="warehouse-label">Linh kiện trong kho</span>
                                                <select id="invCategorySelect" class="form-control">
                                                    <option value="0">Chọn danh mục LK</option>
                                                    <?php foreach ($invCategoriesList as $cat): ?>
                                                    <option value="<?php echo (int) $cat->id; ?>" <?php echo $curInvCatId === (int) $cat->id ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat->name, ENT_QUOTES, 'UTF-8'); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <span class="warehouse-sep">-</span>
                                                <select name="inventoryId" id="invItemSelect" class="chzn-select form-control">
                                                    <option value="0">- Chọn linh kiện -</option>
                                                    <?php $renderInvOptions($curInvId, 1); ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="pass1" class="control-label col-lg-2"><span style="color: red;">Hướng xử lý (nội bộ)</span></label>
                                    <div class="col-lg-10">
                                        <textarea class="form-control" name="note"><?php echo $task->note; ?></textarea>
                                    </div>
                                </div>
                                <div class="task-section-space"></div>
                                <div class="form-group">
                                    <label class="control-label col-lg-2">Tình trạng kỹ thuật</label>
                                    <div class="col-lg-10">
                                        <div class="checkbox">
                                            <label><input class="uniform" type="radio" name="technicalFinish" value="0" <?php echo $task->technicalFinish == 0 ? 'checked=""' : ''; ?>>&nbsp; Chưa sửa xong</label>
                                        </div>
                                        <div class="checkbox">
                                            <label><input class="uniform" type="radio" name="technicalFinish" value="1" <?php echo $task->technicalFinish == 1 ? 'checked=""' : ''; ?>>&nbsp; Đã sửa xong</label>
                                        </div>
                                        <div class="checkbox">
                                            <label><input class="uniform" type="radio" name="technicalFinish" value="2" <?php echo $task->technicalFinish == 2 ? 'checked=""' : ''; ?>>&nbsp; Không sửa được</label>
                                        </div>
                                        <div class="checkbox">
                                            <label><input class="uniform" type="radio" name="technicalFinish" value="3" <?php echo $task->technicalFinish == 3 ? 'checked=""' : ''; ?>>&nbsp; Tư vấn không sửa</label>
                                        </div>
                                        <div class="checkbox">
                                            <label><input class="uniform" type="radio" name="technicalFinish" value="4" <?php echo $task->technicalFinish == 4 ? 'checked=""' : ''; ?>>&nbsp; Không có linh kiện</label>
                                        </div>
                                        <div class="checkbox">
                                            <label><input class="uniform" type="radio" name="technicalFinish" value="5" <?php echo $task->technicalFinish == 5 ? 'checked=""' : ''; ?>>&nbsp; Khách đổi ý, không sửa</label>
                                        </div>
                                        <div class="checkbox">
                                            <label><input class="uniform" type="radio" name="technicalFinish" value="6" <?php echo $task->technicalFinish == 6 ? 'checked=""' : ''; ?>>&nbsp; Sửa hỗ trợ, không tính phí</label>
                                        </div>
                                        <div class="checkbox">
                                            <label><input class="uniform" type="radio" name="technicalFinish" value="7" <?php echo $task->technicalFinish == 7 ? 'checked=""' : ''; ?>>&nbsp; Bảo hành, không mất phí</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="control-label col-lg-2">Gọi Khách hàng đến lấy máy</label>
                                    <div class="col-lg-10">
                                        <div class="checkbox">
                                            <label><input class="uniform" type="radio" name="notificationCustomer" value="1" <?php echo $task->notificationCustomer == 1 ? 'checked=""' : ''; ?>>&nbsp; Đã gọi</label>
                                        </div>
                                        <div class="checkbox">
                                            <label><input class="uniform" type="radio" name="notificationCustomer" value="0" <?php echo $task->notificationCustomer == 0 ? 'checked=""' : ''; ?>>&nbsp; Chưa gọi</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="control-label col-lg-2">Khách hàng đã lấy máy </br><span style="color: red; font-size: 13px;">(Nhập thời gian bảo hành nếu có)</span></label>
                                    <div class="col-lg-10">
                                        <div class="checkbox">
                                            <label><input class="uniform" type="radio" name="taskStatus" value="1" <?php echo $task->taskStatus == 1 ? 'checked=""' : ''; ?>>&nbsp; Đã giao máy</label>
                                        </div>
                                        <div class="checkbox">
                                            <label><input class="uniform" type="radio" name="taskStatus" value="0" <?php echo $task->taskStatus == 0 ? 'checked=""' : ''; ?>>&nbsp; Chưa giao máy</label>
                                        </div>
                                        <!-- Hình thức thanh toán: chọn 1, bấm lại để bỏ chọn. Bắt buộc khi Đã giao máy (trừ 4 tình trạng không sửa) -->
                                        <input type="hidden" name="paymentMethod" value="">
                                        <div class="payment-methods">
                                            <?php foreach (taskPaymentOptions() as $paymentCode => $paymentLabel) { ?>
                                            <label class="checkbox-inline">
                                                <input class="radio-uncheckable" type="radio" name="paymentMethod" value="<?php echo $paymentCode; ?>" <?php echo isset($task->paymentMethod) && $task->paymentMethod == $paymentCode ? 'checked=""' : ''; ?>> <?php echo $paymentLabel; ?>
                                            </label>
                                            <?php } ?>
                                        </div>
                                    </div>
                                </div>
                                </div><!-- /.task-repair-fields -->
                                <div class="form-group">
                                    <label for="pass1" class="control-label col-lg-2">Thời gian bảo hành (Ngày)</label>
                                    <div class="col-lg-10">
                                        <div class="task-warranty-save-row">
                                            <input name="timeWarranty" class="form-control task-warranty-input" type="text" placeholder="Thời gian bảo hành (Ngày)" value="<?php echo $task->timeWarranty ? $task->timeWarranty : ''; // 0 (chưa nhập) hiện ô trống, khi lưu vẫn là 0 ?>"/>
                                            <button type="submit" class="btn btn-task-save" name="save">Lưu</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <!-- /.row -->
        </div>
        <!-- /.inner -->
    </div>
    <!-- /.outer -->
</div>

<div id="confirmDialog" title="Xác nhận">
    <p><b>96% máy sửa chữa</b> đều có thời gian bảo hành. Bạn đã nhập thời gian bảo hành chưa?</p>
</div>
<script>
// Tự đoán Thương hiệu (từ Tên thiết bị) và Hạng mục sửa (từ Tình trạng, không ra thì Hướng xử lý).
// Chỉ tự chọn khi ô đang trống hoặc đang là giá trị tự đoán; nhân viên chọn tay thì giữ nguyên.
// Cách đoán giống hệt Task_category_model::guess() (PHP).
(function () {
    var data = <?php echo json_encode($categoryGuess); ?>;
    var brands, repairs, verbRe;
    function escapeRe(s) { return s.replace(/[.*+?^${}()|[\]\\\/]/g, '\\$&'); }
    function compile(list) {
        return list.map(function (item) {
            return {
                id: item.id,
                patterns: item.keywords.map(function (kw) {
                    return { re: new RegExp('(?<![\\p{L}\\p{N}])' + escapeRe(kw) + '(?!\\p{L})', 'gu'), len: kw.length };
                })
            };
        });
    }
    try {
        brands = compile(data.brand);
        repairs = compile(data.repair);
        verbRe = new RegExp('(?:^|[^\\p{L}\\p{N}])(?:thay|sửa|fix|repair|replace)\\s+$', 'u');
    } catch (e) {
        return; // trình duyệt quá cũ: bỏ qua, server vẫn tự đoán khi lưu
    }
    function normalize(t) { return (t || '').toLowerCase().replace(/\s+/g, ' ').trim(); }
    function better(c, cur) {
        if (!cur) return true;
        if (c.pos !== cur.pos) return c.pos < cur.pos;
        return c.len > cur.len;
    }
    function guess(items, text, preferAfterVerb) {
        text = normalize(text);
        if (!text) return 0;
        var best = null, anchored = null;
        items.forEach(function (item) {
            item.patterns.forEach(function (p) {
                var m;
                p.re.lastIndex = 0;
                while ((m = p.re.exec(text)) !== null) {
                    var c = { id: item.id, pos: m.index, len: p.len };
                    if (better(c, best)) best = c;
                    if (preferAfterVerb && verbRe.test(text.slice(0, m.index)) && better(c, anchored)) anchored = c;
                    if (m[0] === '') p.re.lastIndex++;
                }
            });
        });
        return anchored ? anchored.id : (best ? best.id : 0);
    }

    var form = document.getElementById('taskForm');
    var phoneType = document.getElementById('taskPhoneType');
    var phoneStatus = document.getElementById('taskPhoneStatus');
    var note = form.querySelector('[name="note"]');
    var brandSelect = document.getElementById('brandId');
    var repairSelect = document.getElementById('repairCategoryId');

    function isLaptop() {
        var r = form.querySelector('input[name="phoneTypeCategory"][value="1"]');
        return r && r.checked;
    }
    function apply(select, id) {
        if (select.getAttribute('data-auto') !== '1') return;
        select.value = select.querySelector('option[value="' + id + '"]') ? String(id) : '0';
        select.classList.toggle('is-guess', select.value !== '0');
    }
    function updateBrand() { apply(brandSelect, guess(brands, (isLaptop() ? 'laptop ' : '') + phoneType.value, false)); }
    function updateRepair() {
        var id = guess(repairs, phoneStatus.value, true);
        apply(repairSelect, id || guess(repairs, note ? note.value : '', true));
    }
    [brandSelect, repairSelect].forEach(function (select) {
        select.addEventListener('change', function () {
            // Chọn tay: giữ nguyên. Chọn lại "-- Chọn --": cho tự đoán tiếp
            select.setAttribute('data-auto', select.value === '0' ? '1' : '0');
            select.classList.remove('is-guess');
        });
    });
    phoneType.addEventListener('input', updateBrand);
    form.querySelectorAll('input[name="phoneTypeCategory"]').forEach(function (r) { r.addEventListener('change', updateBrand); r.addEventListener('click', function () { setTimeout(updateBrand, 0); }); });
    phoneStatus.addEventListener('input', updateRepair);
    if (note) note.addEventListener('input', updateRepair);
    updateBrand();
    updateRepair();
})();
</script>
