<?php
if(!defined('SOURCES')) die("Error");

require_once LIBRARIES.'xangdau_config.php';

/* Các module chức năng của xăng dầu, được tách nhỏ để dễ bảo trì. */
require_once SOURCES.'xangdau/classes.php';
require_once SOURCES.'xangdau/permissions.php';
require_once SOURCES.'xangdau/schema.php';
require_once SOURCES.'xangdau/daotao_sync.php';
require_once SOURCES.'xangdau/ce.php';
require_once SOURCES.'xangdau/helpers.php';
require_once SOURCES.'xangdau/excel_cell.php';
require_once SOURCES.'xangdau/config.php';
require_once SOURCES.'xangdau/hoadon_crud.php';
require_once SOURCES.'xangdau/excel_convert.php';
require_once SOURCES.'xangdau/excel_stream.php';
require_once SOURCES.'xangdau/excel_open.php';
require_once SOURCES.'xangdau/hoadon_import.php';
require_once SOURCES.'xangdau/hocvien_crud.php';
require_once SOURCES.'xangdau/khoa.php';
require_once SOURCES.'xangdau/hocvien_import.php';
require_once SOURCES.'xangdau/hocvien_financial_import.php';
require_once SOURCES.'xangdau/algorithm.php';
require_once SOURCES.'xangdau/loc.php';
require_once SOURCES.'xangdau/export_list.php';
require_once SOURCES.'xangdau/export_quyettoan.php';
require_once SOURCES.'xangdau/export_excel.php';
require_once SOURCES.'xangdau/so_thanh_chu.php';
require_once SOURCES.'xangdau/export_tonghop.php';
require_once SOURCES.'xangdau/import_kit.php';
require_once SOURCES.'ops/common.php';

admin_csrf_guard('xangdau', $act);

/* Nhật ký + sao lưu trước thao tác ghi; file học viên có bước xem trước nên chỉ lần xác nhận mới là import. */
if(isset(ops_track_map('xangdau')[$act]) && !xd_permission_denied($act))
{
	xd_ensure_tables();
	if($act === 'uploadHocvienExcel' && !isset($_POST['confirm_roster'])) ops_track('xangdau', 'uploadHocvienFile');
	else ops_track('xangdau', $act, $act === 'uploadHocvienExcel' ? 'file='.(string)($_SESSION['xd_roster_pending']['filename'] ?? '') : '');
}

/* Kết quả import hiển thị bằng thẻ cố định thay cho trang tự chuyển 1 giây. */
$xdImportModules = array('uploadHocvienExcel' => 'hocvien', 'uploadHoadonExcel' => 'hoadon', 'ceInvoiceUpload' => 'ce');
if(isset($xdImportModules[$act])) $func = new XdImportResultFunctions($func, $xdImportModules[$act]);

