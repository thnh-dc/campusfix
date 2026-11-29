<?php
require_once __DIR__ . '/../config/functions.php';

class LienHeController {
    public function index(): void {
        requireLogin();
        $pdo = db();
        $maUser = (int)currentUser()['MaUser'];
        $maTin  = (int)($_GET['tin'] ?? 0);
        $maHT   = (int)($_GET['ht'] ?? 0);

        if ($maTin > 0) {
            $stP = $pdo->prepare("SELECT * FROM SUB2_post WHERE MaTinDang = ?");
            $stP->execute([$maTin]);
            $post = $stP->fetch();
            if ($post && (int)$post['MaNguoiDang'] !== $maUser && $post['TrangThai'] === 'DANG_TIM') {
                $st = $pdo->prepare("SELECT MaHoiThoai FROM SUB2_conversation WHERE MaTinDang = ? AND MaNguoiLienHe = ?");
                $st->execute([$maTin, $maUser]);
                $maHT = (int)$st->fetchColumn();
                if ($maHT === 0) {
                    $pdo->prepare("INSERT INTO SUB2_conversation (MaTinDang, MaNguoiLienHe) VALUES (?, ?)")->execute([$maTin, $maUser]);
                    $maHT = (int)$pdo->lastInsertId();
                }
                redirect("index.php?c=lienhe&a=index&ht=$maHT");
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $htId = (int)$_POST['MaHoiThoai'];
            $msg  = trim($_POST['NoiDung'] ?? '');
            $stC  = $pdo->prepare("SELECT c.*, p.MaNguoiDang, p.TieuDe FROM SUB2_conversation c JOIN SUB2_post p ON c.MaTinDang = p.MaTinDang WHERE c.MaHoiThoai = ?");
            $stC->execute([$htId]);
            $conv = $stC->fetch();

            if ($conv && $msg !== '' && in_array($maUser, [(int)$conv['MaNguoiLienHe'], (int)$conv['MaNguoiDang']], true)) {
                $pdo->prepare("INSERT INTO SUB2_message (MaHoiThoai, MaNguoiGui, NoiDung) VALUES (?,?,?)")
                    ->execute([$htId, $maUser, $msg]);
                $pdo->prepare("UPDATE SUB2_conversation SET TinNhanCuoiLuc = NOW() WHERE MaHoiThoai = ?")->execute([$htId]);
                $nguoiNhan = ($maUser === (int)$conv['MaNguoiDang']) ? (int)$conv['MaNguoiLienHe'] : (int)$conv['MaNguoiDang'];
                guiThongBao($nguoiNhan, 'Tin nhắn mới về đồ thất lạc', "Tin đăng: {$conv['TieuDe']}", 'TIM_DO', 'SUB2_post', (int)$conv['MaTinDang']);
            }
            redirect("index.php?c=lienhe&a=index&ht=$htId");
        }

        $hoiThoais = $pdo->query("
            SELECT c.*, p.TieuDe, p.TenTaiSan, p.LoaiTin, p.TrangThai AS TrangThaiTin, p.MaNguoiDang,
                   uDang.HoTen AS TenNguoiDang, uLH.HoTen AS TenNguoiLienHe
            FROM SUB2_conversation c
            JOIN SUB2_post p ON c.MaTinDang = p.MaTinDang
            JOIN `User` uDang ON p.MaNguoiDang = uDang.MaUser
            JOIN `User` uLH ON c.MaNguoiLienHe = uLH.MaUser
            WHERE c.MaNguoiLienHe = $maUser OR p.MaNguoiDang = $maUser
            ORDER BY c.TinNhanCuoiLuc DESC
        ")->fetchAll();

        if ($maHT === 0 && !empty($hoiThoais)) {
            $maHT = (int)$hoiThoais[0]['MaHoiThoai'];
        }

        $tinNhans = [];
        $activeConv = null;
        if ($maHT > 0) {
            foreach ($hoiThoais as $ht) {
                if ((int)$ht['MaHoiThoai'] === $maHT) $activeConv = $ht;
            }
            if ($activeConv) {
                $pdo->prepare("UPDATE SUB2_message SET DaDoc = 1 WHERE MaHoiThoai = ? AND MaNguoiGui != ?")->execute([$maHT, $maUser]);
                $tinNhans = $pdo->query("
                    SELECT m.*, u.HoTen FROM SUB2_message m JOIN `User` u ON m.MaNguoiGui = u.MaUser
                    WHERE m.MaHoiThoai = $maHT ORDER BY m.ThoiGianGui ASC
                ")->fetchAll();
            }
        }

        $activeMenu = 'timdo_lienhe';
        require __DIR__ . '/../views/sub02_timdo/lien_he.php';
    }
}
