# Giai đoạn 5 — Website Laravel bán trà Olong

Website đọc và ghi năm bảng nghiệp vụ trên Oracle qua kết nối mặc định của dự án. Khách đặt hàng bằng số điện thoại, thanh toán khi nhận hàng (COD) và được miễn phí giao hàng trong bản demo.

## Mở website và quản trị

Khởi động Docker Desktop và container Oracle của website, rồi chạy Laravel từ thư mục gốc dự án.

```powershell
docker start olong-oracle
.\scripts\php-oracle.ps1 artisan serve --host=127.0.0.1 --port=8092 --no-reload
```

- Cửa hàng mở tại `http://127.0.0.1:8092/`.
- Giỏ hàng tại `/gio-hang`, thanh toán tại `/thanh-toan`.
- Admin tại `/admin`, dùng tài khoản demo local `admin@example.com`, mật khẩu `password123`.
- Trong admin, mở **Sản phẩm trà** để thêm, sửa giá, số lượng và ảnh, ngừng bán hoặc xóa sản phẩm. Sản phẩm đã được đặt sẽ được chuyển sang ngừng bán khi thao tác xóa, nhằm giữ lịch sử đơn.
- Mở **Đơn hàng** để xem thông tin giao hàng, từng dòng trà và tổng tiền. Các bước xử lý đơn gồm chờ xác nhận, xác nhận, đang giao và hoàn tất. Đơn đang chờ hoặc đã xác nhận có thể hủy và hoàn tồn.

Ảnh minh họa bộ sưu tập được tạo bằng ImageGen và lưu cùng dự án. Admin có thể tải ảnh riêng cho từng sản phẩm ở định dạng JPG, PNG hoặc WebP, tối đa 4 MB. Chạy `artisan storage:link` một lần để phục vụ ảnh tải lên. Font Nunito được lưu tại `public/assets/fonts/nunito` cùng giấy phép OFL.

## Giao dịch đặt hàng

[OrderService](../../app/Services/OrderService.php) ghi khách, đơn, chi tiết đơn và trừ tồn trong một `DB::transaction`. Các dòng sản phẩm được khóa theo thứ tự mã sản phẩm bằng `lockForUpdate`. Mọi lỗi về tồn, giá hoặc ghi dữ liệu sẽ rollback giao dịch.

Giá thanh toán lấy từ báo giá do server lưu trong session và được kiểm tra lại với Oracle khi ghi đơn. Mỗi lần xác nhận có một mã đơn duy nhất. Yêu cầu gửi lại cùng mã sẽ trả về đơn đã tạo, giữ số lần trừ tồn bằng một. Session được khóa trong các thao tác thay đổi giỏ và đặt hàng.

Khi hủy đơn, hệ thống khóa dòng đơn, kiểm tra chuyển trạng thái, hoàn tồn và cập nhật trạng thái trong cùng giao dịch. Gửi lại thao tác hủy có cùng trạng thái không làm tăng tồn lần nữa. Form sửa sản phẩm kiểm tra tồn ban đầu để phát hiện một đơn mua phát sinh trong lúc admin đang sửa.

## Demo đã thực hiện

Đơn `OL-01M7WQK124YHXRT6QMZ4C6DYQE` được tạo qua các trang chi tiết trà, giỏ hàng và thanh toán trên trình duyệt. Thông tin người nhận là dữ liệu demo. Admin đã chuyển đơn sang **Đã xác nhận**.

| Sản phẩm | Số lượng | Đơn giá | Thành tiền | Tồn trước → sau |
| --- | ---: | ---: | ---: | --- |
| Olong rang 100 g | 2 | 120.000 đồng | 240.000 đồng | 25 → 23 |
| Olong hoa lài 60 g | 1 | 98.000 đồng | 98.000 đồng | 20 → 19 |
| Tổng | 3 | | 338.000 đồng | |

Các ảnh chụp trình duyệt phục vụ báo cáo gồm [cửa hàng](evidence/phase-05/storefront.jpg), [giỏ hàng](evidence/phase-05/cart.jpg), [thanh toán](evidence/phase-05/checkout.jpg), [đặt hàng thành công](evidence/phase-05/order-success.jpg) và [admin xem đơn](evidence/phase-05/admin-order.jpg).

## Kiểm tra đơn bằng SQL Developer

Tạo hoặc dùng kết nối với host `127.0.0.1`, port `1522`, service name `FREEPDB1`, username `OLONG_APP`. Mật khẩu là giá trị `DB_PASSWORD` trong `.env`.

Mở [05-verify-web-order.sql](../../database/oracle/05-verify-web-order.sql) và nhấn **F5**. File đã điền mã đơn demo. Khi demo một lượt mua mới, thay mã ở dòng `DEFINE web_order_code`.

Kết quả phải hiển thị một đơn, hai dòng chi tiết, tổng 3 sản phẩm, 338.000 đồng và tồn kho 23, 19 tương ứng hai mã trà. File [oracle-order.txt](evidence/phase-05/oracle-order.txt) lưu kết quả đối chiếu bằng SQL*Plus trên cùng Oracle. SQL Developer hiện chưa có trong danh sách ứng dụng và thư mục Oracle của máy, nên phần đối chiếu đã chạy bằng SQL*Plus.

## Kiểm thử

```powershell
.\scripts\php-oracle.ps1 artisan test
```

Các kiểm thử tích hợp dùng giao dịch Oracle và rollback dữ liệu thử khi kết thúc. Nội dung kiểm tra gồm thiếu tồn ở dòng sau phải rollback cả đơn và dòng trước, thay đổi giá phải xác nhận lại, gửi trùng yêu cầu đặt hàng, giữ giá lịch sử, hoàn tồn một lần, chuyển trạng thái, ngày giờ UTC hiển thị theo Việt Nam, bảo vệ admin, CRUD sản phẩm và phát hiện tồn thay đổi khi admin đang sửa.

Giao diện đã được kiểm tra ở viewport desktop 1366 px và mobile 390 px. Ảnh [mobile](evidence/phase-05/mobile-storefront.jpg) được chụp từ trình duyệt. Ảnh bộ trà là ảnh minh họa dùng chung khi sản phẩm chưa có ảnh riêng.