switch($act)
{
	case 'khoa':
		if(xd_permission_denied($act)) $func->transfer('Bạn không có quyền vào trang này','index.php',false);
		xd_ensure_tables();xd_courses_page();$template='xangdau/khoa/items';break;
	case 'saveKhoa':
	case 'deleteKhoa':
		if(xd_permission_denied($act)) $func->transfer('Bạn không có quyền vào trang này','index.php',false);
		xd_ensure_tables();xd_course_save_action($act==='deleteKhoa');break;
	case 'mergeKhoa':
	case 'undoMergeKhoa':
		if(xd_permission_denied($act)) $func->transfer('Bạn không có quyền vào trang này','index.php',false);
		xd_ensure_tables();xd_course_merge_action($act==='undoMergeKhoa');break;
	// ---- Cấu hình định mức ----
	case "config":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_get_config();
		$template = "xangdau/config/item_edit";
		break;
	case "saveConfig":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_save_config();
		break;
	case "xoaDieuChinhHocVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_xoa_dieu_chinh_hoc_vien();
		break;

	// ---- Hóa đơn XD ----
	case "hoadon":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_get_hoadon();
		$template = "xangdau/hoadon/items";
		break;
	case "uploadHoadon":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		$template = "xangdau/uploadHoadon/items";
		break;
	case "uploadHoadonExcel":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_upload_hoadon_excel();
		break;
	case "deleteHoadon":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_delete_hoadon();
		break;
	case "deleteHoadonSelected":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_delete_hoadon_selected();
		break;
	case "deleteAllHoadon":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_delete_all_hoadon();
		break;
	case "toggleKiemTraHoadon":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_toggle_kiem_tra_hoadon();
		break;
	case "toggleHopLeHoadon":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_toggle_hop_le_hoadon();
		break;

	// ---- Học viên XD ----
	case "hocvien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_get_hocvien();
		$template = "xangdau/hocvien/items";
		break;
	case "syncTrainingDat":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		$syncBack = xd_safe_ret($_GET['ret'] ?? '', 'index.php?com=xangdau&act=hocvien');
		$syncResult = xd_sync_training_students();
		xd_sync_remember($syncResult);
		ik_notice('xangdau', trim(xd_sync_training_notice($syncResult)), !empty($syncResult['ok']), array('title' => 'Đồng bộ học viên đạt DAT', 'steps' => false,
			'links' => array(array('label' => 'Xem học viên XD', 'url' => $syncBack, 'icon' => 'fa-users', 'primary' => true))));
		$func->redirect($syncBack);
		break;
	case "syncTrainingDatPreview":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_sync_preview_page();
		$template = "xangdau/sync/preview";
		break;
	case "importTemplate":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		if(!ik_template_output('xangdau.'.preg_replace('/[^a-z]/', '', (string)($_GET['type'] ?? '')))) $func->transfer("Không có file mẫu cho loại import này.", "index.php?com=xangdau&act=hocvien", false);
		exit;
	case "importHistory":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_import_history_page();
		$template = "import/history";
		break;
	case "importErrors":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_import_errors_download();
		break;
	case "importUndo":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_import_undo();
		break;
	case "markImportedDat":
		if(xd_permission_denied($act) || !xd_can_import()) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_mark_imported_dat();
		break;
	case "ce":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_get_ce_data();
		$template = "xangdau/ce/items";
		break;
	case "ceInvoiceSave":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_ce_save_invoice();
		break;
	case "ceInvoiceUpload":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_ce_upload_invoices();
		break;
	case "ceInvoiceDelete":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_ce_delete_invoice();
		break;
	case "ceInvoiceTemplate":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_ce_invoice_template();
		break;
	case "uploadHocvien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		$template = "xangdau/uploadHocvien/items";
		break;
	case "uploadHocvienExcel":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		if(xd_upload_hocvien_excel()) $template = "xangdau/uploadHocvien/preview";
		break;
	case "deleteHocvien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_delete_hocvien();
		break;
	case "deleteHocvienSelected":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_delete_hocvien_selected();
		break;
	case "deleteHocvienByGv":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_delete_hocvien_by_gv();
		break;
	case "updateHocvienStatus":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_update_hocvien_status();
		break;
	case "updateHocvienInfo":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_update_hocvien_info();
		break;
	case "deleteAllHocvien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_delete_all_hocvien();
		break;

	// ---- Lọc thanh toán & bảng kê ----
	case "loc":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_loc_preview();
		$template = "xangdau/loc/items";
		break;
	case "xemGiaoVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_get_giao_vien_detail();
		$template = "xangdau/loc/detail";
		break;
	case "kiemTraGiaoVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_kiem_tra_giao_vien();
		break;
	case "huyKiemTraGiaoVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_huy_kiem_tra_giao_vien();
		break;
	case "kiemTraTatCaGiaoVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_loc_bulk_check(true);
		break;
	case "huyKiemTraTatCaGiaoVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_loc_bulk_check(false);
		break;
	case "duyetGiaoVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_duyet_giao_vien();
		break;
	case "duyetTatCaGiaoVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_duyet_tat_ca_giao_vien();
		break;
	case "huyDuyetGiaoVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_huy_duyet_giao_vien();
		break;
	case "dotMoGiaoVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_dot_mo_giao_vien();
		break;
	case "huyDuyetGiaoVienChon":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_huy_duyet_giao_vien_chon();
		break;
	case "locBulkAction":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_loc_bulk_action();
		break;
	case "locKiemTra":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_loc_kiem_tra();
		$template = "xangdau/loc/items_kiem_tra";
		break;
	case "locDuyet":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_loc_duyet();
		$template = "xangdau/loc/items_duyet";
		break;
	case "locDaThanhToan":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_loc_da_thanh_toan();
		$template = "xangdau/loc/items_dathanhtoan";
		break;
	case "xuatToanBoDanhSachHocVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_xuat_toan_bo_danh_sach_hoc_vien();
		break;
	case "xuatTongHopDaDuyet":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_xuat_tong_hop_da_duyet();
		break;
	case "xuatHoadonExcel":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_xuat_hoadon_excel();
		break;
	case "xuatHocvienExcel":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_xuat_hocvien_excel();
		break;
	case "xuatTatCaBangKe":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_xuat_tat_ca_bang_ke();
		break;
	case "xuatTongHopGiaoVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_xuat_tong_hop_giao_vien();
		break;
	case "xuatDaKiemTraGiaoVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_xuat_da_kiem_tra_giao_vien();
		break;
	case "xuatBangKeGiaoVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_xuat_bangke_giao_vien();
		break;
	case "xuatBangKeDaDuyetGiaoVien":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_xuat_bangke_da_duyet_giao_vien();
		break;
	case "xuatBangKe":
		if(xd_permission_denied($act)) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		xd_ensure_tables();
		xd_xuat_bangke();
		break;
	case "audit":
	case "auditUndoRestore":
	case "backup":
	case "backupRestore":
	case "backupCreate":
	case "backupDownload":
		$template = ops_route('xangdau', $act);
		break;

	default:
		$func->redirect("index.php?com=xangdau&act=config");
}
