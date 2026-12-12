<?php
$pageTitle = 'Quản lý khu vực, tòa nhà & phòng học (UC4-09, UC4-10)';
require __DIR__ . '/../layouts/header.php';
?>
<div class="grid-2">
  <div class="card">
    <h3><?= svg_icon('building-2', '', 17) ?> Thêm tòa nhà / khu vực mới</h3>
    <form method="POST" class="std-form">
      <input type="hidden" name="action" value="them_toanha">
      <div class="row">
        <label>Ký hiệu (khớp Map 3D) * <input type="text" name="KyHieu" required placeholder="VD: B1"></label>
        <label>Số tầng <input type="number" name="SoTang" value="3" min="1"></label>
      </div>
      <label>Tên tòa nhà * <input type="text" name="TenToaNha" required placeholder="VD: Khu giảng đường B1"></label>
      <label>Mô tả <input type="text" name="MoTa"></label>
      <button type="submit" class="btn btn-primary btn-sm">Thêm tòa nhà</button>
    </form>
  </div>

  <div class="card">
    <h3><?= svg_icon('door-open', '', 17) ?> Thêm phòng học / vị trí con</h3>
    <form method="POST" class="std-form">
      <input type="hidden" name="action" value="them_phong">
      <label>Thuộc tòa nhà *
        <select name="MaToaNha">
          <?php foreach ($toaNhas as $tn): ?>
            <option value="<?= (int)$tn['MaToaNha'] ?>"><?= e($tn['KyHieu'] . ' - ' . $tn['TenToaNha']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="row">
        <label>Tên phòng / khu vực * <input type="text" name="TenPhong" required placeholder="VD: Phòng A1.305"></label>
        <label>Tầng <input type="number" name="Tang" value="1" min="1"></label>
      </div>
      <label>Loại phòng
        <select name="LoaiPhong">
          <option value="LY_THUYET">Phòng lý thuyết</option>
          <option value="THUC_HANH">Phòng thực hành / Lab</option>
          <option value="HOI_TRUONG">Hội trường</option>
          <option value="KHAC">Khu vực khác / Bãi xe</option>
        </select>
      </label>
      <button type="submit" class="btn btn-success btn-sm">Thêm phòng học</button>
    </form>
  </div>
</div>

<div class="card">
  <h3>Danh sách Tòa nhà trong khuôn viên</h3>
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Ký hiệu</th><th>Tên tòa nhà</th><th>Số tầng</th><th>Số phòng con</th><th>Thao tác</th></tr></thead>
      <tbody>
        <?php foreach ($toaNhas as $tn): ?>
          <tr>
            <td><code><?= e($tn['KyHieu']) ?></code></td>
            <td><b><?= e($tn['TenToaNha']) ?></b></td>
            <td><?= (int)$tn['SoTang'] ?></td>
            <td><?= (int)$tn['SoPhong'] ?> phòng</td>
            <td>
              <form method="POST" onsubmit="return confirm('Xác nhận xóa tòa nhà này?')">
                <input type="hidden" name="action" value="xoa_toanha">
                <input type="hidden" name="MaToaNha" value="<?= (int)$tn['MaToaNha'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
