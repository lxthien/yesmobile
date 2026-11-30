$(document).ready(function() {
    $(function() {
        $( "#customers" ).autocomplete({
            source: function(request, response) {
                $.ajax({
                       url: "https://yesmobile.com.vn/auths/checkWarrantyPeriod",
                       data:  {
                           mode : "ajax",
                           component : "consearch",
                           searcharg : "company",
                           task : "display",
                           limit : 15,
                           term : request.term
                       },
                       dataType: "json",
                       success: function(data) {
                        response(data);
                        alert(data);
                      }	
                })
            },
            select: function( event, ui ) {
                var keyvalue = ui.item.value;
                alert("Customer number is " + keyvalue);
            }
        });
        
        $("#frmAddUser").validate({
            rules:{
                phone:{
                    required: true,
                    number: true,
                    minlength: 10,
                    remote:{
                        url:'https://yesmobile.com.vn/customers/phoneCheckSignup',
                        type:'post',
                        data:{
                            phone :function(){
                                return $(':input[name="phone"]').val();
                            }
                        }
                    }
                }
            } ,
            messages:{
                phone:{
                    required: 'Vui lòng nhập di động',
                    number: 'Vui lòng chỉ nhập số',
                    minlength: 'Nhập tối thiểu 10 chữ số',
                    remote: "Số điện thoại này đã sử dụng. Vui lòng không đăng ký mới"
                }
            }
        });
    });

    $(function() {
        $('.customers').find('#dataTable_filter label span').html('Tìm kiếm khách hàng:');
    });

    // Đồng bộ các ô tick nhanh của mục "Đặc điểm" với ô nhập Đặc điểm (cách nhau bằng dấu .)
    var $taskForm = $('#taskForm');
    var $taskFeatures = $('#taskFeatures');
    if ($taskForm.length && $taskFeatures.length) {
        var $featureCheckboxes = $taskForm.find('input[name="featureFlags[]"]');
        var escapeFeatureRe = function(s) {
            return s.replace(/[.*+?^${}()|[\]\\\/]/g, '\\$&');
        };
        var baseFeatureText = function(opt) {
            return $.trim((opt || '').replace(/\.+\s*$/, ''));
        };
        var hasFeatureOption = function(text, opt) {
            var base = baseFeatureText(opt);
            if (!base) return false;
            return new RegExp('(?:^|\\.\\s*)' + escapeFeatureRe(base) + '(?:\\.\\s*|\\s*$)', 'i').test(text || '');
        };

        $featureCheckboxes.on('change', function() {
            var val = $(this).val();
            var base = baseFeatureText(val);
            var cur = $.trim($taskFeatures.val() || '');
            if ($(this).is(':checked')) {
                if (!hasFeatureOption(cur, val)) {
                    if (cur === '') {
                        cur = base + '.';
                    } else {
                        if (!/\.$/.test(cur)) cur += '.';
                        cur += ' ' + base + '.';
                    }
                    $taskFeatures.val(cur);
                }
            } else {
                var re = new RegExp('(^|\\.\\s*)' + escapeFeatureRe(base) + '(?:\\.\\s*|\\s*$)', 'i');
                cur = $.trim(cur.replace(re, function(m, lead) {
                    return lead ? '. ' : '';
                }).replace(/\.\s*$/, '.'));
                $taskFeatures.val(cur);
            }
        });

        $taskFeatures.on('input', function() {
            var cur = $(this).val() || '';
            $featureCheckboxes.each(function() {
                $(this).prop('checked', hasFeatureOption(cur, $(this).val()));
            });
        });
    }

    // Tooltip biểu đồ doanh thu & lợi nhuận trên trang /tasks/statistics
    var $statsChartWrap = $('#statsChartWrap');
    var $statsChartTip = $('#statsChartTooltip');
    if ($statsChartWrap.length && $statsChartTip.length) {
        $statsChartWrap
            .on('mouseenter', '.chart-col', function() {
                var $col = $(this);
                $statsChartTip.empty().append(
                    $('<div class="tt-title"></div>').text($col.attr('data-title') + ' (' + $col.attr('data-total') + ' máy)'),
                    $('<div class="tt-row"></div>').append('<span class="tt-rev">Doanh thu:</span> ', $('<b></b>').text($col.attr('data-revenue'))),
                    $('<div class="tt-row"></div>').append('<span class="tt-prof">Lợi nhuận:</span> ', $('<b></b>').text($col.attr('data-profit'))),
                    $('<div class="tt-row"></div>').append('<span class="tt-acc">Linh kiện:</span> ', $('<span></span>').text($col.attr('data-accessory')))
                ).show();
            })
            .on('mousemove', '.chart-col', function(e) {
                var offset = $statsChartWrap.offset();
                var x = e.pageX - offset.left + 12;
                var y = e.pageY - offset.top - 10;
                var wrapW = $statsChartWrap.innerWidth();
                var tipW = $statsChartTip.outerWidth();
                if (x + tipW > wrapW - 8) {
                    x = e.pageX - offset.left - tipW - 12;
                }
                if (y < 4) y = 4;
                $statsChartTip.css({ left: x + 'px', top: y + 'px' });
            })
            .on('mouseleave', '.chart-col', function() {
                $statsChartTip.hide();
            });
    }

    // Bổ sung / đổi nhà cung cấp linh kiện tại chỗ trên trang Doanh thu theo ngày
    var $revenueTable = $('#revenueTable');
    if ($revenueTable.length) {
        $revenueTable.on('change', '.revenue-supplier-select', function() {
            var $sel = $(this);
            var val = $.trim($sel.val() || '');
            if (val === ($sel.attr('data-saved') || '')) return;
            var $cell = $sel.closest('td');
            var $status = $cell.find('.revenue-lk-status');
            var field = $sel.attr('data-field') || 'manufactory';
            $status.attr('class', 'revenue-lk-status').text('Đang lưu…');
            $.ajax({
                url: $sel.attr('data-url'),
                type: 'POST',
                dataType: 'json',
                data: {
                    id: $sel.attr('data-id'),
                    field: field,
                    value: val
                }
            }).done(function(res) {
                if (!res || !res.ok) {
                    $status.attr('class', 'revenue-lk-status revenue-lk-fail').text('Lỗi, chưa lưu');
                    return;
                }
                $sel.attr('data-saved', res.value).toggleClass('has-value', res.value !== '');
                if (field === 'manufactory' && res.value !== '') {
                    $cell.find('.revenue-lksn-order').remove();
                }
                $status.attr('class', 'revenue-lk-status revenue-lk-ok').text('Đã lưu ✓');
            }).fail(function() {
                $status.attr('class', 'revenue-lk-status revenue-lk-fail').text('Lỗi mạng, chưa lưu');
            });
        });
    }

    // Form phiếu: chuyển chế độ Sửa phần cứng / Bán phụ kiện / Bán máy & lọc linh kiện trong kho
    if ($taskForm.length) {
        var $repairBox = $taskForm.find('.task-repair-fields');
        var $saleBox = $taskForm.find('.task-accessory-sale-fields');
        var $phoneSaleBox = $taskForm.find('.task-phone-sale-fields');
        var $invCat = $('#invCategorySelect');
        var $invItem = $('#invItemSelect');
        var $phoneSaleInvCat = $('#phoneSaleInvCatSelect');
        var $phoneSaleInvItem = $('#phoneSaleInvItemSelect');
        var $saleInvItem = $('#saleInvItemSelect');
        var $salePhoneType = $('#salePhoneType');
        var $salePhonePrice = $('#salePhonePrice');

        var formatInvChosen = function($sel) {
            if (!$sel || !$sel.length) return;
            var $chzn = $sel.next('.chosen-container');
            if (!$chzn.length) return;
            var opts = $sel.find('option');
            $chzn.find('.chosen-results li').each(function() {
                var $li = $(this);
                var idx = parseInt($li.attr('data-option-array-index'), 10);
                if (isNaN(idx) || !opts[idx]) return;
                var $opt = $(opts[idx]);
                var name = $opt.attr('data-name');
                var meta = $opt.attr('data-meta');
                if (name && meta) {
                    $li.empty().append($('<b></b>').text(name), ' ', $('<i></i>').text(meta));
                }
            });
            var $selOpt = $sel.find('option:selected');
            var sName = $selOpt.attr('data-name');
            var sMeta = $selOpt.attr('data-meta');
            var $singleSpan = $chzn.find('.chosen-single span');
            if (sName && sMeta && $selOpt.val() !== '0') {
                $singleSpan.empty().append($('<b></b>').text(sName), ' ', $('<i></i>').text(sMeta));
            }
        };

        var bindInvChosenFormatting = function($sel) {
            if (!$sel || !$sel.length) return;
            $sel.on('chosen:showing_dropdown change', function() {
                formatInvChosen($sel);
            });
            $sel.parent().on('keyup', '.chosen-search input', function() {
                setTimeout(function() { formatInvChosen($sel); }, 0);
            });
            setTimeout(function() { formatInvChosen($sel); }, 0);
        };

        var setupInvWarehouseFilter = function($catSel, $itemSel) {
            if (!$catSel.length || !$itemSel.length) return;
            var $allOptions = $itemSel.find('option').clone();
            var filterItems = function() {
                var catId = $catSel.val() || '0';
                var selectedVal = $itemSel.val() || '0';
                $itemSel.empty();
                $allOptions.each(function() {
                    var $opt = $(this).clone();
                    if ($opt.val() === '0' || catId === '0' || $opt.attr('data-cat') === catId) {
                        var outOfStock = ($opt.val() !== '0' && parseInt($opt.attr('data-qty') || '0', 10) <= 0 && $opt.attr('data-current') !== '1');
                        $opt.prop('disabled', outOfStock);
                        $itemSel.append($opt);
                    }
                });
                if (selectedVal !== '0' && $itemSel.find('option[value="' + selectedVal + '"]:not(:disabled)').length) {
                    $itemSel.val(selectedVal);
                } else {
                    $itemSel.val('0');
                }
                $itemSel.trigger('chosen:updated');
                formatInvChosen($itemSel);
            };
            $catSel.on('change', filterItems);
            bindInvChosenFormatting($itemSel);
            setTimeout(filterItems, 0);
        };

        var syncTaskMode = function() {
            var typeVal = $taskForm.find('input[name="taskType"]:checked').val();
            var isAccessorySale = (typeVal === '4');
            var isPhoneSale = (typeVal === '5');
            var isRepair = (!isAccessorySale && !isPhoneSale);
            $taskForm.find('.required-error').remove();
            $taskForm.find('.form-group.has-error').removeClass('has-error');
            if ($repairBox.length) {
                $repairBox.toggle(isRepair).find(':input').prop('disabled', !isRepair);
            }
            if ($saleBox.length) {
                $saleBox.toggle(isAccessorySale).find(':input').prop('disabled', !isAccessorySale);
            }
            if ($phoneSaleBox.length) {
                $phoneSaleBox.toggle(isPhoneSale).find(':input').prop('disabled', !isPhoneSale);
            }
            if ($invItem.length) $invItem.trigger('chosen:updated');
            if ($saleInvItem.length) $saleInvItem.trigger('chosen:updated');
            if ($phoneSaleInvItem.length) $phoneSaleInvItem.trigger('chosen:updated');
            setTimeout(function() {
                formatInvChosen($invItem);
                formatInvChosen($saleInvItem);
                formatInvChosen($phoneSaleInvItem);
            }, 0);
        };
        $taskForm.on('change', 'input[name="taskType"]', syncTaskMode);
        syncTaskMode();

        setupInvWarehouseFilter($invCat, $invItem);
        setupInvWarehouseFilter($phoneSaleInvCat, $phoneSaleInvItem);

        if ($saleInvItem.length) {
            bindInvChosenFormatting($saleInvItem);
            $saleInvItem.on('change', function() {
                var $opt = $(this).find('option:selected');
                var itemName = $opt.attr('data-name') || '';
                var sellPrice = parseInt($opt.attr('data-sell') || '0', 10);
                $salePhoneType.val(itemName);
                if (sellPrice > 0) {
                    $salePhonePrice.val(String(sellPrice).replace(/\B(?=(\d{3})+(?!\d))/g, ','));
                }
                formatInvChosen($saleInvItem);
            });
        }
    }
});