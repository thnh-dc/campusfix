<?php
require_once __DIR__ . '/../config/functions.php';

class TinDangController {
    public function dang(): void {
        requireLogin();
        $pdo = db();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $loaiTin   = ($_POST['LoaiTin'] ?? '') === 'NHAT_DUOC' ? 'NHAT_DUOC' : 'MAT_DO';
            $tenTaiSan = trim($_POST['TenTaiSan'] ?? '');
            $tieuDe    = trim($_POST['TieuDe'] ?? '');
            $moTa      = trim($_POST['MoTa'] ?? '');
            $maToaNha  = (int)($_POST['MaToaNha'] ?? 0);
            $maPhong   = (int)($_POST['MaPhong'] ?? 0);
            $viTri     = trim($_POST['ViTriChiTiet'] ?? '');
            $thoiGian  = $_POST['ThoiGianPhatSinh'] ?? '';

            if ($tenTaiSan === '' || $tieuDe === '' || $moTa === '' || $maToaNha <= 0 || $maPhong <= 0 || $thoiGian === '') {
                setFlash('err', 'Vui lòng chọn tòa nhà, phòng học và điền đầy đủ thông tin bắt buộc.');
                redirect('index.php?c=tindang&a=dang');
            }

            $stCheckRoom = $pdo->prepare("SELECT COUNT(*) FROM PhongHoc WHERE MaPhong = ? AND MaToaNha = ? AND TrangThai = 'HOAT_DONG'");
            $stCheckRoom->execute([$maPhong, $maToaNha]);
            if ((int)$stCheckRoom->fetchColumn() === 0) {
                setFlash('err', 'Phòng học không thuộc tòa nhà đã chọn.');
                redirect('index.php?c=tindang&a=dang');
            }

            if (strtotime($thoiGian) > time()) {
                setFlash('err', 'Thời gian phát sinh không được vượt quá hiện tại.');
                redirect('index.php?c=tindang&a=dang');
            }
            if ($loaiTin === 'NHAT_DUOC' && empty($_FILES['hinh_anh']['name'])) {
                setFlash('err', 'Tin báo nhặt được tài sản bắt buộc đính kèm hình ảnh minh họa.');
                redirect('index.php?c=tindang&a=dang');
            }

            $up = uploadFile($_FILES['hinh_anh'] ?? [], 'timdo', false);
            if (!$up['ok']) {
                setFlash('err', $up['error']);
                redirect('index.php?c=tindang&a=dang');
            }

            $st = $pdo->prepare("INSERT INTO SUB2_post (MaNguoiDang, MaPhong, ViTriChiTiet, LoaiTin, TieuDe, TenTaiSan, MoTa, ThoiGianPhatSinh) VALUES (?,?,?,?,?,?,?,?)");
            $st->execute([currentUser()['MaUser'], $maPhong, $viTri, $loaiTin, $tieuDe, $tenTaiSan, $moTa, $thoiGian]);
            $maTin = (int)$pdo->lastInsertId();

            if ($up['data']) {
                $d = $up['data'];
                $pdo->prepare("INSERT INTO Attachment (MaTinDang, LoaiTep, TenTep, DuongDan, MimeType, KichThuoc) VALUES (?,?,?,?,?,?)")
                    ->execute([$maTin, $d['LoaiTep'], $d['TenTep'], $d['DuongDan'], $d['MimeType'], $d['KichThuoc']]);
            }

            setFlash('ok', 'Đăng tin tìm/trả đồ thành công!');
            redirect('index.php?c=tindang&a=tracuu');
        }

        $toaNhas = $pdo->query("SELECT * FROM ToaNha WHERE TrangThai = 'HOAT_DONG' ORDER BY TenToaNha ASC")->fetchAll();
        $phongs  = $pdo->query("SELECT p.*, t.TenToaNha FROM PhongHoc p JOIN ToaNha t ON p.MaToaNha = t.MaToaNha WHERE p.TrangThai = 'HOAT_DONG' AND t.TrangThai = 'HOAT_DONG' ORDER BY t.TenToaNha ASC, p.Tang ASC, p.TenPhong ASC")->fetchAll();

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

        $activeMenu = 'timdo_dang';
        require __DIR__ . '/../views/sub02_timdo/dang_tin.php';
    }

    public function tracuu(): void {
        requireLogin();
        $pdo = db();
        $loai = $_GET['loai'] ?? '';
        $kw   = trim($_GET['kw'] ?? '');
        $toa  = (int)($_GET['toanha'] ?? 0);

        $conds = [];
        $params = [];
        if ($loai !== '') { $conds[] = 'post.LoaiTin = ?'; $params[] = $loai; }
        if ($kw !== '') {
            $conds[] = '(post.TenTaiSan LIKE ? OR post.TieuDe LIKE ? OR post.MoTa LIKE ?)';
            $params[] = "%$kw%"; $params[] = "%$kw%"; $params[] = "%$kw%";
        }
        if ($toa > 0) { $conds[] = 't.MaToaNha = ?'; $params[] = $toa; }

        $where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';
        $st = $pdo->prepare("
            SELECT post.*, u.HoTen AS NguoiDang, u.DonVi, p.TenPhong, t.TenToaNha,
                   (SELECT DuongDan FROM Attachment WHERE MaTinDang = post.MaTinDang LIMIT 1) AS AnhTaiSan
            FROM SUB2_post post
            JOIN `User` u ON post.MaNguoiDang = u.MaUser
            JOIN PhongHoc p ON post.MaPhong = p.MaPhong
            JOIN ToaNha t ON p.MaToaNha = t.MaToaNha
            $where
            ORDER BY FIELD(post.TrangThai,'DANG_TIM','DA_TRA','DONG'), post.NgayDang DESC
        ");
        $st->execute($params);
        $tinDangs = $st->fetchAll();
        $toaNhas  = $pdo->query("SELECT * FROM ToaNha ORDER BY TenToaNha")->fetchAll();
        $activeMenu = 'timdo_tracuu';
        require __DIR__ . '/../views/sub02_timdo/tra_cuu_tin.php';
    }

    public function quanly(): void {
        requireLogin();
        $pdo = db();
        $maUser = (int)currentUser()['MaUser'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $maTin = (int)$_POST['MaTinDang'];
            $ttMoi = in_array($_POST['TrangThai'] ?? '', ['DA_TRA','DONG'], true) ? $_POST['TrangThai'] : 'DA_TRA';
            $pdo->prepare("UPDATE SUB2_post SET TrangThai = ? WHERE MaTinDang = ? AND MaNguoiDang = ? AND TrangThai = 'DANG_TIM'")
                ->execute([$ttMoi, $maTin, $maUser]);
            setFlash('ok', 'Đã cập nhật trạng thái tin đăng.');
            redirect('index.php?c=tindang&a=quanly');
        }

        $tinCuaToi = $pdo->query("
            SELECT post.*, p.TenPhong, t.TenToaNha,
                   (SELECT COUNT(*) FROM SUB2_conversation WHERE MaTinDang = post.MaTinDang) AS SoHoiThoai
            FROM SUB2_post post
            JOIN PhongHoc p ON post.MaPhong = p.MaPhong
            JOIN ToaNha t ON p.MaToaNha = t.MaToaNha
            WHERE post.MaNguoiDang = $maUser
            ORDER BY post.NgayDang DESC
        ")->fetchAll();
        $activeMenu = 'timdo_quanly';
        require __DIR__ . '/../views/sub02_timdo/quan_ly_tin.php';
    }
}