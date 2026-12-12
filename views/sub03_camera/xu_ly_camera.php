<?php
$pageTitle = 'Cập nhật kết quả kiểm tra camera (UC3-04)';
$selectedId = (int)($_GET['id'] ?? 0);
$selectedNv = null;
if ($selectedId > 0) {
    foreach ($nhiemVus as $row) {
        if ((int)$row['MaYeuCau'] === $selectedId) {
            $selectedNv = $row;
            break;
        }
    }
}
require __DIR__ . '/../layouts/header.php';
?>

<?php if ($selectedNv): ?>
  <!-- MÀN HÌNH CHI TIẾT NHIỆM VỤ CAMERA & CẬP NHẬT KẾT QUẢ -->
  <div class="card">
    <div class="detail-header-bar">
      <div>
        <a href="index.php?c=kiemtracamera&a=index" class="btn btn-ghost btn-sm" style="margin-bottom:8px"><?= svg_icon('arrow-left', '', 14) ?> Quay lại danh sách nhiệm vụ</a>
        <h2 style="margin:4px 0 0">Yêu cầu camera #<?= (int)$selectedNv['MaYeuCau'] ?> – <?= e($selectedNv['TieuDe']) ?></h2>
      </div>
      <div><?= statusBadge($selectedNv['TrangThaiYC']) ?></div>
    </div>

    <div class="detail-info-grid">
      <div class="detail-meta-item">
        <small>Khu vực / Phòng học</small>
        <strong><?= e($selectedNv['TenToaNha'] . ' – Phòng ' . $selectedNv['TenPhong']) ?></strong>
      </div>
      <div class="detail-meta-item">
        <small>Khung giờ cần kiểm tra</small>
        <strong><?= date('H:i d/m/Y', strtotime($selectedNv['KhungGioBatDau'])) ?> <?= svg_icon('arrow-right', '', 13) ?> <?= date('H:i d/m/Y', strtotime($selectedNv['KhungGioKetThuc'])) ?></strong>
      </div>
      <div class="detail-meta-item">
        <small>Trạng thái nhiệm vụ</small>
        <strong><?= statusBadge($selectedNv['TrangThai']) ?></strong>
      </div>
    </div>

    <div class="detail-content-box">
      <div style="font-size:12px;font-weight:700;color:var(--muted);text-transform:uppercase;margin-bottom:6px">Nội dung sự việc cần trích xuất</div>
      <div><?= nl2br(e($selectedNv['LyDoYeuCau'])) ?></div>
      <?php if (!empty($selectedNv['GhiChu'])): ?>
        <div style="margin-top:10px;padding-top:10px;border-top:1px dashed var(--line);font-size:13px;color:var(--text-2)">
          <b>Chỉ đạo từ bộ phận tiếp nhận:</b> <?= e($selectedNv['GhiChu']) ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($selectedNv['TrangThai'] !== 'HOAN_THANH'): ?>
      <form method="POST" enctype="multipart/form-data" class="std-form card" style="margin:0">
        <h3><?= svg_icon('video', '', 18) ?> Cập nhật kết quả kiểm tra camera (UC3-04)</h3>
        <input type="hidden" name="MaYeuCau" value="<?= (int)$selectedNv['MaYeuCau'] ?>">
        <input type="hidden" name="MaPhanCong" value="<?= (int)$selectedNv['MaPhanCong'] ?>">
        <div class="row">
          <label>Kết quả trích xuất *
            <select name="KetQuaKiemTra">
              <option value="CO_PHAT_HIEN">Có phát hiện thông tin liên quan</option>
              <option value="KHONG_PHAT_HIEN">Không phát hiện bất thường</option>
              <option value="KHONG_CO_DU_LIEU">Không có dữ liệu camera</option>
            </select>
          </label>
          <label>Tệp trích xuất (Ảnh chụp / Video MP4 ≤ 20MB)
            <input type="file" name="tep_trich_xuat" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm">
          </label>
        </div>
        <label>Kết luận kiểm tra *
          <textarea name="KetLuan" rows="3" required placeholder="Ghi rõ nội dung ghi nhận được từ hệ thống camera..."></textarea>
        </label>
        <label>Ghi chú bảo mật / hướng dẫn nhận lại tài sản
          <input type="text" name="GhiChu">
        </label>
        <button type="submit" class="btn btn-primary btn-sm">Hoàn tất &amp; Gửi kết quả</button>
      </form>
    <?php else: ?>
      <div class="alert alert-ok"><?= svg_icon('check-circle', '', 16) ?> Yêu cầu kiểm tra camera này đã được hoàn tất và gửi kết quả.</div>
    <?php endif; ?>
  </div>

<?php else: ?>
  <!-- MÀN HÌNH DANH SÁCH TRƯỚC -->
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
      <div>
        <h2 style="margin:0 0 2px"><?= svg_icon('video', '', 20) ?> Danh sách yêu cầu trích xuất camera được giao</h2>
        <small style="color:var(--muted)">Chọn một yêu cầu bên dưới để xem chi tiết khung giờ và cập nhật kết quả kiểm tra camera.</small>
      </div>
      <span class="badge badge-primary"><?= count($nhiemVus) ?> nhiệm vụ</span>
    </div>

    <?php if (!$nhiemVus): ?>
      <p class="empty">Chưa có nhiệm vụ kiểm tra camera nào.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl">
          <thead>
            <tr>
              <th>Mã</th>
              <th>Tiêu đề yêu cầu</th>
              <th>Khu vực / Phòng</th>
              <th>Khung giờ trích xuất</th>
              <th>Trạng thái</th>
              <th style="text-align:right">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($nhiemVus as $nv): ?>
              <tr>
                <td><b>#<?= (int)$nv['MaYeuCau'] ?></b></td>
                <td><b><?= e($nv['TieuDe']) ?></b></td>
                <td><?= e($nv['TenToaNha']) ?><br><small style="color:var(--muted)">Phòng <?= e($nv['TenPhong']) ?></small></td>
                <td><small><?= date('H:i d/m', strtotime($nv['KhungGioBatDau'])) ?> <?= svg_icon('arrow-right', '', 12) ?> <?= date('H:i d/m', strtotime($nv['KhungGioKetThuc'])) ?></small></td>
                <td><?= statusBadge($nv['TrangThaiYC']) ?></td>
                <td style="text-align:right">
                  <a href="index.php?c=kiemtracamera&a=index&id=<?= (int)$nv['MaYeuCau'] ?>" class="btn <?= $nv['TrangThai'] === 'HOAN_THANH' ? 'btn-ghost' : 'btn-primary' ?> btn-sm">
                    <?= $nv['TrangThai'] === 'HOAN_THANH' ? 'Xem chi tiết ' . svg_icon('arrow-right', '', 13) : 'Xem &amp; Cập nhật ' . svg_icon('arrow-right', '', 13) ?>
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
