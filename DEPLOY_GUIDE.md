# Hướng Dẫn Triển Khai BunAudio (Web Đọc Truyện & Truyện Audio) Trên Mọi Loại Hosting

Tài liệu này hướng dẫn chi tiết cách đưa source code lên **Shared Hosting (cPanel, DirectAdmin, aaPanel)** hoặc **VPS/Cloud Server (Nginx/Apache)** một cách an toàn và tối ưu nhất.

---

## 1. Triển khai trên Shared Hosting (cPanel / DirectAdmin)

Shared Hosting tại các nhà cung cấp như **AZDIGI, Vietnix, Hostinger, BKNS, PA Việt Nam, Tenten...** là môi trường phổ biến nhất.

### Bước 1: Yêu cầu môi trường Hosting
- **PHP Version:** Chọn PHP 8.2 hoặc 8.3 (trong mục *Select PHP Version* trên cPanel).
- **PHP Extensions cần bật:** `pdo_mysql`, `mbstring`, `fileinfo`, `curl`, `openssl`, `zip`, `gd`, `bcmath`.

### Bước 2: Tải mã nguồn lên Hosting
1. Đặt toàn bộ mã nguồn vào thư mục ngang hàng với `public_html` (ví dụ: `/home/user/webdoctruyen`).
2. **Cách trỏ tên miền (2 cách):**
   - **Cách 1 (Khuyên dùng):** Trong mục *Domains* của cPanel, chỉnh sửa **Document Root** của tên miền trỏ thẳng về:
     `/home/user/webdoctruyen/public`
   - **Cách 2 (Nếu hosting không cho đổi Document Root):**
     Copy toàn bộ file và thư mục bên trong `webdoctruyen/public/` vào bên trong thư mục `public_html/`. Sau đó mở file `public_html/index.php` và cập nhật đường dẫn:
     ```php
     require __DIR__ . '/../webdoctruyen/vendor/autoload.php';
     $app = require_once __DIR__ . '/../webdoctruyen/bootstrap/app.php';
     ```

### Bước 3: Cấu hình Cơ sở dữ liệu (MySQL)
1. Trong cPanel -> *MySQL Databases*: Tạo database và user MySQL, cấp quyền toàn bộ (All Privileges).
2. Tạo file `.env` tại thư mục gốc của dự án (`webdoctruyen/.env`) với nội dung:
   ```env
   APP_NAME="BunAudio"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yourdomain.com

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ten_database_cua_ban
   DB_USERNAME=ten_user_cua_ban
   DB_PASSWORD=mat_khau_cua_ban

   SESSION_DRIVER=database
   QUEUE_CONNECTION=database
   ```
3. Chạy lệnh migrate bằng SSH Terminal trên cPanel:
   ```bash
   php artisan migrate --seed --force
   ```
   *(Hoặc import file database export vào phpMyAdmin nếu không có quyền SSH).*

### Bước 4: Tạo liên kết thư mục lưu trữ media
Nếu bạn lưu file audio trực tiếp trên host:
```bash
php artisan storage:link
```

---

## 2. Tối Ưu Lưu Trữ Audio Bằng Cloudflare R2 / AWS S3 (Khuyên Dùng)

Để tiết kiệm dung lượng hosting và không tốn băng thông khi có hàng ngàn người nghe audio cùng lúc:
1. Tạo một Bucket trên **Cloudflare R2** (Miễn phí 10GB lưu trữ và **0đ phí băng thông tải ra**).
2. Điền thông tin vào `.env`:
   ```env
   FILESYSTEM_DISK=s3
   AWS_ACCESS_KEY_ID=your-r2-access-key
   AWS_SECRET_ACCESS_KEY=your-r2-secret-key
   AWS_DEFAULT_REGION=auto
   AWS_BUCKET=your-audio-bucket
   AWS_ENDPOINT=https://<account-id>.r2.cloudflarestorage.com
   AWS_URL=https://audio-cdn.yourdomain.com
   ```
Toàn bộ file audio tải lên sẽ tự động lưu lên Cloudflare R2 với tốc độ CDN toàn cầu siêu nhanh.

---

## 3. Triển khai trên VPS / Server Riêng (Nginx + PHP-FPM)

