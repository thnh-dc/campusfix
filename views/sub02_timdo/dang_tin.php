<?php
$pageTitle = 'Đăng tin báo mất / nhặt được tài sản';
require __DIR__ . '/../layouts/header.php';
?>
<div class="card form-card-center" style="max-width:740px;margin:16px auto">
  <h2><?= svg_icon('megaphone', '', 20) ?> Đăng tin báo mất / nhặt được tài sản</h2>
  <form method="POST" enctype="multipart/form-data" class="std-form">
    <div class="row">
      <label>Loại tin *
        <select name="LoaiTin" required>
          <option value="MAT_DO">Báo mất tài sản</option>
          <option value="NHAT_DUOC">Báo nhặt được tài sản</option>
        </select>
      </label>
      <label>Tên tài sản *
        <input type="text" name="TenTaiSan" required placeholder="VD: Ví da đen, Thẻ sinh viên, Laptop Dell">
      </label>
    </div>

    <div class="row">
      <label>Tòa nhà *
        <select name="MaToaNha" id="select-toanha" required>
          <option value="">-- Chọn tòa nhà --</option>
          <?php foreach ($toaNhas as $tn): ?>
            <option value="<?= (int)$tn['MaToaNha'] ?>" <?= ((int)($selectedToaNha ?? 0) === (int)$tn['MaToaNha']) ? 'selected' : '' ?>>
              <?= e($tn['TenToaNha']) ?> (<?= e($tn['KyHieu']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </label>

      <label>Phòng học *
        <select name="MaPhong" id="select-phong" required disabled>
          <option value="">-- Vui lòng chọn tòa nhà trước --</option>
          <?php foreach ($phongs as $p): ?>
            <option value="<?= (int)$p['MaPhong'] ?>" data-toanha="<?= (int)$p['MaToaNha'] ?>" <?= ((int)($selectedPhong ?? 0) === (int)$p['MaPhong']) ? 'selected' : '' ?>>
              Tầng <?= (int)$p['Tang'] ?> - Phòng <?= e($p['TenPhong']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>

    <div class="row">
      <label>Thời gian phát sinh *
        <input type="datetime-local" name="ThoiGianPhatSinh" required>
      </label>
      <label>Vị trí chi tiết
        <input type="text" name="ViTriChiTiet" placeholder="VD: Ngăn bàn dãy 2, hành lang tầng 1">
      </label>
    </div>

    <label>Tiêu đề tin đăng *
      <input type="text" name="TieuDe" maxlength="200" required placeholder="VD: Nhặt được thẻ sinh viên tại phòng 203">
    </label>

    <label>Mô tả đặc điểm tài sản *
      <textarea name="MoTa" rows="4" required placeholder="Màu sắc, nhãn hiệu, đặc điểm nhận dạng..."></textarea>
    </label>

    <label>Hình ảnh tài sản (Bắt buộc đối với tin báo nhặt được đồ)
      <input type="file" name="hinh_anh" accept="image/jpeg,image/png,image/webp">
    </label>

    <div style="display:flex;gap:10px">
      <a href="index.php" class="btn btn-ghost">Hủy</a>
      <button type="submit" class="btn btn-primary">Đăng tin</button>
    </div>
  </form>
</div>

<script>
(function() {
  const selTN = document.getElementById('select-toanha');
  const selP  = document.getElementById('select-phong');
  const allOptions = Array.from(selP.querySelectorAll('option[data-toanha]'));

  function filterRooms(keepSelected) {
    const tnId = selTN.value;
    const prevVal = keepSelected ? selP.value : '';
    selP.innerHTML = '';

    if (!tnId) {
      selP.disabled = true;
      selP.innerHTML = '<option value="">-- Vui lòng chọn tòa nhà trước --</option>';
      return;
    }

    const matched = allOptions.filter(opt => opt.dataset.toanha === tnId);
    if (matched.length === 0) {
      selP.disabled = true;
      selP.innerHTML = '<option value="">-- Tòa nhà này chưa có phòng học --</option>';
      return;
    }

    selP.disabled = false;
    selP.innerHTML = '<option value="">-- Chọn phòng học --</option>';
    matched.forEach(opt => {
      const clone = opt.cloneNode(true);
      if (prevVal && clone.value === prevVal) clone.selected = true;
      selP.appendChild(clone);
    });
  }

  selTN.addEventListener('change', () => filterRooms(false));
  filterRooms(true);
})();
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>