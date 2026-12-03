<?php
require_once __DIR__ . '/../config/functions.php';

class YeuCauCameraController {
    public function gui(): void {
        requireLogin();
        $pdo = db();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $maDanhMuc = (int)($_POST['MaDanhMuc'] ?? 0);
            $maToaNha  = (int)($_POST['MaToaNha'] ?? 0);
            $maPhong   = (int)($_POST['MaPhong'] ?? 0);
            $viTri     = trim($_POST['ViTriChiTiet'] ?? '');
            $tieuDe    = trim($_POST['TieuDe'] ?? '');
            $tuGio     = $_POST['KhungGioBatDau'] ?? '';
            $denGio    = $_POST['KhungGioKetThuc'] ?? '';
            $lyDo      = trim($_POST['LyDoYeuCau'] ?? '');

            if ($maDanhMuc <= 0 || $maToaNha <= 0 || $maPhong <= 0 || $tieuDe === '' || $tuGio === '' || $denGio === '' || $lyDo === '') {
                setFlash('err', 'Vui lòng chọn tòa nhà, phòng học và nhập đầy đủ thông tin yêu cầu kiểm tra camera.');
                redirect('index.php?c=yeucaucamera&a=gui');
            }

            $stCheckRoom = $pdo->prepare("SELECT COUNT(*) FROM PhongHoc WHERE MaPhong = ? AND MaToaNha = ? AND TrangThai = 'HOAT_DONG'");
            $stCheckRoom->execute([$maPhong, $maToaNha]);
            if ((int)$stCheckRoom->fetchColumn() === 0) {
                setFlash('err', 'Phòng học / khu vực không thuộc tòa nhà đã chọn.');
                redirect('index.php?c=yeucaucamera&a=gui');
            }

            if (strtotime($tuGio) >= strtotime($denGio) || strtotime($denGio) > time()) {
                setFlash('err', 'Khung thời gian không hợp lệ (Giờ bắt đầu phải nhỏ hơn giờ kết thúc và không vượt quá hiện tại).');
                redirect('index.php?c=yeucaucamera&a=gui');
            }

            $up = uploadFile($_FILES['minh_chung'] ?? [], 'camera', false);
            if (!$up['ok']) {
                setFlash('err', $up['error']);
                redirect('index.php?c=yeucaucamera&a=gui');
            }

            $st = $pdo->prepare("INSERT INTO SUB3_request (MaNguoiGui, MaDanhMuc, MaPhong, ViTriChiTiet, TieuDe, KhungGioBatDau, KhungGioKetThuc, LyDoYeuCau) VALUES (?,?,?,?,?,?,?,?)");
            $st->execute([currentUser()['MaUser'], $maDanhMuc, $maPhong, $viTri, $tieuDe, $tuGio, $denGio, $lyDo]);
            $maYC = (int)$pdo->lastInsertId();

            if ($up['data']) {
                $d = $up['data'];
                $pdo->prepare("INSERT INTO Attachment (MaYeuCau, LoaiTep, TenTep, DuongDan, MimeType, KichThuoc) VALUES (?,?,?,?,?,?)")
                    ->execute([$maYC, $d['LoaiTep'], $d['TenTep'], $d['DuongDan'], $d['MimeType'], $d['KichThuoc']]);
            }

            guiThongBaoTheoVaiTro('NV_TIEP_NHAN', "Yêu cầu kiểm tra camera mới #$maYC", $tieuDe, 'AN_NINH', 'SUB3_request', $maYC);
            setFlash('ok', "Đã gửi yêu cầu kiểm tra camera thành công (Mã phiếu: #$maYC).");
            redirect('index.php?c=yeucaucamera&a=theodoi');
        }

        $toaNhas  = $pdo->query("SELECT * FROM ToaNha WHERE TrangThai = 'HOAT_DONG' ORDER BY TenToaNha ASC")->fetchAll();
        $phongs   = $pdo->query("SELECT p.*, t.TenToaNha FROM PhongHoc p JOIN ToaNha t ON p.MaToaNha = t.MaToaNha WHERE p.TrangThai = 'HOAT_DONG' AND t.TrangThai = 'HOAT_DONG' ORDER BY t.TenToaNha ASC, p.Tang ASC, p.TenPhong ASC")->fetchAll();
        $danhMucs = $pdo->query("SELECT * FROM Category WHERE LoaiDanhMuc = 'AN_NINH' AND TrangThai = 'HOAT_DONG'")->fetchAll();

        $selectedToaNha = (int)($_GET['toanha'] ?? 0);
        $selectedPhong  = (int)($_GET['phong'] ?? 0);
        if ($selectedPhong > 0) {
            $matchedRoom = null;
            foreach ($phongs as $p) {
                if ((int)$p['MaPhong'] === $selectedPhong) {
                    $matchedRoom = $p;
                    break;
                }
            }
            if ($matchedRoom) {
                if ($selectedToaNha <= 0) {
                    $selectedToaNha = (int)$matchedRoom['MaToaNha'];
                } elseif ((int)$matchedRoom['MaToaNha'] !== $selectedToaNha) {
                    $selectedPhong = 0;
                }
            } else {
                $selectedPhong = 0;
            }
        }

        $activeMenu = 'cam_gui';
        require __DIR__ . '/../views/sub03_camera/gui_camera.php';
    }

    public function theodoi(): void {
        requireLogin();
        $pdo = db();
        $u = currentUser();

        $kw     = trim($_GET['kw'] ?? '');
        $status = $_GET['status'] ?? '';

        $conds = [];
        $params = [];
        if (in_array($u['VaiTro'], ['SINH_VIEN', 'GIANG_VIEN'], true)) {
            $conds[] = 'q.MaNguoiGui = ?';
            $params[] = $u['MaUser'];
        }
        if ($kw !== '') {
            $conds[] = '(q.TieuDe LIKE ? OR q.LyDoYeuCau LIKE ?)';
            $params[] = "%$kw%";
            $params[] = "%$kw%";
        }
        if ($status !== '') { $conds[] = 'q.TrangThai = ?'; $params[] = $status; }

        $where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';
        $st = $pdo->prepare("
            SELECT q.*, c.TenDanhMuc, p.TenPhong, t.TenToaNha, u.HoTen AS NguoiGui,
                   res.KetQuaKiemTra, res.KetLuan, res.ThoiGianXuLy,
                   (SELECT DuongDan FROM Attachment WHERE MaKetQuaSub3 = res.MaKetQua LIMIT 1) AS TepTrichXuat
            FROM SUB3_request q
            JOIN Category c ON q.MaDanhMuc = c.MaDanhMuc
            JOIN PhongHoc p ON q.MaPhong = p.MaPhong
            JOIN ToaNha t ON p.MaToaNha = t.MaToaNha
            JOIN `User` u ON q.MaNguoiGui = u.MaUser
            LEFT JOIN SUB3_result res ON res.MaKetQua = (SELECT MAX(MaKetQua) FROM SUB3_result WHERE MaYeuCau = q.MaYeuCau)
            $where
            ORDER BY q.NgayGui DESC
        ");
        $st->execute($params);
        $danhSach = $st->fetchAll();
        $activeMenu = 'cam_theodoi';
        require __DIR__ . '/../views/sub03_camera/theo_doi_an_ninh.php';
    }
}