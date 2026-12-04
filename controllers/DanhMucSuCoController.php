<?php
require_once __DIR__ . '/../config/functions.php';

class DanhMucSuCoController {
    public function index(): void {
        requireRole(['QUAN_TRI']);
        $pdo = db();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            if ($action === 'them') {
                $loai = ($_POST['LoaiDanhMuc'] ?? '') === 'AN_NINH' ? 'AN_NINH' : 'SU_CO';
                $ten  = trim($_POST['TenDanhMuc'] ?? '');
                $moTa = trim($_POST['MoTa'] ?? '');
                if ($ten !== '') {
                    try {
                        $pdo->prepare("INSERT INTO Category (LoaiDanhMuc, TenDanhMuc, MoTa) VALUES (?,?,?)")->execute([$loai, $ten, $moTa]);
                        setFlash('ok', 'Đã thêm danh mục mới.');
                    } catch (Throwable $e) {
                        setFlash('err', 'Tên danh mục đã tồn tại trong phân loại này.');
                    }
                }
            } elseif ($action === 'trangthai') {
                $id = (int)$_POST['MaDanhMuc'];
                $tt = $_POST['TrangThai'] === 'NGUNG' ? 'NGUNG' : 'HOAT_DONG';
                $pdo->prepare("UPDATE Category SET TrangThai = ? WHERE MaDanhMuc = ?")->execute([$tt, $id]);
                setFlash('ok', 'Đã cập nhật trạng thái danh mục.');
            }
            redirect('index.php?c=danhmuc&a=index');
        }

        $danhMucs = $pdo->query("SELECT * FROM Category ORDER BY LoaiDanhMuc, MaDanhMuc")->fetchAll();
        $activeMenu = 'qt_danhmuc';
        require __DIR__ . '/../views/sub04_admin/danh_muc_su_co.php';
    }
}