Cấu hình mẫu Nginx (`/etc/nginx/sites-available/webdoctruyen.conf`):

```nginx
server {
    listen 80;
    server_name yourdomain.com;
    root /var/www/webdoctruyen/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    client_max_body_size 256M; # Cho phép upload file audio lớn

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Hỗ trợ cache cho static assets & audio
    location ~* \.(mp3|m4a|ogg|wav|jpg|jpeg|png|webp|css|js|woff2)$ {
        expires 30d;
        access_log off;
        add_header Cache-Control "public, no-transform";
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

---

## 4. Hướng Dẫn Cấu Hình Telegram Bot Automation & Quản Trị 2 Chiều

Hệ thống đã tích hợp sẵn Telegram Bot Automation:
- Cảnh báo tức thì khi xảy ra lỗi server (500), crash hoặc ngoại lệ chưa xử lý.
- Báo cáo sự cố từ độc giả (lỗi audio, thiếu chương, typo) kèm nút **[Đã Xử Lý]** 1 chạm.
- Thông báo giao dịch nạp xu, ủng hộ tác giả thời gian thực.
- Cảnh báo tự động khi phát hiện IP cào dữ liệu/leech truyện quá tần suất kèm nút **[Khóa IP]**.
- Tự động phát sóng chương mới lên Telegram Channel kèm ảnh bìa và Deep Link.
- Lệnh điều khiển 2 chiều: `/stats` (doanh thu, người dùng, giờ nghe), `/reports`, `/recent`, `/help`.

### Bước 1: Tạo Bot trên Telegram
1. Mở Telegram, tìm bot **@BotFather** và gửi lệnh `/newbot`.
2. Đặt tên và username cho bot (ví dụ: `webdoctruyen_bot`).
3. Sao chép chuỗi **API Token** được cấp.

### Bước 2: Lấy Chat ID của Admin & Marketing Channel
1. **Lấy Admin Chat ID:** Nhắn tin bất kỳ cho bot **@userinfobot** để lấy ID tài khoản cá nhân của bạn (ví dụ: `123456789`). Hoặc thêm bot vào group quản trị và lấy Group ID (dạng số âm như `-100xxxxxxxxx`).
2. **Lấy Channel ID (Kênh phát sóng):** Tạo một Telegram Channel công khai (ví dụ `@webdoctruyen_channel`), thêm bot của bạn vào làm **Administrator** với quyền đăng bài (*Post Messages*).

### Bước 3: Cấu hình file `.env`
Mở file `.env` trên host và điền:
```env
TELEGRAM_BOT_TOKEN="123456789:ABCDefGhIJKlmNoPQRsTUVwxyZ"
TELEGRAM_ADMIN_CHAT_ID="123456789"
TELEGRAM_CHANNEL_ID="@webdoctruyen_channel"
TELEGRAM_WEBHOOK_SECRET="webdoctruyen_secret_token_2026"
TELEGRAM_ALERTS_ENABLED=true
TELEGRAM_AUTO_PUBLISH_CHAPTER=true
```

### Bước 4: Đăng ký Webhook tự động với Telegram
Sau khi cấu hình domain HTTPS thực tế trên host, chạy lệnh:
```bash
php artisan telegram:set-webhook
```
Kiểm tra trạng thái webhook:
```bash
php artisan telegram:set-webhook --info
```
Bắn thử tin nhắn cảnh báo tới Telegram:
```bash
php artisan telegram:test-alert --type=system_error
```

### Bước 5: Thiết lập Cron Job tự động phát Điểm Tin Hot
Trên cPanel hoặc Crontab VPS, thêm cron job chạy mỗi phút:
```bash
* * * * * cd /home/user/webdoctruyen && php artisan schedule:run >> /dev/null 2>&1
```
Hệ thống sẽ tự động phát sóng Điểm tin hot lúc 20:00 mỗi ngày lên Channel!

---

## 5. Các Lệnh Cần Chạy Trước Khi Launch Production

```bash
# 1. Tối ưu cấu hình và cache view
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 2. Build assets Vite đã tối ưu
npm run build
```
Dự án đã sẵn sàng 100% để bạn đưa lên bất kỳ hosting nào!

