<?php
$pageTitle = 'Thống kê số liệu & Xuất báo cáo (UC4-11)';
require __DIR__ . '/../layouts/header.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px">
  <div>
    <h2 style="margin:0 0 2px"><?= svg_icon('bar-chart-2', '', 20) ?> Thống kê số liệu toàn hệ thống</h2>
    <small style="color:var(--muted)">Tổng hợp dữ liệu phản ánh sự cố tiện ích, đồ thất lạc và yêu cầu kiểm tra camera theo thời gian thực.</small>
  </div>
  <a href="index.php?c=thongke&a=index&export=csv" class="btn btn-success"><?= svg_icon('download', '', 15) ?> Xuất báo cáo CSV (Excel)</a>
</div>

<div class="grid-3" style="margin-bottom:20px">
  <div class="kpi-card">
    <span class="lbl">Sự cố tiện ích đã xử lý / Tổng tiếp nhận</span>
    <span class="num"><?= $suCoXong ?> / <?= $tongSuCo ?></span>
  </div>
  <div class="kpi-card" style="border-left-color:#16a34a">
    <span class="lbl">Tài sản đã trao trả / Tổng tin đăng</span>
    <span class="num" style="color:#16a34a"><?= $tinDaTra ?> / <?= $tongTinDo ?></span>
  </div>
  <div class="kpi-card" style="border-left-color:#ea580c">
    <span class="lbl">Yêu cầu camera hoàn thành / Tổng yêu cầu</span>
    <span class="num" style="color:#ea580c"><?= $camXong ?> / <?= $tongCamera ?></span>
  </div>
</div>

<!-- BIỂU ĐỒ CỘT THỐNG KÊ THEO TÒA NHÀ / KHU VỰC CÓ PHÁT SINH -->
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
    <div>
      <h3 style="margin:0 0 4px"><?= svg_icon('trending-up', '', 17) ?> Biểu đồ cột: Phản ánh sự cố tiện ích &amp; Yêu cầu kiểm tra camera theo Tòa nhà / Khu vực</h3>
      <small style="color:var(--muted)">Chỉ hiển thị các tòa nhà/khu vực đã có phát sinh dữ liệu phản ánh sự cố hoặc yêu cầu kiểm tra camera.</small>
    </div>
    <div class="chart-legend">
      <span class="chart-legend-item"><i style="background:linear-gradient(180deg,#38bdf8,#2563eb)"></i> Phản ánh sự cố tiện ích</span>
      <span class="chart-legend-item"><i style="background:linear-gradient(180deg,#fbbf24,#ea580c)"></i> Yêu cầu kiểm tra camera</span>
    </div>
  </div>

  <?php if (empty($chartData)): ?>
    <p class="empty" style="padding:18px 0;margin:0">Chưa có tòa nhà/khu vực nào phát sinh phản ánh sự cố tiện ích hoặc yêu cầu kiểm tra camera.</p>
  <?php else: ?>
    <div class="chart-scroll-wrap" id="chart-container" style="position:relative">
      <canvas id="building-bar-chart" height="340"></canvas>
      <div id="chart-tooltip" class="chart-tooltip" hidden></div>
    </div>
  <?php endif; ?>
</div>

