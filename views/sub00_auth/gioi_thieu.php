<?php
$pageTitle = 'CampusFix – Hệ thống Hỗ trợ Tiện ích & An ninh';
$u = currentUser();
require __DIR__ . '/../layouts/header.php';
?>

<div class="intro-page">
  <!-- HERO SECTION -->
  <section class="intro-hero">
    <div class="intro-hero-grid" aria-hidden="true"></div>
    <div class="intro-container intro-hero-inner">
      <div class="intro-hero-copy">
        <div class="intro-eyebrow">
          <?= svg_icon('building-2', '', 14) ?>
          <span>TRƯỜNG ĐẠI HỌC QUY NHƠN </span>
        </div>
        <h1>Hệ thống hỗ trợ sự cố tiện ích &amp; an ninh trong trường đại học</h1>
        <p class="intro-lead">
          Giúp kết nối sinh viên, giảng viên và các đơn vị vận hành với bản đồ khuôn viên trực quan — chuẩn hóa quy trình tiếp nhận phản ánh cơ sở vật chất, tìm kiếm tài sản thất lạc và trích xuất camera an ninh.
        </p>

        <div class="intro-cta-group">
          <a href="index.php?c=auth&a=map" class="intro-btn-primary">
            <?= svg_icon('map', '', 18) ?>
            <span>Vào Bản đồ Khuôn viên </span>
            <?= svg_icon('arrow-right', '', 16) ?>
          </a>
          <?php if ($u): ?>
            <a href="index.php?c=suco&a=gui" class="intro-btn-secondary">
              <?= svg_icon('pen-line', '', 17) ?>
              <span>Gửi phản ánh sự cố</span>
            </a>
          <?php else: ?>
            <a href="index.php?c=auth&a=login" class="intro-btn-secondary">
              <?= svg_icon('key', '', 17) ?>
              <span>Đăng nhập hệ thống</span>
            </a>
          <?php endif; ?>
        </div>

        <div class="intro-trust-row">
          <span><?= svg_icon('check-circle', '', 15) ?> Xác định chính xác vị trí sự cố</span>
          <span><?= svg_icon('shield', '', 15) ?> Phân quyền &amp; kiểm duyệt chặt chẽ</span>
          <span><?= svg_icon('clock', '', 15) ?> Theo dõi tiến độ phản ánh một cách minh bạch</span>
        </div>
      </div>

      <div class="intro-hero-panel">
        <div class="intro-panel-head">
          <span class="intro-panel-label">TỔNG QUAN HỆ THỐNG</span>
          <span class="intro-status-pill">
            <span class="intro-status-dot"></span>
            Đang vận hành
          </span>
        </div>

        <div class="intro-kpi-grid">
          <div class="intro-kpi-item">
            <strong>Map</strong>
            <span>Xác định tòa nhà &amp; khu vực chính xác, nhanh chóng</span>
          </div>
          <div class="intro-kpi-item">
            <strong>Sự cố tiện ích</strong>
            <span>Phản ánh sự cố theo mức độ và theo dõi tiến độ xử lý</span>
          </div>
          <div class="intro-kpi-item">
            <strong>Thất lạc đồ</strong>
            <span>Diễn đàn tập trung, không phân tán thông tin, dễ dàng tra cứu</span>
          </div>
          <div class="intro-kpi-item">
            <strong>Kiểm tra Camera</strong>
            <span>Quy trình rõ ràng, cho phép theo dõi tiến độ </span>
          </div>
        </div>

        <div class="intro-panel-links">
          <a href="index.php?c=auth&a=map" class="intro-quick-link">
            <span class="intro-ql-ico"><?= svg_icon('map', '', 16) ?></span>
            <span>
              <strong>Bắt đầu ngay</strong>
              <small>Chọn trực tiếp tòa nhà &amp; phòng học</small>
            </span>
            <?= svg_icon('arrow-right', '', 15) ?>
          </a>
          <a href="index.php?c=tindang&a=tracuu" class="intro-quick-link">
            <span class="intro-ql-ico"><?= svg_icon('search', '', 16) ?></span>
            <span>
              <strong>Tra cứu đồ thất lạc</strong>
              <small>Tìm kiếm tài sản mất hoặc nhặt được</small>
            </span>
            <?= svg_icon('arrow-right', '', 15) ?>
          </a>
        </div>
      </div>
    </div>
  </section>

  <section class="intro-section intro-section-alt">
    <div class="intro-container">
      <div class="intro-section-head intro-reveal" data-reveal>
        <span class="intro-section-tag">VẤN ĐỀ THỰC TẾ</span>
        <h2>Hệ thống hướng tới giải quyết những bất cập trong khuôn viên trường đại học</h2>
        <p>Thay thế quy trình báo cáo rời rạc qua nhiều kênh bằng một hệ thống thống nhất, có thể định vị, đo lường và kiểm soát tiến độ.</p>
      </div>

      <div class="intro-problem-grid">
        <article class="intro-problem-card intro-reveal" data-reveal style="--reveal-delay: 0ms">
          <div class="intro-problem-top">
            <span class="intro-icon-box danger"><?= svg_icon('alert-triangle', '', 20) ?></span>
            <span class="intro-badge-tag">Sự cố về cơ sở vật chất</span>
          </div>
          <h3>Báo cáo thiếu trực quan, khó xác định vị trí</h3>
          <p class="intro-problem-desc">Sinh viên, giảng viên không biết gửi phản ánh thiết bị hỏng (điện, nước, máy chiếu, mạng) đến bộ phận nào, mô tả vị trí thiếu đồng nhất dẫn đến chậm khắc phục.</p>
          <div class="intro-solution-box">
            <strong><?= svg_icon('check-circle', '', 15) ?> Giải pháp</strong>
            <span>Chọn trực tiếp tòa nhà và phòng học trên bản đồ , đính kèm ảnh hiện trường; hệ thống phân công đúng kỹ thuật viên và cập nhật ảnh nghiệm thu sau xử lý.</span>
          </div>
        </article>

        <article class="intro-problem-card intro-reveal" data-reveal style="--reveal-delay: 100ms">
          <div class="intro-problem-top">
            <span class="intro-icon-box amber"><?= svg_icon('backpack', '', 20) ?></span>
            <span class="intro-badge-tag">Vấn đề thất lạc tài sản trong trường</span>
          </div>
          <h3>Thông tin mất &amp; nhặt đồ phân tán trên mạng xã hội</h3>
          <p class="intro-problem-desc">Tin báo mất tài sản dễ bị trôi trên các hội nhóm, dễ bị phân tán thông tin, thiếu bộ lọc theo khu vực khuôn viên và khó xác minh thông tin khi liên hệ trao trả.</p>
          <div class="intro-solution-box">
            <strong><?= svg_icon('check-circle', '', 15) ?> Giải pháp</strong>
            <span>Cung cấp trang tìm &amp; trả đồ tập trung theo từng tòa nhà, hỗ trợ hội thoại trực tiếp bảo mật và cơ chế kiểm duyệt tin vi phạm.</span>
          </div>
        </article>

        <article class="intro-problem-card intro-reveal" data-reveal style="--reveal-delay: 200ms">
          <div class="intro-problem-top">
            <span class="intro-icon-box navy"><?= svg_icon('video', '', 20) ?></span>
            <span class="intro-badge-tag">Vấn đề an ninh &amp; Cần trích xuất camera</span>
          </div>
          <h3>Yêu cầu trích xuất camera cần thực hiện thủ công, còn thiếu minh bạch</h3>
          <p class="intro-problem-desc">Việc xin trích xuất camera khi xảy ra sự việc mất nhiều thời gian xác nhận giấy tờ và người gửi khó theo dõi trạng thái xử lý.</p>
          <div class="intro-solution-box">
            <strong><?= svg_icon('check-circle', '', 15) ?> Giải pháp</strong>
            <span>Chuẩn hóa biểu mẫu yêu cầu theo khung giờ &amp; vị trí cụ thể, phê duyệt đa cấp và bàn giao dữ liệu trích xuất trực tuyến an toàn.</span>
          </div>
        </article>
      </div>
    </div>
  </section>

  <section class="intro-section">
    <div class="intro-container">
      <div class="intro-section-head intro-reveal" data-reveal>
        <span class="intro-section-tag">TÍNH NĂNG CỦA HỆ THỐNG</span>
        <h2>Cụ thể những tính năng hệ thống đã đạt được</h2>
        <p>Hệ thống được thiết kế đồng bộ phục vụ từ người dùng cuối (Sinh viên, Giảng viên) đến đội ngũ Tiếp nhận, Kỹ thuật, An ninh và Ban Quản trị.</p>
      </div>

      <div class="intro-feature-grid">
        <div class="intro-feature-card intro-reveal" data-reveal style="--reveal-delay: 0ms">
          <div class="intro-feature-ico"><?= svg_icon('map', '', 22) ?></div>
          <h3>Bản đồ Khuôn viên &amp; Tương tác</h3>
          <p>Mô phỏng trực quan toàn bộ giảng đường, khu thực hành, ký túc xá, nhà xe với chế độ Sáng/Chiều/Đêm, bộ lọc loại khu vực và cảnh báo điểm nóng sự cố.</p>
        </div>

        <div class="intro-feature-card intro-reveal" data-reveal style="--reveal-delay: 80ms">
          <div class="intro-feature-ico"><?= svg_icon('wrench', '', 22) ?></div>
          <h3>Tiếp nhận &amp; Xử lý Sự cố Tiện ích</h3>
          <p>Hỗ trợ gửi phản ánh kèm hình ảnh, duyệt và phân công nhân viên phụ trách, cập nhật kết quả và ảnh trước/sau theo quy trình khép kín.</p>
        </div>

        <div class="intro-feature-card intro-reveal" data-reveal style="--reveal-delay: 160ms">
          <div class="intro-feature-ico"><?= svg_icon('message-square', '', 22) ?></div>
          <h3>Tìm đồ &amp; Hội thoại Trao trả</h3>
          <p>Đăng tin báo mất hoặc nhặt được tài sản theo địa điểm, tra cứu nhanh và nhắn tin trao đổi trực tiếp giữa người mất và người nhặt.</p>
        </div>

        <div class="intro-feature-card intro-reveal" data-reveal style="--reveal-delay: 0ms">
          <div class="intro-feature-ico"><?= svg_icon('shield', '', 22) ?></div>
          <h3>Kiểm tra Camera &amp; An ninh</h3>
          <p>Quản lý yêu cầu trích xuất camera theo khoảng thời gian chính xác, phân công cán bộ an ninh kiểm tra và đính kèm kết quả trích xuất.</p>
        </div>

        <div class="intro-feature-card intro-reveal" data-reveal style="--reveal-delay: 80ms">
          <div class="intro-feature-ico"><?= svg_icon('users', '', 22) ?></div>
          <h3>Phân quyền 5 Vai trò Chuyên biệt</h3>
          <p>Tách bạch giao diện và quyền hạn cho Sinh viên/Giảng viên, Nhân viên tiếp nhận, Nhân viên sự cố, Nhân viên an ninh và Quản trị viên.</p>
        </div>

        <div class="intro-feature-card intro-reveal" data-reveal style="--reveal-delay: 160ms">
          <div class="intro-feature-ico"><?= svg_icon('bar-chart-2', '', 22) ?></div>
          <h3>Thống kê &amp; Xuất Báo cáo Điều hành</h3>
          <p>Biểu đồ trực quan mật độ sự cố và yêu cầu an ninh theo từng tòa nhà, xếp hạng khu vực trọng điểm và xuất báo cáo CSV phục vụ công tác quản lý.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="intro-section intro-section-alt">
    <div class="intro-container">
      <div class="intro-section-head intro-reveal" data-reveal>
        <span class="intro-section-tag">QUY TRÌNH XỬ LÝ</span>
        <h2>Xây dựng 4 bước xử lý khép kín từ tiếp nhận đến hoàn tất</h2>
      </div>

      <div class="intro-steps-grid">
        <div class="intro-step-card intro-reveal" data-reveal style="--reveal-delay: 0ms">
          <span class="intro-step-num">Bước 01</span>
          <h3>Chọn khu vực trên Bản đồ 3D</h3>
          <p>Tìm kiếm hoặc nhấp trực tiếp vào tòa nhà, chọn phòng học và loại dịch vụ hỗ trợ cần thiết.</p>
        </div>
        <div class="intro-step-card intro-reveal" data-reveal style="--reveal-delay: 80ms">
          <span class="intro-step-num">Bước 02</span>
          <h3>Gửi yêu cầu trực tuyến</h3>
          <p>Điền mô tả chi tiết, khung giờ hoặc đính kèm hình ảnh hiện trường để hệ thống ghi nhận.</p>
        </div>
        <div class="intro-step-card intro-reveal" data-reveal style="--reveal-delay: 160ms">
          <span class="intro-step-num">Bước 03</span>
          <h3>Duyệt &amp; Phân công xử lý</h3>
          <p>Bộ phận tiếp nhận kiểm tra tính hợp lệ và điều phối đến nhân viên kỹ thuật hoặc an ninh.</p>
        </div>
        <div class="intro-step-card intro-reveal" data-reveal style="--reveal-delay: 240ms">
          <span class="intro-step-num">Bước 04</span>
          <h3>Hoàn tất &amp; Thông báo kết quả</h3>
          <p>Cập nhật biên bản/hình ảnh nghiệm thu và gửi thông báo tự động về tài khoản người gửi.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="intro-cta-banner">
    <div class="intro-container intro-cta-banner-inner intro-reveal" data-reveal>
      <div>
        <h2>Bạn đang gặp vấn đề trong khuôn viên trường?</h2>
        <p>Vào ngay bản đồ Trường Đại học Quy Nhơn để gửi phản ánh sự cố, tra cứu đồ thất lạc hoặc yêu cầu hỗ trợ an ninh ngay!</p>
      </div>
      <a href="index.php?c=auth&a=map" class="intro-btn-primary intro-btn-lg">
        <?= svg_icon('map', '', 19) ?>
        <span>Vào trang bản đồ QNU</span>
        <?= svg_icon('arrow-right', '', 17) ?>
      </a>
    </div>
  </section>
</div>

<script>
(function() {
  const items = document.querySelectorAll('[data-reveal]');
  if (!items.length) return;
  if (!('IntersectionObserver' in window)) {
    items.forEach(el => el.classList.add('is-visible'));
    return;
  }
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
      } else {
        entry.target.classList.remove('is-visible');
      }
    });
  }, {
    threshold: 0.12,
    rootMargin: '0px 0px -30px 0px'
  });
  items.forEach(el => observer.observe(el));
})();
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
