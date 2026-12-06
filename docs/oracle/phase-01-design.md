# Đề số 24 — Thiết kế CSDL website trà Olong

## 1. Giới thiệu và phạm vi

Website giới thiệu các sản phẩm trà Olong theo danh mục, hiển thị thông tin như tên trà, mô tả, khối lượng, hình ảnh và giá bán. Khách có thể chọn trà và đặt giao hàng. Quản trị viên quản lý danh mục, sản phẩm, tồn kho và xử lý đơn. Dữ liệu nghiệp vụ được thiết kế để lưu trên Oracle, còn Laravel cung cấp giao diện cho khách và quản trị viên.

Mô tả thực thể và quan hệ đáp ứng mục III.1 của đề thi *Công nghệ Oracle*, trang 2. Lược đồ bên dưới là đầu vào cho mục III.2. Khi dựng CSDL, năm bảng nghiệp vụ sẽ thuộc một user Oracle mới, được lưu trong một tablespace mới và có ít nhất 5 bản ghi mẫu cho mỗi bảng.

| Tác nhân | Chức năng trong phạm vi |
| --- | --- |
| Khách mua trà | Xem và lọc sản phẩm theo danh mục, xem chi tiết trà, thêm hoặc sửa số lượng trong giỏ, nhập thông tin giao hàng, đặt hàng và nhận mã đơn. |
| Quản trị viên | Đăng nhập, quản lý danh mục và sản phẩm, cập nhật giá và tồn kho, xem danh sách và chi tiết đơn, cập nhật trạng thái đơn. |

Phạm vi demo dùng một quy cách đóng gói cho mỗi mã sản phẩm, ví dụ túi 100 g. Đơn dùng hình thức thanh toán khi nhận hàng (COD) và miễn phí giao hàng trong phạm vi demo. Khách đặt trực tiếp bằng số điện thoại, còn giỏ hàng lưu trong session Laravel.

## 2. Luồng nghiệp vụ

1. **Xem trà.** Khách xem danh sách sản phẩm đang mở bán, chọn danh mục và mở trang chi tiết của một sản phẩm. Trà hết tồn có thể hiển thị là hết hàng.
2. **Chọn sản phẩm.** Khách thêm trà vào giỏ và chỉnh số lượng. Thêm vào giỏ chưa làm giảm tồn. Một sản phẩm xuất hiện trên một dòng giỏ hàng.
3. **Đặt hàng.** Khách nhập họ tên, số điện thoại và địa chỉ nhận hàng. Laravel lấy giá hiện hành từ Oracle và kiểm tra sản phẩm còn mở bán, đủ tồn. Nếu giá thay đổi từ lúc khách xem giỏ, khách xác nhận lại giá trước khi tạo đơn. Khi đơn hợp lệ, hệ thống tìm hoặc tạo khách theo số điện thoại đã chuẩn hóa, tạo một đơn `PENDING`, lưu các dòng hàng theo giá đã chốt và trừ tồn trong cùng một giao dịch Oracle. Sau khi giao dịch thành công, hệ thống hiển thị mã đơn và xóa giỏ hàng.
4. **Xử lý đơn.** Admin đối chiếu thông tin nhận hàng, xác nhận đơn, chuyển sang giao hàng và đánh dấu hoàn tất. Đơn đang chờ hoặc đã xác nhận có thể hủy. Khi hủy, hệ thống đổi trạng thái và hoàn tồn của toàn bộ dòng hàng trong cùng một giao dịch.

| Trạng thái | Ý nghĩa | Chuyển tiếp |
| --- | --- | --- |
| `PENDING` | Đơn mới, đã giữ hàng bằng cách trừ tồn khả dụng | `CONFIRMED`, `CANCELLED` |
| `CONFIRMED` | Admin đã xác nhận đơn | `SHIPPING`, `CANCELLED` |
| `SHIPPING` | Đơn đang giao | `COMPLETED` |
| `COMPLETED` | Giao thành công và thu tiền COD, có thời điểm hoàn tất | Kết thúc |
| `CANCELLED` | Đơn đã hủy và đã hoàn tồn | Kết thúc |