<!-- XẾP HẠNG TỪ BIỂU ĐỒ THỐNG KÊ -->
<div class="grid-2" style="margin-bottom:20px">
  <div class="card" style="margin-bottom:0">
    <h3 style="color:#2563eb"><?= svg_icon('trophy', '', 17) ?> Xếp hạng khu vực phát sinh nhiều Sự cố tiện ích</h3>
    <?php if (empty($xepHangSuCo)): ?>
      <p class="empty" style="margin:0">Chưa ghi nhận phát sinh sự cố tiện ích tại các tòa nhà/khu vực.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl">
          <thead>
            <tr>
              <th>Hạng</th>
              <th>Ký hiệu</th>
              <th>Tòa nhà / Khu vực</th>
              <th>Số sự cố</th>
              <th>Tỷ trọng</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($xepHangSuCo as $item): ?>
              <?php
                $badgeCls = match ($item['hang']) {
                    1 => 'badge-danger',
                    2 => 'badge-warn',
                    3 => 'badge-primary',
                    default => 'badge-muted',
                };
                $medal = match ($item['hang']) {
                    1, 2, 3 => svg_icon('medal', '', 13) . ' ',
                    default => '',
                };
              ?>
              <tr>
                <td><span class="badge <?= $badgeCls ?>"><?= $medal ?>Hạng <?= (int)$item['hang'] ?></span></td>
                <td><code><?= e($item['kyHieu']) ?></code></td>
                <td><b><?= e($item['tenToaNha']) ?></b></td>
                <td><b><?= (int)$item['soSuCo'] ?></b></td>
                <td><?= number_format((float)$item['tyLe'], 1) ?>%</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card" style="margin-bottom:0">
    <h3 style="color:#ea580c"><?= svg_icon('shield', '', 17) ?> Xếp hạng khu vực phát sinh nhiều Yêu cầu an ninh (Camera)</h3>
    <?php if (empty($xepHangAnNinh)): ?>
      <p class="empty" style="margin:0">Chưa ghi nhận yêu cầu kiểm tra camera tại các tòa nhà/khu vực.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl">
          <thead>
            <tr>
              <th>Hạng</th>
              <th>Ký hiệu</th>
              <th>Tòa nhà / Khu vực</th>
              <th>Số yêu cầu</th>
              <th>Tỷ trọng</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($xepHangAnNinh as $item): ?>
              <?php
                $badgeCls = match ($item['hang']) {
                    1 => 'badge-danger',
                    2 => 'badge-warn',
                    3 => 'badge-primary',
                    default => 'badge-muted',
                };
                $medal = match ($item['hang']) {
                    1, 2, 3 => svg_icon('medal', '', 13) . ' ',
                    default => '',
                };
              ?>
              <tr>
                <td><span class="badge <?= $badgeCls ?>"><?= $medal ?>Hạng <?= (int)$item['hang'] ?></span></td>
                <td><code><?= e($item['kyHieu']) ?></code></td>
                <td><b><?= e($item['tenToaNha']) ?></b></td>
                <td><b><?= (int)$item['soCamera'] ?></b></td>
                <td><?= number_format((float)$item['tyLe'], 1) ?>%</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <h3>Tổng hợp phát sinh theo từng Tòa nhà / Khu vực</h3>
  <div class="table-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th>Ký hiệu</th>
          <th>Tên tòa nhà / Khu vực</th>
          <th>Sự cố tiện ích</th>
          <th>Tin đồ thất lạc</th>
          <th>Yêu cầu camera</th>
          <th>Tổng cộng</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($theoToaNha as $r): ?>
          <tr>
            <td><code><?= e($r['KyHieu']) ?></code></td>
            <td><b><?= e($r['TenToaNha']) ?></b></td>
            <td><?= (int)$r['SoSuCo'] ?></td>
            <td><?= (int)$r['SoTinDo'] ?></td>
            <td><?= (int)$r['SoCamera'] ?></td>
            <td><b><?= (int)$r['SoSuCo'] + (int)$r['SoTinDo'] + (int)$r['SoCamera'] ?></b></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (!empty($chartData)): ?>
