<?php
require_once __DIR__ . '/../config/functions.php';

class NghiepVuController {
    public function index(): void {
        requireRole(['QUAN_TRI']);
        $pdo = db();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'xoa_tin') {
            $maTin = (int)$_POST['MaTinDang'];
            $lyDo  = trim($_POST['LyDoXoa'] ?? 'Nội dung vi phạm quy định cộng đồng');
            $st = $pdo->prepare("SELECT MaNguoiDang, TieuDe FROM SUB2_post WHERE MaTinDang = ?");
            $st->execute([$maTin]);
            if ($tin = $st->fetch()) {
                $pdo->prepare("DELETE FROM SUB2_post WHERE MaTinDang = ?")->execute([$maTin]);
                guiThongBao((int)$tin['MaNguoiDang'], 'Tin đăng tìm/trả đồ của bạn đã bị gỡ bỏ', "Tin \"{$tin['TieuDe']}\" bị quản trị viên xóa. Lý do: $lyDo", 'HE_THONG');
                setFlash('ok', 'Đã xóa tin đăng vi phạm và gửi thông báo cho người đăng.');
            }
            redirect('index.php?c=nghiepvu&a=index');
        }

        $suCos   = $pdo->query("
            SELECT r.*, u.HoTen, t.TenToaNha, p.TenPhong, c.TenDanhMuc
            FROM SUB1_reflect r
            JOIN `User` u ON r.MaNguoiGui = u.MaUser
            JOIN Category c ON r.MaDanhMuc = c.MaDanhMuc
            JOIN PhongHoc p ON r.MaPhong = p.MaPhong
            JOIN ToaNha t ON p.MaToaNha = t.MaToaNha
            ORDER BY r.NgayGui DESC LIMIT 30
        ")->fetchAll();

        $tinDos  = $pdo->query("
            SELECT post.*, u.HoTen, t.TenToaNha, p.TenPhong
            FROM SUB2_post post
            JOIN `User` u ON post.MaNguoiDang = u.MaUser
            JOIN PhongHoc p ON post.MaPhong = p.MaPhong
            JOIN ToaNha t ON p.MaToaNha = t.MaToaNha
            ORDER BY post.NgayDang DESC LIMIT 30
        ")->fetchAll();

        $cameras = $pdo->query("
            SELECT q.*, u.HoTen, t.TenToaNha, p.TenPhong, c.TenDanhMuc
            FROM SUB3_request q
            JOIN `User` u ON q.MaNguoiGui = u.MaUser
            JOIN Category c ON q.MaDanhMuc = c.MaDanhMuc
            JOIN PhongHoc p ON q.MaPhong = p.MaPhong
            JOIN ToaNha t ON p.MaToaNha = t.MaToaNha
            ORDER BY q.NgayGui DESC LIMIT 30
        ")->fetchAll();

        $activeMenu = 'qt_nghiepvu';
        require __DIR__ . '/../views/sub04_admin/nghiep_vu.php';
    }
}
