<?php
    $h = function ($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); };
    // Link giữ kỳ đang xem (tháng hoặc cả năm) + cửa hàng
    $isYear = ($period == 'year');
    $statsUrl = function ($params = array()) use ($month, $year, $isYear, $shop) {
        $base = $isYear ? array('year' => $year) : array('month' => $month);
        if (isset($params['month'])) unset($base['year']);
        if (isset($params['year'])) unset($base['month']);
        $query = array_merge($base, array('shop' => $shop), $params);
        $query = array_filter($query, function ($v) { return $v !== '' && $v !== null; });
        return base_url('tasks/statistics') . '?' . http_build_query($query);
    };
    $money = function ($value) { return number_format((float) $value); };
    $percent = function ($value, $total) { return $total > 0 ? round($value * 100 / $total, 1) . '%' : '-'; };
    $shops = array('' => 'Tất cả cửa hàng', 1 => 'Vũng Tàu', 2 => 'Long Sơn');
    $monthLabel = substr($month, 5, 2) . '/' . substr($month, 0, 4);
    $periodLabel = $isYear ? 'năm ' . $year : 'tháng ' . $monthLabel;
    $profit = function ($row) { return $row['revenue'] - $row['accessory']; };
    // Ô chọn phân loại lưu ngay (giống trang Phân loại tay)
    $select = function ($column, $items, $selected, $taskId) use ($h) {
        $html = '<select class="form-control input-sm uc-select' . ($selected ? '' : ' uc-empty') . '" data-id="' . (int) $taskId . '" data-column="' . $column . '">';
        $html .= '<option value="0">-- Chọn --</option>';
        foreach ($items as $item) {
            if (!$item->active && $item->id != $selected) continue; // mục đã ẩn chỉ hiện khi phiếu đang chọn nó
            $html .= '<option value="' . $item->id . '"' . ($item->id == $selected ? ' selected' : '') . '>' . $h($item->name) . '</option>';
        }
        return $html . '</select>';
    };
