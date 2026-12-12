<?php
$pageTitle = 'Hội thoại trao trả đồ thất lạc (UC2-04)';
$me = (int)currentUser()['MaUser'];
require __DIR__ . '/../layouts/header.php';
?>
<div class="card">
  <h2><?= svg_icon('message-square', '', 20) ?> Hội thoại trao trả đồ thất lạc</h2>
  <?php if (!$hoiThoais): ?>
    <p class="empty">Bạn chưa có cuộc hội thoại nào. Hãy vào mục "Tra cứu đồ thất lạc" và bấm "Liên hệ người đăng".</p>
  <?php else: ?>
  <div class="chat-layout">
    <div class="chat-list">
      <?php foreach ($hoiThoais as $ht): ?>
        <a href="index.php?c=lienhe&a=index&ht=<?= (int)$ht['MaHoiThoai'] ?>" class="chat-thread <?= ($activeConv && (int)$activeConv['MaHoiThoai'] === (int)$ht['MaHoiThoai']) ? 'active' : '' ?>">
          <b><?= e($ht['TenTaiSan']) ?></b>
          <div style="font-size:12px;color:var(--muted)"><?= e($ht['TieuDe']) ?></div>
          <small style="color:var(--primary)">Đối thoại với: <?= e((int)$ht['MaNguoiDang'] === $me ? $ht['TenNguoiLienHe'] : $ht['TenNguoiDang']) ?></small>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="chat-box">
      <?php if ($activeConv): ?>
        <div style="padding-bottom:8px;border-bottom:1px solid var(--line);margin-bottom:8px">
          <strong><?= e($activeConv['TieuDe']) ?></strong> <?= statusBadge($activeConv['TrangThaiTin']) ?>
        </div>
        <div class="chat-messages">
          <?php if (!$tinNhans): ?>
            <p class="empty">Hãy gửi tin nhắn đầu tiên để xác minh thông tin tài sản...</p>
          <?php else: foreach ($tinNhans as $m): ?>
            <div class="msg <?= (int)$m['MaNguoiGui'] === $me ? 'me' : 'other' ?>">
              <div><?= nl2br(e($m['NoiDung'])) ?></div>
              <small><?= e($m['HoTen']) ?> · <?= date('H:i d/m', strtotime($m['ThoiGianGui'])) ?></small>
            </div>
          <?php endforeach; endif; ?>
        </div>
        <?php if ($activeConv['TrangThaiTin'] === 'DANG_TIM'): ?>
        <form method="POST" style="display:flex;gap:8px;margin-top:10px">
          <input type="hidden" name="MaHoiThoai" value="<?= (int)$activeConv['MaHoiThoai'] ?>">
          <input type="text" name="NoiDung" required placeholder="Nhập nội dung tin nhắn trao đổi..." style="flex:1;padding:10px;border:1px solid #cbd5e1;border-radius:8px">
          <button type="submit" class="btn btn-primary">Gửi</button>
        </form>
        <?php else: ?>
        <p style="margin-top:8px;color:var(--muted);font-size:13px">Tin đăng này đã hoàn tất/đóng, không thể gửi thêm tin nhắn.</p>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
