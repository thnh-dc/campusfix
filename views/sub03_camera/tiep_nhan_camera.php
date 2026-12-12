<?php
$pageTitle = 'Tiếp nhận & Chuyển yêu cầu an ninh (UC3-02, UC3-03)';
$selectedId = (int)($_GET['id'] ?? 0);
$selectedYc = null;
if ($selectedId > 0) {
    foreach ($danhSach as $row) {
        if ((int)$row['MaYeuCau'] === $selectedId) {
            $selectedYc = $row;
            break;
        }
    }
}
require __DIR__ . '/../layouts/header.php';
?>

<?php if ($selectedYc): ?>
  <!-- MÀN HÌNH CHI TIẾT YÊU CẦU CAMERA & THAO TÁC DUYỆT / CHUYỂN AN NINH -->
  <div class="card">
    <div class="detail-header-bar">
      <div>
        <a href="index.php?c=tiepnhancamera&a=index" class="btn btn-ghost btn-sm" style="margin-bottom:8px"><?= svg_icon('arrow-left', '', 14) ?> Quay lại danh sách yêu cầu</a>
        <h2 style="margin:4px 0 0">Yêu cầu camera #<?= (int)$selectedYc['MaYeuCau'] ?> – <?= e($selectedYc['TieuDe']) ?></h2>
      </div>
      <div><?= statusBadge($selectedYc['TrangThai']) ?></div>
    </div>

    <div class="detail-info-grid">
      <div class="detail-meta-item">
        <small>Người gửi yêu cầu</small>
        <strong><?= e($selectedYc['NguoiGui']) ?></strong>
      </div>
      <div class="detail-meta-item">
        <small>Khu vực / Phòng học</small>
        <strong><?= e($selectedYc['TenToaNha'] . ' – Phòng ' . $selectedYc['TenPhong']) ?></strong>
      </div>
      <div class="detail-meta-item">
        <small>Khung giờ cần trích xuất</small>
        <strong><?= date('H:i d/m/Y', strtotime($selectedYc['KhungGioBatDau'])) ?> <?= svg_icon('arrow-right', '', 13) ?> <?= date('H:i d/m/Y', strtotime($selectedYc['KhungGioKetThuc'])) ?></strong>
      </div>
      <div class="detail-meta-item">
        <small>Ngày gửi</small>
        <strong><?= date('d/m/Y H:i', strtotime($selectedYc['NgayGui'])) ?></strong>
      </div>
    </div>

    <div class="detail-content-box">
      <div style="font-size:12px;font-weight:700;color:var(--muted);text-transform:uppercase;margin-bottom:6px">Lý do &amp; Diễn biến sự việc</div>
      <div><?= nl2br(e($selectedYc['LyDoYeuCau'])) ?></div>
      <?php if (!empty($selectedYc['ViTriChiTiet'])): ?>
        <div style="margin-top:8px;font-size:13px;color:var(--muted)"><b>Vị trí chi tiết:</b> <?= e($selectedYc['ViTriChiTiet']) ?></div>
      <?php endif; ?>
    </div>

    <div class="grid-2" style="margin-top:14px">
      <?php if ($selectedYc['TrangThai'] === 'CHO_DUYET'): ?>
        <form method="POST" class="std-form card" style="margin:0">
          <h3>1. Duyệt tiếp nhận (UC3-02)</h3>
          <input type="hidden" name="action" value="duyet">
          <input type="hidden" name="MaYeuCau" value="<?= (int)$selectedYc['MaYeuCau'] ?>">
          <label>Phân loại an ninh
            <select name="MaDanhMuc">
              <?php foreach ($danhMucs as $dm): ?>
                <option value="<?= (int)$dm['MaDanhMuc'] ?>" <?= $dm['MaDanhMuc'] == $selectedYc['MaDanhMuc'] ? 'selected' : '' ?>><?= e($dm['TenDanhMuc']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <button type="submit" class="btn btn-primary btn-sm">Duyệt yêu cầu</button>
        </form>

        <form method="POST" class="std-form card" style="margin:0">
          <h3>Từ chối yêu cầu</h3>
          <input type="hidden" name="action" value="tuchoi">
          <input type="hidden" name="MaYeuCau" value="<?= (int)$selectedYc['MaYeuCau'] ?>">
          <label>Lý do từ chối *
            <input type="text" name="LyDoTuChoi" required placeholder="VD: Khu vực không lắp đặt camera / vượt thời hạn lưu trữ">
          </label>
          <button type="submit" class="btn btn-danger btn-sm">Từ chối</button>
        </form>
      <?php else: ?>
        <form method="POST" class="std-form card" style="margin:0">
          <h3>2. Chuyển bộ phận an ninh (UC3-03)</h3>
          <input type="hidden" name="action" value="phancong">
          <input type="hidden" name="MaYeuCau" value="<?= (int)$selectedYc['MaYeuCau'] ?>">
          <label>Nhân viên an ninh phụ trách *
            <select name="MaNhanVien" required>
              <?php foreach ($nhanViens as $nv): ?>
                <option value="<?= (int)$nv['MaUser'] ?>"><?= e($nv['HoTen'] . ' (' . $nv['DonVi'] . ')') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Hạn trích xuất
            <input type="datetime-local" name="HanXuLy">
          </label>
          <label>Chỉ đạo kiểm tra
            <input type="text" name="GhiChu" placeholder="Góc camera số...">
          </label>
          <button type="submit" class="btn btn-success btn-sm">Chuyển an ninh xử lý</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

<?php else: ?>
  <!-- MÀN HÌNH DANH SÁCH TRƯỚC -->
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
      <div>
        <h2 style="margin:0 0 2px"><?= svg_icon('send', '', 20) ?> Danh sách yêu cầu kiểm tra camera chờ duyệt &amp; phân công</h2>
        <small style="color:var(--muted)">Chọn một yêu cầu để xem đầy đủ chi tiết và thực hiện duyệt, từ chối hoặc chuyển bộ phận an ninh.</small>
      </div>
      <span class="badge badge-primary"><?= count($danhSach) ?> yêu cầu đang chờ</span>
    </div>

    <?php if ($selectedId > 0): ?>
      <div class="alert alert-err"><?= svg_icon('alert-triangle', '', 16) ?> Không tìm thấy yêu cầu camera #<?= $selectedId ?> trong danh sách chờ duyệt/phân công.</div>
    <?php endif; ?>

    <?php if (!$danhSach): ?>
      <p class="empty">Hiện không có yêu cầu kiểm tra camera nào chờ duyệt.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl">
          <thead>
            <tr>
              <th>Mã</th>
              <th>Tiêu đề yêu cầu</th>
              <th>Khu vực / Phòng</th>
              <th>Người gửi</th>
              <th>Khung giờ trích xuất</th>
              <th>Trạng thái</th>
              <th style="text-align:right">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($danhSach as $yc): ?>
              <tr>
                <td><b>#<?= (int)$yc['MaYeuCau'] ?></b></td>
                <td><b><?= e($yc['TieuDe']) ?></b></td>
                <td><?= e($yc['TenToaNha']) ?><br><small style="color:var(--muted)">Phòng <?= e($yc['TenPhong']) ?></small></td>
                <td><?= e($yc['NguoiGui']) ?></td>
                <td><small><?= date('H:i d/m', strtotime($yc['KhungGioBatDau'])) ?> <?= svg_icon('arrow-right', '', 12) ?> <?= date('H:i d/m', strtotime($yc['KhungGioKetThuc'])) ?></small></td>
                <td><?= statusBadge($yc['TrangThai']) ?></td>
                <td style="text-align:right">
                  <a href="index.php?c=tiepnhancamera&a=index&id=<?= (int)$yc['MaYeuCau'] ?>" class="btn btn-primary btn-sm">
                    <?= $yc['TrangThai'] === 'CHO_DUYET' ? 'Xem chi tiết &amp; Duyệt ' . svg_icon('arrow-right', '', 13) : 'Xem chi tiết &amp; Chuyển ' . svg_icon('arrow-right', '', 13) ?>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