## 3. Thực thể và ERD

| Thực thể | Vai trò |
| --- | --- |
| `PRODUCT_CATEGORIES` | Nhóm các sản phẩm trà để khách tìm theo danh mục. |
| `PRODUCTS` | Lưu sản phẩm có mã riêng, giá hiện hành và số lượng có thể bán. |
| `CUSTOMERS` | Đại diện khách mua, tra cứu theo số điện thoại. |
| `ORDERS` | Lưu khách đặt, thông tin giao hàng của từng lần đặt, thời điểm và trạng thái xử lý. |
| `ORDER_ITEMS` | Lưu từng sản phẩm trong một đơn, gồm số lượng, tên và đơn giá tại lúc đặt. |

```mermaid
erDiagram
    PRODUCT_CATEGORIES ||..o{ PRODUCTS : "phân loại"
    CUSTOMERS ||..o{ ORDERS : "đặt"
    ORDERS ||..|{ ORDER_ITEMS : "gồm"
    PRODUCTS ||..o{ ORDER_ITEMS : "xuất hiện trong"

    PRODUCT_CATEGORIES {
        NUMBER id PK
        VARCHAR2 name
        VARCHAR2 slug UK
        VARCHAR2 description
    }
    PRODUCTS {
        NUMBER id PK
        NUMBER category_id FK
        VARCHAR2 sku UK
        VARCHAR2 name
        VARCHAR2 slug UK
        CLOB description
        VARCHAR2 image_path
        NUMBER weight_grams
        NUMBER price
        NUMBER stock_quantity
        NUMBER is_active
    }
    CUSTOMERS {
        NUMBER id PK
        VARCHAR2 full_name
        VARCHAR2 phone UK
        TIMESTAMP created_at
    }
    ORDERS {
        NUMBER id PK
        NUMBER customer_id FK
        VARCHAR2 order_code UK
        VARCHAR2 recipient_name
        VARCHAR2 recipient_phone
        VARCHAR2 shipping_address
        VARCHAR2 status
        TIMESTAMP ordered_at
        TIMESTAMP completed_at
    }
    ORDER_ITEMS {
        NUMBER id PK
        NUMBER order_id FK
        NUMBER product_id FK
        VARCHAR2 product_name
        NUMBER quantity
        NUMBER unit_price
    }
```

[Ảnh ERD để chèn vào báo cáo](phase-01-erd.png)

Mỗi sản phẩm thuộc đúng một danh mục. Một danh mục có thể chưa có sản phẩm hoặc có nhiều sản phẩm. Mỗi đơn thuộc đúng một khách. Một khách có thể có từ 0 đến nhiều đơn. Một đơn hợp lệ có ít nhất một dòng hàng. Mỗi dòng hàng thuộc đúng một đơn và tham chiếu đúng một sản phẩm. Quan hệ nhiều-nhiều giữa đơn và sản phẩm đi qua `ORDER_ITEMS`. Đường nét đứt thể hiện khóa ngoại nằm ngoài khóa chính của bảng con. Bội số trên đường nối thể hiện số bản ghi liên quan.

## 4. Lược đồ quan hệ

`PK` là khóa chính, `FK` là khóa ngoại, `UQ` là ràng buộc duy nhất. Tất cả cột đều bắt buộc (`NOT NULL`), trừ các cột ghi rõ cho phép rỗng. Các cột thời gian được ghi theo UTC và hiển thị theo giờ Việt Nam trên web. Đơn giá dùng số nguyên VND.

### `PRODUCT_CATEGORIES`

| Cột | Kiểu Oracle | Khóa và ý nghĩa |
| --- | --- | --- |
| `id` | `NUMBER(18,0)` | PK, mã nội bộ. |
| `name` | `VARCHAR2(120 CHAR)` | Tên danh mục, ví dụ Trà Olong rang. |
| `slug` | `VARCHAR2(140 CHAR)` | UQ, tên rút gọn dùng trên URL. |
| `description` | `VARCHAR2(500 CHAR)` | Mô tả danh mục, cho phép rỗng. |

### `PRODUCTS`

