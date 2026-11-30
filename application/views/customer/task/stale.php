<?php
    $renderStaleTable = function ($rows, $tableId, $isAdmin) {
        if (count($rows) === 0) {
            echo '<table id="dataTable" class="table table-bordered table-condensed table-hover table-striped">';
            echo '<p class="center">Không có yêu cầu nào đã báo khách hàng trên 6 tháng</p>';
            echo '</table>';
            return;
        }
        $colCreated = $isAdmin ? 'Nhận máy' : 'TG nhận máy';
        $colNotified = $isAdmin ? 'Báo khách' : 'TG báo khách';
?>
        <table id="<?php echo $tableId; ?>" class="table table-bordered table-condensed">
            <thead>
            <tr>
                <th></th>
                <th>Mã số</th>
                <th>Tên/</br>SĐT</th>
                <th>Tên máy</th>
                <th>Cập nhật</th>
                <th>Đặc điểm</th>
                <th>Pass</th>
                <th>Imei</th>
                <th>Phụ kiện</th>
                <th>Ghi chú</th>
                <th>Báo giá</th>
                <th><?php echo $colCreated; ?></th>
                <th><?php echo $colNotified; ?></th>
                <th>&nbsp;</th>
                <th>&nbsp;</th>
                <th>&nbsp;</th>
                <th>&nbsp;</th>
            </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php $cssBg = ($row->quickStatus == 1) ? 'background: #b51b1b; color: #ffffff;' : ''; ?>
                    <?php $cssBgVip = ($row->isCustomerVip == 1) ? 'background: #5cb85c; color: #ffffff;' : ''; ?>
                    <tr data-task-id="<?php echo (int) $row->id; ?>" style="<?php echo $cssBg.$cssBgVip; ?>" class="<?php echo trim(taskBlinkClass($row)); ?>">
                        <td></td>
                        <td><?php echo '...'.substr($row->code, strlen($row->code) - 4); ?></td>
                        <td>
                            <a style="<?php echo $cssBg.$cssBgVip; ?>color:red;font-weight:bold;" href="<?php echo base_url().'customers/histories/'.$row->customer_id; ?>" target="_blank" class="customer-name"><?php echo getCustomerName($row->customer_id); ?></a> <span class="task-customer-count" style="color:red;font-weight:bold;">(<?php echo customerRequest($row->customer_id); ?>)</span>
                            </br>
                            <?php echo getCustomerPhone($row->customer_id); ?>
                        </td>
                        <td>
                            <a style="<?php echo $cssBg.$cssBgVip; ?>color:#000080;font-weight:bold;" data-url="<?php echo base_url().'tasks/histories/'.$row->id; ?>" href="javascript:void(0)" class="task-history"><?php echo $row->phoneType; ?></a>
                            <?php echo $row->phoneStatus != '' ? '<br><span>'.$row->phoneStatus.'</span>' : ''; ?>
                        </td>
                        <td><?php echo taskUpdateHtml($row); ?></td>
                        <td><?php echo $row->features; ?></td>
                        <td><span style="color:red"><?php echo $row->phonePass; ?></span></td>
                        <td><?php echo $row->phoneImei; ?></td>
                        <td><?php echo $row->phoneSim; ?></td>
                        <td>
                            <?php echo $row->notePrivate; ?>
                            <?php echo taskAccessoriesNoteHtml($row); ?>
                            <?php echo $row->phieu == 1 ? taskNoteGap($row, 'phieu').'<p style="display:block;color:#007802;"><b style="font-weigh:bold;">'.'Không phiếu'.'</b></p>' : ''; ?>
                            <?php echo $row->khachMuonMay == 1 ? taskNoteGap($row, 'khachMuonMay').'<p style="display:block;color:#007802;"><b style="font-weigh:bold;">'.'Khách mượn máy cửa hàng'.'</b></p>' : ''; ?>
                        </td>
                        <?php if ($row->technicalFinish == 2) { ?>
                            <td><span class="task-status-label" style="color:red;">Không sửa được</span></td>
                        <?php } elseif ($row->technicalFinish == 3) { ?>
                            <td><span class="task-status-label" style="color:red;">Tư vấn không sửa</span></td>
                        <?php } elseif (in_array((int) $row->technicalFinish, array(4, 5, 6, 7))) { ?>
                            <td><span class="task-status-label" style="color:red;"><?php echo taskNoRepairLabel($row->technicalFinish); ?></span></td>
                        <?php } else { ?>
                            <td><span style="color:red;"><?php echo is_numeric($row->phonePrice) ? number_format($row->phonePrice) : ($row->phonePrice == '' ? "KT, báo giá" : $row->phonePrice); ?></span></td>
                        <?php } ?>
                        <td><?php echo formatTimeLineBreak($row->created, true); ?></td>
                        <td><?php echo $row->timeNotificationCustomer != "0000-00-00 00:00:00" ? formatTimeLineBreak($row->timeNotificationCustomer, true, true) : 'Không xác định'; ?></td>
                        <td>
                            <a href="<?php echo base_url().'tasks/edit/'.$row->id; ?>" title="Chỉnh sửa"><i class="fa fa-edit"></i></a>
                        </td>
                        <td>
                            <a href="<?php echo base_url().'tasks/printTask/'.$row->id; ?>" title="In hóa đơn"><i class="fa fa-print"></i></a>
                        </td>
                        <td><?php echo getUserFullName($row->createdBy); ?></td>
                        <td><?php echo $row->note; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
<?php
    };
?>
<div id="content" class="content-admin list-task-page">
    <div class="outer">
        <div class="inner bg-light lter">
            <div class="row">
                <div class="col-lg-12">
                    <div class="box">
                        <header>
                            <div class="icons"><i class="fa fa-table"></i></div>
                            <h5>ĐÃ BÁO KHÁCH ĐẾN LẤY TRÊN 6 THÁNG</h5>
                            <?php if (!empty($isAdminView)): ?>
                            <ul class="nav nav-tabs pull-left">
                                <li class="active"><a href="#chvt3" data-toggle="tab" aria-expanded="true">VŨNG TÀU</a></li>
                                <li class=""><a href="#chls3" data-toggle="tab" aria-expanded="false">LONG SƠN</a></li>
                            </ul>
                            <?php endif; ?>
                        </header>
                        <?php if (!empty($isAdminView)): ?>
                        <div id="collapse4" class="body tab-content">
                            <div class="tab-pane fade active in" id="chvt3">
                                <?php $renderStaleTable($tasksStaleVT, 'dataTableTask3', true); ?>
                            </div>
                            <div class="tab-pane fade in" id="chls3">
                                <?php $renderStaleTable($tasksStaleLS, 'dataTableTask3_LS', true); ?>
                            </div>
                        </div>
                        <?php else: ?>
                        <div id="collapse4" class="body">
                            <?php $renderStaleTable($tasksStale, 'dataTableTask3', false); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php echo taskBlinkScript(); ?>
