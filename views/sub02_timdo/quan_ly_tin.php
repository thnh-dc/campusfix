<?php
$pageTitle = 'Quản lý tin của tôi (UC2-05)';
require __DIR__ . '/../layouts/header.php';
?>
<div class="card">
  <h2><?= svg_icon('folder-kanban', '', 20) ?> Quản lý tin đăng tìm / trả đồ của tôi</h2>
  <div class="table-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th>Loại tin</th>
          <th>Tiêu đề & Tài sản</th>
          <th>Khu vực</th>
          <th>Hội thoại</th>
          <th>Trạng thái</th>
          <th>Cập nhật trạng thái</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$tinCuaToi): ?>
          <tr><td colspan="6" class="empty">Bạn chưa đăng tin nào.</td></tr>
        <?php else: foreach ($tinCuaToi as $t): ?>
          <tr>
            <td><?= $t['LoaiTin'] === 'NHAT_DUOC' ? 'Nhặt được đồ' : 'Báo mất đồ' ?></td>
            <td><b><?= e($t['TieuDe']) ?></b><br><small><?= e($t['TenTaiSan']) ?></small></td>
            <td><?= e($t['TenToaNha'] . ' - ' . $t['TenPhong']) ?></td>
            <td><a href="index.php?c=lienhe&a=index" style="color:var(--primary)"><?= (int)$t['SoHoiThoai'] ?> hội thoại</a></td>
            <td><?= statusBadge($t['TrangThai']) ?></td>
            <td>
              <?php if ($t['TrangThai'] === 'DANG_TIM'): ?>
              <form method="POST" style="display:flex;gap:6px">
                <input type="hidden" name="MaTinDang" value="<?= (int)$t['MaTinDang'] ?>">
                <select name="TrangThai" style="padding:5px;border-radius:6px;border:1px solid #cbd5e1">
                  <option value="DA_TRA">Đã tìm thấy / Đã trao trả</option>
                  <option value="DONG">Đóng tin đăng</option>
                </select>
                <button type="submit" class="btn btn-success btn-sm">Lưu</button>
              </form>
              <?php else: ?>
                <small class="muted">Đã kết thúc</small>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
