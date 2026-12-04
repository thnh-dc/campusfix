<?php
require_once __DIR__ . '/../config/functions.php';

class KhuVucController {
    public function index(): void {
        requireRole(['QUAN_TRI']);
        $pdo = db();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            if ($action === 'them_toanha') {
                $kyHieu = strtoupper(trim($_POST['KyHieu'] ?? ''));
                $ten    = trim($_POST['TenToaNha'] ?? '');
                $soTang = max(1, (int)($_POST['SoTang'] ?? 1));
                if ($kyHieu && $ten) {
                    try {
                        $pdo->prepare("INSERT INTO ToaNha (KyHieu, TenToaNha, SoTang, MoTa) VALUES (?,?,?,?)")
                            ->execute([$kyHieu, $ten, $soTang, trim($_POST['MoTa'] ?? '')]);
                        setFlash('ok', "Đã thêm khu vực/tòa nhà $ten.");
                    } catch (Throwable $e) {
                        setFlash('err', 'Ký hiệu hoặc tên tòa nhà đã tồn tại.');
                    }
                }
            } elseif ($action === 'them_phong') {
                $maTN = (int)$_POST['MaToaNha'];
                $tenP = trim($_POST['TenPhong'] ?? '');
                $tang = max(1, (int)($_POST['Tang'] ?? 1));
                $loai = $_POST['LoaiPhong'] ?? 'LY_THUYET';
                if ($maTN && $tenP) {
                    $pdo->prepare("INSERT INTO PhongHoc (MaToaNha, TenPhong, Tang, LoaiPhong) VALUES (?,?,?,?)")
                        ->execute([$maTN, $tenP, $tang, $loai]);
                    setFlash('ok', "Đã thêm phòng/vị trí $tenP.");
                }
            } elseif ($action === 'xoa_toanha') {
                $id = (int)$_POST['MaToaNha'];
                $cnt = (int)$pdo->query("SELECT COUNT(*) FROM PhongHoc WHERE MaToaNha = $id")->fetchColumn();
                if ($cnt > 0) {
                    setFlash('err', "Không thể xóa tòa nhà vì còn $cnt phòng học/khu vực con đang liên kết (UC4-10).");
                } else {
                    $pdo->prepare("DELETE FROM ToaNha WHERE MaToaNha = ?")->execute([$id]);
                    setFlash('ok', 'Đã xóa tòa nhà.');
                }
            }
            redirect('index.php?c=khuvuc&a=index');
        }

        $toaNhas = $pdo->query("SELECT t.*, (SELECT COUNT(*) FROM PhongHoc WHERE MaToaNha = t.MaToaNha) AS SoPhong FROM ToaNha t ORDER BY t.MaToaNha")->fetchAll();
        $phongs  = $pdo->query("SELECT p.*, t.TenToaNha, t.KyHieu FROM PhongHoc p JOIN ToaNha t ON p.MaToaNha = t.MaToaNha ORDER BY t.MaToaNha, p.TenPhong")->fetchAll();
        $activeMenu = 'qt_khuvuc';
        require __DIR__ . '/../views/sub04_admin/khu_vuc.php';
    }
}
