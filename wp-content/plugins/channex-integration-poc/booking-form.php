<?php
/**
 * FILE: Giao diện hiển thị trạng thái phòng rút gọn
 * Shortcode: [channex_booking_form]
 */

if (!defined('ABSPATH')) {
    exit;
}

function gcg_booking_form_shortcode($atts) {
    ob_start();
    ?>
    <style>
        .channex-room-status-container {
            max-width: 400px;
            margin: 20px auto;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        /* Thiết kế ô dạng Button / Card gọn gàng */
        .room-status-btn {
            display: flex;
            flex-direction: column;
            background: #ffffff;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            text-align: left;
        }

        /* Hiệu ứng hiển thị trạng thái động */
        .room-status-btn.available { border-color: #10b981; background: #f0fdf4; }
        .room-status-btn.low { border-color: #f59e0b; background: #fffbeb; }
        .room-status-btn.unavailable { border-color: #ef4444; background: #fef2f2; opacity: 0.8; }

        .room-name {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 6px;
        }

        .room-info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
            margin-top: 4px;
        }

        .room-qty {
            font-weight: 600;
            color: #475569;
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }
        
        .status-badge.available { background: #d1fae5; color: #065f46; }
        .status-badge.low { background: #fef3c7; color: #92400e; }
        .status-badge.unavailable { background: #fee2e2; color: #991b1b; }
    </style>
    
    <div class="channex-room-status-container">
        <div id="roomStatusWrapper">Đang tải dữ liệu phòng...</div>
    </div>
    
    <script>
    async function fetchRoomStatus() {
        try {
            const response = await fetch('/wp-json/channex/v1/availability');
            const data = await response.json();
            
            if (data.status === 'success' && data.rooms && data.rooms.length > 0) {
                // Lấy phòng đầu tiên trong danh sách để hiển thị vào ô button
                const room = data.rooms[0]; 
                
                // Xác định trạng thái dựa trên số lượng phòng trống
                let stateClass = 'available';
                let badgeText = 'Còn phòng';
                
                if (room.available <= 0) {
                    stateClass = 'unavailable';
                    badgeText = 'Hết phòng';
                } else if (room.available <= 2) {
                    stateClass = 'low';
                    badgeText = 'Sắp hết';
                }

                const wrapper = document.getElementById('roomStatusWrapper');
                wrapper.innerHTML = `
                    <div class="room-status-btn ${stateClass}">
                        <div class="room-name">🛏️ ${room.name}</div>
                        <div class="room-info-row">
                            <span class="room-qty">Số lượng: <strong>${room.available}</strong> / ${room.total} phòng trống</span>
                            <span class="status-badge ${stateClass}">${badgeText}</span>
                        </div>
                    </div>
                `;
            }
        } catch (error) {
            console.error('❌ Lỗi kết nối API:', error);
        }
    }
    
    // Khởi chạy khi trang tải xong và tự động làm mới mỗi 5 giây
    document.addEventListener('DOMContentLoaded', function() {
        fetchRoomStatus();
        setInterval(fetchRoomStatus, 5000);
    });
    </script>
    <?php
    return ob_get_clean();
}

add_shortcode('channex_booking_form', 'gcg_booking_form_shortcode');