<?php
if (!defined('ABSPATH')) {
    exit;
}

// =================================================================================
// 1. ĐĂNG KÝ CÁC ROUTE API RÚT GỌN
// =================================================================================
add_action('rest_api_init', function() {
    // Endpoint nhận dữ liệu từ Channex
    register_rest_route('channex/v1', '/webhook', [
        'methods'             => 'POST',
        'callback'            => 'gcg_handle_channex_webhook',
        'permission_callback' => '__return_true',
    ]);
    
    // Endpoint gọn nhẹ trả về đúng 1 phòng cho ô giao diện hiển thị
    register_rest_route('channex/v1', '/availability', [
        'methods'             => 'GET',
        'callback'            => 'gcg_get_availability',
        'permission_callback' => '__return_true',
    ]);
});

// =================================================================================
// 2. API TRẢ VỀ DỮ LIỆU ĐÚNG 1 PHÒNG (Dùng cho ô Button hiển thị)
// =================================================================================
function gcg_get_availability($request) {
    // 🌟 Đổi tên key thành channex_test_7rooms_v2 để ép hệ thống tạo lại bộ nhớ đếm bằng 7
    $availability = get_transient('channex_test_7rooms_v2');
    if ($availability === false) {
        $availability = 7; 
        set_transient('channex_test_7rooms_v2', $availability, HOUR_IN_SECONDS);
    }
    
    $rooms = array(
        array(
            'id'        => 'room_type_deluxe_001',
            'name'      => 'Phòng Deluxe Premium',
            'available' => max(0, (int)$availability),
            'total'     => 7, 
        )
    );
    
    return new WP_REST_Response(array(
        'status' => 'success',
        'rooms'  => $rooms
    ), 200);
}

// =================================================================================
// 3. XỬ LÝ WEBHOOK: TRỪ LÙI SỐ PHÒNG, ĐẾN 0 THÌ KHÓA LỖI
// =================================================================================
function gcg_handle_channex_webhook($request) {
    $data = $request->get_json_params();
    $log_file = plugin_dir_path(__FILE__) . 'channex_webhook_debug.log';
    $current_time = date('Y-m-d H:i:s');
    $event_type = isset($data['event']) ? $data['event'] : '';

    // Xử lý riêng biệt nút "Send test message" từ Channex gửi sang
    if (empty($data['payload']) && $event_type === 'test') {
        // 🌟 Đồng bộ tên key mới channex_test_7rooms_v2 vào đây
        $current_rooms = get_transient('channex_test_7rooms_v2');
        $current_rooms = ($current_rooms === false) ? 7 : (int)$current_rooms; 
        
        // Nếu vẫn còn phòng thì mới trừ lùi
        if ($current_rooms > 0) {
            $current_rooms = $current_rooms - 1;
        }
        
        set_transient('channex_test_7rooms_v2', $current_rooms, HOUR_IN_SECONDS);

        // NẾU CHẠM MỐC 0: Khóa chặt, báo lỗi hết phòng cho Channex biết
        if ($current_rooms === 0) {
            $log_content = "================================================================================\n";
            $log_content .= "⚠️ WEBHOOK LỖI: $current_time\n";
            $log_content .= "❌ HỆ THỐNG THÔNG BÁO: Khách sạn đã HẾT PHÒNG trống (Số lượng: 0).\n";
            $log_content .= "🚫 Trả về lỗi 400 chặn đứng các lệnh test tiếp theo!\n";
            $log_content .= "================================================================================\n\n";
            
            file_put_contents($log_file, $log_content, FILE_APPEND);
            return new WP_REST_Response(array('status' => 'error', 'message' => 'Hotel is fully booked!'), 400);
        }

        // Nếu còn phòng thì chuyển luồng xuống phía dưới để ghi log cập nhật kho
        $event_type = 'availability.changed';
        $data['payload'] = [
            'room_type_id' => 'room_type_deluxe_001',
            'date'         => date('Y-m-d'),
            'availability' => $current_rooms
        ];
    }

    // Ghi nhận log cập nhật số lượng phòng trống
    if ($event_type === 'availability.changed' || $event_type === 'ari.changed') {
        $payload      = isset($data['payload']) ? $data['payload'] : [];
        $room_type_id = isset($payload['room_type_id']) ? $payload['room_type_id'] : 'N/A';
        $availability = isset($payload['availability']) ? (int)$payload['availability'] : 0;

        $log_content = "================================================================================\n";
        $log_content .= "🔄 CẬP NHẬT KHO PHÒNG: $current_time\n";
        $log_content .= "Mã loại phòng: $room_type_id\n";
        $log_content .= "Số lượng phòng trống còn lại: $availability " . ($availability === 0 ? "❌ (HẾT PHÒNG)" : "✅") . "\n";
        $log_content .= "================================================================================\n\n";
        
        file_put_contents($log_file, $log_content, FILE_APPEND);
        return new WP_REST_Response(array('status' => 'success', 'message' => 'Availability processed'), 200);
    }

    return new WP_REST_Response(array('status' => 'success', 'message' => 'Ignored other events'), 200);
}