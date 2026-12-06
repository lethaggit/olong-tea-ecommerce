-- Giai đoạn 3. Chạy bằng OLONG_APP trong FREEPDB1, UTF-8, SQL Developer F5.
-- Các truy vấn chỉ đọc. Giá tiền tính bằng VND, thời điểm lưu UTC.
WHENEVER SQLERROR EXIT SQL.SQLCODE ROLLBACK
SET DEFINE OFF
SET LINESIZE 180
SET PAGESIZE 100
SET TAB OFF
SET TRIMSPOOL ON
COLUMN name FORMAT A32
COLUMN category_name FORMAT A24
COLUMN product_name FORMAT A32
COLUMN full_name FORMAT A20
COLUMN order_code FORMAT A16
COLUMN sku FORMAT A16
COLUMN status FORMAT A12
COLUMN month_vn FORMAT A10

PROMPT === Q01. Danh sách trà đang mở bán và còn hàng (WHERE, ORDER BY) ===
SELECT sku, name, price, stock_quantity
FROM products
WHERE is_active = 1 AND stock_quantity > 0
ORDER BY price, id;

PROMPT === Q02. Lọc trà thuộc danh mục Olong rang (JOIN) ===
SELECT p.sku, p.name, c.name AS category_name, p.price, p.stock_quantity
FROM products p
JOIN product_categories c ON c.id = p.category_id
WHERE c.slug = 'olong-rang' AND p.is_active = 1
ORDER BY p.id;

PROMPT === Q03. Tìm trà đang bán có giá từ 100.000 đến 150.000 (BETWEEN) ===
SELECT sku, name, price
FROM products
WHERE is_active = 1 AND price BETWEEN 100000 AND 150000
ORDER BY price, id;

PROMPT === Q04. Chi tiết đơn OL-DEMO-001, giữ giá tại lúc đặt (JOIN) ===
SELECT o.order_code, i.product_name, i.quantity, i.unit_price,
       i.quantity * i.unit_price AS line_total
FROM orders o
JOIN order_items i ON i.order_id = o.id
WHERE o.order_code = 'OL-DEMO-001'
ORDER BY i.id;

PROMPT === Q05. Tổng tiền từng đơn (SUM, GROUP BY) ===
SELECT o.order_code, o.status, SUM(i.quantity * i.unit_price) AS order_total
FROM orders o
JOIN order_items i ON i.order_id = o.id
GROUP BY o.id, o.order_code, o.status
ORDER BY o.id;

PROMPT === Q06. Đơn có tổng tiền lớn hơn trung bình đơn chưa hủy (CTE, truy vấn lồng) ===
WITH order_totals AS (
    SELECT o.id, o.order_code, SUM(i.quantity * i.unit_price) AS order_total
    FROM orders o
    JOIN order_items i ON i.order_id = o.id
    WHERE o.status <> 'CANCELLED'
    GROUP BY o.id, o.order_code
)
SELECT order_code, order_total
FROM order_totals
WHERE order_total > (SELECT AVG(order_total) FROM order_totals)
ORDER BY order_total DESC, id;

PROMPT === Q07. Khách từng có đơn hoàn tất (EXISTS) ===
SELECT c.id, c.full_name, c.phone
FROM customers c
WHERE EXISTS (
    SELECT 1 FROM orders o
    WHERE o.customer_id = c.id AND o.status = 'COMPLETED'
)
ORDER BY c.id;

PROMPT === Q08. Sản phẩm chưa xuất hiện trong đơn chưa hủy (NOT EXISTS) ===
SELECT p.sku, p.name, p.is_active
FROM products p
WHERE NOT EXISTS (
    SELECT 1 FROM order_items i
    JOIN orders o ON o.id = i.order_id
    WHERE i.product_id = p.id AND o.status <> 'CANCELLED'
)
ORDER BY p.id;

PROMPT === Q09. Số lượng và thống kê giá theo danh mục (LEFT JOIN, COUNT, AVG, MIN, MAX) ===
SELECT c.name AS category_name, COUNT(p.id) AS product_count,
       ROUND(AVG(p.price), 2) AS avg_price, MIN(p.price) AS min_price, MAX(p.price) AS max_price
FROM product_categories c
LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
GROUP BY c.id, c.name
ORDER BY c.id;

PROMPT === Q10. Doanh thu theo tháng hoàn tất tại Việt Nam (SUM, COUNT, TO_CHAR) ===
-- FROM_TZ gắn UTC cho TIMESTAMP trước khi đổi sang múi giờ Việt Nam.
WITH completed_totals AS (
    SELECT o.id,
           TO_CHAR(FROM_TZ(o.completed_at, 'UTC') AT TIME ZONE 'Asia/Ho_Chi_Minh', 'YYYY-MM') AS month_vn,
           SUM(i.quantity * i.unit_price) AS order_total
    FROM orders o
    JOIN order_items i ON i.order_id = o.id
    WHERE o.status = 'COMPLETED'
    GROUP BY o.id, o.completed_at
)
SELECT month_vn, COUNT(*) AS completed_orders, SUM(order_total) AS revenue
FROM completed_totals
GROUP BY month_vn
ORDER BY month_vn;

PROMPT === Q11. Danh mục có ít nhất hai sản phẩm (GROUP BY, HAVING) ===
SELECT c.name AS category_name, COUNT(p.id) AS product_count
FROM product_categories c
JOIN products p ON p.category_id = c.id
GROUP BY c.id, c.name
HAVING COUNT(p.id) >= 2
ORDER BY c.id;

PROMPT === Q12. Ba sản phẩm bán nhiều nhất trong đơn hoàn tất (SUM, FETCH FIRST) ===
SELECT p.sku, p.name, SUM(i.quantity) AS sold_quantity,
       SUM(i.quantity * i.unit_price) AS revenue
FROM products p
JOIN order_items i ON i.product_id = p.id
JOIN orders o ON o.id = i.order_id
WHERE o.status = 'COMPLETED'
GROUP BY p.id, p.sku, p.name
ORDER BY sold_quantity DESC, p.id
FETCH FIRST 3 ROWS ONLY;

PROMPT === Q13. Trà đang mở bán có giá cao hơn giá trung bình đang mở bán (truy vấn lồng) ===
SELECT sku, name, price
FROM products
WHERE is_active = 1 AND price > (SELECT AVG(price) FROM products WHERE is_active = 1)
ORDER BY price DESC, id;

PROMPT === Q14. Số đơn ở từng trạng thái và tổng tiền tương ứng (COUNT, SUM) ===
WITH order_totals AS (
    SELECT o.id, o.status, SUM(i.quantity * i.unit_price) AS order_total
    FROM orders o JOIN order_items i ON i.order_id = o.id
    GROUP BY o.id, o.status
)
SELECT status, COUNT(*) AS order_count, SUM(order_total) AS total_value
FROM order_totals
GROUP BY status
ORDER BY status;

PROMPT === Q15. Tổng chi tiêu và xếp hạng khách theo đơn hoàn tất (LEFT JOIN, DENSE_RANK) ===
WITH spending AS (
    SELECT c.id, c.full_name,
           NVL(SUM(CASE WHEN o.status = 'COMPLETED' THEN i.quantity * i.unit_price ELSE 0 END), 0) AS total_spent
    FROM customers c
    LEFT JOIN orders o ON o.customer_id = c.id
    LEFT JOIN order_items i ON i.order_id = o.id
    GROUP BY c.id, c.full_name
)
SELECT full_name, total_spent, DENSE_RANK() OVER (ORDER BY total_spent DESC) AS spending_rank
FROM spending
ORDER BY spending_rank, id;
SET DEFINE ON
