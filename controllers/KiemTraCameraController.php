<?php
require_once __DIR__ . '/../config/functions.php';

class KiemTraCameraController {
    public function index(): void {
        requireRole(['NV_AN_NINH', 'QUAN_TRI']);
        $pdo = db();
        $maNV = (int)currentUser()['MaUser'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $maYC    = (int)$_POST['MaYeuCau'];
            $maPC    = (int)$_POST['MaPhanCong'];
            $ketQua  = $_POST['KetQuaKiemTra'] ?? 'CO_PHAT_HIEN';
            $ketLuan = trim($_POST['KetLuan'] ?? '');
            $ghiChu  = trim($_POST['GhiChu'] ?? '');

            if ($ketLuan === '') {
                setFlash('err', 'Vui lòng nhập kết luận kiểm tra camera.');
                redirect('index.php?c=kiemtracamera&a=index');
            }

            $up = uploadFile($_FILES['tep_trich_xuat'] ?? [], 'camera', true);
            if (!$up['ok']) {
                setFlash('err', $up['error']);
                redirect('index.php?c=kiemtracamera&a=index');
            }

            $pdo->prepare("INSERT INTO SUB3_result (MaYeuCau, KetQuaKiemTra, TrangThaiMoi, KetLuan, GhiChu) VALUES (?,?,'HOAN_THANH',?,?)")
                ->execute([$maYC, $ketQua, $ketLuan, $ghiChu]);
            $maKQ = (int)$pdo->lastInsertId();

            if ($up['data']) {
                $d = $up['data'];
                $pdo->prepare("INSERT INTO Attachment (MaKetQuaSub3, LoaiTep, TenTep, DuongDan, MimeType, KichThuoc) VALUES (?,?,?,?,?,?)")
                    ->execute([$maKQ, $d['LoaiTep'], $d['TenTep'], $d['DuongDan'], $d['MimeType'], $d['KichThuoc']]);
            }

            $pdo->prepare("UPDATE SUB3_divison SET TrangThai = 'HOAN_THANH' WHERE MaPhanCong = ?")->execute([$maPC]);
            $pdo->prepare("UPDATE SUB3_request SET TrangThai = 'HOAN_THANH' WHERE MaYeuCau = ?")->execute([$maYC]);

            $stYC = $pdo->prepare("SELECT MaNguoiGui, TieuDe FROM SUB3_request WHERE MaYeuCau = ?");
            $stYC->execute([$maYC]);
            if ($yc = $stYC->fetch()) {
                guiThongBao((int)$yc['MaNguoiGui'], "Đã có kết quả kiểm tra camera #$maYC", $ketLuan, 'AN_NINH', 'SUB3_request', $maYC);
            }
            setFlash('ok', "Đã cập nhật kết quả kiểm tra camera #$maYC.");
            redirect('index.php?c=kiemtracamera&a=index');
        }

        $where = hasRole(['QUAN_TRI']) ? '' : "WHERE d.MaNhanVien = $maNV";
        $nhiemVus = $pdo->query("
            SELECT d.*, q.TieuDe, q.LyDoYeuCau, q.KhungGioBatDau, q.KhungGioKetThuc, q.ViTriChiTiet, q.TrangThai AS TrangThaiYC,
                   p.TenPhong, t.TenToaNha, c.TenDanhMuc, u.HoTen AS NguoiGui
            FROM SUB3_divison d
            JOIN SUB3_request q ON d.MaYeuCau = q.MaYeuCau
            JOIN PhongHoc p ON q.MaPhong = p.MaPhong
            JOIN ToaNha t ON p.MaToaNha = t.MaToaNha
            JOIN Category c ON q.MaDanhMuc = c.MaDanhMuc
            JOIN `User` u ON q.MaNguoiGui = u.MaUser
            $where
            ORDER BY d.NgayPhanCong DESC
        ")->fetchAll();
        $activeMenu = 'cam_xuly';
        require __DIR__ . '/../views/sub03_camera/xu_ly_camera.php';
    }
}
