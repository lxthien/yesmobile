<!doctype html>
<html>
    <head>
        <meta charset="UTF-8">
        <!--IE Compatibility modes-->
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <!--Mobile first-->
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->
        <title>Phần mềm quản lý công việc nội bộ Yes Mobile</title>
        
        <meta name="description" content="Phần mềm quản lý công việc nội bộ Yes Mobile - Sửa chữa điện thoại từ 2010">
        <meta name="author" content="">

        <meta http-equiv="cache-control" content="max-age=0" />
        <meta http-equiv="cache-control" content="no-cache" />
        <meta http-equiv="expires" content="0" />
        <meta http-equiv="expires" content="Tue, 01 Jan 1980 1:00:00 GMT" />
        <meta http-equiv="pragma" content="no-cache" />
        
        <meta name="msapplication-TileColor" content="#5bc0de" />
        <meta name="msapplication-TileImage" content="<?php echo base_url().'assets/admin'; ?>/assets/img/metis-tile.png" />
        
        <!-- Bootstrap -->
        <link rel="stylesheet" href="<?php echo base_url().'assets/admin'; ?>/assets/lib/bootstrap/css/bootstrap.css">
        
        <!-- Font Awesome -->
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
        
        <!-- Metis core stylesheet -->
        <link rel="stylesheet" href="<?php echo base_url().'assets/admin'; ?>/assets/css/main.css">
        
        <!-- metisMenu stylesheet -->
        <link rel="stylesheet" href="<?php echo base_url().'assets/admin'; ?>/assets/lib/metismenu/metisMenu.css">
        
        <!-- animate.css stylesheet -->
        <link rel="stylesheet" href="<?php echo base_url().'assets/admin'; ?>/assets/lib/animate.css/animate.css">

        <link rel="stylesheet" href="<?php echo base_url().'assets/admin'; ?>/assets/css/jquery-ui-1.8.18.custom.css">
        <link rel="stylesheet" href="<?php echo base_url().'assets/admin'; ?>/assets/css/admin-custom.css?v=<?php echo @filemtime(FCPATH . 'assets/admin/assets/css/admin-custom.css'); ?>">

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.12/css/dataTables.bootstrap.min.css">
        <link rel="stylesheet" href="//cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.3.1/css/datepicker3.min.css">

        <link rel="stylesheet" href="<?php echo base_url().'assets/admin'; ?>/assets/css/theme.css?v=<?php echo @filemtime(FCPATH . 'assets/admin/assets/css/theme.css'); ?>">

        <!-- animate.css stylesheet -->
        <link rel="stylesheet" href="<?php echo base_url().'assets/admin'; ?>/assets/font/stylesheet.css">
        <link rel="stylesheet" href="<?php echo base_url().'assets/admin'; ?>/assets/lib/chosen/chosen.css">

      </head>

      <body>
          <div class="bg-dark dk" id="wrap">
                <?php $this->load->view('customer/partial/top'); ?>
                <?php $this->load->view($view); ?>
          </div>
          <!-- /#wrap -->
        <footer class="Footer bg-dark dker">
            <p>2010 &copy; Yes Mobile</p>
        </footer>
        <!-- /#footer -->

        <!--jQuery -->
        <script src="<?php echo base_url().'assets/admin'; ?>/assets/lib/jquery/jquery.js"></script>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.14.1/moment.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.12.0/jquery-ui.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.12/js/jquery.dataTables.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.12/js/dataTables.bootstrap.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.tablesorter/2.26.6/js/jquery.tablesorter.min.js"></script>
        <script src="//cdnjs.cloudflare.com/ajax/libs/jqueryui-touch-punch/0.2.3/jquery.ui.touch-punch.min.js"></script>
        <script src="//cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.3.1/js/bootstrap-datepicker.min.js"></script>
        <script src="//cdnjs.cloudflare.com/ajax/libs/bootstrap-datetimepicker/3.1.3/js/bootstrap-datetimepicker.min.js"></script>

        <!--Bootstrap -->
        <script src="<?php echo base_url().'assets/admin'; ?>/assets/lib/bootstrap/js/bootstrap.js"></script>
        <!-- MetisMenu -->
        <script src="<?php echo base_url().'assets/admin'; ?>/assets/lib/metismenu/metisMenu.js"></script>
        <!-- Screenfull -->
        <script src="<?php echo base_url().'assets/admin'; ?>/assets/lib/screenfull/screenfull.js"></script>
        <script src="<?php echo base_url().'assets/admin'; ?>/assets/lib/bootstrap-daterangepicker/daterangepicker.js"></script>
        <script src="<?php echo base_url().'assets/admin'; ?>/assets/lib/jquery-validation/jquery.validate.js"></script>
        <script src="<?php echo base_url().'assets/admin'; ?>/assets/lib/chosen/chosen.jquery.min.js"></script>

        <!-- Metis core scripts -->
        <script src="<?php echo base_url().'assets/admin'; ?>/assets/js/core.js"></script>
        <!-- Metis demo scripts -->
        <script src="<?php echo base_url().'assets/admin'; ?>/assets/js/app.js"></script>

        <script src="<?php echo base_url().'assets/admin'; ?>/assets/js/simple.money.format.js"></script>

        <script src="<?php echo base_url().'assets/admin'; ?>/assets/js/site.js?v=<?php echo @filemtime(FCPATH . 'assets/admin/assets/js/site.js'); ?>"></script>

        <script>
            $(function() {
                Metis.MetisTable();
                Metis.formGeneral();
            });

            $(document).ready(function() {
                $('.money').simpleMoneyFormat();
                
                $(".chzn-select").chosen();

                $('#dpTotal').datepicker({
                    endDate: new Date()
                }).on('changeDate', function (ev) {
                    var startDate = new Date(ev.date);
                    var curr_day = startDate.getDate();
                    var curr_month = startDate.getMonth() + 1;
                    var curr_year = startDate.getFullYear();
                    var time_report = curr_year + '-' + curr_month + '-' + curr_day;

                    window.location.replace("<?php echo base_url()."tasks/listToday"; ?>" + "?time=" + time_report);
                });

                var updateCustomerExcelHref = function() {
                    var $btn = $('#btnExportCustomerExcel');
                    if (!$btn.length) return;
                    var params = {};
                    var backVal = $('.customer_back').val();
                    var returnedVal = $('.customer_returned').val();
                    var searchVal = $.trim($('#customerSearchInput').val() || '');
                    if (backVal) params.customer_back = backVal;
                    if (returnedVal) params.customer_returned = returnedVal;
                    if (searchVal) params.search = searchVal;
                    var qs = $.param(params);
                    $btn.attr('href', "<?php echo base_url('customers/exportExcel'); ?>" + (qs ? '?' + qs : ''));
                };

                var table = $('#dataTableCustomer').DataTable({
                    "processing": true,
                    "serverSide": true,
                    "pageLength": 50,
                    "sAjaxSource": "<?php echo base_url()."customers/customersPage"; ?>",
                    "fnServerData": function(sSource, aoData, fnCallback) {
                        var backVal = $('.customer_back').val() || '';
                        var returnedVal = $('.customer_returned').val() || '';
                        aoData.push({
                            "name": "customer_back",
                            "value": backVal
                        });
                        aoData.push({
                            "name": "customer_returned",
                            "value": returnedVal
                        });
                        $.ajax({
                            "dataType": 'json',
                            "type": "GET",
                            "url": sSource,
                            "data": aoData,
                            "success": function(json) {
                                var filtered = parseInt(json.recordsFiltered, 10) || 0;
                                var totalAll = parseInt(json.totalAll, 10) || 0;
                                var pct = totalAll > 0 ? Math.round((filtered * 1000) / totalAll) / 10 : 0;
                                var fmtCount = String(filtered).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                                var badgeText = fmtCount + ' Khách hàng - ' + pct + '%';
                                if (returnedVal) {
                                    $('#customerCountBadge').text('');
                                    $('#customerReturnedBadge').text(badgeText);
                                } else {
                                    $('#customerCountBadge').text(badgeText);
                                    $('#customerReturnedBadge').text('');
                                }
                                fnCallback(json);
                            }
                        });
                    },
                    "bSort": false,
                    "bPaginate": true,
                    "sPaginationType": "full_numbers",
                    "dom": 'rtip',
                    draggable: false,
                    "lengthMenu": [[20, 50, 100, 200], [20, 50, 100, 200]],
                    "order": [],
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "customer1" },
                        { "data": "customer2" },
                        { "data": "customer13" },
                        { "data": "customer14" },
                        { "data": "customer15", "defaultContent": "" },
                        { "data": "customer9" },
                        { "data": "customer10" },
                        { "data": "customer12" },
                        { "data": "customer11" }
                    ]
                });

                $('.customer_back').change(function() {
                    if ($(this).val()) {
                        $('.customer_returned').val('');
                    }
                    updateCustomerExcelHref();
                    table.draw();
                });

                $('.customer_returned').change(function() {
                    if ($(this).val()) {
                        $('.customer_back').val('');
                    }
                    updateCustomerExcelHref();
                    table.draw();
                });

                $('#customerPageLength').change(function() {
                    table.page.len(parseInt($(this).val(), 10) || 50).draw();
                });

                var custSearchTimer = null;
                $('#customerSearchInput').on('input keyup', function(e) {
                    var val = $(this).val();
                    updateCustomerExcelHref();
                    clearTimeout(custSearchTimer);
                    if (e.keyCode === 13) {
                        table.search(val).draw();
                        return;
                    }
                    custSearchTimer = setTimeout(function() {
                        if (table.search() !== val) {
                            table.search(val).draw();
                        }
                    }, 300);
                });
                updateCustomerExcelHref();

                $('#dataTableCustomer tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = table.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( formatCustomer(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );

                function formatCustomer ( d ) {
                    return '<table cellpadding="15" cellspacing="0" border="0" class="table table-bordered table-condensed table-striped no-footer">'+
                        '<tr>'+
                            '<td>Máy sửa mới nhất:</td>'+
                            '<td>'+d.customer3+'</td>'+
                        '</tr>'+
                        '<tr>'+
                            '<td>Imei:</td>'+
                            '<td>'+d.customer4+'</td>'+
                        '</tr>'+
                        '<tr>'+
                            '<td>Thời gian nhận:</td>'+
                            '<td>'+d.customer5+'</td>'+
                        '</tr>'+
                        '<tr>'+
                            '<td>Giá:</td>'+
                            '<td>'+d.customer6+'</td>'+
                        '</tr>'+
                        '<tr>'+
                            '<td>Thời gian bảo hành:</td>'+
                            '<td>'+d.customer7+'</td>'+
                        '</tr>'+
                        '<tr>'+
                            '<td>Lưu ý nội bộ:</td>'+
                            '<td>'+d.customer8+'</td>'+
                        '</tr>'+
                    '</table>';
                }
                
                //$("div.toolbar").html('<a class="task-add" href="<?php echo base_url('tasks/add'); ?>">Nhập máy sửa chữa mới</a><a class="customer-add" href="<?php echo base_url('customers/add'); ?>">Thêm khách hàng mới</a>');

                var tableTask = $('#dataTableTask1').DataTable({
                    "lengthMenu": [[100, -1], [100, "All"]],
                    "searching": false,
                    "order": [],
                    "oLanguage": {
                        "sSearch": "<span>Search:</span>"
                    },
                    "dom": '<"toolbar">frtip',
                    draggable: false,
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "taks1" },
                        { "data": "taks2" },
                        { "data": "taks3" },
                        { "data": "taksUpdate" },
                        { "data": "taks4" },
                        { "data": "taks5" },
                        { "data": "taks6" },
                        { "data": "taks7" },
                        { "data": "taks8" },
                        { "data": "taks9" },
                        { "data": "taks10" },
                        { "data": "taks11" },
                        { "data": "taks12" },
                        { "data": "taks13" },
                        { "data": "taks14" },
                        { "data": "taks15" }
                    ],
                    "columnDefs": [
                        {
                            "targets": [ 15 ],
                            "visible": false
                        },
                        {
                            "targets": [ 16 ],
                            "visible": false
                        }
                    ],
                    "ordering": false
                });
                var tableTaskLS = $('#dataTableTask1_LS').DataTable({
                    "lengthMenu": [[100, -1], [100, "All"]],
                    "searching": false,
                    "order": [],
                    "oLanguage": {
                        "sSearch": "<span>Search:</span>"
                    },
                    "dom": '<"toolbar">frtip',
                    draggable: false,
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "taks1" },
                        { "data": "taks2" },
                        { "data": "taks3" },
                        { "data": "taksUpdate" },
                        { "data": "taks4" },
                        { "data": "taks5" },
                        { "data": "taks6" },
                        { "data": "taks7" },
                        { "data": "taks8" },
                        { "data": "taks9" },
                        { "data": "taks10" },
                        { "data": "taks11" },
                        { "data": "taks12" },
                        { "data": "taks13" },
                        { "data": "taks14" },
                        { "data": "taks15" }
                    ],
                    "columnDefs": [
                        {
                            "targets": [ 15 ],
                            "visible": false
                        },
                        {
                            "targets": [ 16 ],
                            "visible": false
                        }
                    ],
                    "ordering": false
                });
                var tableTask11 = $('#dataTableTask11').DataTable({
                    "lengthMenu": [[100, -1], [100, "All"]],
                    "searching": false,
                    "order": [],
                    "oLanguage": {
                        "sSearch": "<span>Search:</span>"
                    },
                    "dom": '<"toolbar">frtip',
                    draggable: false,
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "taks1" },
                        { "data": "taks2" },
                        { "data": "taks3" },
                        { "data": "taksUpdate" },
                        { "data": "taks4" },
                        { "data": "taks5" },
                        { "data": "taks6" },
                        { "data": "taks7" },
                        { "data": "taks8" },
                        { "data": "taks9" },
                        { "data": "taks10" },
                        { "data": "taks11" },
                        { "data": "taks12" },
                        { "data": "taks13" },
                        { "data": "taks14" },
                        { "data": "taks15" }
                    ],
                    "columnDefs": [
                        {
                            "targets": [ 15 ],
                            "visible": false
                        },
                        {
                            "targets": [ 16 ],
                            "visible": false
                        }
                    ],
                    "ordering": false
                });
                var tableTask11LS = $('#dataTableTask11_LS').DataTable({
                    "lengthMenu": [[100, -1], [100, "All"]],
                    "searching": false,
                    "order": [],
                    "oLanguage": {
                        "sSearch": "<span>Search:</span>"
                    },
                    "dom": '<"toolbar">frtip',
                    draggable: false,
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "taks1" },
                        { "data": "taks2" },
                        { "data": "taks3" },
                        { "data": "taksUpdate" },
                        { "data": "taks4" },
                        { "data": "taks5" },
                        { "data": "taks6" },
                        { "data": "taks7" },
                        { "data": "taks8" },
                        { "data": "taks9" },
                        { "data": "taks10" },
                        { "data": "taks11" },
                        { "data": "taks12" },
                        { "data": "taks13" },
                        { "data": "taks14" },
                        { "data": "taks15" }
                    ],
                    "columnDefs": [
                        {
                            "targets": [ 15 ],
                            "visible": false
                        },
                        {
                            "targets": [ 16 ],
                            "visible": false
                        }
                    ],
                    "ordering": false
                });

                $('#dataTableTask1 tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = tableTask.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( format(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );
                $('#dataTableTask1_LS tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = tableTaskLS.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( format(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );
                $('#dataTableTask11 tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = tableTask11.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( format(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );
                $('#dataTableTask11_LS tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = tableTask11LS.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( format(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );

                function format ( d ) {
                    return '<table cellpadding="15" cellspacing="0" border="0" class="table table-bordered table-condensed table-striped no-footer">'+
                        '<tr>'+
                            '<td>Người nhận máy:</td>'+
                            '<td>'+d.taks14+'</td>'+
                        '</tr>'+
                        '<tr>'+
                            '<td>Lưu ý nội bộ:</td>'+
                            '<td>'+d.taks15+'</td>'+
                        '</tr>'
                    '</table>';
                }


                var tableTask2 = $('#dataTableTask2').DataTable({
                    "lengthMenu": [[50, -1], [50, "All"]],
                    "searching": false,
                    "order": [],
                    "oLanguage": {
                        "sSearch": "<span>Search:</span>"
                    },
                    draggable: false,
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "taks1" },
                        { "data": "taks2" },
                        { "data": "taks3" },
                        { "data": "taksUpdate" },
                        { "data": "taks4" },
                        { "data": "taks5" },
                        { "data": "taks6" },
                        { "data": "taks7" },
                        { "data": "taks8" },
                        { "data": "taks9" },
                        { "data": "taks10" },
                        { "data": "taks11" },
                        { "data": "taks12" },
                        { "data": "taks13" },
                        { "data": "taks14" },
                        { "data": "taks15" }
                    ],
                    "columnDefs": [
                        {
                            "targets": [ 15 ],
                            "visible": false
                        },
                        {
                            "targets": [ 16 ],
                            "visible": false
                        }
                    ],
                    "ordering": false
                });
                var tableTask2_LS = $('#dataTableTask2_LS').DataTable({
                    "lengthMenu": [[50, -1], [50, "All"]],
                    "searching": false,
                    "order": [],
                    "oLanguage": {
                        "sSearch": "<span>Search:</span>"
                    },
                    draggable: false,
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "taks1" },
                        { "data": "taks2" },
                        { "data": "taks3" },
                        { "data": "taksUpdate" },
                        { "data": "taks4" },
                        { "data": "taks5" },
                        { "data": "taks6" },
                        { "data": "taks7" },
                        { "data": "taks8" },
                        { "data": "taks9" },
                        { "data": "taks10" },
                        { "data": "taks11" },
                        { "data": "taks12" },
                        { "data": "taks13" },
                        { "data": "taks14" },
                        { "data": "taks15" }
                    ],
                    "columnDefs": [
                        {
                            "targets": [ 15 ],
                            "visible": false
                        },
                        {
                            "targets": [ 16 ],
                            "visible": false
                        }
                    ],
                    "ordering": false
                });

                $('#dataTableTask2 tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = tableTask2.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( format(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );
                $('#dataTableTask2_LS tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = tableTask2_LS.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( format(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );


                var tableTask3 = $('#dataTableTask3').DataTable({
                    "lengthMenu": [[50, -1], [50, "All"]],
                    "searching": false,
                    "order": [],
                    "oLanguage": {
                        "sSearch": "<span>Search:</span>"
                    },
                    draggable: false,
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "taks1" },
                        { "data": "taks2" },
                        { "data": "taks3" },
                        { "data": "taksUpdate" },
                        { "data": "taks4" },
                        { "data": "taks5" },
                        { "data": "taks6" },
                        { "data": "taks7" },
                        { "data": "taks8" },
                        { "data": "taks9" },
                        { "data": "taks10" },
                        { "data": "taks11" },
                        { "data": "taks12" },
                        { "data": "taks13" },
                        { "data": "taks14" },
                        { "data": "taks15" }
                    ],
                    "columnDefs": [
                        {
                            "targets": [ 15 ],
                            "visible": false
                        },
                        {
                            "targets": [ 16 ],
                            "visible": false
                        }
                    ],
                    "ordering": false
                });
                var tableTask3_LS = $('#dataTableTask3_LS').DataTable({
                    "lengthMenu": [[50, -1], [50, "All"]],
                    "searching": false,
                    "order": [],
                    "oLanguage": {
                        "sSearch": "<span>Search:</span>"
                    },
                    draggable: false,
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "taks1" },
                        { "data": "taks2" },
                        { "data": "taks3" },
                        { "data": "taksUpdate" },
                        { "data": "taks4" },
                        { "data": "taks5" },
                        { "data": "taks6" },
                        { "data": "taks7" },
                        { "data": "taks8" },
                        { "data": "taks9" },
                        { "data": "taks10" },
                        { "data": "taks11" },
                        { "data": "taks12" },
                        { "data": "taks13" },
                        { "data": "taks14" },
                        { "data": "taks15" }
                    ],
                    "columnDefs": [
                        {
                            "targets": [ 15 ],
                            "visible": false
                        },
                        {
                            "targets": [ 16 ],
                            "visible": false
                        }
                    ],
                    "ordering": false
                });

                $('#dataTableTask3 tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = tableTask3.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( format3(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );
                $('#dataTableTask3_LS tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = tableTask3_LS.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( format3(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );

                function format3 ( d ) {
                    return '<table cellpadding="15" cellspacing="0" border="0" class="table table-bordered table-condensed table-striped no-footer">'+
                        '<tr>'+
                            '<td>Người nhận máy:</td>'+
                            '<td>'+d.taks14+'</td>'+
                        '</tr>'+
                        '<tr>'+
                            '<td>Lưu ý nội bộ:</td>'+
                            '<td>'+d.taks15+'</td>'+
                        '</tr>'
                    '</table>';
                }


                var tableTask4 = $('#dataTableTask4').DataTable({
                    "lengthMenu": [[50, -1], [50, "All"]],
                    "searching": false,
                    "order": [],
                    "oLanguage": {
                        "sSearch": "<span>Search:</span>"
                    },
                    draggable: false,
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "taks1" },
                        { "data": "taks2" },
                        { "data": "taks3" },
                        { "data": "taksUpdate" },
                        { "data": "taks4" },
                        { "data": "taks5" },
                        { "data": "taks6" },
                        { "data": "taks7" },
                        { "data": "taks8" },
                        { "data": "taks9" },
                        { "data": "taks10" },
                        { "data": "taks11" },
                        { "data": "taks12" },
                        { "data": "taks13" },
                        { "data": "taks14" },
                        { "data": "taks15" }
                    ],
                    "columnDefs": [
                        {
                            "targets": [ 15 ],
                            "visible": false
                        },
                        {
                            "targets": [ 16 ],
                            "visible": false
                        }
                    ],
                    "ordering": false
                });
                var tableTask4_LS = $('#dataTableTask4_LS').DataTable({
                    "lengthMenu": [[50, -1], [50, "All"]],
                    "searching": false,
                    "order": [],
                    "oLanguage": {
                        "sSearch": "<span>Search:</span>"
                    },
                    draggable: false,
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "taks1" },
                        { "data": "taks2" },
                        { "data": "taks3" },
                        { "data": "taksUpdate" },
                        { "data": "taks4" },
                        { "data": "taks5" },
                        { "data": "taks6" },
                        { "data": "taks7" },
                        { "data": "taks8" },
                        { "data": "taks9" },
                        { "data": "taks10" },
                        { "data": "taks11" },
                        { "data": "taks12" },
                        { "data": "taks13" },
                        { "data": "taks14" },
                        { "data": "taks15" }
                    ],
                    "columnDefs": [
                        {
                            "targets": [ 15 ],
                            "visible": false
                        },
                        {
                            "targets": [ 16 ],
                            "visible": false
                        }
                    ],
                    "ordering": false
                });
                var tableTask41 = $('#dataTableTask41').DataTable({
                    "lengthMenu": [[50, -1], [50, "All"]],
                    "searching": false,
                    "order": [],
                    "oLanguage": {
                        "sSearch": "<span>Search:</span>"
                    },
                    draggable: false,
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "taks1" },
                        { "data": "taks2" },
                        { "data": "taks3" },
                        { "data": "taksUpdate" },
                        { "data": "taks4" },
                        { "data": "taks5" },
                        { "data": "taks6" },
                        { "data": "taks7" },
                        { "data": "taks8" },
                        { "data": "taks9" },
                        { "data": "taks10" },
                        { "data": "taks11" },
                        { "data": "taks12" },
                        { "data": "taks13" },
                        { "data": "taks14" },
                        { "data": "taks15" }
                    ],
                    "columnDefs": [
                        {
                            "targets": [ 15 ],
                            "visible": false
                        },
                        {
                            "targets": [ 16 ],
                            "visible": false
                        }
                    ],
                    "ordering": false
                });
                var tableTask41_LS = $('#dataTableTask41_LS').DataTable({
                    "lengthMenu": [[50, -1], [50, "All"]],
                    "searching": false,
                    "order": [],
                    "oLanguage": {
                        "sSearch": "<span>Search:</span>"
                    },
                    draggable: false,
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "taks1" },
                        { "data": "taks2" },
                        { "data": "taks3" },
                        { "data": "taksUpdate" },
                        { "data": "taks4" },
                        { "data": "taks5" },
                        { "data": "taks6" },
                        { "data": "taks7" },
                        { "data": "taks8" },
                        { "data": "taks9" },
                        { "data": "taks10" },
                        { "data": "taks11" },
                        { "data": "taks12" },
                        { "data": "taks13" },
                        { "data": "taks14" },
                        { "data": "taks15" }
                    ],
                    "columnDefs": [
                        {
                            "targets": [ 15 ],
                            "visible": false
                        },
                        {
                            "targets": [ 16 ],
                            "visible": false
                        }
                    ],
                    "ordering": false
                });

                $('#dataTableTask4 tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = tableTask4.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( format4(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );
                $('#dataTableTask4_LS tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = tableTask4_LS.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( format4(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );
                $('#dataTableTask41 tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = tableTask41.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( format4(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );
                $('#dataTableTask41_LS tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = tableTask41_LS.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( format4(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );

                function format4 ( d ) {
                    return '<table cellpadding="15" cellspacing="0" border="0" class="table table-bordered table-condensed table-striped no-footer">'+
                        '<tr>'+
                            '<td>Người nhận máy:</td>'+
                            '<td>'+d.taks14+'</td>'+
                        '</tr>'+
                        '<tr>'+
                            '<td>Lưu ý nội bộ:</td>'+
                            '<td>'+d.taks15+'</td>'+
                        '</tr>'+
                        '<tr>'
                    '</table>';
                }


                var tableTask5 = $('#dataTableTask5').DataTable({
                    "lengthMenu": [[50, -1], [50, "All"]],
                    "searching": false,
                    "order": [],
                    "oLanguage": {
                        "sSearch": "<span>Search:</span>"
                    },
                    draggable: false,
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "taks1" },
                        { "data": "taks2" },
                        { "data": "taks3" },
                        { "data": "taksUpdate" },
                        { "data": "taks4" },
                        { "data": "taks5" },
                        { "data": "taks6" },
                        { "data": "taks7" },
                        { "data": "taks8" },
                        { "data": "taks9" },
                        { "data": "taks10" },
                        { "data": "taks11" },
                        { "data": "taks12" },
                        { "data": "taks13" },
                        { "data": "taks14" },
                        { "data": "taks15" }
                    ],
                    "columnDefs": [
                        {
                            "targets": [ 15 ],
                            "visible": false
                        },
                        {
                            "targets": [ 16 ],
                            "visible": false
                        }
                    ],
                    "ordering": false
                });
                var tableTask5_LS = $('#dataTableTask5_LS').DataTable({
                    "lengthMenu": [[50, -1], [50, "All"]],
                    "searching": false,
                    "order": [],
                    "oLanguage": {
                        "sSearch": "<span>Search:</span>"
                    },
                    draggable: false,
                    "columns": [
                        {
                            "className": 'details-control',
                            "orderable": false,
                            "data": null,
                            "defaultContent": ''
                        },
                        { "data": "taks1" },
                        { "data": "taks2" },
                        { "data": "taks3" },
                        { "data": "taksUpdate" },
                        { "data": "taks4" },
                        { "data": "taks5" },
                        { "data": "taks6" },
                        { "data": "taks7" },
                        { "data": "taks8" },
                        { "data": "taks9" },
                        { "data": "taks10" },
                        { "data": "taks11" },
                        { "data": "taks12" },
                        { "data": "taks13" },
                        { "data": "taks14" },
                        { "data": "taks15" }
                    ],
                    "columnDefs": [
                        {
                            "targets": [ 15 ],
                            "visible": false
                        },
                        {
                            "targets": [ 16 ],
                            "visible": false
                        }
                    ],
                    "ordering": false
                });

                $('#dataTableTask5 tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = tableTask5.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( format5(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );
                $('#dataTableTask5_LS tbody').on('click', 'td.details-control', function () {
                    var tr = $(this).closest('tr');
                    var row = tableTask5_LS.row( tr );
                
                    if ( row.child.isShown() ) {
                        row.child.hide();
                        tr.removeClass('shown');
                    }
                    else {
                        row.child( format5(row.data()) ).show();
                        tr.addClass('shown');
                    }
                } );

                function format5 ( d ) {
                    return '<table cellpadding="15" cellspacing="0" border="0" class="table table-bordered table-condensed table-striped no-footer">'+
                        '<tr>'+
                            '<td>Người nhận máy:</td>'+
                            '<td>'+d.taks14+'</td>'+
                        '</tr>'+
                        '<tr>'+
                            '<td>Lưu ý nội bộ:</td>'+
                            '<td>'+d.taks15+'</td>'+
                        '</tr>'+
                        '<tr>'
                    '</table>';
                }

                $('body').on('click', '.task-history', function(e) {
                    $('#ajaxModal').remove();
                    e.preventDefault();

                    var url = $(this).data("url"),
                        $modal = $('<div id="ajaxModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="staticModalLabel" aria-hidden="true" data-backdrop="false"><div class="modal-dialog modal-lg" role="document"><div class="modal-content"><div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"></div></div></div></div>');

                    $('body').append($modal);
                    $.ajax({
                        url: url,
                        dataType: 'html',
                        success: function(res) {
                            $('.modal-body').append(res);

                            // show modal
                            $modal.modal('show');

                        },
                        error:function(request, status, error) {
                            console.log("ajax call went wrong:" + request.responseText);
                        }
                    });
                });

                $('#confirmDialog').dialog({
                    autoOpen: false,
                    width: 500,
                    modal: true,
                    resizable: false,
                    buttons: {
                        "Đã nhập": function () {
                            $(".ui-dialog-buttonpane button:contains('Đã nhập')").button("disable");
                            $(".ui-dialog-buttonpane button:contains('Chưa nhập')").button("disable");
                            document.forms['taskForm'].submit();
                        },
                        "Chưa nhập": function () {
                            $(this).dialog("close");
                        }
                    }
                });

                // Ô Báo giá / Giá linh kiện: chỉ nhận số, tự thêm dấu phẩy (100000 -> 100,000); chữ gõ vào bị bỏ.
                // Dấu trừ đầu chỉ cho ô có data-allow-negative="1" (Báo giá: cửa hàng chi tiền mua máy/xác).
                // Server bỏ dấu phẩy trước khi lưu nên vẫn lưu dạng số.
                $(document).on('input', 'input.price-input', function () {
                    var raw = this.value;
                    var allowNegative = this.getAttribute('data-allow-negative') === '1';
                    var digitsBeforeCaret = raw.slice(0, this.selectionStart).replace(/\D/g, '').length;
                    var negative = allowNegative && $.trim(raw).charAt(0) === '-';
                    var digits = raw.replace(/[^\d]/g, '').replace(/^0+(?=\d)/, '');
                    var formatted = (negative ? '-' : '') + digits.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                    if (formatted === raw) return;
                    this.value = formatted;
                    // giữ con trỏ đúng sau chữ số vừa gõ
                    var pos = negative ? 1 : 0, count = 0;
                    while (pos < formatted.length && count < digitsBeforeCaret) {
                        if (/\d/.test(formatted.charAt(pos))) count++;
                        pos++;
                    }
                    this.setSelectionRange(pos, pos);
                });

                // Máy đang sửa chữa: bấm vào phiếu đang nhấp nháy (mở phiếu) thì hết nháy ngay, kể cả khi quay lại trang bằng nút Back
                $(document).on('click', 'tr.task-blink a', function () {
                    $(this).closest('tr').removeClass('task-blink');
                });

                // Radio có thể bỏ chọn khi bấm lại (Sửa Laptop/Mua xác, hình thức thanh toán)
                $('input.radio-uncheckable:checked').data('wasChecked', true);
                $(document).on('click', 'input.radio-uncheckable', function () {
                    var wasChecked = $(this).data('wasChecked');
                    $('input.radio-uncheckable[name="' + this.name + '"]').data('wasChecked', false);
                    if (wasChecked) {
                        this.checked = false;
                    } else {
                        $(this).data('wasChecked', true);
                    }
                });

                $('#taskForm').submit(function (e) {
                    e.preventDefault();

                    // Bắt buộc theo loại yêu cầu: Sửa phần cứng (1/2/3), Bán phụ kiện (4), Bán máy (5)
                    var form = $(this), firstError = null;
                    var taskTypeVal = form.find('input[name="taskType"]:checked').val();
                    var isAccessorySale = (taskTypeVal == '4');
                    var isPhoneSale = (taskTypeVal == '5');
                    form.find('.required-error').remove();
                    form.find('.form-group.has-error').removeClass('has-error');
                    var rules = [
                        ['customer_id', 'Chưa chọn khách hàng'],
                        ['phoneType', isAccessorySale ? 'Chưa chọn phụ kiện' : 'Chưa nhập tên thiết bị']
                    ];
                    if (isPhoneSale) {
                        rules.push(['phoneImei', 'Chưa nhập Imei/Serial']);
                        rules.push(['phonePrice', 'Chưa nhập báo giá']);
                    } else if (!isAccessorySale) {
                        rules.push(['phoneStatus', 'Chưa nhập tình trạng máy']);
                    }
                    rules.forEach(function (rule) {
                        var field = form.find('[name="' + rule[0] + '"]:not(:disabled)').first();
                        if (!field.length) return;
                        var value = $.trim(field.val() || '');
                        if (value !== '' && !(rule[0] === 'customer_id' && value === '0')) return;
                        field.closest('.form-group').addClass('has-error');
                        field.closest('.tfi-field, .col-lg-10').first().append('<span class="required-error">' + rule[1] + '</span>');
                        if (!firstError) firstError = field;
                    });
                    // Báo giá chỉ nhập số (phiếu cũ đã lưu chữ mà không sửa ô này thì cho qua, server cũng kiểm tra)
                    var priceField = form.find('input[name="phonePrice"]:not(:disabled)').first();
                    var priceValue = $.trim(priceField.val() || '');
                    if (priceField.length && priceValue !== '' && !/^-?[\d,]*$/.test(priceValue) && priceField.val() !== priceField.attr('data-original')) {
                        priceField.closest('.form-group').addClass('has-error');
                        priceField.closest('.tfi-field, .col-lg-10').first().append('<span class="required-error">Báo giá chỉ được nhập số</span>');
                        if (!firstError) firstError = priceField;
                    }
                    if (firstError) {
                        $('html, body').scrollTop(firstError.closest('.form-group').offset().top - 80);
                        if (firstError.is('select.chzn-select')) {
                            firstError.trigger('chosen:activate');
                        } else {
                            firstError.focus();
                        }
                        return;
                    }

                    // 4 tình trạng máy không sửa: Không sửa được, Tư vấn không sửa, Không có linh kiện, Khách đổi ý
                    var technicalFinish = form.find('input[name="technicalFinish"]:not(:disabled):checked').val();
                    var isNoRepair = ['2', '3', '4', '5'].indexOf(technicalFinish) >= 0;
                    // Không thu tiền: 4 tình trạng trên + "Sửa hỗ trợ, không tính phí" (6) + "Bảo hành, không mất phí" (7)
                    var isNoCharge = !isAccessorySale && !isPhoneSale && (isNoRepair || technicalFinish == '6' || technicalFinish == '7');
                    var isDelivered = form.find('input[name="taskStatus"]:not(:disabled)').filter(function () {
                        return this.type === 'hidden' || this.checked;
                    }).val() == 1;

                    // Đã giao máy / Bán phụ kiện / Bán máy (trừ máy không thu tiền): bắt buộc chọn 1 hình thức thanh toán
                    if (isDelivered && !isNoCharge && form.find('input[name="paymentMethod"]:not(:disabled):checked').length == 0) {
                        alert('Vui lòng chọn hình thức thanh toán: Chuyển khoản hoặc Tiền mặt.');
                        return;
                    }

                    if (isDelivered && !isAccessorySale && !isPhoneSale) {
                        // Máy không sửa hoặc "Sửa hỗ trợ, không tính phí" / "Bảo hành, không mất phí": không yêu cầu nhập ngày bảo hành
                        if (isNoCharge || form.find('input[name="timeWarranty"]:not(:disabled)').val() != 0) {
                            e.currentTarget.submit();
                        } else {
                            $('#confirmDialog').dialog('open');
                        }
                    } else {
                        e.currentTarget.submit();
                    }
                });

                // Nhập lại ô đang báo thiếu thì bỏ báo lỗi của ô đó
                $('#taskForm').on('input change', '[name="customer_id"], [name="phoneType"], [name="phoneStatus"], [name="phoneImei"], [name="phonePrice"]', function () {
                    if ($.trim($(this).val() || '') === '') return;
                    var holder = $(this).closest('.tfi-field, .col-lg-10').first();
                    holder.find('.required-error').remove();
                    var group = $(this).closest('.form-group');
                    if (group.find('.required-error').length == 0) group.removeClass('has-error');
                });

                // Trang danh sách: chọn VŨNG TÀU / LONG SƠN ở 1 box thì mọi box đổi theo.
                // Lấy tất cả tab #chvt* / #chls* (không liệt kê cứng, để box mới không bị sót)
                $('.nav-tabs').on('click', 'li', function() {
                    var hrefId = $(this).find('a').attr('href') || '';

                    if (hrefId.indexOf('#chls') === 0) {
                        $('.nav-tabs a[href^="#chls"]').tab('show');
                    } else if (hrefId.indexOf('#chvt') === 0) {
                        $('.nav-tabs a[href^="#chvt"]').tab('show');
                    }
                })
            });
        </script>
      </body>

</html>