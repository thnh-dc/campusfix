<?php
$pageTitle = 'Tra cứu đồ thất lạc (UC2-03)';
$me = (int)currentUser()['MaUser'];
require __DIR__ . '/../layouts/header.php';
?>
<div class="card">
  <h2><?= svg_icon('search', '', 20) ?> Tra cứu tin tìm đồ & trả đồ thất lạc</h2>
  <form method="GET" class="filter-bar">
    <input type="hidden" name="c" value="tindang">
    <input type="hidden" name="a" value="tracuu">
    <div>
      <label style="font-size:12px">Từ khóa tài sản</label>
      <input type="text" name="kw" value="<?= e($_GET['kw'] ?? '') ?>" placeholder="Ví, thẻ SV, chìa khóa, laptop...">
    </div>
    <div>
      <label style="font-size:12px">Loại tin</label>
      <select name="loai">
        <option value="">-- Tất cả --</option>
        <option value="MAT_DO" <?= ($_GET['loai'] ?? '') === 'MAT_DO' ? 'selected' : '' ?>>Tin báo mất đồ</option>
        <option value="NHAT_DUOC" <?= ($_GET['loai'] ?? '') === 'NHAT_DUOC' ? 'selected' : '' ?>>Tin nhặt được đồ</option>
      </select>
    </div>
    <div>
      <label style="font-size:12px">Tòa nhà</label>
      <select name="toanha">
        <option value="0">-- Tất cả khu vực --</option>
        <?php foreach ($toaNhas as $tn): ?>
          <option value="<?= (int)$tn['MaToaNha'] ?>" <?= ((int)($_GET['toanha'] ?? 0) === (int)$tn['MaToaNha']) ? 'selected' : '' ?>><?= e($tn['TenToaNha']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="flex:0"><button type="submit" class="btn btn-primary">Tìm kiếm</button></div>
  </form>

  <div class="grid-3">
    <?php if (!$tinDangs): ?>
      <p class="empty">Không tìm thấy tin đăng phù hợp.</p>
    <?php else: foreach ($tinDangs as $t): ?>
      <div class="card" style="margin:0;display:flex;flex-direction:column;justify-content:space-between">
        <div>
          <div style="display:flex;justify-content:space-between;gap:6px;margin-bottom:8px">
            <span class="badge <?= $t['LoaiTin'] === 'NHAT_DUOC' ? 'badge-success' : 'badge-warn' ?>">
              <?= $t['LoaiTin'] === 'NHAT_DUOC' ? 'Nhặt được đồ' : 'Báo mất đồ' ?>
            </span>
            <?= statusBadge($t['TrangThai']) ?>
          </div>
          <?php if ($t['AnhTaiSan']): ?>
            <img src="<?= e($t['AnhTaiSan']) ?>" alt="Ảnh tài sản" style="width:100%;height:150px;object-fit:cover;border-radius:8px;margin-bottom:8px">
          <?php endif; ?>
          <h4 style="margin:0 0 6px"><?= e($t['TieuDe']) ?></h4>
          <p style="font-size:13px;margin:0 0 6px"><b>Tài sản:</b> <?= e($t['TenTaiSan']) ?></p>
          <p style="font-size:13px;color:var(--muted);margin:0 0 8px"><?= e($t['MoTa']) ?></p>
          <p style="font-size:12px;color:var(--muted)">
            <?= svg_icon('map-pin', '', 13) ?> <?= e($t['TenToaNha'] . ' - ' . $t['TenPhong']) ?><br>
            <?= svg_icon('user', '', 13) ?> <?= e($t['NguoiDang']) ?> · <?= svg_icon('clock', '', 13) ?> <?= date('d/m/Y H:i', strtotime($t['ThoiGianPhatSinh'])) ?>
          </p>
        </div>
        <div style="margin-top:10px">
          <?php if ((int)$t['MaNguoiDang'] !== $me && $t['TrangThai'] === 'DANG_TIM'): ?>
            <a href="index.php?c=lienhe&a=index&tin=<?= (int)$t['MaTinDang'] ?>" class="btn btn-primary btn-sm" style="width:100%;text-align:center"><?= svg_icon('message-square', '', 14) ?> Liên hệ người đăng</a>
          <?php elseif ((int)$t['MaNguoiDang'] === $me): ?>
            <a href="index.php?c=tindang&a=quanly" class="btn btn-ghost btn-sm" style="width:100%;text-align:center">Quản lý tin của bạn</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
