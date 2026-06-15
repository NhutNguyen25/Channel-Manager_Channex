# 🏨 Channex Integration POC - Hệ thống Đặt Phòng Khách Sạn

Bản thử nghiệm tích hợp **Channex API** vào WordPress, cho phép khách hàng đặt phòng trực tiếp từ website và hệ thống tự động đồng bộ booking từ các OTA (Booking.com, Agoda, Expedia...).

---

## 📋 Mục lục

1. [Tổng Quan](#tổng-quan)
2. [Kiến Trúc Hệ Thống](#kiến-trúc-hệ-thống)
3. [Luồng Đặt Phòng](#luồng-đặt-phòng)
4. [Cấu Trúc File Plugin](#cấu-trúc-file-plugin)
5. [API Endpoints](#api-endpoints)
6. [Shortcode](#shortcode)
7. [Cấu Hình](#cấu-hình)
8. [Hướng Dẫn Test](#hướng-dẫn-test)

---

## 🎯 Tổng Quan

Hệ thống này giúp:

✅ **Khách hàng đặt phòng trực tiếp từ website** - Form booking đẹp, tính giá tự động  
✅ **Nhận booking từ Channex (OTA)** - Webhook tự động đồng bộ  
✅ **Cập nhật số phòng real-time** - Không nhận đơn khi hết phòng  
✅ **Quản lý booking trong WordPress** - Post Type `channex_booking`  
✅ **Log chi tiết mọi giao dịch** - File `channex_webhook_debug.log`

---

## 🏗️ Kiến Trúc Hệ Thống

```
┌─────────────────────────────────────────────────────────────┐
│                     BOOKING FLOW                             │
└─────────────────────────────────────────────────────────────┘

                    CHIỀU 1: BOOKING TRỰC TIẾP
                    ├─ Khách vào Website
                    ├─ Điền form [channex_booking_form]
                    ├─ Submit → API xử lý
                    └─ Lưu vào WordPress (Post Type)
                    
                    CHIỀU 2: BOOKING TỪ OTA
                    ├─ Khách đặt trên Booking.com/Agoda
                    ├─ OTA → Channex API
                    ├─ Channex → Webhook POST /wp-json/channex/v1/webhook
                    ├─ webhook-handler.php nhận & xử lý
                    └─ Lưu vào WordPress + cập nhật số phòng

                    REAL-TIME AVAILABILITY UPDATE
                    ├─ Mỗi 5 giây, form gọi /wp-json/channex/v1/availability
                    ├─ Server trả về số phòng còn lại
                    └─ UI tự động refresh (5 → 4 → 3...)
```

---

## 🔄 Luồng Đặt Phòng Chi Tiết

### **Scenario 1: Khách đặt từ Website**

```
1. Khách truy cập trang "Đặt phòng" (/dat-phong/)
   │
2. Form load → gọi API /wp-json/channex/v1/availability
   │  ↓ API trả về:
   │  {
   │    "status": "success",
   │    "rooms": [
   │      {"id": "room1", "name": "Phòng Đơn", "available": 5},
   │      {"id": "room2", "name": "Phòng Đôi", "available": 3}
   │    ]
   │  }
   │
3. Khách điền thông tin:
   │  - Tên, Email, SĐT
   │  - Ngày Check-in/out
   │  - Chọn phòng
   │  - Tính giá tự động
   │
4. Nhấn "Hoàn tất đặt phòng"
   │  ↓ Form gửi POST request
   │
5. WordPress xử lý → Tạo Post Type `channex_booking`
   │
6. Hiển thị message ✅ "Đặt phòng thành công!"
   │
7. (Tùy chọn) Gửi email xác nhận cho khách
```

### **Scenario 2: Khách đặt từ Booking.com**

```
1. Khách lên Booking.com, chọn phòng, thanh toán
   │
2. Booking.com gửi booking notification tới Channex API
   │  → POST https://api.channex.io/v1/bookings
   │
3. Channex nhận được booking mới
   │
4. Channex trigger event: `reservation.created`
   │  → Gửi webhook POST request tới ngrok tunnel
   │  → POST https://pursuit-configuring-ribbon.ngrok-free.dev/wp-json/channex/v1/webhook
   │
5. webhook-handler.php nhận & xử lý:
   │  a) Bóc tách dữ liệu (tên, email, phòng, ngày...)
   │  b) Trừ 1 khỏi số phòng trống (transient)
   │  c) Lưu vào WordPress Post Type `channex_booking`
   │  d) Log chi tiết vào channex_webhook_debug.log
   │
6. Booking được lưu trong WordPress Admin
   │  → Menu "Channex Bookings" sẽ hiển thị booking mới
   │
7. Booking form tự động update (vì auto-refresh mỗi 5s)
   │  → Số phòng hiển thị sẽ giảm xuống
```

---

## 📁 Cấu Trúc File Plugin

```
channex-integration-poc/
├── channex-integration-poc.php          # File chính (loader)
├── webhook-handler.php                  # Xử lý webhook từ Channex
├── booking-form.php                     # Giao diện booking form
├── property-list-preview.php            # Danh sách properties
├── class-channex-api.php                # Class API gọi Channex
├── channex_webhook_debug.log            # Log file (auto-generate)
└── README.md                            # File này
```

### **channex-integration-poc.php**
- **Vai trò**: Entry point của plugin
- **Chức năng**:
  - Load các file khác
  - Đăng ký Post Type `channex_booking`
  - Đăng ký menu "Channex Settings"
  - Xử lý form booking

### **webhook-handler.php**
- **Vai trò**: Nhận & xử lý webhook từ Channex
- **Endpoints**:
  - `POST /wp-json/channex/v1/webhook` - Nhận webhook
  - `GET /wp-json/channex/v1/availability` - Lấy số phòng

### **booking-form.php**
- **Vai trò**: Giao diện booking form chuyên nghiệp
- **Shortcode**: `[channex_booking_form]`
- **Features**:
  - Form nhập thông tin khách (tên, email, SĐT)
  - Chọn ngày, số người
  - Danh sách phòng động (từ API)
  - Tính giá tự động
  - Auto-refresh mỗi 5 giây

---

## 🔌 API Endpoints

### **1. POST /wp-json/channex/v1/webhook**

Nhận webhook từ Channex khi có booking mới hoặc sự kiện khác.

**Request:**
```json
{
  "event": "reservation.created",
  "timestamp": "2026-06-12T08:22:07.000Z",
  "property_id": "property_789",
  "payload": {
    "id": "booking_123456",
    "status": "new",
    "client": {
      "full_name": "Nguyễn Văn A",
      "email": "guest@example.com",
      "phone": "+84901234567"
    },
    "booking_rooms": [{
      "room_name": "Deluxe Room",
      "checkin": "2026-06-20",
      "checkout": "2026-06-23",
      "adults": 2,
      "children": 1
    }]
  }
}
```

**Response:**
```json
{
  "status": "success",
  "wp_post_id": 123
}
```

**Logic:**
- Parse dữ liệu booking
- Trừ 1 khỏi số phòng (`transient: channex_test_availability`)
- Nếu số phòng = 0, trả về lỗi 400
- Lưu booking vào database (Post Type)
- Ghi log

---

### **2. GET /wp-json/channex/v1/availability**

Lấy số phòng còn lại (được gọi mỗi 5 giây từ form)

**Response:**
```json
{
  "status": "success",
  "total_available": 4,
  "rooms": [
    {
      "id": "room1",
      "name": "Phòng Đơn",
      "price": 50,
      "occupancy": 1,
      "available": 4,
      "total": 5
    },
    {
      "id": "room2",
      "name": "Phòng Đôi",
      "price": 80,
      "occupancy": 2,
      "available": 3,
      "total": 5
    }
  ],
  "timestamp": "2026-06-12 08:25:13"
}
```

---

## 🏷️ Shortcode

### **[channex_booking_form]**

Nhúng form booking đẹp vào page

**Cách sử dụng:**
```
[channex_booking_form]
```

**Cấu hình:**
- Gõ `[channex_booking_form]` vào page WordPress
- Form sẽ lấy Property ID từ Settings → Channex Settings
- Hoặc customize: `[channex_booking_form property_id="xyz789"]`

**Output:**
- Form nhập thông tin khách
- Danh sách phòng động
- Tính giá tự động
- Nút submit

---

### **[channex_booking_widget]**

Nhúng Channex booking widget

**Cách sử dụng:**
```
[channex_booking_widget]
```

**Lưu ý:**
- Widget này nhúng iframe từ Channex dashboard
- Ít customize hơn booking form

---

## ⚙️ Cấu Hình

### **Bước 1: Lấy Property ID từ Channex**

1. Vào https://staging.channex.io
2. Menu → Properties
3. Chọn property của bạn
4. Sao chép Property ID (dạng: `ed9582dd-6168-4a75-ac26-1f94b851ff3`)

### **Bước 2: Lưu Property ID vào WordPress**

1. WordPress Admin → Channex Settings (⚙️)
2. Dán Property ID vào ô "Channex Property ID"
3. Nhấn "Lưu cài đặt"

### **Bước 3: Cấu Hình Webhook trên Channex**

1. Channex Dashboard → Developer → Webhooks (hoặc Organization → Webhooks)
2. Tạo webhook mới:
   - **URL**: `https://your-ngrok-url.ngrok-free.dev/wp-json/channex/v1/webhook`
   - **Event**: `reservation.created` (hoặc `reservation.modified`)
   - **Active**: ✓
3. Lưu

### **Bước 4: (Optional) Cấu hình Ngrok**

Nếu muốn test real-time từ Channex:
```bash
ngrok http 10008
```

Sẽ hiển thị public URL dạng: `https://xxxx-xxxx.ngrok-free.dev`

Dùng URL này làm webhook endpoint ở Channex.

---

## 🧪 Hướng Dẫn Test

### **Test 1: Đặt phòng từ Website**

1. Mở trang: `http://localhost:10008/dat-phong/`
2. Điền form:
   - Tên: "Nguyễn Văn B"
   - Email: "test@example.com"
   - SĐT: "+84987654321"
   - Check-in: Hôm nay + 2 ngày
   - Check-out: Hôm nay + 5 ngày
   - Chọn "Phòng Đôi"
3. Nhấn "Hoàn tất đặt phòng"
4. Thấy message ✅ "Đặt phòng thành công!"

---

### **Test 2: Booking tự động trừ phòng**

**Terminal 1** (Nhìn booking form):
```bash
# Mở trang Đặt phòng
open http://localhost:10008/dat-phong/
```

**Terminal 2** (Gửi webhook):
```bash
# Gửi booking test 3 lần
curl -X POST "http://localhost:10008/wp-json/channex/v1/webhook" \
  -H "Content-Type: application/json" \
  -d '{
    "event": "test",
    "timestamp": "'$(date -u +%Y-%m-%dT%H:%M:%S.000Z)'",
    "payload": null
  }'

# Chờ 1 giây rồi gửi lần 2...
```

**Kết quả dự kiến:**
- Lần 1: **Phòng Đôi** → ✅ Còn 4/5
- Lần 2: **Phòng Đôi** → ✅ Còn 3/5
- Lần 3: **Phòng Đôi** → ✅ Còn 2/5
- Form **tự động update** (không cần reload)

---

### **Test 3: Xem Booking Log**

```bash
# Terminal
cat "/Users/mac/Local Sites/channextest/app/public/wp-content/plugins/channex-integration-poc/channex_webhook_debug.log"
```

Bạn sẽ thấy chi tiết mỗi booking nhận được:
- Timestamp
- Event type
- Khách hàng (tên, email, SĐT)
- Phòng, ngày check-in/out
- Post ID trong WordPress
- Trạng thái thành công/lỗi

---

### **Test 4: Xem Booking trong WordPress Admin**

1. WordPress Admin → **Channex Bookings**
2. Bạn sẽ thấy danh sách booking
3. Click vào booking để xem chi tiết

---

## 📊 Database & Meta Fields

### **Post Type: `channex_booking`**

Mỗi booking được lưu thành 1 post với meta fields:

```
Post Title: "Booking: Nguyễn Văn A (booking_1234567)"

Meta Fields:
- _booking_id              → "booking_1234567"
- _client_name             → "Nguyễn Văn A"
- _client_email            → "guest@example.com"
- _client_phone            → "+84901234567"
- _room_name               → "Deluxe Room"
- _checkin                 → "2026-06-20"
- _checkout                → "2026-06-23"
- _adults                  → 2
- _children                → 1
- _status                  → "new"
- _raw_payload             → JSON payload đầy đủ
```

---

## 🔐 Transient Availability Storage

Số phòng còn lại được lưu trong WordPress Transient:

```php
// Key: channex_test_availability
// Value: Integer (mặc định 5)
// TTL: 1 giờ

// Lấy:
$available = get_transient('channex_test_availability');

// Cập nhật:
set_transient('channex_test_availability', 4, HOUR_IN_SECONDS);

// Reset:
delete_transient('channex_test_availability');
```

---

## 📝 Log File Format

File `channex_webhook_debug.log` ghi chi tiết từng webhook:

```
================================================================================
📌 CỘT MỐC NHẬN WEBHOOK: 2026-06-12 08:22:07
================================================================================
Raw Data:
{
    "timestamp": "2026-06-12T08:22:07.000Z",
    "event": "reservation.created",
    "payload": {
        "id": "booking_123",
        "status": "new",
        "client": {
            "full_name": "Nguyễn Văn A",
            ...
        }
    }
}
--------------------------------------------------------------------------------
Event Type: reservation.created
Payload có trống không: KHÔNG

--- THÔNG TIN BOOKING ---
Booking ID: booking_123
Trạng thái: new
Khách hàng: Nguyễn Văn A (guest@example.com, +84901234567)
Phòng: Deluxe Room
Check-in: 2026-06-20
Check-out: 2026-06-23
Người lớn: 2, Trẻ em: 1

--- HỘP LƯU DATABASE ---
✅ Lưu thành công! Post ID: 9
================================================================================
```

---

## 🚀 Các Bước Tiếp Theo

### **Phase 2: Tích Hợp Booking.com**

1. ✅ Setup webhook (hoàn tất)
2. ⏳ Kết nối Booking.com account với Channex
3. ⏳ Test real booking từ Booking.com
4. ⏳ Thiết lập email notification

### **Phase 3: Features Nâng Cao**

- ⏳ Dashboard quản lý bookings
- ⏳ Export booking report
- ⏳ SMS notification
- ⏳ Calendar view
- ⏳ OTA sync status

---

## 💡 Troubleshooting

### **Lỗi: "Property ID chưa được cấu hình"**

**Giải pháp:**
```
1. WordPress Admin → Channex Settings
2. Dán Property ID từ Channex
3. Nhấn "Lưu cài đặt"
4. Reload trang
```

---

### **Webhook không nhận được**

**Kiểm tra:**
```bash
# 1. Kiểm tra ngrok
ngrok http 10008
# Lấy URL: https://xxxx-xxxx.ngrok-free.dev

# 2. Test webhook endpoint
curl -X POST "https://xxxx-xxxx.ngrok-free.dev/wp-json/channex/v1/webhook" \
  -H "Content-Type: application/json" \
  -d '{"event":"test","payload":null}'

# 3. Kiểm tra log
cat /path/to/channex_webhook_debug.log
```

---

### **Số phòng không giảm**

**Kiểm tra:**
```php
// 1. Transient có bị xóa không?
wp_cli eval 'echo get_transient("channex_test_availability");'

// 2. Check webhook log
tail -20 /path/to/channex_webhook_debug.log

// 3. Reset transient
wp_cli eval 'delete_transient("channex_test_availability");'
```

---

## 📞 Support

**Log file**: `/wp-content/plugins/channex-integration-poc/channex_webhook_debug.log`

**API**: `/wp-json/channex/v1/webhook` & `/wp-json/channex/v1/availability`

**Settings**: WordPress Admin → Channex Settings

---

## 📄 License

POC - Thử nghiệm

**Version**: 1.4  
**Last Updated**: 2026-06-12  
**Author**: Nguyễn Tiến Nhựt
