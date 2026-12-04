<?php
require_once __DIR__ . '/../config/functions.php';

class ThongKeController {
    public function index(): void {
        requireRole(['QUAN_TRI']);
        $pdo = db();

        $tongSuCo   = (int)$pdo->query("SELECT COUNT(*) FROM SUB1_reflect")->fetchColumn();
        $suCoXong   = (int)$pdo->query("SELECT COUNT(*) FROM SUB1_reflect WHERE TrangThai IN ('DA_XU_LY','DONG')")->fetchColumn();
        $tongTinDo  = (int)$pdo->query("SELECT COUNT(*) FROM SUB2_post")->fetchColumn();
        $tinDaTra   = (int)$pdo->query("SELECT COUNT(*) FROM SUB2_post WHERE TrangThai = 'DA_TRA'")->fetchColumn();
        $tongCamera = (int)$pdo->query("SELECT COUNT(*) FROM SUB3_request")->fetchColumn();
        $camXong    = (int)$pdo->query("SELECT COUNT(*) FROM SUB3_request WHERE TrangThai = 'HOAN_THANH'")->fetchColumn();

        $theoToaNha = $pdo->query("
            SELECT t.KyHieu, t.TenToaNha,
                   (SELECT COUNT(*) FROM SUB1_reflect r JOIN PhongHoc p ON r.MaPhong = p.MaPhong WHERE p.MaToaNha = t.MaToaNha) AS SoSuCo,
                   (SELECT COUNT(*) FROM SUB2_post po JOIN PhongHoc p ON po.MaPhong = p.MaPhong WHERE p.MaToaNha = t.MaToaNha) AS SoTinDo,
                   (SELECT COUNT(*) FROM SUB3_request q JOIN PhongHoc p ON q.MaPhong = p.MaPhong WHERE p.MaToaNha = t.MaToaNha) AS SoCamera
            FROM ToaNha t
            ORDER BY (SoSuCo + SoTinDo + SoCamera) DESC, t.KyHieu ASC
        ")->fetchAll();

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="bao_cao_thong_ke_' . date('Ymd_His') . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Ky Hieu', 'Ten Toa Nha', 'So Su Co Tien Ich', 'So Tin Do That Lac', 'So Yeu Cau Camera', 'Tong Cong']);
            foreach ($theoToaNha as $r) {
                fputcsv($out, [$r['KyHieu'], $r['TenToaNha'], $r['SoSuCo'], $r['SoTinDo'], $r['SoCamera'], $r['SoSuCo'] + $r['SoTinDo'] + $r['SoCamera']]);
            }
            fclose($out);
            exit;
        }

        // Dữ liệu biểu đồ cột: chỉ lấy tòa nhà/khu vực có phát sinh Sự cố tiện ích hoặc Yêu cầu camera
        $chartData = [];
        foreach ($theoToaNha as $r) {
            $soSuCo   = (int)$r['SoSuCo'];
            $soCamera = (int)$r['SoCamera'];
            if (($soSuCo + $soCamera) > 0) {
                $chartData[] = [
                    'kyHieu'    => $r['KyHieu'],
                    'tenToaNha' => $r['TenToaNha'],
                    'soSuCo'    => $soSuCo,
                    'soCamera'  => $soCamera,
                    'tong'      => $soSuCo + $soCamera,
                ];
            }
        }
        usort($chartData, static function (array $a, array $b): int {
            if ($b['tong'] !== $a['tong']) {
                return $b['tong'] <=> $a['tong'];
            }
            return strcmp($a['kyHieu'], $b['kyHieu']);
        });

        // Xếp hạng tòa nhà/khu vực xuất hiện nhiều Vấn đề về Sự cố tiện ích (từ dữ liệu biểu đồ)
        $suCoList = array_values(array_filter($chartData, static fn(array $item): bool => $item['soSuCo'] > 0));
        usort($suCoList, static function (array $a, array $b): int {
            if ($b['soSuCo'] !== $a['soSuCo']) {
                return $b['soSuCo'] <=> $a['soSuCo'];
            }
            return strcmp($a['kyHieu'], $b['kyHieu']);
        });
        $xepHangSuCo = [];
        $rank = 0;
        $prevVal = null;
        foreach ($suCoList as $idx => $item) {
            if ($prevVal === null || $item['soSuCo'] < $prevVal) {
                $rank = $idx + 1;
                $prevVal = $item['soSuCo'];
            }
            $item['hang'] = $rank;
            $item['tyLe'] = $tongSuCo > 0 ? round(($item['soSuCo'] / $tongSuCo) * 100, 1) : 0;
            $xepHangSuCo[] = $item;
        }

        // Xếp hạng tòa nhà/khu vực xuất hiện nhiều Vấn đề an ninh (Yêu cầu kiểm tra camera)
        $anNinhList = array_values(array_filter($chartData, static fn(array $item): bool => $item['soCamera'] > 0));
        usort($anNinhList, static function (array $a, array $b): int {
            if ($b['soCamera'] !== $a['soCamera']) {
                return $b['soCamera'] <=> $a['soCamera'];
            }
            return strcmp($a['kyHieu'], $b['kyHieu']);
        });
        $xepHangAnNinh = [];
        $rank = 0;
        $prevVal = null;
        foreach ($anNinhList as $idx => $item) {
            if ($prevVal === null || $item['soCamera'] < $prevVal) {
                $rank = $idx + 1;
                $prevVal = $item['soCamera'];
            }
            $item['hang'] = $rank;
            $item['tyLe'] = $tongCamera > 0 ? round(($item['soCamera'] / $tongCamera) * 100, 1) : 0;
            $xepHangAnNinh[] = $item;
        }

        $activeMenu = 'qt_thongke';
        require __DIR__ . '/../views/sub04_admin/thong_ke.php';
    }
}