<?php
$pageTitle = 'Tra cứu nghiệp vụ & Kiểm duyệt tin vi phạm (UC4-06 -> UC4-08)';
$loai = $_GET['loai'] ?? '';
$selectedId = (int)($_GET['id'] ?? 0);
$detail = null;

if ($selectedId > 0) {
    if ($loai === 'timdo') {
        foreach ($tinDos as $row) if ((int)$row['MaTinDang'] === $selectedId) { $detail = $row; break; }
    } elseif ($loai === 'suco') {
        foreach ($suCos as $row) if ((int)$row['MaPhanAnh'] === $selectedId) { $detail = $row; break; }
    } elseif ($loai === 'camera') {
        foreach ($cameras as $row) if ((int)$row['MaYeuCau'] === $selectedId) { $detail = $row; break; }
    }
}
require __DIR__ . '/../layouts/header.php';
?>

<?php if ($detail && $loai === 'timdo'): ?>
  <!-- CHI TIẾT TIN ĐĂNG TÌM ĐỒ (UC4-07) + XÓA TIN VI PHẠM (UC4-08) -->
  <div class="card">
    <div class="detail-header-bar">
      <div>
        <a href="index.php?c=nghiepvu&a=index" class="btn btn-ghost btn-sm" style="margin-bottom:8px"><?= svg_icon('arrow-left', '', 14) ?> Quay lại danh sách nghiệp vụ</a>
        <h2 style="margin:4px 0 0">Tin đồ thất lạc #<?= (int)$detail['MaTinDang'] ?> – <?= e($detail['TieuDe']) ?></h2>
      </div>
      <div><?= statusBadge($detail['TrangThai']) ?></div>
    </div>

    <div class="detail-info-grid">
      <div class="detail-meta-item"><small>Người đăng</small><strong><?= e($detail['HoTen']) ?></strong></div>
      <div class="detail-meta-item"><small>Tài sản</small><strong><?= e($detail['TenTaiSan']) ?></strong></div>
      <div class="detail-meta-item"><small>Khu vực / Phòng</small><strong><?= e($detail['TenToaNha'] . ' – Phòng ' . $detail['TenPhong']) ?></strong></div>
      <div class="detail-meta-item"><small>Ngày đăng</small><strong><?= date('d/m/Y H:i', strtotime($detail['NgayDang'])) ?></strong></div>
    </div>

    <div class="detail-content-box">
      <div style="font-size:12px;font-weight:700;color:var(--muted);text-transform:uppercase;margin-bottom:6px">Mô tả chi tiết tài sản</div>
      <div><?= nl2br(e($detail['MoTa'])) ?></div>
    </div>

    <form method="POST" class="std-form card" style="margin:0;border-color:#fecaca;background:#fff5f5" onsubmit="return confirm('Xác nhận xóa tin đăng vi phạm này?')">
      <h3 style="color:var(--danger)"><?= svg_icon('trash-2', '', 17) ?> Gỡ bỏ tin đăng vi phạm / giả mạo (UC4-08)</h3>
      <input type="hidden" name="action" value="xoa_tin">
      <input type="hidden" name="MaTinDang" value="<?= (int)$detail['MaTinDang'] ?>">
      <label>Lý do xóa tin *
        <input type="text" name="LyDoXoa" required placeholder="Nhập lý do vi phạm để gửi thông báo cho người đăng...">
      </label>
      <button type="submit" class="btn btn-danger btn-sm">Xác nhận xóa tin</button>
    </form>
  </div>

<?php elseif ($detail && $loai === 'suco'): ?>
  <!-- CHI TIẾT PHẢN ÁNH SỰ CỐ (UC4-07) -->
  <div class="card">
    <div class="detail-header-bar">
      <div>
        <a href="index.php?c=nghiepvu&a=index" class="btn btn-ghost btn-sm" style="margin-bottom:8px"><?= svg_icon('arrow-left', '', 14) ?> Quay lại danh sách nghiệp vụ</a>
        <h2 style="margin:4px 0 0">Phản ánh sự cố #<?= (int)$detail['MaPhanAnh'] ?> – <?= e($detail['TieuDe']) ?></h2>
      </div>
      <div style="display:flex;gap:8px;align-items:center">
        <?= priorityBadge($detail['MucDoUuTien']) ?>
        <?= statusBadge($detail['TrangThai']) ?>
      </div>
    </div>

    <div class="detail-info-grid">
      <div class="detail-meta-item"><small>Danh mục</small><strong><?= e($detail['TenDanhMuc']) ?></strong></div>
      <div class="detail-meta-item"><small>Người gửi</small><strong><?= e($detail['HoTen']) ?></strong></div>
      <div class="detail-meta-item"><small>Khu vực / Phòng</small><strong><?= e($detail['TenToaNha'] . ' – Phòng ' . $detail['TenPhong']) ?></strong></div>
      <div class="detail-meta-item"><small>Thời gian gửi</small><strong><?= date('d/m/Y H:i', strtotime($detail['NgayGui'])) ?></strong></div>
    </div>

    <div class="detail-content-box">
      <div style="font-size:12px;font-weight:700;color:var(--muted);text-transform:uppercase;margin-bottom:6px">Nội dung sự cố</div>
      <div><?= nl2br(e($detail['NoiDung'])) ?></div>
    </div>
  </div>