| Cột | Kiểu Oracle | Khóa và ý nghĩa |
| --- | --- | --- |
| `id` | `NUMBER(18,0)` | PK, mã nội bộ. |
| `category_id` | `NUMBER(18,0)` | FK → `PRODUCT_CATEGORIES.id`. |
| `sku` | `VARCHAR2(32 CHAR)` | UQ, mã bán hàng, ví dụ `OL-RANG-100`. |
| `name` | `VARCHAR2(180 CHAR)` | Tên sản phẩm. |
| `slug` | `VARCHAR2(200 CHAR)` | UQ, tên rút gọn dùng trên URL. |
| `description` | `CLOB` | Nội dung giới thiệu trà. |
| `image_path` | `VARCHAR2(512 CHAR)` | Đường dẫn ảnh đại diện, cho phép rỗng. |
| `weight_grams` | `NUMBER(6,0)` | Khối lượng tịnh mỗi gói, lớn hơn 0. |
| `price` | `NUMBER(12,0)` | Giá bán hiện hành, lớn hơn 0. |
| `stock_quantity` | `NUMBER(9,0)` | Số gói còn có thể bán, mặc định 0, không âm. |
| `is_active` | `NUMBER(1,0)` | Mặc định 1. `1` là mở bán, `0` là ngừng bán. |

### `CUSTOMERS`

| Cột | Kiểu Oracle | Khóa và ý nghĩa |
| --- | --- | --- |
| `id` | `NUMBER(18,0)` | PK, mã nội bộ. |
| `full_name` | `VARCHAR2(120 CHAR)` | Tên liên hệ ghi nhận khi tạo khách. |
| `phone` | `VARCHAR2(10 CHAR)` | UQ, số điện thoại đã chuẩn hóa. |
| `created_at` | `TIMESTAMP(0)` | Thời điểm tạo khách. |

### `ORDERS`

| Cột | Kiểu Oracle | Khóa và ý nghĩa |
| --- | --- | --- |
| `id` | `NUMBER(18,0)` | PK, mã nội bộ. |
| `customer_id` | `NUMBER(18,0)` | FK → `CUSTOMERS.id`. |
| `order_code` | `VARCHAR2(32 CHAR)` | UQ, mã đơn hiển thị cho khách. |
| `recipient_name` | `VARCHAR2(120 CHAR)` | Tên người nhận đã chốt cho đơn. |
| `recipient_phone` | `VARCHAR2(10 CHAR)` | Số liên hệ giao hàng đã chốt cho đơn. |
| `shipping_address` | `VARCHAR2(300 CHAR)` | Địa chỉ giao hàng đã chốt cho đơn. |
| `status` | `VARCHAR2(12 CHAR)` | Một trong năm trạng thái ở mục 2, mặc định `PENDING`. |
| `ordered_at` | `TIMESTAMP(0)` | Thời điểm đặt đơn. |
| `completed_at` | `TIMESTAMP(0)` | Thời điểm giao thành công, rỗng cho đến khi đơn `COMPLETED`. |

### `ORDER_ITEMS`

| Cột | Kiểu Oracle | Khóa và ý nghĩa |
| --- | --- | --- |
| `id` | `NUMBER(18,0)` | PK, mã nội bộ. |
| `order_id` | `NUMBER(18,0)` | FK → `ORDERS.id`, một phần của UQ ghép. |
| `product_id` | `NUMBER(18,0)` | FK → `PRODUCTS.id`, một phần của UQ ghép. |
| `product_name` | `VARCHAR2(180 CHAR)` | Tên sản phẩm tại thời điểm đặt. |
| `quantity` | `NUMBER(9,0)` | Số gói đặt, lớn hơn 0. |
| `unit_price` | `NUMBER(12,0)` | Đơn giá lúc đặt hàng, lớn hơn 0. |

## 5. Ràng buộc và quy tắc triển khai

