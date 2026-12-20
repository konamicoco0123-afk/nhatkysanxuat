# Các nhiệm vụ giao cho GitHub Copilot

## Cách dùng

1. Cài PHP 8.2+, Composer, MySQL (XAMPP hoặc Laragon), Node.js, VS Code với GitHub Copilot.
2. Tạo thư mục dự án, đặt file `copilot-instructions.md` vào `.github/copilot-instructions.md`.
3. Mở Copilot Chat, chọn chế độ **Agent**. Dán từng nhiệm vụ bên dưới theo thứ tự, không dán gộp.
4. Sau mỗi nhiệm vụ: chạy phần "Kiểm tra", sửa lỗi (nhờ Copilot sửa), rồi `git commit`.
5. Nếu Copilot làm sai hoặc lan man, nhắn: "Chỉ làm đúng phạm vi nhiệm vụ này, không sửa file khác."

---

## Nhiệm vụ 0: Khởi tạo dự án

```
Đọc .github/copilot-instructions.md. Khởi tạo dự án Laravel mới trong thư mục hiện tại:
- Cài Laravel Breeze (stack Blade) cho đăng nhập.
- Cài simplesoftwareio/simple-qrcode.
- Cấu hình .env dùng MySQL, database tên vietgap_diary.
- Thêm Bootstrap 5 (qua Vite hoặc CDN) và tạo layout chính resources/views/layouts/app.blade.php: thanh điều hướng responsive, tiêu đề "Nhật ký sản xuất VietGAP", ngôn ngữ giao diện tiếng Việt.
- Đặt locale ứng dụng là vi, timezone Asia/Ho_Chi_Minh.
Chỉ làm khởi tạo, chưa tạo bảng nghiệp vụ.
```

Kiểm tra: `php artisan serve` mở được trang chủ, đăng ký và đăng nhập chạy.

## Nhiệm vụ 1: Cơ sở dữ liệu và dữ liệu mẫu

```
Dựa trên mục "Cấu trúc dữ liệu" trong copilot-instructions.md, tạo migration, Eloquent model (có $fillable, quan hệ, casts) cho các bảng: farms, plots, crops, seasons, materials, material_batches, stock_movements, diary_events, harvest_lots, audit_logs. Thêm cột role và farm_id vào bảng users.
Viết seeder:
- 1 cán bộ, 1 kiểm định viên, 2 nông dân thuộc 2 nông hộ khác nhau (mật khẩu: password).
- 3 loại cây trồng, 2 thửa đất mỗi hộ.
- 8 vật tư mẫu: 4 phân bón, 4 thuốc BVTV (có phi_days thực tế như 7, 14 ngày), 1 thuốc đặt is_allowed = false.
- 2 lô vật tư cho mỗi vật tư.
Không viết controller hay view ở bước này.
```

Kiểm tra: `php artisan migrate:fresh --seed` chạy không lỗi, xem dữ liệu trong MySQL.

## Nhiệm vụ 2: Phân quyền theo vai trò

```
Thực hiện phân quyền theo bảng vai trò trong copilot-instructions.md:
- Tạo middleware kiểm tra role (ví dụ role:officer,farmer) và đăng ký alias.
- Tạo các nhóm route theo vai trò, trang dashboard khác nhau cho farmer / officer / inspector (nội dung tạm là lời chào và menu theo vai trò).
- Nông dân chỉ truy cập được dữ liệu thuộc farm_id của mình (dùng Policy hoặc global scope).
- Viết Feature test: farmer không vào được trang của officer, inspector không gửi được request ghi dữ liệu.
```

Kiểm tra: `php artisan test`, đăng nhập 3 tài khoản mẫu và thấy menu khác nhau.

## Nhiệm vụ 3: Quản lý danh mục

```
Làm CRUD đầy đủ (controller, Form Request, view Blade dùng Bootstrap, có phân trang và thông báo flash tiếng Việt) cho:
- farms, plots, crops, materials (chỉ officer được tạo/sửa/xóa).
- farmer xem được plots của hộ mình và có thể thêm plot cho hộ mình.
Trong form materials: hiển thị ô "Thời gian cách ly (ngày)" chỉ khi loại là thuốc BVTV (JavaScript đơn giản).
Đặt menu điều hướng theo vai trò. Không làm kho vật tư ở bước này.
```

Kiểm tra: tạo, sửa, xóa từng loại danh mục bằng tài khoản officer.

## Nhiệm vụ 4: Kho vật tư

```
Làm module kho vật tư cho officer:
- Trang nhập kho: chọn vật tư, nhập nhà cung cấp, số lô, hạn dùng, số lượng. Khi lưu, tạo material_batches (qty_remaining = qty_in) và một stock_movements loại "in" trong cùng DB::transaction.
- Trang tồn kho: bảng tổng hợp theo vật tư (tổng qty_remaining), bấm vào xem các lô.
- Cảnh báo bằng nhãn màu: lô sắp hết hạn (trong 30 ngày), đã hết hạn, vật tư tồn dưới ngưỡng 10 đơn vị.
- Trang lịch sử nhập/xuất.
Đặt logic trong app/Services/InventoryService.php. Viết Feature test cho nhập kho.
```

