# Admin Base Project - Laravel 10

Hệ thống quản trị nội dung (CMS) xây dựng trên nền tảng Laravel 10 với các tính năng: Quản lý bài viết, chuyên mục, banner, tìm kiếm toàn cầu, phân quyền người dùng và quản lý hồ sơ cá nhân.

## 1. Cài đặt và chạy với Oracle

Oracle là cơ sở dữ liệu mặc định cho phần quản trị và dữ liệu bán trà. Xem [hướng dẫn dựng Oracle và kết nối Laravel](docs/oracle/phase-02-setup.md) để tạo schema, nhập dữ liệu mẫu và khởi tạo admin. [Thiết kế giai đoạn 1](docs/oracle/phase-01-design.md) mô tả mô hình dữ liệu và luồng đặt hàng.

Bộ [truy vấn SQL giai đoạn 3](docs/oracle/phase-03-queries.md) kèm kết quả chạy và [thực hành quản trị giai đoạn 4](docs/oracle/phase-04-admin-lab.md) cung cấp script demo, log và ảnh phục vụ báo cáo môn Oracle.

[Website giai đoạn 5](docs/oracle/phase-05-website.md) có trang bán trà, giỏ hàng, đặt hàng và quản lý sản phẩm, đơn hàng. Truy cập cửa hàng tại `http://127.0.0.1:8092/` khi Laravel đang chạy.

---

## 2. Hướng dẫn bổ sung chức năng mới

Khi thêm một tính năng mới (ví dụ: Quản lý Sản phẩm - Product), hãy tuân thủ các bước sau:

### A. Tích hợp vào Tìm kiếm toàn cầu (Global Search)
Sau khi tạo Model và Migration cho tính năng mới, để nó xuất hiện trong thanh search admin:
1. Mở `App\Http\Controllers\SearchController.php`.
2. Trong hàm `index`, thêm logic tìm kiếm cho Model mới:
```php
$products = Product::where('name', 'LIKE', "%{$search}%")
            ->orWhere('description', 'LIKE', "%{$search}%")
            ->get();
```
3. Truyền biến `$products` vào view và cập nhật file `resources/views/admin/search/index.blade.php` để hiển thị kết quả.

### B. Tích hợp Phân quyền (Permissions)
Project sử dụng package `spatie/laravel-permission`.
1. **Thêm Permission mới**: Mở `database/seeders/RoleAndPermissionSeeder.php` và thêm permission vào danh sách (ví dụ: `manage_products`).
2. **Chạy lại seeder**: `php artisan db:seed --class=RoleAndPermissionSeeder`.
3. **Sử dụng trong Code**:
   - Trong **Blade**:
     ```blade
     @can('manage_products')
         <!-- Nút hoặc Menu cho phép quản lý sản phẩm -->
     @endcan
     ```
   - Trong **Controller**:
     ```php
     $this->authorize('manage_products');
     // Hoặc
     if (auth()->user()->can('manage_products')) { ... }
     ```
   - Trong **Routes**:
     Sử dụng middleware `can:permission_name`.

### C. Quản lý Ảnh (Uploads)
Sử dụng `Storage` disk `public`. Ảnh nên được lưu vào thư mục `storage/app/public/uploads/...` và truy cập qua link `asset('storage/uploads/...')`.

### D. Cấu hình Admin Menu
Để thêm mục mới vào sidebar, hãy chỉnh sửa file `resources/views/admin/layout.blade.php`.

---

## Lưu ý chung
- Luôn sử dụng `old('field_name')` trong các ô input để giữ lại dữ liệu khi validate lỗi.
- Sử dụng `@error('field_name')` để hiển thị thông báo lỗi ngay dưới thẻ input.
- Khi làm việc với AJAX (ví dụ: Quick Add Category), hãy đảm bảo trả về đúng định dạng JSON.
