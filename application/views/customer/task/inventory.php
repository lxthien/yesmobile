<?php
    $h = function ($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); };
    $saveItemUrl = base_url('tasks/saveInventoryItem');
    $saveCatUrl = base_url('tasks/saveCategory');
    $invUrl = function ($params = array()) use ($filterShop, $filterCat, $filterType) {
        $base = array('shop' => $filterShop, 'cat' => $filterCat, 'type' => $filterType);
        $q = array_filter(array_merge($base, $params), function ($v) { return $v !== '' && $v !== null && $v !== 0; });
        return base_url('tasks/inventory') . ($q ? '?' . http_build_query($q) : '');
    };
    $totalQty = 0;
    $totalVal = 0;
    foreach ($items as $it) {
        if ($it->active) {
            $totalQty += (int) $it->quantity;
            $totalVal += (int) $it->quantity * (int) $it->importPrice;
        }
    }
?>
<div id="content" class="categories-page inventory-page">
    <div class="outer">
        <div class="inner bg-light lter">
            <div class="row">
                <div class="col-lg-12">
                    <div class="box">
                        <header>
                            <div class="icons"><i class="fa fa-cubes"></i></div>
                            <h5>Quản lý kho linh kiện / phụ kiện</h5>
                        </header>
                        <div class="body">
                            <?php if ($done === '1'): ?>
                            <div class="alert alert-success categories-alert">Đã lưu thay đổi kho.</div>
                            <?php endif; ?>

                            <div class="inv-toolbar">
                                <div class="inv-filters">
                                    <span>Cửa hàng:</span>
                                    <a class="btn btn-xs <?php echo $filterShop === '' ? 'btn-primary' : 'btn-default'; ?>" href="<?php echo $invUrl(array('shop' => '')); ?>">Tất cả</a>
                                    <a class="btn btn-xs <?php echo $filterShop === 1 ? 'btn-primary' : 'btn-default'; ?>" href="<?php echo $invUrl(array('shop' => 1)); ?>">Vũng Tàu</a>
                                    <a class="btn btn-xs <?php echo $filterShop === 2 ? 'btn-primary' : 'btn-default'; ?>" href="<?php echo $invUrl(array('shop' => 2)); ?>">Long Sơn</a>
                                    &nbsp;&nbsp;
                                    <span>Phân loại:</span>
                                    <a class="btn btn-xs <?php echo $filterType === '' ? 'btn-primary' : 'btn-default'; ?>" href="<?php echo $invUrl(array('type' => '')); ?>">Tất cả</a>
                                    <a class="btn btn-xs <?php echo $filterType === 1 ? 'btn-primary' : 'btn-default'; ?>" href="<?php echo $invUrl(array('type' => 1)); ?>">Linh kiện</a>
                                    <a class="btn btn-xs <?php echo $filterType === 2 ? 'btn-primary' : 'btn-default'; ?>" href="<?php echo $invUrl(array('type' => 2)); ?>">Phụ kiện</a>
                                    &nbsp;&nbsp;
                                    <span>Loại:</span>
                                    <a class="btn btn-xs <?php echo $filterCat === 0 ? 'btn-primary' : 'btn-default'; ?>" href="<?php echo $invUrl(array('cat' => 0)); ?>">Tất cả</a>
                                    <?php foreach ($activeInvCategories as $cat): ?>
                                    <a class="btn btn-xs <?php echo $filterCat === (int) $cat->id ? 'btn-primary' : 'btn-default'; ?>" href="<?php echo $invUrl(array('cat' => (int) $cat->id)); ?>"><?php echo $h($cat->name); ?></a>
                                    <?php endforeach; ?>
                                </div>
                                <div>
                                    <a class="btn btn-default btn-sm" href="<?php echo base_url('tasks/statistics'); ?>#kho-linh-kien">&laquo; Xem thống kê kho</a>
                                </div>
                            </div>

                            <h4 class="stats-title" id="inv-items">Mặt hàng trong kho (<?php echo number_format($totalQty); ?> cái · Tổng giá trị: <?php echo number_format($totalVal); ?>)</h4>
                            <?php
                                $itemRows = $items;
                                $itemRows[] = null; // dòng thêm mới
                            ?>
                            <?php foreach ($itemRows as $item): $fid = 'invItemForm-' . ($item ? $item->id : 'new'); ?>
                            <form id="<?php echo $fid; ?>" method="post" action="<?php echo $saveItemUrl; ?>">
                                <input type="hidden" name="filterShop" value="<?php echo $h($filterShop); ?>">
                                <input type="hidden" name="filterCat" value="<?php echo (int) $filterCat; ?>">
                                <input type="hidden" name="filterType" value="<?php echo $h($filterType); ?>">
                            </form>
                            <?php endforeach; ?>

                            <table class="table table-bordered table-condensed table-data categories-table inventory-table">
                                <thead>
                                    <tr>
                                        <th style="width:110px;">Phân loại</th>
                                        <th>Loại LK / PK</th>
                                        <th>Tên linh kiện / phụ kiện</th>
                                        <th class="num" style="width:85px;">Số lượng</th>
                                        <th class="num" style="width:125px;">Giá nhập (LK)</th>
                                        <th class="num" style="width:125px;">Giá bán gợi ý</th>
                                        <th class="num" style="width:115px;">Thành tiền</th>
                                        <th style="width:115px;">Cửa hàng</th>
                                        <th class="center" style="width:65px;">Hiển thị</th>
                                        <th style="width:65px;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($itemRows as $item): $fid = 'invItemForm-' . ($item ? $item->id : 'new'); ?>
                                    <tr class="<?php echo !$item ? 'categories-new' : ($item->active ? '' : 'categories-hidden'); ?>">
                                        <td>
                                            <?php $selType = $item ? (int) $item->itemType : ($filterType !== '' ? (int) $filterType : 1); ?>
                                            <select form="<?php echo $fid; ?>" name="itemType" class="form-control input-sm">
                                                <option value="1" <?php echo $selType === 1 ? 'selected' : ''; ?>>Linh kiện</option>
                                                <option value="2" <?php echo $selType === 2 ? 'selected' : ''; ?>>Phụ kiện</option>
                                            </select>
                                        </td>
                                        <td>
                                            <?php if ($item): ?>
                                            <input form="<?php echo $fid; ?>" type="hidden" name="id" value="<?php echo (int) $item->id; ?>">
                                            <?php else: ?>
                                            <input form="<?php echo $fid; ?>" type="hidden" name="isNew" value="1">
                                            <?php endif; ?>
                                            <select form="<?php echo $fid; ?>" name="categoryId" class="form-control input-sm" required>
                                                <?php
                                                    $selCat = $item ? (int) $item->categoryId : ($filterCat > 0 ? $filterCat : 0);
                                                    foreach ($invCategories as $cat):
                                                ?>
                                                <option value="<?php echo (int) $cat->id; ?>" <?php echo $selCat === (int) $cat->id ? 'selected' : ''; ?>><?php echo $h($cat->name); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <input form="<?php echo $fid; ?>" type="text" name="name" class="form-control input-sm" value="<?php echo $item ? $h($item->name) : ''; ?>" placeholder="<?php echo $item ? '' : 'VD: Pin S23 Ultra / Cáp C-L Pisen...'; ?>" required maxlength="255">
                                        </td>
                                        <td>
                                            <input form="<?php echo $fid; ?>" type="number" name="quantity" min="0" class="form-control input-sm num" value="<?php echo $item ? (int) $item->quantity : 1; ?>">
                                        </td>
                                        <td>
                                            <input form="<?php echo $fid; ?>" type="text" name="importPrice" class="form-control input-sm price-input num" value="<?php echo ($item && $item->importPrice > 0) ? number_format($item->importPrice) : ''; ?>" placeholder="0">
                                        </td>
                                        <td>
                                            <input form="<?php echo $fid; ?>" type="text" name="sellPrice" class="form-control input-sm price-input num" value="<?php echo ($item && $item->sellPrice > 0) ? number_format($item->sellPrice) : ''; ?>" placeholder="0">
                                        </td>
                                        <td class="num">
                                            <?php echo $item ? number_format((int) $item->quantity * (int) $item->importPrice) : '-'; ?>
                                        </td>
                                        <td>
                                            <?php $selShop = $item ? (int) $item->shop : ($filterShop !== '' ? (int) $filterShop : 1); ?>
                                            <select form="<?php echo $fid; ?>" name="shop" class="form-control input-sm">
                                                <option value="1" <?php echo $selShop === 1 ? 'selected' : ''; ?>>Vũng Tàu</option>
                                                <option value="2" <?php echo $selShop === 2 ? 'selected' : ''; ?>>Long Sơn</option>
                                            </select>
                                        </td>
                                        <td class="center">
                                            <input form="<?php echo $fid; ?>" type="checkbox" name="active" value="1" <?php echo (!$item || $item->active) ? 'checked' : ''; ?>>
                                        </td>
                                        <td>
                                            <button form="<?php echo $fid; ?>" type="submit" class="btn <?php echo $item ? 'btn-default' : 'btn-primary'; ?> btn-xs"><?php echo $item ? 'Lưu' : 'Thêm'; ?></button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>

                            <hr>
                            <div class="row">
                                <div class="col-lg-6" id="inv-cats">
                                    <h4 class="stats-title">Danh mục loại linh kiện / phụ kiện</h4>
                                    <?php
                                        $catRows = $invCategories;
                                        $catRows[] = null;
                                    ?>
                                    <?php foreach ($catRows as $cat): $cfid = 'invCatForm-' . ($cat ? $cat->id : 'new'); ?>
                                    <form id="<?php echo $cfid; ?>" method="post" action="<?php echo $saveCatUrl; ?>">
                                        <input type="hidden" name="returnTo" value="inventory">
                                        <input type="hidden" name="type" value="inventory">
                                        <input type="hidden" name="keywords" value="">
                                    </form>
                                    <?php endforeach; ?>
                                    <table class="table table-bordered table-condensed table-data categories-table">
                                        <thead>
                                            <tr>
                                                <th>Tên loại</th>
                                                <th class="num" style="width:75px;">Thứ tự</th>
                                                <th class="center" style="width:65px;">Hiển thị</th>
                                                <th style="width:65px;"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($catRows as $cat): $cfid = 'invCatForm-' . ($cat ? $cat->id : 'new'); ?>
                                            <tr class="<?php echo !$cat ? 'categories-new' : ($cat->active ? '' : 'categories-hidden'); ?>">
                                                <td>
                                                    <?php if ($cat): ?>
                                                    <input form="<?php echo $cfid; ?>" type="hidden" name="id" value="<?php echo (int) $cat->id; ?>">
                                                    <?php else: ?>
                                                    <input form="<?php echo $cfid; ?>" type="hidden" name="isNew" value="1">
                                                    <?php endif; ?>
                                                    <input form="<?php echo $cfid; ?>" type="text" name="name" class="form-control input-sm" value="<?php echo $cat ? $h($cat->name) : ''; ?>" placeholder="<?php echo $cat ? '' : 'Thêm loại mới...'; ?>" required maxlength="100">
                                                </td>
                                                <td><input form="<?php echo $cfid; ?>" type="number" name="sortOrder" class="form-control input-sm" value="<?php echo $cat ? (int) $cat->sortOrder : 50; ?>"></td>
                                                <td class="center"><input form="<?php echo $cfid; ?>" type="checkbox" name="active" value="1" <?php echo (!$cat || $cat->active) ? 'checked' : ''; ?>></td>
                                                <td><button form="<?php echo $cfid; ?>" type="submit" class="btn <?php echo $cat ? 'btn-default' : 'btn-primary'; ?> btn-xs"><?php echo $cat ? 'Lưu' : 'Thêm'; ?></button></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
