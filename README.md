# Nhật ký sản xuất VietGAP

Ứng dụng web ghi nhật ký sản xuất nông nghiệp, quản lý kho vật tư và truy xuất lô thu hoạch bằng QR. Dự án phục vụ đồ án; dữ liệu mẫu minh họa quy trình, không thay thế chứng nhận VietGAP/GlobalGAP chính thức.

## Chức năng

- Tự đăng ký nông dân kèm tạo và gán nông hộ để tài khoản có thể sử dụng ngay.
- Quản lý nông hộ, thửa đất, cây trồng và vật tư.
- Theo dõi nhập kho, tồn kho, hạn sử dụng và lịch sử nhập/xuất.
- Ghi nhật ký xuống giống, bón phân, phun thuốc; trừ vật tư khỏi kho.
- Giữ nhật ký sản xuất khi xóa tài khoản và gỡ liên kết người ghi.
- Tạo lô thu hoạch, áp dụng thời gian cách ly và in nhãn QR.
- Đóng mùa vụ để khóa các thao tác ghi tiếp theo; lưu lịch sử thay đổi cho chín bảng nghiệp vụ.
- Tra cứu công khai thông tin sản xuất từ mã QR tại `/truy-xuat/{lotCode}`.
- Trang chỉ đọc cho cán bộ HTX/kiểm định viên: tra cứu mùa vụ, cảnh báo tuân thủ và lịch sử thay đổi.

## Yêu cầu

- PHP 8.3 trở lên và Composer.
- MySQL 8 trở lên.
- Node.js đáp ứng yêu cầu của Vite trong `package-lock.json` (Node 20.19+ hoặc 22.12+).
- npm.

## Cài đặt và chạy

1. Tạo database MySQL `vietgap_diary`.
2. Cài dependencies PHP và tạo file môi trường:

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   ```

3. Mở `.env`, cập nhật thông tin kết nối MySQL của máy:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=vietgap_diary
   DB_USERNAME=root
   DB_PASSWORD=your_mysql_password
   ```

   Không đưa mật khẩu MySQL thật vào Git.

4. Tạo bảng và nạp dữ liệu mẫu:

   ```powershell
   php artisan migrate --seed
   ```

   Seeder tạo tài khoản demo, danh mục vật tư, tồn kho và một mùa vụ hoàn chỉnh. Có thể chạy lại `php artisan db:seed` để bổ sung/đảm bảo dữ liệu demo.

5. Cài dependencies giao diện và build:

   ```powershell
   npm install
   npm run build
   ```

   Bootstrap được đóng gói cục bộ qua Vite; sau khi build, CSS/JS giao diện không cần tải từ CDN.

6. Khởi động ứng dụng:

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```

   Mở `http://127.0.0.1:8000`.

## Tài khoản demo

Mật khẩu của các tài khoản demo: `password`.

| Vai trò | Email | Quyền chính |
|---|---|---|
| Cán bộ HTX | `canbo@vietgap.local` | Quản lý danh mục, kho và xem dữ liệu các nông hộ |
| Kiểm định viên | `kiemduyet@vietgap.local` | Chỉ xem mùa vụ, cảnh báo và lịch sử thay đổi |
| Nông dân An Bình | `nongdan1@vietgap.local` | Ghi nhật ký và tạo lô thu hoạch của Nông hộ An Bình |
| Nông dân Đồng Xanh | `nongdan2@vietgap.local` | Ghi nhật ký và tạo lô thu hoạch của Nông hộ Đồng Xanh |

## Kiểm thử

```powershell
php artisan test --compact
```

## Công nghệ

Laravel 13, PHP, MySQL, Blade, Bootstrap 5, Laravel Breeze và `simplesoftwareio/simple-qrcode`.
