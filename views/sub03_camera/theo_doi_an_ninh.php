<?php
$pageTitle = 'Theo dõi & Lịch sử yêu cầu camera (UC3-05, UC3-06)';
$selectedId = (int)($_GET['id'] ?? 0);
$selectedQ = null;
if ($selectedId > 0) {
    foreach ($danhSach as $row) {
        if ((int)$row['MaYeuCau'] === $selectedId) {
            $selectedQ = $row;
            break;
        }
    }
}
require __DIR__ . '/../layouts/header.php';
?>

<?php if ($selectedQ): ?>
  <!-- MÀN HÌNH CHI TIẾT YÊU CẦU CAMERA -->
  <div class="card">
    <div class="detail-header-bar">
      <div>
        <a href="index.php?c=yeucaucamera&a=theodoi" class="btn btn-ghost btn-sm" style="margin-bottom:8px"><?= svg_icon('arrow-left', '', 14) ?> Quay lại danh sách yêu cầu</a>
        <h2 style="margin:4px 0 0">Chi tiết yêu cầu camera #<?= (int)$selectedQ['MaYeuCau'] ?> – <?= e($selectedQ['TieuDe']) ?></h2>
      </div>
      <div><?= statusBadge($selectedQ['TrangThai']) ?></div>
    </div>

    <div class="detail-info-grid">
      <div class="detail-meta-item">
        <small>Loại yêu cầu</small>
        <strong><?= e($selectedQ['TenDanhMuc']) ?></strong>
      </div>
      <div class="detail-meta-item">
        <small>Người gửi</small>
        <strong><?= e($selectedQ['NguoiGui']) ?></strong>
      </div>
      <div class="detail-meta-item">
        <small>Khu vực / Phòng</small>
        <strong><?= e($selectedQ['TenToaNha'] . ' – Phòng ' . $selectedQ['TenPhong']) ?></strong>
      </div>
      <div class="detail-meta-item">
        <small>Khung giờ kiểm tra</small>
        <strong><?= date('H:i d/m/Y', strtotime($selectedQ['KhungGioBatDau'])) ?> <?= svg_icon('arrow-right', '', 13) ?> <?= date('H:i d/m/Y', strtotime($selectedQ['KhungGioKetThuc'])) ?></strong>
      </div>
    </div>

    <div class="detail-content-box">
      <div style="font-size:12px;font-weight:700;color:var(--muted);text-transform:uppercase;margin-bottom:6px">Lý do &amp; Mô tả sự việc</div>
      <div><?= nl2br(e($selectedQ['LyDoYeuCau'])) ?></div>
    </div>

    <?php if (!empty($selectedQ['LyDoTuChoi'])): ?>
      <div class="alert alert-err"><?= svg_icon('alert-triangle', '', 16) ?> <b>Lý do từ chối:</b> <?= e($selectedQ['LyDoTuChoi']) ?></div>
    <?php endif; ?>

    <?php if (!empty($selectedQ['KetLuan'])): ?>
      <div class="detail-content-box" style="background:#f0fdf4;border-color:#bbf7d0">
        <div style="font-size:12px;font-weight:700;color:#15803d;text-transform:uppercase;margin-bottom:6px">Kết luận từ Bộ phận An ninh</div>
        <p style="margin:0 0 8px"><b>Kết quả:</b> <span class="badge badge-info"><?= e($selectedQ['KetQuaKiemTra']) ?></span></p>
        <div><?= nl2br(e($selectedQ['KetLuan'])) ?></div>
        <?php if (!empty($selectedQ['TepTrichXuat'])): ?>
          <div style="margin-top:10px">
            <a href="<?= e($selectedQ['TepTrichXuat']) ?>" target="_blank" class="btn btn-success btn-sm"><?= svg_icon('paperclip', '', 14) ?> Xem dữ liệu trích xuất</a>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

<?php else: ?>
  <!-- MÀN HÌNH DANH SÁCH TRƯỚC -->
  <div class="card">
    <h2><?= svg_icon('shield', '', 20) ?> Theo dõi &amp; Lịch sử yêu cầu kiểm tra camera</h2>
    <form method="GET" class="filter-bar">
      <input type="hidden" name="c" value="yeucaucamera">
      <input type="hidden" name="a" value="theodoi">
      <div>
        <label style="font-size:12px">Từ khóa</label>
        <input type="text" name="kw" value="<?= e($_GET['kw'] ?? '') ?>" placeholder="Tiêu đề, lý do...">
      </div>
      <div>
        <label style="font-size:12px">Trạng thái</label>
        <select name="status">
          <option value="">-- Tất cả --</option>
          <?php foreach (['CHO_DUYET'=>'Chờ tiếp nhận','DA_DUYET'=>'Đã tiếp nhận','DANG_KIEM_TRA'=>'Đang kiểm tra','HOAN_THANH'=>'Hoàn thành','TU_CHOI'=>'Từ chối'] as $k=>$v): ?>
            <option value="<?= $k ?>" <?= ($_GET['status'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="flex:0"><button type="submit" class="btn btn-primary">Tra cứu</button></div>
    </form>

    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th>Mã</th>
            <th>Tiêu đề &amp; Danh mục</th>
            <th>Khu vực</th>
            <th>Khung giờ</th>
            <th>Trạng thái</th>
            <th style="text-align:right">Chi tiết</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$danhSach): ?>
            <tr><td colspan="6" class="empty">Chưa có yêu cầu kiểm tra camera nào.</td></tr>
          <?php else: foreach ($danhSach as $q): ?>
            <tr>
              <td><b>#<?= (int)$q['MaYeuCau'] ?></b><br><small style="color:var(--muted)"><?= date('d/m/Y', strtotime($q['NgayGui'])) ?></small></td>
              <td><b><?= e($q['TieuDe']) ?></b><br><small style="color:var(--muted)"><?= e($q['TenDanhMuc']) ?> · <?= e($q['NguoiGui']) ?></small></td>
              <td><?= e($q['TenToaNha']) ?><br><small style="color:var(--muted)">Phòng <?= e($q['TenPhong']) ?></small></td>
              <td><small><?= date('H:i d/m', strtotime($q['KhungGioBatDau'])) ?> <?= svg_icon('arrow-right', '', 12) ?> <?= date('H:i d/m', strtotime($q['KhungGioKetThuc'])) ?></small></td>
              <td><?= statusBadge($q['TrangThai']) ?></td>
              <td style="text-align:right">
                <a href="index.php?c=yeucaucamera&a=theodoi&id=<?= (int)$q['MaYeuCau'] ?>" class="btn btn-ghost btn-sm">Xem chi tiết <?= svg_icon('arrow-right', '', 13) ?></a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
