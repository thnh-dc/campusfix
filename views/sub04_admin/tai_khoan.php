<?php
$pageTitle = 'Quản lý tài khoản & Phân quyền (UC4-01 -> UC4-04)';
require __DIR__ . '/../layouts/header.php';
?>
<div class="card">
  <h3><?= svg_icon('user-plus', '', 17) ?> Tạo tài khoản mới (Mật khẩu mặc định: 123456)</h3>
  <form method="POST" class="std-form">
    <input type="hidden" name="action" value="taomoi">
    <div class="grid-4">
      <label>Mã số SV/CB * <input type="text" name="MaSo" required></label>
      <label>Họ và tên * <input type="text" name="HoTen" required></label>
      <label>Email * <input type="email" name="Email" required></label>
      <label>Tên đăng nhập * <input type="text" name="TenDangNhap" required></label>
    </div>
    <div class="row">
      <label>Đơn vị / Khoa <input type="text" name="DonVi"></label>
      <label>Vai trò phân quyền
        <select name="VaiTro">
          <?php foreach (ROLE_LABELS as $k => $v): ?>
            <option value="<?= $k ?>"><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Tạo tài khoản</button>
  </form>
</div>

<div class="card">
  <h2><?= svg_icon('users', '', 20) ?> Danh sách tài khoản & Phân quyền hệ thống</h2>
  <div class="table-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th>Mã số</th>
          <th>Họ tên & Đơn vị</th>
          <th>Tên đăng nhập</th>
          <th>Phân quyền vai trò (UC4-04)</th>
          <th>Trạng thái</th>
          <th>Khóa / Mở khóa (UC4-02, UC4-03)</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($accounts as $acc): ?>
          <tr>
            <td><?= e($acc['MaSo']) ?></td>
            <td><b><?= e($acc['HoTen']) ?></b><br><small><?= e($acc['Email']) ?> · <?= e($acc['DonVi']) ?></small></td>
            <td><code><?= e($acc['TenDangNhap']) ?></code></td>
            <td>
              <form method="POST" style="display:flex;gap:6px">
                <input type="hidden" name="action" value="phanquyen">
                <input type="hidden" name="MaTaiKhoan" value="<?= (int)$acc['MaTaiKhoan'] ?>">
                <select name="VaiTro" style="padding:5px;border-radius:6px;border:1px solid #cbd5e1">
                  <?php foreach (ROLE_LABELS as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $acc['VaiTro'] === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-info btn-sm">Lưu</button>
              </form>
            </td>
            <td><?= statusBadge($acc['TrangThai']) ?></td>
            <td>
              <?php if ($acc['TrangThai'] === 'HOAT_DONG'): ?>
                <form method="POST" style="display:flex;gap:6px">
                  <input type="hidden" name="action" value="khoa">
                  <input type="hidden" name="MaTaiKhoan" value="<?= (int)$acc['MaTaiKhoan'] ?>">
                  <input type="text" name="LyDoKhoa" placeholder="Lý do khóa..." style="padding:5px;border:1px solid #cbd5e1;border-radius:6px;width:130px">
                  <button type="submit" class="btn btn-danger btn-sm">Khóa</button>
                </form>
              <?php else: ?>
                <form method="POST">
                  <input type="hidden" name="action" value="mokhoa">
                  <input type="hidden" name="MaTaiKhoan" value="<?= (int)$acc['MaTaiKhoan'] ?>">
                  <button type="submit" class="btn btn-success btn-sm">Mở khóa</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
