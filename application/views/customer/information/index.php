<div id="content" class="customers">
    <div class="outer">
        <div class="inner bg-light lter">
            <!--Begin Datatables-->
            <div class="row">
              <div class="col-lg-12">
                    <div class="box">
                        <header>
                            <div class="icons"><i class="fa fa-table"></i></div>
                            <h5>Danh sách khách hàng</h5>
                        </header>
                        <div id="collapse4" class="body">
                            <div class="customer-toolbar">
                                <?php if ($this->ion_auth->in_group('admin_shop')): ?>
                                <div class="ct-group">
                                    <label class="ct-label">Khách hàng chưa quay lại</label>
                                    <select class="form-control input-sm customer_back" name="customer_back">
                                        <option value="">Tất cả khách hàng</option>
                                        <option value="1">1 năm</option>
                                        <option value="2">2 năm</option>
                                    </select>
                                    <span id="customerCountBadge" class="customer-count-badge"></span>
                                </div>
                                <div class="ct-group">
                                    <label class="ct-label">Khách hàng đã quay lại</label>
                                    <select class="form-control input-sm customer_returned" name="customer_returned">
                                        <option value="">Tất cả khách hàng</option>
                                        <option value="6m">6 tháng</option>
                                        <option value="1y">1 năm</option>
                                        <option value="2y">2 năm</option>
                                    </select>
                                    <span id="customerReturnedBadge" class="customer-count-badge"></span>
                                </div>
                                <?php endif; ?>
                                <div class="ct-group">
                                    <label class="ct-label">Hiển thị:</label>
                                    <select id="customerPageLength" class="form-control input-sm">
                                        <option value="20">20</option>
                                        <option value="50" selected>50</option>
                                        <option value="100">100</option>
                                        <option value="200">200</option>
                                    </select>
                                    <?php if ($this->ion_auth->in_group('admin_shop')): ?>
                                    <a id="btnExportCustomerExcel" href="<?php echo base_url('customers/exportExcel'); ?>" class="btn btn-sm customer-excel-btn" title="Tải về file Excel toàn bộ danh sách đang lọc">Excel</a>
                                    <?php endif; ?>
                                </div>
                                <div class="ct-group ct-search-group">
                                    <label class="ct-label" for="customerSearchInput">Tìm kiếm Khách hàng:</label>
                                    <input id="customerSearchInput" type="text" class="form-control input-sm" placeholder="Nhập tên, số điện thoại, tên máy hoặc IMEI..." autocomplete="off">
                                </div>
                            </div>
                            <table id="dataTableCustomer" class="table table-bordered table-condensed table-striped">
                                <thead>
                                    <tr>
                                        <th></th>
                                        <th>Tên</th>
                                        <th>Số Điện Thoại</th>
                                        <th>Thêm máy sửa mới</th>
                                        <th>Lịch sử đã sửa</th>
                                        <th>Ngày sửa đầu tiên</th>
                                        <th>Tổng máy sửa</th>
                                        <th>Tổng chi phí</th>
                                        <th>Cửa Hàng Sửa</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>

                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <!-- /.row -->
            <!--End Datatables-->
        </div>
        <!-- /.inner -->
    </div>
    <!-- /.outer -->
</div>