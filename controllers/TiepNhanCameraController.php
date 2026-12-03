<?php
require_once __DIR__ . '/../config/functions.php';

class TiepNhanCameraController {
    public function index(): void {
        requireRole(['NV_TIEP_NHAN', 'QUAN_TRI']);
        $pdo = db();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            $maYC   = (int)($_POST['MaYeuCau'] ?? 0);
            $stYC   = $pdo->prepare("SELECT * FROM SUB3_request WHERE MaYeuCau = ?");
            $stYC->execute([$maYC]);
            $yc = $stYC->fetch();

            if ($yc) {
                if ($action === 'duyet') {
                    $pdo->prepare("UPDATE SUB3_request SET MaDanhMuc = ?, TrangThai = 'DA_DUYET' WHERE MaYeuCau = ?")
                        ->execute([(int)$_POST['MaDanhMuc'], $maYC]);
                    guiThongBao((int)$yc['MaNguoiGui'], "Yêu cầu camera #$maYC đã được tiếp nhận", "Yêu cầu \"{$yc['TieuDe']}\" đã được duyệt và đang chờ chuyển bộ phận an ninh.", 'AN_NINH', 'SUB3_request', $maYC);
                    setFlash('ok', "Đã tiếp nhận yêu cầu camera #$maYC.");
                } elseif ($action === 'tuchoi') {
                    $lyDo = trim($_POST['LyDoTuChoi'] ?? '');
                    if ($lyDo === '') {
                        setFlash('err', 'Vui lòng nhập lý do từ chối yêu cầu camera.');
                    } else {
                        $pdo->prepare("UPDATE SUB3_request SET TrangThai = 'TU_CHOI', LyDoTuChoi = ? WHERE MaYeuCau = ?")
                            ->execute([$lyDo, $maYC]);
                        guiThongBao((int)$yc['MaNguoiGui'], "Yêu cầu camera #$maYC bị từ chối", "Lý do: $lyDo", 'AN_NINH', 'SUB3_request', $maYC);
                        setFlash('ok', "Đã từ chối yêu cầu camera #$maYC.");
                    }
                } elseif ($action === 'phancong') {
                    $maNV   = (int)$_POST['MaNhanVien'];
                    $hanXL  = $_POST['HanXuLy'] ?: null;
                    $ghiChu = trim($_POST['GhiChu'] ?? '');
                    $pdo->prepare("INSERT INTO SUB3_divison (MaYeuCau, MaNhanVien, HanXuLy, GhiChu) VALUES (?,?,?,?)")
                        ->execute([$maYC, $maNV, $hanXL, $ghiChu]);
                    $pdo->prepare("UPDATE SUB3_request SET TrangThai = 'DANG_KIEM_TRA' WHERE MaYeuCau = ?")->execute([$maYC]);
                    guiThongBao($maNV, "Nhiệm vụ trích xuất camera mới #$maYC", "Yêu cầu: {$yc['TieuDe']}", 'AN_NINH', 'SUB3_request', $maYC);
                    guiThongBao((int)$yc['MaNguoiGui'], "Yêu cầu camera #$maYC đang được kiểm tra", "Bộ phận an ninh đã tiếp nhận và đang trích xuất dữ liệu.", 'AN_NINH', 'SUB3_request', $maYC);
                    setFlash('ok', "Đã chuyển yêu cầu #$maYC cho bộ phận an ninh.");
                }
            }
            redirect('index.php?c=tiepnhancamera&a=index');
        }

        $danhSach = $pdo->query("
            SELECT q.*, u.HoTen AS NguoiGui, c.TenDanhMuc, p.TenPhong, t.TenToaNha,
                   (SELECT DuongDan FROM Attachment WHERE MaYeuCau = q.MaYeuCau LIMIT 1) AS TepMinhChung
            FROM SUB3_request q
            JOIN `User` u ON q.MaNguoiGui = u.MaUser
            JOIN Category c ON q.MaDanhMuc = c.MaDanhMuc
            JOIN PhongHoc p ON q.MaPhong = p.MaPhong
            JOIN ToaNha t ON p.MaToaNha = t.MaToaNha
            WHERE q.TrangThai IN ('CHO_DUYET','DA_DUYET')
            ORDER BY q.NgayGui DESC
        ")->fetchAll();
        $danhMucs  = $pdo->query("SELECT * FROM Category WHERE LoaiDanhMuc = 'AN_NINH' AND TrangThai = 'HOAT_DONG'")->fetchAll();
        $nhanViens = $pdo->query("SELECT u.MaUser, u.HoTen, u.DonVi FROM `User` u JOIN TaiKhoan tk ON u.MaUser = tk.MaUser WHERE tk.VaiTro = 'NV_AN_NINH' AND tk.TrangThai = 'HOAT_DONG'")->fetchAll();
        $activeMenu = 'cam_tiepnhan';
        require __DIR__ . '/../views/sub03_camera/tiep_nhan_camera.php';
    }
}
