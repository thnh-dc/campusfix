<?php
$pageTitle = 'Quản lý danh mục sự cố & an ninh (UC4-05)';
require __DIR__ . '/../layouts/header.php';
?>
<div class="card">
  <h3><?= svg_icon('plus', '', 17) ?> Thêm danh mục mới</h3>
  <form method="POST" class="std-form">
    <input type="hidden" name="action" value="them">
    <div class="grid-3">
      <label>Phân hệ áp dụng
        <select name="LoaiDanhMuc">
          <option value="SU_CO">Sự cố tiện ích (SUB-01)</option>
          <option value="AN_NINH">Yêu cầu an ninh (SUB-03)</option>
        </select>
      </label>
      <label>Tên danh mục * <input type="text" name="TenDanhMuc" required></label>
      <label>Mô tả <input type="text" name="MoTa"></label>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Thêm danh mục</button>
  </form>
</div>

<div class="card">
  <h2><?= svg_icon('tag', '', 20) ?> Danh mục sự cố & an ninh</h2>
  <table class="tbl">
    <thead><tr><th>Phân loại</th><th>Tên danh mục</th><th>Mô tả</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
    <tbody>
      <?php foreach ($danhMucs as $dm): ?>
        <tr>
          <td><span class="badge <?= $dm['LoaiDanhMuc'] === 'SU_CO' ? 'badge-info' : 'badge-warn' ?>"><?= $dm['LoaiDanhMuc'] === 'SU_CO' ? 'Sự cố tiện ích' : 'An ninh camera' ?></span></td>
          <td><b><?= e($dm['TenDanhMuc']) ?></b></td>
          <td><?= e($dm['MoTa']) ?></td>
          <td><?= statusBadge($dm['TrangThai']) ?></td>
          <td>
            <form method="POST">
              <input type="hidden" name="action" value="trangthai">
              <input type="hidden" name="MaDanhMuc" value="<?= (int)$dm['MaDanhMuc'] ?>">
              <input type="hidden" name="TrangThai" value="<?= $dm['TrangThai'] === 'HOAT_DONG' ? 'NGUNG' : 'HOAT_DONG' ?>">
              <button type="submit" class="btn btn-ghost btn-sm"><?= $dm['TrangThai'] === 'HOAT_DONG' ? 'Ngừng áp dụng' : 'Kích hoạt lại' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
