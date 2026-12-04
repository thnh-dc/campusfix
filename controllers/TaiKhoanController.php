<?php
require_once __DIR__ . '/../config/functions.php';

class TaiKhoanController {
    // UC0-02: Cập nhật thông tin cá nhân
    public function canhan(): void {
        requireLogin();
        $pdo = db();
        $maUser = (int)currentUser()['MaUser'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $hoTen = trim($_POST['HoTen'] ?? '');
            $sdt   = trim($_POST['SoDienThoai'] ?? '');
            $donVi = trim($_POST['DonVi'] ?? '');
            $passNew = $_POST['MatKhauMoi'] ?? '';

            if ($hoTen === '') {
                setFlash('err', 'Họ tên không được để trống.');
                redirect('index.php?c=taikhoan&a=canhan');
            }

            $pdo->prepare("UPDATE `User` SET HoTen = ?, SoDienThoai = ?, DonVi = ? WHERE MaUser = ?")
                ->execute([$hoTen, $sdt, $donVi, $maUser]);
            $_SESSION['user']['HoTen'] = $hoTen;
            $_SESSION['user']['SoDienThoai'] = $sdt;
            $_SESSION['user']['DonVi'] = $donVi;

            if ($passNew !== '') {
                if (strlen($passNew) < 6) {
                    setFlash('err', 'Mật khẩu mới phải có ít nhất 6 ký tự.');
                    redirect('index.php?c=taikhoan&a=canhan');
                }
                $pdo->prepare("UPDATE TaiKhoan SET MatKhauHash = ? WHERE MaUser = ?")
                    ->execute([password_hash($passNew, PASSWORD_DEFAULT), $maUser]);
            }

            setFlash('ok', 'Đã cập nhật thông tin cá nhân.');
            redirect('index.php?c=taikhoan&a=canhan');
        }

        $activeMenu = 'canhan';
        require __DIR__ . '/../views/sub00_auth/thong_tin_ca_nhan.php';
    }

    // UC4-01 -> UC4-04: Quản lý tài khoản & phân quyền
    public function index(): void {
        requireRole(['QUAN_TRI']);
        $pdo = db();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            $maTK   = (int)($_POST['MaTaiKhoan'] ?? 0);

            if ($action === 'khoa') {
                $lyDo = trim($_POST['LyDoKhoa'] ?? 'Vi phạm quy định sử dụng');
                $admins = (int)$pdo->query("SELECT COUNT(*) FROM TaiKhoan WHERE VaiTro = 'QUAN_TRI' AND TrangThai = 'HOAT_DONG'")->fetchColumn();
                $target = $pdo->query("SELECT VaiTro FROM TaiKhoan WHERE MaTaiKhoan = $maTK")->fetch();
                if ($target && $target['VaiTro'] === 'QUAN_TRI' && $admins <= 1) {
                    setFlash('err', 'Không thể khóa tài khoản Quản trị viên đang hoạt động cuối cùng!');
                } else {
                    $pdo->prepare("UPDATE TaiKhoan SET TrangThai = 'KHOA', LyDoKhoa = ?, ThoiDiemKhoa = NOW() WHERE MaTaiKhoan = ?")
                        ->execute([$lyDo, $maTK]);
                    setFlash('ok', 'Đã khóa tài khoản thành công.');
                }
            } elseif ($action === 'mokhoa') {
                $pdo->prepare("UPDATE TaiKhoan SET TrangThai = 'HOAT_DONG', SoLanDangNhapSai = 0, KhoaDenLuc = NULL, LyDoKhoa = NULL WHERE MaTaiKhoan = ?")
                    ->execute([$maTK]);
                setFlash('ok', 'Đã mở khóa tài khoản.');
            } elseif ($action === 'phanquyen') {
                $role = $_POST['VaiTro'] ?? 'SINH_VIEN';
                $pdo->prepare("UPDATE TaiKhoan SET VaiTro = ? WHERE MaTaiKhoan = ?")->execute([$role, $maTK]);
                setFlash('ok', 'Đã cập nhật vai trò phân quyền.');
            } elseif ($action === 'taomoi') {
                $maSo  = trim($_POST['MaSo'] ?? '');
                $hoTen = trim($_POST['HoTen'] ?? '');
                $email = trim($_POST['Email'] ?? '');
                $user  = trim($_POST['TenDangNhap'] ?? '');
                $role  = $_POST['VaiTro'] ?? 'SINH_VIEN';
                if ($maSo && $hoTen && $email && $user) {
                    try {
                        $pdo->prepare("INSERT INTO `User` (MaSo, HoTen, Email, DonVi, LoaiNguoiDung) VALUES (?,?,?,?,?)")
                            ->execute([$maSo, $hoTen, $email, trim($_POST['DonVi'] ?? ''), $role === 'QUAN_TRI' ? 'QTV' : ($role === 'GIANG_VIEN' ? 'GV' : 'NV')]);
                        $newU = (int)$pdo->lastInsertId();
                        $pdo->prepare("INSERT INTO TaiKhoan (MaUser, TenDangNhap, MatKhauHash, VaiTro) VALUES (?,?,?,?)")
                            ->execute([$newU, $user, password_hash('123456', PASSWORD_DEFAULT), $role]);
                        setFlash('ok', "Đã tạo tài khoản '$user' (Mật khẩu mặc định: 123456).");
                    } catch (Throwable $e) {
                        setFlash('err', 'Mã số, Email hoặc Tên đăng nhập đã tồn tại.');
                    }
                }
            }
            redirect('index.php?c=taikhoan&a=index');
        }

        $accounts = $pdo->query("
            SELECT tk.*, u.MaSo, u.HoTen, u.Email, u.DonVi
            FROM TaiKhoan tk JOIN `User` u ON tk.MaUser = u.MaUser
            ORDER BY tk.MaTaiKhoan ASC
        ")->fetchAll();
        $activeMenu = 'qt_taikhoan';
        require __DIR__ . '/../views/sub04_admin/tai_khoan.php';
    }
}
