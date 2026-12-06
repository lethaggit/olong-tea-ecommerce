-- Run once on the fresh OLONG_APP schema. Save and run this file as UTF-8.
WHENEVER SQLERROR EXIT SQL.SQLCODE ROLLBACK
SET DEFINE OFF

INSERT ALL
    INTO product_categories (id, name, slug, description) VALUES (1, 'Olong xanh', 'olong-xanh', 'Trà oxy hóa nhẹ, hương hoa và hậu vị thanh.')
    INTO product_categories (id, name, slug, description) VALUES (2, 'Olong rang', 'olong-rang', 'Trà rang với hương hạt và vị ấm.')
    INTO product_categories (id, name, slug, description) VALUES (3, 'Olong đậm', 'olong-dam', 'Trà oxy hóa cao, hương quả chín.')
    INTO product_categories (id, name, slug, description) VALUES (4, 'Olong ướp hương', 'olong-uop-huong', 'Trà Olong kết hợp hương hoa.')
    INTO product_categories (id, name, slug, description) VALUES (5, 'Bộ trà quà tặng', 'bo-tra-qua-tang', 'Các hộp trà đóng gói làm quà.')
SELECT 1 FROM dual;

INSERT INTO products (id, category_id, sku, name, slug, description, weight_grams, price, stock_quantity, is_active)
VALUES (1, 1, 'OL-XANH-100', 'Trà Olong xanh 100 g', 'tra-olong-xanh-100', 'Nước trà vàng nhạt, hương hoa nhẹ.', 100, 115000, 35, 1);
INSERT INTO products (id, category_id, sku, name, slug, description, weight_grams, price, stock_quantity, is_active)
VALUES (2, 2, 'OL-RANG-100', 'Trà Olong rang 100 g', 'tra-olong-rang-100', 'Rang vừa, hương hạt, thích hợp pha nóng.', 100, 120000, 25, 1);
INSERT INTO products (id, category_id, sku, name, slug, description, weight_grams, price, stock_quantity, is_active)
VALUES (3, 3, 'OL-DAM-080', 'Trà Olong đậm 80 g', 'tra-olong-dam-80', 'Nước màu hổ phách, hậu vị ngọt.', 80, 145000, 15, 1);
INSERT INTO products (id, category_id, sku, name, slug, description, weight_grams, price, stock_quantity, is_active)
VALUES (4, 4, 'OL-LAI-060', 'Trà Olong hoa lài 60 g', 'tra-olong-hoa-lai-60', 'Trà Olong có hương lài dịu.', 60, 98000, 20, 1);
INSERT INTO products (id, category_id, sku, name, slug, description, weight_grams, price, stock_quantity, is_active)
VALUES (5, 5, 'OL-QUA-200', 'Hộp quà Olong 200 g', 'hop-qua-olong-200', 'Hộp quà gồm hai gói trà Olong.', 200, 280000, 8, 1);
INSERT INTO products (id, category_id, sku, name, slug, description, weight_grams, price, stock_quantity, is_active)
VALUES (6, 2, 'OL-RANG-050', 'Trà Olong rang 50 g', 'tra-olong-rang-50', 'Gói nhỏ để thử trà rang.', 50, 69000, 0, 1);
INSERT INTO products (id, category_id, sku, name, slug, description, weight_grams, price, stock_quantity, is_active)
VALUES (7, 4, 'OL-SEN-060', 'Trà Olong hương sen 60 g', 'tra-olong-huong-sen-60', 'Phiên bản hương sen đã ngừng bán.', 60, 125000, 0, 0);

INSERT ALL
    INTO customers (id, full_name, phone, created_at) VALUES (1, 'Nguyễn An', '0900000001', TIMESTAMP '2026-10-01 03:00:00')
    INTO customers (id, full_name, phone, created_at) VALUES (2, 'Trần Bình', '0900000002', TIMESTAMP '2026-10-02 03:00:00')
    INTO customers (id, full_name, phone, created_at) VALUES (3, 'Lê Chi', '0900000003', TIMESTAMP '2026-10-03 03:00:00')
    INTO customers (id, full_name, phone, created_at) VALUES (4, 'Phạm Dũng', '0900000004', TIMESTAMP '2026-10-04 03:00:00')
    INTO customers (id, full_name, phone, created_at) VALUES (5, 'Vũ Hà', '0900000005', TIMESTAMP '2026-10-05 03:00:00')
