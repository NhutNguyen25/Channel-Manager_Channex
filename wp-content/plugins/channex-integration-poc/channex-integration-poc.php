<?php
/*
Plugin Name: Getcloudgate Channex Integration POC
Description: Bản thử nghiệm tích hợp hiển thị trạng thái kho phòng Channex real-time.
Version: 1.4
Author: Nguyễn Tiến Nhựt
*/

if (!defined('ABSPATH')) {
    exit;
}

// Định nghĩa hằng số đường dẫn thư mục gốc của plugin
define('GCG_CHANNEX_PLUGIN_DIR', plugin_dir_path(__FILE__));

// ============================================================================
// KHỞI CHẠY CÁC FILE CHỨC NĂNG CỐT LÕI (CHỈ GIỮ LẠI 2 FILE NÀY)
// ============================================================================
require_once GCG_CHANNEX_PLUGIN_DIR . 'webhook-handler.php'; // Xử lý API & Trừ lùi phòng
require_once GCG_CHANNEX_PLUGIN_DIR . 'booking-form.php';     // File chứa giao diện ô Button hiển thị

// ============================================================================
// ADMIN SETTINGS: CẤU HÌNH PROPERTY ID (GIỮ LẠI ĐỂ SAU NÀY ĐIỀN ID THẬT)
// ============================================================================
/**
 * Thêm menu Settings cho plugin vào admin
 */
function gcg_add_settings_menu() {
    add_menu_page(
        'Channex Settings',
        'Channex Settings',
        'manage_options',
        'channex-settings',
        'gcg_settings_page',
        'dashicons-admin-generic',
        30
    );
}
add_action('admin_menu', 'gcg_add_settings_menu');

/**
 * Hiển thị trang Cấu hình ID trong Admin
 */
function gcg_settings_page() {
    if (isset($_POST['gcg_save_settings']) && check_admin_referer('gcg_channex_settings_nonce')) {
        $property_id = sanitize_text_field($_POST['gcg_channex_property_id']);
        update_option('gcg_channex_property_id', $property_id);
        echo '<div class="notice notice-success"><p>✅ Cài đặt đã được lưu!</p></div>';
    }
    
    $property_id = get_option('gcg_channex_property_id', '');
    ?>
    <div class="wrap" style="max-width: 600px; margin: 20px auto;">
        <h1>🏨 Cài đặt Channex Integration</h1>
        
        <div style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <form method="POST">
                <?php wp_nonce_field('gcg_channex_settings_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="gcg_channex_property_id">
                                <strong>Channex Property ID</strong>
                            </label>
                        </th>
                        <td>
                            <input 
                                type="text" 
                                id="gcg_channex_property_id" 
                                name="gcg_channex_property_id" 
                                value="<?php echo esc_attr($property_id); ?>"
                                style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"
                                placeholder="Nhập Property ID từ Channex"
                            />
                        </td>
                    </tr>
                </table>
                
                <p style="margin-top: 20px;">
                    <button type="submit" name="gcg_save_settings" class="button button-primary" style="padding: 10px 30px; font-size: 14px;">
                        💾 Lưu cài đặt
                    </button>
                </p>
            </form>
            
            <hr style="margin: 30px 0; border: none; border-top: 1px solid #eee;">
            
            <h2 style="color: #333; margin-top: 30px;">📌 Cách sử dụng ô hiển thị phòng</h2>
            <p>Để hiển thị ô trạng thái phòng gọn gàng ra ngoài trang chủ hoặc bài viết, bạn hãy dùng shortcode sau:</p>
            <code style="display: block; background: #f5f5f5; padding: 12px; border-radius: 4px; font-size: 14px; margin: 10px 0; font-weight: bold; color: #c7254e;">
                [channex_booking_form]
            </code>
        </div>
    </div>
    <?php
}