?>
<div id="content" class="statistics-page">
    <div class="outer">
        <div class="inner bg-light lter">
            <div class="row">
                <div class="col-lg-12">
                    <div class="box">
                        <header>
                            <div class="icons"><i class="fa fa-bar-chart-o"></i></div>
                            <h5>Thống kê <?php echo $periodLabel; ?> · <?php echo $shops[$shop]; ?></h5>
                        </header>
                        <div class="body">
                            <form class="stats-filter" method="get" action="<?php echo base_url('tasks/statistics'); ?>">
                                <?php if ($isYear): ?>
                                <a class="btn btn-default btn-sm" href="<?php echo $statsUrl(array('year' => $prevPeriod)); ?>">&laquo; Năm trước</a>
                                <span class="stats-year-label">Cả năm <?php echo $year; ?></span>
                                <a class="btn btn-default btn-sm" href="<?php echo $statsUrl(array('year' => $nextPeriod)); ?>">Năm sau &raquo;</a>
                                <a class="btn btn-link btn-sm" href="<?php echo $statsUrl(array('month' => $month)); ?>">Xem theo tháng</a>
                                <?php else: ?>
                                <a class="btn btn-default btn-sm" href="<?php echo $statsUrl(array('month' => $prevMonth)); ?>">&laquo; Tháng trước</a>
                                <?php endif; ?>
                                <?php if ($isYear): ?>
                                <input type="hidden" name="year" value="<?php echo $year; ?>">
                                <?php else: ?>
                                <input type="month" name="month" class="form-control input-sm" value="<?php echo $month; ?>">
                                <?php endif; ?>
                                <select name="shop" class="form-control input-sm">
                                    <?php foreach ($shops as $value => $label): ?>
                                    <option value="<?php echo $value; ?>" <?php echo (string) $value === (string) $shop ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Xem</button>
                                <?php if (!$isYear): ?>
                                <a class="btn btn-default btn-sm" href="<?php echo $statsUrl(array('month' => $nextMonth)); ?>">Tháng sau &raquo;</a>
                                <a class="btn btn-default btn-sm" href="<?php echo $statsUrl(array('year' => substr($month, 0, 4))); ?>">Xem cả năm <?php echo substr($month, 0, 4); ?></a>
                                <?php endif; ?>
                                <span class="stats-note">Tính theo ngày giao máy, giống trang Doanh thu theo ngày.</span>
                            </form>

                            <div class="stats-summary">
                                <div class="stats-card"><span>Khách hàng mới</span><b><?php echo $money(isset($newCustomersCount) ? $newCustomersCount : 0); ?></b></div>
                                <div class="stats-card"><span>Máy đã giao</span><b><?php echo $money($summary['total']); ?></b></div>
                                <div class="stats-card"><span>Doanh thu</span><b><?php echo $money($summary['revenue']); ?></b></div>
                                <?php $totalProfitSummary = $profit($summary); ?>
                                <div class="stats-card stats-card-profit"><span>Lợi nhuận <small>(doanh thu − linh kiện <?php echo $money($summary['accessory']); ?>)</small></span><b><?php echo $money($totalProfitSummary); ?><?php if ($summary['revenue'] > 0): ?> - <?php echo $percent($totalProfitSummary, $summary['revenue']); ?><?php endif; ?></b></div>
                                <div class="stats-card stats-card-transfer"><span>Chuyển khoản</span><b><?php echo $money($summary['transferRevenue']); ?></b></div>
                                <div class="stats-card stats-card-cash"><span>Tiền mặt</span><b><?php echo $money($summary['cashRevenue']); ?></b></div>
                                <div class="stats-card"><span>Không sửa / Khách đổi ý</span><b><?php echo $money($summary['noRepair']); ?></b></div>
                                <?php
                                    $unBrand = isset($byBrand[0]) ? $byBrand[0]['total'] : 0;
                                    $unRepair = isset($byRepair[0]) ? $byRepair[0]['total'] : 0;
                                ?>
                                <div class="stats-card<?php echo ($unBrand || $unRepair) ? ' stats-card-warn' : ''; ?>">
                                    <span>Chưa phân loại (thương hiệu / hạng mục)</span>
                                    <b><?php echo $unBrand . ' / ' . $unRepair; ?></b>
                                    <a class="stats-card-link" href="<?php echo base_url('tasks/unclassified'); ?>">Phân loại tay &raquo;</a>
                                </div>
                            </div>

                            <?php if ($summary['total'] == 0): ?>
                                <p class="center stats-empty">Không có máy nào giao trong <?php echo $periodLabel; ?>.</p>
                            <?php else: ?>
                            <div class="row">
                                <div class="col-lg-6">
                                    <h4 class="stats-title">Theo tình trạng kỹ thuật</h4>
                                    <table class="table table-bordered table-condensed table-striped table-hover table-data stats-table">
                                        <thead>
                                            <tr>
                                                <th>Tình trạng kỹ thuật</th>
                                                <th class="num">Số máy</th>
                                                <th class="num">% số máy</th>
                                                <th class="num">Doanh thu</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($byTechnical as $t => $row): ?>
                                            <tr class="<?php echo ($detailTechnical === $t) ? 'stats-active' : ''; ?>">
                                                <td><a href="<?php echo $statsUrl(array('tech' => $t)); ?>#chi-tiet"><?php echo $h(isset($technicalNames[$t]) ? $technicalNames[$t] : 'Khác (' . $t . ')'); ?></a></td>
                                                <td class="num"><b><?php echo $money($row['total']); ?></b></td>
                                                <td class="num"><?php echo $percent($row['total'], $summary['total']); ?></td>
                                                <td class="num"><?php echo $money($row['revenue']); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <tr class="stats-total">
                                                <td>Tổng</td>
                                                <td class="num"><?php echo $money($summary['total']); ?></td>
                                                <td class="num">100%</td>
                                                <td class="num"><?php echo $money($summary['revenue']); ?></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <?php
                                $noRepairStatusesMap = taskNoRepairStatuses();
                                $renderDetailTable = function ($tasks, $showCode) use ($h, $money, $select, $brands, $repairs, $noRepairStatusesMap) {
                                    $rowAccPrice = function ($t) {
                                        if (isset($t->supplierAccessoryPrice)) {
                                            return (float) $t->supplierAccessoryPrice;
                                        }
                                        return (float) $t->accessoryPrice
                                            + (float) (isset($t->accessoryPrice2) ? $t->accessoryPrice2 : 0)
                                            + (float) (isset($t->inventoryPrice) ? $t->inventoryPrice : 0);
                                    };
                                    $isNoRepairTask = function ($t) use ($noRepairStatusesMap) {
                                        return isset($noRepairStatusesMap[(int) $t->technicalFinish]);
                                    };
                                    $sumAccessory = 0;
                                    foreach ($tasks as $t) {
                                        if (!$isNoRepairTask($t)) {
                                            $sumAccessory += $rowAccPrice($t);
                                        }
                                    }
                            ?>
                            <table class="table table-bordered table-condensed table-striped table-hover table-data stats-detail-table">
                                <thead>
                                    <tr>
                                        <th>Ngày giao</th>
                                        <?php if ($showCode): ?><th>Mã số</th><?php endif; ?>
                                        <th>Tên thiết bị</th>
                                        <th>Tình trạng</th>
                                        <th>Thương hiệu</th>
                                        <th>Hạng mục</th>
                                        <th class="num">Báo giá</th>
                                        <th class="num">Linh kiện</th>
                                        <th>Cửa hàng</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tasks as $row): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($row->timeClosedTask)); ?></td>
                                        <?php if ($showCode): ?><td><?php echo $h('...' . substr($row->code, strlen($row->code) - 5)); ?></td><?php endif; ?>
                                        <td><?php echo $h($row->phoneType); ?></td>
                                        <td><?php echo $h($row->phoneStatus); ?></td>
                                        <td><?php echo $select('brandId', $brands, $row->brandId, $row->id); ?></td>
                                        <td><?php echo $select('repairCategoryId', $repairs, $row->repairCategoryId, $row->id); ?></td>
                                        <td class="num"><?php echo taskNoRepairLabel($row->technicalFinish) != '' ? '<span style="color:red;">' . taskNoRepairLabel($row->technicalFinish) . '</span>' : (is_numeric($row->phonePrice) ? number_format($row->phonePrice) : $h($row->phonePrice)); ?></td>
                                        <?php $accVal = $rowAccPrice($row); $excludedAcc = $isNoRepairTask($row); ?>
                                        <td class="num<?php echo ($excludedAcc && $accVal > 0) ? ' stats-acc-excluded' : ''; ?>">
                                            <?php if ($excludedAcc && $accVal > 0): ?>
                                                <del><?php echo $money($accVal); ?></del>
                                            <?php else: ?>
                                                <b><?php echo $money($accVal); ?></b>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $row->shop == 2 ? 'Long Sơn' : 'Vũng Tàu'; ?></td>
                                        <td><a href="<?php echo base_url('tasks/edit/' . $row->id); ?>" target="_blank">Sửa phiếu</a> <span class="uc-status"></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (!empty($tasks)): ?>
                                    <tr class="stats-total">
                                        <td colspan="<?php echo $showCode ? 7 : 6; ?>">Tổng (<?php echo count($tasks); ?> máy)</td>
                                        <td class="num"><?php echo $money($sumAccessory); ?></td>
                                        <td colspan="2"></td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                            <?php }; ?>
                            <div class="row stats-supplier-row" id="nha-cung-cap">
                                <div class="col-lg-4">
                                    <h4 class="stats-title">Nhà cung cấp linh kiện</h4>
                                    <table class="table table-bordered table-condensed table-striped table-hover table-data stats-table">
                                        <thead>
                                            <tr>
                                                <th>Nhà cung cấp</th>
                                                <th class="num">Số máy</th>
                                                <th class="num">Tổng chi phí linh kiện</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($bySupplier)): ?>
                                            <tr>
                                                <td colspan="3" class="center">Chưa có dữ liệu nhà cung cấp linh kiện.</td>
                                            </tr>
                                            <?php else: ?>
                                            <?php foreach ($bySupplier as $sid => $row): ?>
                                            <tr class="<?php echo ($detailSupplier === $sid) ? 'stats-active' : ''; ?>">
                                                <td><a href="<?php echo $statsUrl(array('supplier' => $sid)); ?>#nha-cung-cap"><?php echo $h(isset($supplierNames[$sid]) ? $supplierNames[$sid] : 'Khác'); ?></a></td>
                                                <td class="num"><b><?php echo $money($row['total']); ?></b></td>
                                                <td class="num"><?php echo $money($row['accessory']); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <tr class="stats-total">
                                                <td>Tổng</td>
                                                <td class="num"><?php echo $money($supplierSummary['total']); ?></td>
                                                <td class="num"><?php echo $money($supplierSummary['accessory']); ?></td>
                                            </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="col-lg-8">
                                    <?php if ($detailSupplier !== null && $detailTasks !== null): ?>
                                    <h4 class="stats-title" id="chi-tiet">
                                        Danh sách phiếu: NCC: <?php echo $h(isset($supplierNames[$detailSupplier]) ? $supplierNames[$detailSupplier] : 'Khác'); ?> (<?php echo count($detailTasks); ?> máy)
                                        <a class="stats-close" href="<?php echo $statsUrl(); ?>#nha-cung-cap">Đóng</a>
                                    </h4>
                                    <?php $renderDetailTable($detailTasks, false); ?>
                                    <?php else: ?>
                                    <div class="stats-supplier-hint">Bấm vào tên một nhà cung cấp bên trái để xem danh sách phiếu và giá linh kiện đối chiếu.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="row stats-supplier-row" id="kho-linh-kien">
                                <div class="col-lg-4">
                                    <h4 class="stats-title">Kho linh kiện / Phụ kiện <a class="stats-card-link" href="<?php echo base_url('tasks/inventory'); ?>" style="font-size:12px;font-weight:normal;float:right;">Quản lý kho &raquo;</a></h4>
                                    <table class="table table-bordered table-condensed table-striped table-hover table-data stats-table">
                                        <thead>
                                            <tr>
                                                <th>Loại linh kiện/Phụ kiện</th>
                                                <th class="num">Số lượng</th>
                                                <th class="num">Tổng chi phí linh kiện</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($byInventory)): ?>
                                            <tr>
                                                <td colspan="3" class="center">Chưa có dữ liệu kho.</td>
                                            </tr>
                                            <?php else: ?>
                                            <?php foreach ($byInventory as $cid => $row): ?>
                                            <tr class="<?php echo ($detailInvCat === $cid) ? 'stats-active' : ''; ?>">
                                                <td><a href="<?php echo $statsUrl(array('invCat' => $cid)); ?>#kho-linh-kien"><?php echo $h(isset($invCategoryNames[$cid]) ? $invCategoryNames[$cid] : 'Khác'); ?></a></td>
                                                <td class="num"><b><?php echo $money($row['totalQty']); ?></b></td>
                                                <td class="num"><?php echo $money($row['totalValue']); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <tr class="stats-total">
                                                <td>Tổng</td>
                                                <td class="num"><?php echo $money($inventorySummary['totalQty']); ?></td>
                                                <td class="num"><?php echo $money($inventorySummary['totalValue']); ?></td>
                                            </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="col-lg-8">
                                    <?php if ($detailInvCat !== null && $detailInvItems !== null): ?>
                                    <h4 class="stats-title">
                                        Danh sách: <?php echo $h(isset($invCategoryNames[$detailInvCat]) ? $invCategoryNames[$detailInvCat] : 'Khác'); ?>
                                        <a class="stats-close" href="<?php echo $statsUrl(); ?>#kho-linh-kien">Đóng</a>
                                    </h4>
                                    <table class="table table-bordered table-condensed table-striped table-hover table-data stats-detail-table">
                                        <thead>
                                            <tr>
                                                <th>Tên thiết bị</th>
                                                <th class="num">Số lượng</th>
                                                <th class="num">Giá linh kiện</th>
                                                <th class="num">Tổng cộng</th>
                                                <th>Cửa hàng</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($detailInvItems)): ?>
                                            <tr><td colspan="5" class="center">Không có mặt hàng nào trong mục này.</td></tr>
                                            <?php else: ?>
                                            <?php
                                                $invDetailQty = 0;
                                                $invDetailVal = 0;
                                                foreach ($detailInvItems as $it):
                                                    $invDetailQty += (int) $it->quantity;
                                                    $invDetailVal += (float) $it->totalValue;
                                            ?>
                                            <tr>
                                                <td><?php echo $h($it->name); ?></td>
                                                <td class="num"><b><?php echo $money($it->quantity); ?></b></td>
                                                <td class="num"><?php echo $money($it->importPrice); ?></td>
                                                <td class="num"><?php echo $money($it->totalValue); ?></td>
                                                <td><?php echo $it->shop == 2 ? 'Long Sơn' : 'Vũng Tàu'; ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <tr class="stats-total">
                                                <td>Tổng cộng</td>
                                                <td class="num"><?php echo $money($invDetailQty); ?></td>
                                                <td></td>
                                                <td class="num"><?php echo $money($invDetailVal); ?></td>
                                                <td></td>
                                            </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                    <?php else: ?>
                                    <div class="stats-supplier-hint">Bấm vào một loại linh kiện / phụ kiện bên trái để xem chi tiết số lượng và giá trị tồn kho.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="row">
                                <?php
                                    $totalProfit = $profit($summary);
                                    foreach (array(
                                        array('Theo thương hiệu', 'Thương hiệu', $byBrand, $brandNames, 'brand'),
                                        array('Theo hạng mục sửa', 'Hạng mục', $byRepair, $repairNames, 'cat'),
                                    ) as $block): list($title, $column, $list, $names, $param) = $block;
                                ?>
                                <div class="col-lg-6">
                                    <h4 class="stats-title"><?php echo $title; ?></h4>
                                    <div class="table-responsive">
                                    <table class="table table-bordered table-condensed table-striped table-hover table-data stats-table">
                                        <thead>
                                            <tr>
                                                <th><?php echo $column; ?></th>
                                                <th class="num">Số máy</th>
                                                <th class="num">Doanh thu</th>
                                                <th class="num">% doanh thu</th>
                                                <th class="num stats-accessory">Linh kiện</th>
                                                <th class="num stats-profit">Lợi nhuận</th>
                                                <th class="num stats-profit">% lợi nhuận</th>
                                                <th class="num">Không sửa</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($list as $id => $row): $rowProfit = $profit($row); ?>
                                            <tr class="<?php echo $id == 0 ? 'stats-unclassified' : ''; ?>">
                                                <td><a href="<?php echo $statsUrl(array($param => $id)); ?>#chi-tiet"><?php echo $h($names[$id]); ?></a></td>
                                                <td class="num"><b><?php echo $money($row['total']); ?></b></td>
                                                <td class="num"><?php echo $money($row['revenue']); ?></td>
                                                <td class="num"><?php echo $percent($row['revenue'], $summary['revenue']); ?></td>
                                                <td class="num stats-accessory"><?php echo $row['accessory'] ? $money($row['accessory']) : ''; ?></td>
                                                <td class="num stats-profit"><?php echo $money($rowProfit); ?></td>
                                                <td class="num stats-profit"><?php echo $totalProfit != 0 ? $percent($rowProfit, $totalProfit) : '-'; ?></td>
                                                <td class="num"><?php echo $row['noRepair'] ? $money($row['noRepair']) : ''; ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <tr class="stats-total">
                                                <td>Tổng</td>
                                                <td class="num"><?php echo $money($summary['total']); ?></td>
                                                <td class="num"><?php echo $money($summary['revenue']); ?></td>
                                                <td class="num">100%</td>
                                                <td class="num stats-accessory"><?php echo $money($summary['accessory']); ?></td>
                                                <td class="num stats-profit"><?php echo $money($totalProfit); ?></td>
                                                <td class="num stats-profit"><?php echo $totalProfit != 0 ? '100%' : '-'; ?></td>
                                                <td class="num"><?php echo $money($summary['noRepair']); ?></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <h4 class="stats-title">Thương hiệu × Hạng mục <small>(số máy, dòng dưới là doanh thu; bấm vào số để xem danh sách phiếu)</small></h4>
                            <div class="table-responsive">
                                <table class="table table-bordered table-condensed table-data stats-matrix">
                                    <thead>
                                        <tr>
                                            <th>Thương hiệu</th>
                                            <?php foreach ($byRepair as $repairId => $repairRow): ?>
                                            <th class="num"><?php echo $h($repairNames[$repairId]); ?></th>
                                            <?php endforeach; ?>
                                            <th class="num">Tổng</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($byBrand as $brandId => $brandRow): ?>
                                        <tr>
                                            <td class="stats-row-name"><?php echo $h($brandNames[$brandId]); ?></td>
                                            <?php foreach ($byRepair as $repairId => $repairRow): ?>
                                                <?php $cell = isset($matrix[$brandId][$repairId]) ? $matrix[$brandId][$repairId] : null; ?>
                                                <td class="num<?php echo ($detailBrand === $brandId && $detailRepair === $repairId) ? ' stats-active' : ''; ?>">
                                                    <?php if ($cell): ?>
                                                        <a href="<?php echo $statsUrl(array('brand' => $brandId, 'cat' => $repairId)); ?>#chi-tiet"><b><?php echo $money($cell['total']); ?></b></a>
                                                        <small><?php echo $money($cell['revenue']); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>
                                            <td class="num stats-total">
                                                <a href="<?php echo $statsUrl(array('brand' => $brandId)); ?>#chi-tiet"><b><?php echo $money($brandRow['total']); ?></b></a>
                                                <small><?php echo $money($brandRow['revenue']); ?></small>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <tr class="stats-total">
                                            <td>Tổng</td>
                                            <?php foreach ($byRepair as $repairId => $repairRow): ?>
                                            <td class="num">
                                                <a href="<?php echo $statsUrl(array('cat' => $repairId)); ?>#chi-tiet"><b><?php echo $money($repairRow['total']); ?></b></a>
                                                <small><?php echo $money($repairRow['revenue']); ?></small>
                                            </td>
                                            <?php endforeach; ?>
                                            <td class="num"><b><?php echo $money($summary['total']); ?></b><small><?php echo $money($summary['revenue']); ?></small></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <?php if ($detailTasks !== null && $detailSupplier === null): ?>
                            <h4 class="stats-title" id="chi-tiet">
                                Danh sách phiếu:
                                <?php
                                    $parts = array();
                                    if ($detailBrand !== null) $parts[] = $h(isset($brandNames[$detailBrand]) ? $brandNames[$detailBrand] : '?');
                                    if ($detailRepair !== null) $parts[] = $h(isset($repairNames[$detailRepair]) ? $repairNames[$detailRepair] : '?');
                                    if ($detailTechnical !== null) $parts[] = $h(isset($technicalNames[$detailTechnical]) ? $technicalNames[$detailTechnical] : '?');
                                    echo implode(' · ', $parts) . ' (' . count($detailTasks) . ' máy)';
                                ?>
                                <a class="stats-close" href="<?php echo $statsUrl(); ?>">Đóng</a>
                            </h4>
                            <p class="categories-note">Chọn lại Thương hiệu / Hạng mục ở 2 cột dưới là <b>lưu ngay</b>, chỉ đổi phân loại, không đổi ngày giao máy hay thông tin khác của phiếu. Bảng số liệu phía trên cập nhật khi tải lại trang.</p>
                            <?php $renderDetailTable($detailTasks, true); ?>
                            <?php endif; ?>
                            <?php
                                $chartMaxVal = 0;
                                $chartMinVal = 0;
                                foreach ($chartSeries as $pt) {
                                    if ($pt['revenue'] > $chartMaxVal) $chartMaxVal = $pt['revenue'];
                                    if ($pt['profit'] > $chartMaxVal) $chartMaxVal = $pt['profit'];
                                    if ($pt['profit'] < $chartMinVal) $chartMinVal = $pt['profit'];
                                }
                                $rawSpan = max(1, $chartMaxVal - $chartMinVal);
                                $pow10 = pow(10, floor(log10($rawSpan / 4)));
                                $norm = ($rawSpan / 4) / $pow10;
                                $niceMult = $norm <= 1 ? 1 : ($norm <= 2 ? 2 : ($norm <= 5 ? 5 : 10));
                                $yStep = max(100000, $niceMult * $pow10);
                                $yTop = ceil($chartMaxVal / $yStep) * $yStep;
                                if ($yTop <= 0) $yTop = $yStep;
                                $yBottom = $chartMinVal < 0 ? floor($chartMinVal / $yStep) * $yStep : 0;
                                $ySpan = max(1, $yTop - $yBottom);

                                $svgW = 1120;
                                $svgH = 250;
                                $padL = 58;
                                $padR = 16;
                                $padT = 16;
                                $padB = 28;
                                $plotW = $svgW - $padL - $padR;
                                $plotH = $svgH - $padT - $padB;
                                $zeroY = $padT + ($yTop / $ySpan) * $plotH;
                                $countPt = max(1, count($chartSeries));
                                $slotW = $plotW / $countPt;
                                $barW = min(22, max(4, ($slotW * 0.68) / 2));
                                $barGap = max(1.5, min(4, $slotW * 0.08));

                                $fmtShort = function ($v) {
                                    if ($v == 0) return '0';
                                    $abs = abs($v);
                                    $sign = $v < 0 ? '-' : '';
                                    if ($abs >= 1000000) {
                                        $m = $abs / 1000000;
                                        return $sign . (abs($m - round($m)) < 0.05 ? round($m) : number_format($m, 1)) . 'tr';
                                    }
                                    if ($abs >= 1000) {
                                        return $sign . round($abs / 1000) . 'k';
                                    }
                                    return $sign . number_format($abs);
                                };
                            ?>
                            <div class="stats-chart-box">
                                <div class="stats-chart-head">
                                    <h4 class="stats-title"><?php echo $period === 'year' ? 'Biểu đồ doanh thu &amp; lợi nhuận 12 tháng' : 'Biểu đồ doanh thu &amp; lợi nhuận theo ngày'; ?></h4>
                                    <div class="stats-chart-legend">
                                        <span><i class="legend-dot legend-revenue"></i> Doanh thu</span>
                                        <span><i class="legend-dot legend-profit"></i> Lợi nhuận</span>
                                    </div>
                                </div>
                                <div class="stats-chart-wrap" id="statsChartWrap">
                                    <svg class="stats-chart-svg" viewBox="0 0 <?php echo $svgW . ' ' . $svgH; ?>" preserveAspectRatio="xMidYMid meet">
                                        <?php for ($yv = $yBottom; $yv <= $yTop + 0.001; $yv += $yStep):
                                            $yy = $padT + (($yTop - $yv) / $ySpan) * $plotH;
                                            $isZero = abs($yv) < 0.001;
                                        ?>
                                        <line x1="<?php echo $padL; ?>" y1="<?php echo round($yy, 2); ?>" x2="<?php echo $svgW - $padR; ?>" y2="<?php echo round($yy, 2); ?>" class="<?php echo $isZero ? 'chart-axis-zero' : 'chart-grid'; ?>" />
                                        <text x="<?php echo $padL - 8; ?>" y="<?php echo round($yy + 4, 2); ?>" text-anchor="end" class="chart-ylabel"><?php echo $fmtShort($yv); ?></text>
                                        <?php endfor; ?>

                                        <?php foreach ($chartSeries as $idx => $pt):
                                            $cx = $padL + ($idx + 0.5) * $slotW;
                                            $xRev = $cx - $barW - $barGap / 2;
                                            $xProf = $cx + $barGap / 2;

                                            $revY = $padT + (($yTop - max(0, $pt['revenue'])) / $ySpan) * $plotH;
                                            $revH = max(0, $zeroY - $revY);

                                            $profVal = $pt['profit'];
                                            if ($profVal >= 0) {
                                                $profY = $padT + (($yTop - $profVal) / $ySpan) * $plotH;
                                                $profH = max(0, $zeroY - $profY);
                                            } else {
                                                $profY = $zeroY;
                                                $profH = max(0, ($padT + (($yTop - $profVal) / $ySpan) * $plotH) - $zeroY);
                                            }
                                        ?>
                                        <g class="chart-col"
                                           data-title="<?php echo $h($pt['title']); ?>"
                                           data-total="<?php echo (int) $pt['total']; ?>"
                                           data-revenue="<?php echo $money($pt['revenue']); ?>"
                                           data-profit="<?php echo $money($pt['profit']); ?>"
                                           data-accessory="<?php echo $money($pt['accessory']); ?>">
                                            <rect x="<?php echo round($padL + $idx * $slotW, 2); ?>" y="<?php echo $padT; ?>" width="<?php echo round($slotW, 2); ?>" height="<?php echo $plotH; ?>" class="chart-hit" />
                                            <?php if ($revH > 0): ?>
                                            <rect x="<?php echo round($xRev, 2); ?>" y="<?php echo round($revY, 2); ?>" width="<?php echo round($barW, 2); ?>" height="<?php echo round($revH, 2); ?>" rx="1.5" class="chart-bar-revenue" />
                                            <?php endif; ?>
                                            <?php if ($profH > 0): ?>
                                            <rect x="<?php echo round($xProf, 2); ?>" y="<?php echo round($profY, 2); ?>" width="<?php echo round($barW, 2); ?>" height="<?php echo round($profH, 2); ?>" rx="1.5" class="chart-bar-profit" />
                                            <?php endif; ?>
                                            <text x="<?php echo round($cx, 2); ?>" y="<?php echo $svgH - 8; ?>" text-anchor="middle" class="chart-xlabel"><?php echo $h($pt['label']); ?></text>
                                        </g>
                                        <?php endforeach; ?>
                                    </svg>
                                    <div class="stats-chart-tooltip" id="statsChartTooltip" style="display:none;"></div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $this->load->view('customer/task/category_inline'); ?>