| Quy tắc | Nơi thực thi |
| --- | --- |
| Giữ liên kết giữa các bảng và bảo toàn lịch sử đơn. | Oracle dùng bốn FK bắt buộc, giữ hành vi chặn xóa bản ghi cha khi có bản ghi tham chiếu. Admin ngừng bán sản phẩm đã xuất hiện trong đơn bằng `is_active = 0`. |
| Một sản phẩm chỉ xuất hiện một lần trong mỗi đơn. | Oracle đặt `UNIQUE (order_id, product_id)`. Laravel gộp các lần thêm cùng một mã sản phẩm vào một dòng giỏ. |
| Giá, khối lượng và số lượng đặt phải dương, tồn kho không âm. | Oracle dùng `CHECK` trên các cột tương ứng, giới hạn `is_active` trong `{0, 1}` và `status` trong tập giá trị ở mục 2. |
| Số điện thoại thống nhất để tìm lại khách. | Laravel chuẩn hóa số về 10 chữ số bắt đầu bằng `0`, quy đổi tiền tố `+84` nếu có. Oracle kiểm tra định dạng và đảm bảo `CUSTOMERS.phone` là duy nhất. Hai lần đặt có cùng số dùng lại bản ghi khách, mỗi đơn vẫn giữ tên và địa chỉ nhận đã nhập. |
| Đơn có ít nhất một dòng và không bán vượt tồn. | Laravel ghi đơn và các dòng trong một giao dịch Oracle. Giao dịch khóa các dòng sản phẩm theo thứ tự `id`, kiểm tra lại giá, trạng thái và tồn rồi mới trừ tồn. Nếu bất kỳ dòng nào lỗi thì hủy toàn bộ giao dịch. |
| Gửi lại cùng một lần đặt hàng chỉ tạo một đơn. | Laravel cấp một `order_code` cho lần xác nhận giỏ trong session. Yêu cầu gửi lại với cùng mã chỉ trả kết quả của đơn đã tạo trong session đó. Oracle bảo vệ mã đơn bằng UQ. |
| Chuyển trạng thái và hoàn tồn đúng một lần. | Laravel khóa dòng đơn hoặc cập nhật có điều kiện theo trạng thái hiện tại. Hai thao tác hủy đồng thời chỉ cho phép một thao tác đổi trạng thái và hoàn tồn. Oracle kiểm tra `completed_at` chỉ có khi `COMPLETED` và phải từ `ordered_at` trở đi. |
| Giá trị đơn giữ nguyên khi đổi giá hay đổi tên trà. | `ORDER_ITEMS` giữ giá và tên tại lúc đặt. Thành tiền là `quantity × unit_price`, tổng đơn là `SUM(quantity * unit_price)`. Doanh thu tính theo `completed_at` của các đơn `COMPLETED`. |

Ví dụ, khách đặt 2 gói Trà Olong rang với giá 120.000 đồng/gói. Đơn lưu `quantity = 2` và `unit_price = 120000`, nên tổng đơn vẫn là 240.000 đồng khi admin cập nhật giá niêm yết lên 135.000 đồng/gói.

## 6. Gắn với dự án Laravel hiện tại

| Thành phần đã có | Cách áp dụng thiết kế |
| --- | --- |
| [`routes/web.php`](../../routes/web.php) đang đặt `/` và `/admin` trong nhóm đăng nhập quản trị. | Khi triển khai web, dành `/` cho trang giới thiệu trà, giữ `/admin` cho quản trị. Các chức năng bán hàng trong admin dùng cơ chế đăng nhập và phân quyền sẵn có. |
| [`Category`](../../app/Models/Category.php) và [`Article`](../../app/Models/Article.php) dùng `categories` cho bài viết. | Tạo `PRODUCT_CATEGORIES` riêng cho sản phẩm trà. |
| [`User`](../../app/Models/User.php) phục vụ xác thực và phân quyền. | Giữ tài khoản quản trị theo luồng hiện có. Nghiệp vụ mua hàng dùng `CUSTOMERS` trong Oracle và không cần liên kết với tài khoản CMS. |
| [`config/database.php`](../../config/database.php) dùng MySQL mặc định, [`config/session.php`](../../config/session.php) mặc định lưu session dạng file. | Giai đoạn 2 thêm kết nối Oracle cho năm bảng nghiệp vụ. Laravel lưu giỏ trong session và dùng Oracle cho toàn bộ giao dịch đặt, hủy và xử lý đơn. |