<?php elseif ($detail && $loai === 'camera'): ?>
  <!-- CHI TIẾT YÊU CẦU CAMERA (UC4-07) -->
  <div class="card">
    <div class="detail-header-bar">
      <div>
        <a href="index.php?c=nghiepvu&a=index" class="btn btn-ghost btn-sm" style="margin-bottom:8px"><?= svg_icon('arrow-left', '', 14) ?> Quay lại danh sách nghiệp vụ</a>
        <h2 style="margin:4px 0 0">Yêu cầu camera #<?= (int)$detail['MaYeuCau'] ?> – <?= e($detail['TieuDe']) ?></h2>
      </div>
      <div><?= statusBadge($detail['TrangThai']) ?></div>
    </div>

    <div class="detail-info-grid">
      <div class="detail-meta-item"><small>Danh mục an ninh</small><strong><?= e($detail['TenDanhMuc']) ?></strong></div>
      <div class="detail-meta-item"><small>Người gửi</small><strong><?= e($detail['HoTen']) ?></strong></div>
      <div class="detail-meta-item"><small>Khu vực / Phòng</small><strong><?= e($detail['TenToaNha'] . ' – Phòng ' . $detail['TenPhong']) ?></strong></div>
      <div class="detail-meta-item"><small>Khung giờ</small><strong><?= date('H:i d/m/Y', strtotime($detail['KhungGioBatDau'])) ?> <?= svg_icon('arrow-right', '', 13) ?> <?= date('H:i d/m/Y', strtotime($detail['KhungGioKetThuc'])) ?></strong></div>
    </div>

    <div class="detail-content-box">
      <div style="font-size:12px;font-weight:700;color:var(--muted);text-transform:uppercase;margin-bottom:6px">Lý do yêu cầu kiểm tra</div>
      <div><?= nl2br(e($detail['LyDoYeuCau'])) ?></div>
    </div>
  </div>

<?php else: ?>
  <!-- MÀN HÌNH DANH SÁCH TRƯỚC (UC4-06) -->
  <div class="card">
    <h2><?= svg_icon('archive', '', 20) ?> Danh sách tin đăng tìm đồ &amp; kiểm duyệt (SUB-02)</h2>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>Mã</th><th>Tiêu đề tin</th><th>Người đăng</th><th>Khu vực</th><th>Trạng thái</th><th style="text-align:right">Thao tác</th></tr></thead>
        <tbody>
          <?php if (!$tinDos): ?>
            <tr><td colspan="6" class="empty">Chưa có tin đăng nào.</td></tr>
          <?php else: foreach ($tinDos as $t): ?>
            <tr>
              <td><b>#<?= (int)$t['MaTinDang'] ?></b></td>
              <td><b><?= e($t['TieuDe']) ?></b></td>
              <td><?= e($t['HoTen']) ?></td>
              <td><?= e($t['TenToaNha']) ?></td>
              <td><?= statusBadge($t['TrangThai']) ?></td>
              <td style="text-align:right">
                <a href="index.php?c=nghiepvu&a=index&loai=timdo&id=<?= (int)$t['MaTinDang'] ?>" class="btn btn-primary btn-sm">Xem chi tiết <?= svg_icon('arrow-right', '', 13) ?></a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="grid-2">
    <div class="card">
      <h3>Phản ánh sự cố gần đây (SUB-01)</h3>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th>Mã</th><th>Tiêu đề</th><th>Tòa nhà</th><th>Trạng thái</th><th style="text-align:right">Chi tiết</th></tr></thead>
          <tbody>
            <?php foreach ($suCos as $s): ?>
              <tr>
                <td><b>#<?= (int)$s['MaPhanAnh'] ?></b></td>
                <td><?= e($s['TieuDe']) ?></td>
                <td><?= e($s['TenToaNha']) ?></td>
                <td><?= statusBadge($s['TrangThai']) ?></td>
                <td style="text-align:right"><a href="index.php?c=nghiepvu&a=index&loai=suco&id=<?= (int)$s['MaPhanAnh'] ?>" class="btn btn-ghost btn-sm">Xem <?= svg_icon('arrow-right', '', 13) ?></a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h3>Yêu cầu camera gần đây (SUB-03)</h3>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th>Mã</th><th>Tiêu đề</th><th>Tòa nhà</th><th>Trạng thái</th><th style="text-align:right">Chi tiết</th></tr></thead>
          <tbody>
            <?php foreach ($cameras as $c): ?>
              <tr>
                <td><b>#<?= (int)$c['MaYeuCau'] ?></b></td>
                <td><?= e($c['TieuDe']) ?></td>
                <td><?= e($c['TenToaNha']) ?></td>
                <td><?= statusBadge($c['TrangThai']) ?></td>
                <td style="text-align:right"><a href="index.php?c=nghiepvu&a=index&loai=camera&id=<?= (int)$c['MaYeuCau'] ?>" class="btn btn-ghost btn-sm">Xem <?= svg_icon('arrow-right', '', 13) ?></a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
