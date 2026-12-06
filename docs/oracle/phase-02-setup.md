# Giai đoạn 2 — Dựng Oracle và kết nối Laravel

Năm bảng trong [thiết kế](phase-01-design.md) được tạo bằng SQL trong user `OLONG_APP`, tablespace `OLONG_DATA`. Các bảng đăng nhập, phân quyền và nội dung của Laravel được tạo bằng migration trong cùng schema. Cấu hình mặc định của dự án là Oracle.

## 1. Chuẩn bị Oracle Database

Dùng Oracle có PDB cho bài thực hành, chẳng hạn `FREEPDB1` của Oracle Database Free hoặc `XEPDB1` của Oracle XE. Cần quyền `SYSDBA` hoặc `SYSTEM` trong PDB để tạo tablespace và user.

Nếu dựng Oracle Free qua Docker, ví dụ dưới đây mở cổng `1522` trên máy Windows và dùng volume để giữ dữ liệu. Đặt biến môi trường `ORACLE_PWD` trong phiên PowerShell trước khi chạy để khởi tạo mật khẩu quản trị Oracle.

```powershell
docker run -d --name olong-oracle --publish 127.0.0.1:1522:1521 --volume olong-oracle-data:/opt/oracle/oradata --shm-size 1g --env ORACLE_PWD container-registry.oracle.com/database/free:latest
docker ps --filter name=olong-oracle
```

Đợi trạng thái `healthy`. Với container đã có, dùng `docker start olong-oracle`. Nếu dùng Oracle đã cài ngoài Docker, lấy host, port và service name từ cấu hình kết nối Oracle của bạn.

## 2. Tạo schema và dữ liệu mẫu

| Thứ tự | Kết nối | Script |
| --- | --- | --- |
| 1 | Tài khoản quản trị trong PDB | [00-create-owner.sql](../../database/oracle/00-create-owner.sql) tạo tablespace `OLONG_DATA`, user `OLONG_APP` và quyền tạo đối tượng cần thiết. Nhập mật khẩu khi script hỏi. |
| 2 | `OLONG_APP` trong cùng PDB | [01-create-schema.sql](../../database/oracle/01-create-schema.sql) tạo 5 bảng cùng khóa, ràng buộc và chỉ mục. |
| 3 | `OLONG_APP` | [02-seed-data.sql](../../database/oracle/02-seed-data.sql) nạp dữ liệu mẫu. |
| 4 | `OLONG_APP` | [03-verify-schema.sql](../../database/oracle/03-verify-schema.sql) in user, PDB, tablespace, danh sách ràng buộc và số bản ghi. |

Ba script đầu dùng cho schema trống. Có thể chạy lại script kiểm tra bao nhiêu lần tùy ý. Với SQL Developer, kết nối đến đúng PDB, mở từng file ở chế độ UTF-8 và chạy bằng **Run Script (F5)**. Với Docker và SQL*Plus, chạy hai lệnh sau từ thư mục gốc dự án.

```powershell
docker exec olong-oracle mkdir -p /tmp/olong-phase2
docker cp database/oracle/. olong-oracle:/tmp/olong-phase2
docker exec -it -e NLS_LANG=AMERICAN_AMERICA.AL32UTF8 olong-oracle sqlplus / as sysdba
```

Sau đó chạy các lệnh sau trong SQL*Plus. Lệnh `CONNECT` sẽ hỏi mật khẩu của `OLONG_APP`.

```sql
ALTER SESSION SET CONTAINER = FREEPDB1;
@/tmp/olong-phase2/00-create-owner.sql
CONNECT OLONG_APP@//127.0.0.1:1521/FREEPDB1
@/tmp/olong-phase2/01-create-schema.sql
@/tmp/olong-phase2/02-seed-data.sql
@/tmp/olong-phase2/03-verify-schema.sql
```

Số bản ghi ngay sau khi nạp mẫu.

| Bảng | Số bản ghi |
| --- | ---: |
| `PRODUCT_CATEGORIES` | 5 |
| `PRODUCTS` | 7 |
| `CUSTOMERS` | 5 |
| `ORDERS` | 6 |
| `ORDER_ITEMS` | 8 |

## 3. Cấu hình PHP và Laravel

1. Trên Windows, dùng Oracle Instant Client x64 và DLL OCI8 khớp phiên bản PHP, kiểu TS/NTS và kiến trúc. Nếu bản PHP trên PATH đã có `php_oci8_19.dll` trong thư mục extension, có thể dùng [script chạy PHP](../../scripts/php-oracle.ps1) để nạp DLL trong phiên chạy dự án. Đặt `ORACLE_CLIENT_DIR` trỏ đến thư mục chứa `oci.dll` nếu Instant Client nằm ở vị trí khác thư mục mặc định của script.
2. Sao chép `.env.example` thành `.env` nếu chưa có. Dùng `DB_CONNECTION=oracle`, `DB_USERNAME=OLONG_APP` và đặt `DB_PASSWORD` bằng mật khẩu đã tạo ở bước 2. Sửa `DB_HOST`, `DB_PORT`, `DB_DATABASE` và `DB_SERVICE_NAME` theo PDB. Oracle Free qua Docker ở ví dụ này dùng host `127.0.0.1`, port `1522` và service `FREEPDB1`. Giữ `DB_CHARSET=AL32UTF8` để đọc dữ liệu tiếng Việt.
3. Cài Composer dependencies bằng PHP đã nạp OCI8. Nếu đã bật OCI8 trong `php.ini`, dùng `composer install` và thay các lệnh `.\scripts\php-oracle.ps1` dưới đây bằng `php`. Với Composer for Windows cài bằng trình cài đặt chính thức, có thể chạy file `composer.phar` qua script PHP của dự án.

```powershell
.\scripts\php-oracle.ps1 --ri oci8
.\scripts\php-oracle.ps1 "$env:ProgramData\ComposerSetup\bin\composer.phar" install
.\scripts\php-oracle.ps1 artisan key:generate
.\scripts\php-oracle.ps1 artisan config:clear
.\scripts\php-oracle.ps1 artisan migrate
.\scripts\php-oracle.ps1 artisan db:seed --class=RoleAndPermissionSeeder
.\scripts\php-oracle.ps1 artisan oracle:check
```

Chỉ tạo `APP_KEY` khi khởi tạo ứng dụng. Chạy seeder tài khoản trên cơ sở dữ liệu demo mới. Lệnh `oracle:check` in user và PDB mà Laravel đang kết nối, rồi hiển thị mã, tên, danh mục, giá và tồn của trà đang mở bán. Sau khi nạp mẫu, kết quả có 6 sản phẩm đang mở bán trong số 7 sản phẩm.

Để kiểm tra giao diện quản trị, chạy server và mở `http://127.0.0.1:8092/admin`. Seeder có sẵn tạo tài khoản demo `admin@example.com` với mật khẩu `password123` cho môi trường local.

```powershell
.\scripts\php-oracle.ps1 artisan serve --host=127.0.0.1 --port=8092 --no-reload
```

Trước khi thử upload hoặc xem các ảnh do ứng dụng lưu, chạy `artisan storage:link` một lần.
