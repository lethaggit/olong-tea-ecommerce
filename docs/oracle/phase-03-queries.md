# Giai đoạn 3 — Truy vấn SQL cho website trà Olong

Bộ [15 truy vấn có chú thích](../../database/oracle/04-business-queries.sql) chạy trên schema `OLONG_APP` của giai đoạn 2. Các truy vấn dùng giá đã chốt trong `ORDER_ITEMS` để tính giá trị đơn. Doanh thu chỉ tính các đơn `COMPLETED`, theo tháng của `completed_at` tại Việt Nam.

## Chạy và xem kết quả

Từ thư mục gốc dự án, chạy bằng PowerShell.

```powershell
.\scripts\oracle-queries.ps1
```

Script kết nối bằng tài khoản trong `.env`, thực thi truy vấn trên container `olong-oracle` và lưu [kết quả SQL*Plus](evidence/phase-03-queries.txt). Trong SQL Developer, kết nối `OLONG_APP` đến `127.0.0.1:1522/FREEPDB1`, mở file SQL ở chế độ UTF-8 và nhấn **F5**. Mật khẩu lấy từ `DB_PASSWORD` trong `.env`.

## Nội dung và kết quả trên dữ liệu mẫu

| Mã | Nghiệp vụ | Kỹ thuật | Kết quả mẫu |
| --- | --- | --- | --- |
| Q01 | Xem trà đang mở bán và còn hàng | `WHERE`, `ORDER BY` | 5 sản phẩm. |
| Q02 | Lọc trà theo danh mục Olong rang | `JOIN` | 2 sản phẩm, gồm một sản phẩm hết tồn. |
| Q03 | Tìm trà giá từ 100.000 đến 150.000 đồng | `BETWEEN` | 3 sản phẩm. |
| Q04 | Xem chi tiết đơn `OL-DEMO-001` | `JOIN`, biểu thức nhân | 2 dòng hàng, thành tiền 220.000 và 98.000 đồng. |
| Q05 | Tính tổng tiền từng đơn | `SUM`, `GROUP BY` | 6 đơn, có cả đơn đã hủy để đối chiếu. |
| Q06 | Tìm đơn lớn hơn giá trị trung bình các đơn chưa hủy | CTE, truy vấn lồng, `AVG` | Trung bình 274.600 đồng. Các đơn 003, 001, 002 và 004 vượt mức này. |
| Q07 | Tìm khách từng có đơn hoàn tất | Truy vấn lồng `EXISTS` | Nguyễn An và Trần Bình. |
| Q08 | Tìm sản phẩm chưa có trong đơn chưa hủy | Truy vấn lồng `NOT EXISTS` | `OL-RANG-050` và `OL-SEN-060`. |
| Q09 | Thống kê số sản phẩm và mức giá từng danh mục | `LEFT JOIN`, `COUNT`, `AVG`, `MIN`, `MAX` | 5 danh mục. Giá trung bình trà đang bán trong danh mục Olong rang là 94.500 đồng. |
| Q10 | Thống kê doanh thu theo tháng hoàn tất | Gom nhóm, đổi múi giờ, `SUM`, `COUNT` | Tháng 10/2026 đạt 318.000 đồng, tháng 11/2026 đạt 280.000 đồng. |
| Q11 | Tìm danh mục có từ hai sản phẩm | `GROUP BY`, `HAVING` | Olong rang và Olong ướp hương, tính cả sản phẩm ngừng bán. |
| Q12 | Tìm ba trà bán nhiều nhất trong đơn hoàn tất | Gom nhóm, `SUM`, `FETCH FIRST` | Olong rang 100 g bán 2 gói, hoa lài 60 g và hộp quà mỗi loại 1 sản phẩm. |
| Q13 | Tìm trà giá cao hơn giá trung bình đang mở bán | Truy vấn lồng, `AVG` | Hộp quà 200 g và Olong đậm 80 g. |
| Q14 | Thống kê số đơn và giá trị theo trạng thái | CTE, `COUNT`, `SUM` | 2 đơn hoàn tất, tổng 598.000 đồng. Mỗi trạng thái còn lại có 1 đơn. |
| Q15 | Xếp hạng khách theo chi tiêu đã hoàn tất | `LEFT JOIN`, `NVL`, `DENSE_RANK` | Nguyễn An hạng 1, Trần Bình hạng 2, ba khách chưa hoàn tất đơn cùng hạng 3. |

Các số liệu trên tương ứng dữ liệu mẫu của lần chạy được lưu trong log. Khi thêm đơn mới hoặc thay đổi dữ liệu, kết quả truy vấn được tính lại từ dữ liệu hiện hành.

## Ảnh kết quả đưa vào báo cáo

Các ảnh được xuất từ nội dung log thực thi Oracle. File [sources.txt](evidence/images/sources.txt) ghi log nguồn và SHA256 tương ứng.

- [Kết quả Q01 đến Q04](evidence/images/phase-03-queries-1.png).
- [Kết quả Q05 đến Q08](evidence/images/phase-03-queries-2.png).
- [Kết quả Q09 đến Q12](evidence/images/phase-03-queries-3.png).
- [Kết quả Q13 đến Q15](evidence/images/phase-03-queries-4.png).
