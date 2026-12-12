<?php
$pageTitle = 'Gửi yêu cầu kiểm tra camera & an ninh';
require __DIR__ . '/../layouts/header.php';
?>
<div class="card form-card-center" style="max-width:740px;margin:16px auto">
  <h2><?= svg_icon('video', '', 20) ?> Gửi yêu cầu kiểm tra camera & an ninh</h2>
  <form method="POST" enctype="multipart/form-data" class="std-form">
    <label>Lý do / Danh mục yêu cầu *
      <select name="MaDanhMuc" required>
        <option value="">-- Chọn loại yêu cầu an ninh --</option>
        <?php foreach ($danhMucs as $dm): ?>
          <option value="<?= (int)$dm['MaDanhMuc'] ?>"><?= e($dm['TenDanhMuc']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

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

      <label>Phòng học / Khu vực *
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
      <label>Khung giờ bắt đầu *
        <input type="datetime-local" name="KhungGioBatDau" required>
      </label>
      <label>Khung giờ kết thúc *
        <input type="datetime-local" name="KhungGioKetThuc" required>
      </label>
    </div>

    <label>Tiêu đề yêu cầu *
      <input type="text" name="TieuDe" maxlength="200" required placeholder="VD: Trích xuất camera kiểm tra mất balo">
    </label>

    <label>Vị trí chi tiết
      <input type="text" name="ViTriChiTiet" maxlength="255" placeholder="VD: Cửa ra vào phòng học hoặc hành lang">
    </label>

    <label>Mô tả chi tiết sự việc *
      <textarea name="LyDoYeuCau" rows="4" required placeholder="Trình bày rõ diễn biến sự việc, đặc điểm nhận dạng..."></textarea>
    </label>

    <label>Minh chứng đính kèm (tùy chọn)
      <input type="file" name="minh_chung" accept="image/jpeg,image/png,image/webp">
    </label>

    <div style="display:flex;gap:10px">
      <a href="index.php" class="btn btn-ghost">Hủy</a>
      <button type="submit" class="btn btn-primary">Gửi yêu cầu</button>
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