<script>
(function() {
  const chartData = <?= json_encode($chartData, JSON_UNESCAPED_UNICODE) ?>;
  const container = document.getElementById('chart-container');
  const canvas = document.getElementById('building-bar-chart');
  const tooltip = document.getElementById('chart-tooltip');
  if (!container || !canvas || !chartData.length) return;

  const ctx = canvas.getContext('2d');
  let hitRegions = [];

  function drawRoundedTopBar(x, y, w, h, r) {
    if (h <= 0) return;
    const rad = Math.min(r, w / 2, h);
    ctx.beginPath();
    ctx.moveTo(x, y + h);
    ctx.lineTo(x, y + rad);
    ctx.quadraticCurveTo(x, y, x + rad, y);
    ctx.lineTo(x + w - rad, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + rad);
    ctx.lineTo(x + w, y + h);
    ctx.closePath();
    ctx.fill();
  }

  function drawChart() {
    const dpr = window.devicePixelRatio || 1;
    const minGroupWidth = 114;
    const padLeft = 48;
    const padRight = 24;
    const padTop = 32;
    const padBottom = 64;

    const wrapWidth = container.clientWidth || 720;
    const cssWidth = Math.max(wrapWidth, padLeft + padRight + chartData.length * minGroupWidth);
    const cssHeight = 340;

    canvas.style.width = cssWidth + 'px';
    canvas.style.height = cssHeight + 'px';
    canvas.width = Math.floor(cssWidth * dpr);
    canvas.height = Math.floor(cssHeight * dpr);

    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, cssWidth, cssHeight);

    const plotW = cssWidth - padLeft - padRight;
    const plotH = cssHeight - padTop - padBottom;

    const rawMax = Math.max(...chartData.map(d => Math.max(d.soSuCo, d.soCamera)), 1);
    const step = rawMax <= 5 ? 1 : Math.ceil(rawMax / 5);
    const maxVal = step * Math.ceil(rawMax / step);

    ctx.font = '600 12px "Plus Jakarta Sans", "Segoe UI", sans-serif';
    ctx.textAlign = 'right';
    ctx.textBaseline = 'middle';

    for (let v = 0; v <= maxVal; v += step) {
      const y = padTop + plotH - (v / maxVal) * plotH;
      ctx.strokeStyle = v === 0 ? '#cbd5e1' : '#f1f5f9';
      ctx.lineWidth = 1;
      ctx.beginPath();
      ctx.moveTo(padLeft, y);
      ctx.lineTo(padLeft + plotW, y);
      ctx.stroke();

      ctx.fillStyle = '#64748b';
      ctx.fillText(String(v), padLeft - 10, y);
    }

    hitRegions = [];
    const groupW = plotW / chartData.length;
    const barW = Math.min(34, Math.max(18, (groupW - 30) / 2));
    const barGap = 8;

    const gradBlue = ctx.createLinearGradient(0, padTop, 0, padTop + plotH);
    gradBlue.addColorStop(0, '#38bdf8');
    gradBlue.addColorStop(1, '#2563eb');

    const gradAmber = ctx.createLinearGradient(0, padTop, 0, padTop + plotH);
    gradAmber.addColorStop(0, '#fbbf24');
    gradAmber.addColorStop(1, '#ea580c');

    chartData.forEach((item, idx) => {
      const centerX = padLeft + groupW * (idx + 0.5);
      const x1 = centerX - barW - barGap / 2;
      const x2 = centerX + barGap / 2;

      const h1 = (item.soSuCo / maxVal) * plotH;
      const h2 = (item.soCamera / maxVal) * plotH;
      const y1 = padTop + plotH - h1;
      const y2 = padTop + plotH - h2;

      ctx.fillStyle = gradBlue;
      drawRoundedTopBar(x1, h1 > 0 ? y1 : padTop + plotH - 3, barW, h1 > 0 ? h1 : 3, 6);

      ctx.fillStyle = gradAmber;
      drawRoundedTopBar(x2, h2 > 0 ? y2 : padTop + plotH - 3, barW, h2 > 0 ? h2 : 3, 6);

      ctx.textAlign = 'center';
      ctx.textBaseline = 'bottom';
      ctx.font = '700 12px "Plus Jakarta Sans", "Segoe UI", sans-serif';

      ctx.fillStyle = '#1d4ed8';
      ctx.fillText(String(item.soSuCo), x1 + barW / 2, y1 - 5);

      ctx.fillStyle = '#c2410c';
      ctx.fillText(String(item.soCamera), x2 + barW / 2, y2 - 5);

      ctx.textBaseline = 'top';
      ctx.font = '700 12px "Plus Jakarta Sans", "Segoe UI", sans-serif';
      ctx.fillStyle = '#0f172a';
      ctx.fillText(item.kyHieu, centerX, padTop + plotH + 10);

      const shortName = item.tenToaNha.length > 16 ? item.tenToaNha.slice(0, 15) + '…' : item.tenToaNha;
      ctx.font = '500 11px "Plus Jakarta Sans", "Segoe UI", sans-serif';
      ctx.fillStyle = '#64748b';
      ctx.fillText(shortName, centerX, padTop + plotH + 28);

      hitRegions.push({ x: padLeft + groupW * idx, w: groupW, item });
    });
  }

  canvas.addEventListener('mousemove', function(e) {
    const rect = canvas.getBoundingClientRect();
    const mx = e.clientX - rect.left;
    const found = hitRegions.find(r => mx >= r.x && mx <= r.x + r.w);
    if (!found) {
      tooltip.hidden = true;
      return;
    }
    const d = found.item;
    tooltip.innerHTML =
      `<strong>${d.tenToaNha} (${d.kyHieu})</strong><br>` +
      `• Phản ánh sự cố tiện ích: <b>${d.soSuCo}</b><br>` +
      `• Yêu cầu kiểm tra camera: <b>${d.soCamera}</b><br>` +
      `• Tổng phát sinh (sự cố &amp; an ninh): <b>${d.tong}</b>`;
    tooltip.hidden = false;

    const cRect = container.getBoundingClientRect();
    const leftPos = Math.min(cRect.width - 250, Math.max(8, e.clientX - cRect.left + container.scrollLeft + 12));
    const topPos = Math.max(8, e.clientY - cRect.top - 10);
    tooltip.style.left = leftPos + 'px';
    tooltip.style.top = topPos + 'px';
  });

  canvas.addEventListener('mouseleave', () => { tooltip.hidden = true; });
  window.addEventListener('resize', drawChart);
  drawChart();
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>