Kiểm tra: nhập kho một lô, xem tồn kho tăng đúng, thử lô hết hạn hiện cảnh báo.

## Nhiệm vụ 5: Mùa vụ và nhật ký sản xuất

```
Làm module nhật ký cho farmer:
- Tạo mùa vụ (chọn thửa đất của hộ mình, cây trồng, ngày bắt đầu).
- Trong trang chi tiết mùa vụ: nút thêm sự kiện theo loại (xuống giống, bón phân, phun thuốc, khác). Form thay đổi theo loại: bón phân và phun thuốc bắt buộc chọn lô vật tư còn hàng, nhập liều lượng.
- Khi lưu sự kiện dùng vật tư: trong DB::transaction tạo diary_events, tạo stock_movements loại "out", trừ qty_remaining. Đặt logic trong app/Services/DiaryService.php.
- Áp dụng quy tắc 1 và 2 trong copilot-instructions.md (vật tư được phép, đủ tồn, chưa hết hạn), báo lỗi tiếng Việt rõ ràng.
- Hiển thị timeline các sự kiện của mùa vụ (Bootstrap, mới nhất ở trên, mỗi loại sự kiện một màu/biểu tượng).
- Sửa và xóa sự kiện: xóa mềm (SoftDeletes) và hoàn lại kho nếu là sự kiện dùng vật tư.
- Ghi audit_logs cho mọi create/update/delete của diary_events (dùng Observer).
Viết Feature test: xuất vượt tồn bị chặn, dùng thuốc không được phép bị chặn, audit log được ghi.
```

Kiểm tra: ghi một lần phun thuốc, kiểm tra tồn kho giảm, thử vượt tồn và xem lỗi, xem audit_logs.

## Nhiệm vụ 6: Thu hoạch, mã QR và trang truy xuất

```
Làm chức năng thu hoạch và truy xuất:
- Trang tạo lô thu hoạch cho mùa vụ (ngày thu hoạch, sản lượng kg). Áp dụng quy tắc 3 (thời gian cách ly) trong app/Services/HarvestService.php: nếu chưa hết cách ly thì chặn và báo rõ "Còn X ngày mới hết thời gian cách ly của thuốc Y".
- Sinh lot_code duy nhất, dạng LOT-YYYYMMDD-XXXX.
- Trang lô thu hoạch: hiển thị mã QR (simple-qrcode) trỏ tới route trace.show, kèm nút "In nhãn" (view in-nhãn gọn, CSS @media print, khổ nhãn nhỏ).
- Trang công khai /truy-xuat/{lot_code} theo mục "Truy xuất QR" trong copilot-instructions.md: không cần đăng nhập, giao diện đẹp trên điện thoại, không lộ thông tin cá nhân.
Viết Feature test: thu hoạch sớm bị chặn, trang truy xuất công khai truy cập được không cần đăng nhập.
```

Kiểm tra: phun thuốc rồi thử thu hoạch ngay (bị chặn), sửa ngày cho hợp lệ, in nhãn, dùng điện thoại quét QR.

## Nhiệm vụ 7: Trang xem cho kiểm định viên và cảnh báo

```
Làm trang cho inspector và officer:
- Danh sách mùa vụ của tất cả nông hộ, lọc theo hộ, cây trồng, trạng thái. Xem được timeline từng mùa vụ ở chế độ chỉ đọc.
- Trang "Cảnh báo" tổng hợp: lô vật tư hết hạn, tồn kho thấp, và các sự kiện dùng vật tư không còn được phép (nếu vật tư bị đổi is_allowed = false sau khi dùng).
- Trang xem audit_logs có lọc theo bảng và người thực hiện.
Chỉ làm trang xem, không thêm chức năng sửa.
```

## Nhiệm vụ 8: Hoàn thiện

```
Hoàn thiện dự án:
- Rà soát giao diện trên màn hình điện thoại (375px), sửa chỗ vỡ bố cục.
- Chuẩn hóa thông báo lỗi và nhãn tiếng Việt.
- Viết seeder demo: 1 mùa vụ hoàn chỉnh (xuống giống, 2 lần bón phân, 2 lần phun thuốc, đã thu hoạch, có lô và QR) để dùng khi bảo vệ.
- Viết README.md: giới thiệu, yêu cầu cài đặt, các bước chạy (composer install, cấu hình .env, migrate --seed, npm run build, serve), danh sách tài khoản demo.
- Chạy toàn bộ php artisan test và sửa các test lỗi.
```

---

## Mẹo khi làm việc với Copilot

- Luôn chạy và xem kết quả trước khi sang nhiệm vụ tiếp theo. Lỗi để dồn rất khó sửa.
- Nếu Copilot viết quá nhiều file cùng lúc, bạn yêu cầu chia nhỏ: "Làm riêng phần migration trước."
- Khi gặp lỗi, dán nguyên thông báo lỗi và tên file vào chat, đừng mô tả lại bằng lời.
- Cần xem lại thiết kế hoặc nghiệp vụ thì quay lại hỏi mình, rồi cập nhật `copilot-instructions.md` để Copilot luôn có thông tin mới nhất.
