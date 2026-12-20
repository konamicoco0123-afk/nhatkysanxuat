# Hướng dẫn dự án cho GitHub Copilot

> Đặt file này tại `.github/copilot-instructions.md` trong dự án. Copilot Chat sẽ tự đọc nó ở mọi cuộc trò chuyện.

## Dự án

Hệ thống quản lý nhật ký sản xuất nông nghiệp điện tử theo VietGAP/GlobalGAP (đồ án sinh viên).
Chức năng chính: ghi nhật ký (xuống giống, bón phân, phun thuốc, thu hoạch), quản lý kho vật tư, cảnh báo vi phạm quy tắc, truy xuất nguồn gốc bằng mã QR.

## Công nghệ

- Laravel (bản ổn định mới nhất), PHP 8.2+
- MySQL
- Blade + Bootstrap 5, giao diện responsive (ưu tiên màn hình điện thoại)
- Laravel Breeze (Blade) cho đăng nhập
- `simplesoftwareio/simple-qrcode` để sinh QR
- Kiểm thử bằng PHPUnit (Feature test)

## Quy ước

- Tên bảng, cột, biến, class, route name: tiếng Anh. Giao diện, thông báo lỗi, nhãn form: tiếng Việt.
- Theo chuẩn Laravel: Eloquent model, Form Request để validate, Policy hoặc middleware để phân quyền, Service class cho nghiệp vụ phức tạp (`app/Services`).
- Không viết logic nghiệp vụ trong Blade hoặc Controller. Controller mỏng, logic đặt trong Service.
- Mọi thao tác ghi dữ liệu liên quan nhiều bảng phải bọc trong `DB::transaction`.
- Mã đơn giản, có chú thích ngắn bằng tiếng Việt ở các đoạn nghiệp vụ. Không thêm package ngoài danh sách trên nếu chưa hỏi.

## Vai trò người dùng (cột `users.role`)

| Giá trị | Ý nghĩa | Quyền chính |
|---|---|---|
| `farmer` | Nông dân / chủ hộ | Ghi nhật ký, tạo lô thu hoạch cho hộ của mình |
| `officer` | Cán bộ HTX | Quản lý danh mục, kho vật tư, xem mọi hộ |
| `inspector` | Kiểm định viên | Chỉ xem nhật ký và cảnh báo (read-only) |

Người tiêu dùng không đăng nhập, chỉ xem trang truy xuất công khai.

## Cấu trúc dữ liệu

| Bảng | Cột chính |
|---|---|
| `users` | name, email, password, role, farm_id (nullable) |
| `farms` | name, address, phone |
| `plots` | farm_id, name, area_m2, location |
| `crops` | name |
| `seasons` | plot_id, crop_id, started_at, ended_at (nullable), status (`active`/`closed`) |
| `materials` | name, type (`fertilizer`/`pesticide`), active_ingredient (nullable), unit, phi_days (thời gian cách ly, chỉ thuốc BVTV), is_allowed (bool) |
| `material_batches` | material_id, supplier, batch_no, expiry_date, qty_in, qty_remaining |
| `stock_movements` | material_batch_id, type (`in`/`out`), qty, moved_at, diary_event_id (nullable) |
| `diary_events` | season_id, user_id, type (`sowing`/`fertilizing`/`spraying`/`harvesting`/`other`), event_at, material_batch_id (nullable), quantity (nullable), note |
| `harvest_lots` | season_id, lot_code (unique), harvested_at, quantity_kg |
| `audit_logs` | user_id, table_name, record_id, action (`created`/`updated`/`deleted`), old_values (json), new_values (json), created_at |

Quan hệ chính: `plots` → `seasons` → `diary_events` → `harvest_lots`. Sự kiện bón phân hoặc phun thuốc tạo một dòng `stock_movements` loại `out` và trừ `qty_remaining` của lô vật tư.

## Quy tắc nghiệp vụ bắt buộc

1. Chỉ cho dùng vật tư có `is_allowed = true`.
2. Không cho xuất kho vượt `qty_remaining` của lô; không cho dùng lô đã hết hạn.
3. Không cho tạo lô thu hoạch nếu mùa vụ còn trong thời gian cách ly: ngày thu hoạch phải ≥ (ngày phun thuốc gần nhất + `phi_days` lớn nhất của các thuốc đã phun trong mùa vụ).
4. Nhật ký không được xóa cứng. Mọi lần tạo, sửa, xóa phải ghi vào `audit_logs`.
5. Nông dân chỉ thấy dữ liệu của `farm_id` của mình. Kiểm định viên chỉ xem, không sửa.

## Truy xuất QR

- Mã QR chứa URL công khai: `/truy-xuat/{lot_code}` (route name `trace.show`, không cần đăng nhập).
- Trang hiển thị: nông hộ, thửa đất, cây trồng, ngày xuống giống, các lần bón phân và phun thuốc (tên vật tư, liều lượng, ngày), ngày thu hoạch.
- Không hiển thị thông tin cá nhân như email, số điện thoại.