SELECT 1 FROM dual;

INSERT ALL
    INTO orders (id, customer_id, order_code, recipient_name, recipient_phone, shipping_address, status, ordered_at, completed_at)
    VALUES (1, 1, 'OL-DEMO-001', 'Nguyễn An', '0900000001', 'Điểm giao mẫu A, Hà Nội', 'COMPLETED', TIMESTAMP '2026-10-15 04:30:00', TIMESTAMP '2026-10-17 09:00:00')
    INTO orders (id, customer_id, order_code, recipient_name, recipient_phone, shipping_address, status, ordered_at, completed_at)
    VALUES (2, 2, 'OL-DEMO-002', 'Trần Bình', '0900000002', 'Điểm giao mẫu B, Hải Phòng', 'COMPLETED', TIMESTAMP '2026-11-01 02:00:00', TIMESTAMP '2026-11-03 08:45:00')
    INTO orders (id, customer_id, order_code, recipient_name, recipient_phone, shipping_address, status, ordered_at)
    VALUES (3, 3, 'OL-DEMO-003', 'Lê Chi', '0900000003', 'Điểm giao mẫu C, Đà Nẵng', 'SHIPPING', TIMESTAMP '2026-11-14 08:10:00')
    INTO orders (id, customer_id, order_code, recipient_name, recipient_phone, shipping_address, status, ordered_at)
    VALUES (4, 4, 'OL-DEMO-004', 'Phạm Dũng', '0900000004', 'Điểm giao mẫu D, TP. Hồ Chí Minh', 'CONFIRMED', TIMESTAMP '2026-11-15 01:30:00')
    INTO orders (id, customer_id, order_code, recipient_name, recipient_phone, shipping_address, status, ordered_at)
    VALUES (5, 5, 'OL-DEMO-005', 'Vũ Hà', '0900000005', 'Điểm giao mẫu E, Cần Thơ', 'PENDING', TIMESTAMP '2026-11-16 05:30:00')
    INTO orders (id, customer_id, order_code, recipient_name, recipient_phone, shipping_address, status, ordered_at)
    VALUES (6, 1, 'OL-DEMO-006', 'Nguyễn An', '0900000001', 'Điểm giao mẫu A, Hà Nội', 'CANCELLED', TIMESTAMP '2026-11-16 07:00:00')
SELECT 1 FROM dual;

INSERT ALL
    INTO order_items (id, order_id, product_id, product_name, quantity, unit_price) VALUES (1, 1, 2, 'Trà Olong rang 100 g', 2, 110000)
    INTO order_items (id, order_id, product_id, product_name, quantity, unit_price) VALUES (2, 1, 4, 'Trà Olong hoa lài 60 g', 1, 98000)
    INTO order_items (id, order_id, product_id, product_name, quantity, unit_price) VALUES (3, 2, 5, 'Hộp quà Olong 200 g', 1, 280000)
    INTO order_items (id, order_id, product_id, product_name, quantity, unit_price) VALUES (4, 3, 1, 'Trà Olong xanh 100 g', 2, 115000)
    INTO order_items (id, order_id, product_id, product_name, quantity, unit_price) VALUES (5, 3, 3, 'Trà Olong đậm 80 g', 1, 145000)
    INTO order_items (id, order_id, product_id, product_name, quantity, unit_price) VALUES (6, 4, 5, 'Hộp quà Olong 200 g', 1, 280000)
    INTO order_items (id, order_id, product_id, product_name, quantity, unit_price) VALUES (7, 5, 2, 'Trà Olong rang 100 g', 1, 120000)
    INTO order_items (id, order_id, product_id, product_name, quantity, unit_price) VALUES (8, 6, 7, 'Trà Olong hương sen 60 g', 1, 125000)
SELECT 1 FROM dual;

COMMIT;
SET DEFINE ON
