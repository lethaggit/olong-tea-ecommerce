# Giai đoạn 4 — Thực hành quản trị Oracle

Các nội dung quản trị được thực hiện trên `olong-oracle-lab`, cổng Windows `1523`, với volume `olong-oracle-lab-data`. Website Laravel dùng `olong-oracle` ở cổng `1522`. Bản sao năm bảng nghiệp vụ trong lab có user `OLONG_APP` và tablespace `OLONG_DATA` để minh họa quản trị trên dữ liệu của đề tài.

## Chuẩn bị và chạy demo

Từ thư mục gốc dự án, dùng [script PowerShell](../../scripts/oracle-admin-lab.ps1). Script tạo lab nếu chưa có và chờ Oracle sẵn sàng, kiểm tra tên container cùng volume, rồi chạy SQL*Plus, RMAN và Data Pump. SQL quản trị yêu cầu bảng đánh dấu lab trước khi thực hiện.

```powershell
.\scripts\oracle-admin-lab.ps1 -Step All
```

`All` dùng cho lab trống. Với lab đã được khởi tạo và đã thực hành, chọn bước cụ thể theo bảng dưới. Các bước tạo đối tượng cần tên đối tượng còn trống. Script báo lỗi khi gặp đối tượng đã tồn tại để người chạy kiểm tra trạng thái hiện tại. Mật khẩu các tài khoản lab được tạo ngẫu nhiên và che khỏi log.

| Bước | Lệnh chọn | Nội dung |
| --- | --- | --- |
| Chuẩn bị | `-Step Prepare` | Tạo lab, đánh dấu môi trường, tạo user/tablespace và nạp năm bảng dữ liệu mẫu. |
| Instance | `-Step Instance` | Shutdown, startup, NOMOUNT, MOUNT, READ ONLY và RESTRICTED. |
| Tablespace | `-Step Tablespace` | Tạo, resize, bật/tắt autoextend, chuyển datafile và xóa tablespace thực hành. |
| User và role | `-Step Security` | Tạo user, khóa/mở khóa, cấp quyền qua role, thử quyền và thu hồi quyền, thử restricted session. |
| Phục hồi | `-Step Recovery` | Sao lưu datafile bằng RMAN, làm mất đường dẫn file, restore/recover và kiểm tra dữ liệu. |
| Import/export | `-Step DataPump` | Export schema rồi import sang user và tablespace mới, kiểm tra dữ liệu nhập. |

Để chạy một script SQL bằng tay trong lab, mở SQL*Plus qua OS authentication. Các file được runner chép sẵn vào `/tmp/olong-course`.

```powershell
docker exec -it -e NLS_LANG=AMERICAN_AMERICA.AL32UTF8 olong-oracle-lab sqlplus / as sysdba
```

Trong SQL*Plus, khởi đầu tại `CDB$ROOT`, ví dụ `@/tmp/olong-course/admin/01-instance.sql`. Các thao tác chuyển file ở hệ điều hành, RMAN và Data Pump được runner thực hiện theo đúng thứ tự trong phần tương ứng bên dưới.

## 1. Instance và chế độ mở

Chạy [01-instance.sql](../../database/oracle/admin/01-instance.sql). Theo dõi `V$INSTANCE.STATUS`, `V$INSTANCE.LOGINS`, `V$DATABASE.OPEN_MODE` và `V$PDBS`.

1. `SHUTDOWN IMMEDIATE` đóng cơ sở dữ liệu.
2. `STARTUP NOMOUNT` khởi động instance, trạng thái là `STARTED`.
3. `ALTER DATABASE MOUNT` đưa CSDL sang `MOUNTED`.
4. `ALTER DATABASE OPEN READ ONLY` mở chỉ đọc. PDB cũng được mở chỉ đọc. Truy vấn vẫn đếm được 7 sản phẩm, thử cập nhật bị chặn với `ORA-16000`.
5. Shutdown và `STARTUP RESTRICT` minh họa `LOGINS = RESTRICTED`.
6. `ALTER SYSTEM DISABLE RESTRICTED SESSION` và mở PDB để trở về `READ WRITE`, `LOGINS = ALLOWED`.

Đối chiếu [log instance](evidence/phase-04-01-instance.txt) và [ảnh kết quả](evidence/images/phase-04-instance.png). Cơ chế startup và các chế độ mở được mô tả trong tài liệu Oracle. [SQL*Plus STARTUP](https://docs.oracle.com/en/database/oracle/oracle-database/26/sqpug/STARTUP.html)

## 2. Tablespace và datafile

Runner thực hiện [02-tablespace.sql](../../database/oracle/admin/02-tablespace.sql), chuyển file bằng lệnh hệ điều hành, rồi chạy [02b-tablespace-online.sql](../../database/oracle/admin/02b-tablespace-online.sql).

1. Tạo `OLONG_DEMO` với datafile 16 MB, autoextend mỗi lần 8 MB, tối đa 128 MB.
2. Resize file lên 24 MB, tắt autoextend và kiểm tra `AUTOEXTENSIBLE = NO` trong `DBA_DATA_FILES`.
3. Bật lại autoextend.
4. Đưa tablespace `OFFLINE NORMAL`, chuyển file từ `/opt/oracle/oradata/olong_demo01.dbf` sang `/opt/oracle/oradata/olong-lab-moved/olong_demo01.dbf`.
5. `ALTER DATABASE RENAME FILE` cập nhật đường dẫn trong Oracle, rồi đưa tablespace online.
6. Tra cứu `DBA_TABLESPACES`, `DBA_DATA_FILES`, kiểm tra đường dẫn mới và `AUTOEXTENSIBLE = YES`.
7. Xóa tablespace bằng `DROP TABLESPACE ... INCLUDING CONTENTS AND DATAFILES`, kiểm tra số tablespace cùng tên còn lại bằng 0.

Oracle Database Free trong lab hỗ trợ cách di chuyển file khi tablespace offline. Kết quả có trong [log trước khi chuyển](evidence/phase-04-02-tablespace.txt), [lệnh chuyển file](evidence/phase-04-02-datafile-move.txt), [log đưa online và xóa](evidence/phase-04-02-tablespace-online.txt), cùng [ảnh tổng hợp](evidence/images/phase-04-tablespace.png). [Oracle quản lý datafile](https://docs.oracle.com/en/database/oracle/oracle-database/26/admin/managing-data-files-and-temp-files.html)

## 3. Người dùng, quyền và role

Chạy [03-security.sql](../../database/oracle/admin/03-security.sql) qua bước `Security`. Script tạo role `OLONG_READ_ROLE`, cấp `SELECT` trên hai bảng sản phẩm và danh mục, tạo user `OLONG_VIEWER`, cấp `CREATE SESSION` và role. Các quyền này thuộc Oracle Database. Phân quyền trên giao diện Laravel tiếp tục dùng các bảng ứng dụng.

- `ALTER USER ... ACCOUNT LOCK/UNLOCK` minh họa khóa và mở khóa tài khoản.
- Đăng nhập thật bằng `OLONG_VIEWER`, xem `SESSION_ROLES` và đếm được 7 sản phẩm. Thử `UPDATE` bị chặn vì role chỉ có quyền đọc. Phiên bản Oracle trong lab trả `ORA-41900`, các phiên bản cũ có thể trả `ORA-01031`.
- Mở PDB bằng `OPEN RESTRICTED` rồi thử một kết nối mới bằng viewer. Oracle trả `ORA-01035`. Runner mở lại PDB bình thường sau phép thử.
- `REVOKE OLONG_READ_ROLE FROM OLONG_VIEWER`, kết nối lại và thử `SELECT` bị chặn với `ORA-00942`.
- Xóa user và role thực hành sau khi kiểm tra.

Đối chiếu [log cấp quyền](evidence/phase-04-03-security.txt), [log thử quyền](evidence/phase-04-03-role-access.txt), [log thu hồi](evidence/phase-04-03-role-denied.txt) và [log restricted](evidence/phase-04-03-restricted-denied.txt). Có [ảnh phân quyền](evidence/images/phase-04-role.png) và [ảnh restricted session](evidence/images/phase-04-restricted.png). [Oracle quản lý quyền và role](https://docs.oracle.com/en/database/oracle/oracle-database/26/dbseg/configuring-privilege-and-role-authorization.html)

## 4. Phục hồi datafile bằng RMAN

Bước `Recovery` thực hành trên tablespace `OLONG_RECOVERY`. Sau phần chuẩn bị bằng [04-recovery-prepare.sql](../../database/oracle/admin/04-recovery-prepare.sql), thứ tự demo như sau.

1. Mở CSDL ở `ARCHIVELOG`, tạo datafile `/opt/oracle/oradata/olong_recovery01.dbf` và bảng `OLONG_APP.RECOVERY_PROBE`.
2. Ghi bản ghi số 1 và commit, sau đó chạy [05-recovery-backup.rman](../../database/oracle/admin/05-recovery-backup.rman) để sao lưu datafile.
3. Ghi bản ghi số 2 sau lúc backup và commit, archive redo hiện tại rồi đưa datafile offline.
4. Chuyển file thực hành ra khỏi đường dẫn Oracle đăng ký để mô phỏng file bị mất. Bản gốc được giữ trong thư mục lab backup với đuôi `.missing`. Truy vấn bảng lúc này báo file chưa truy cập được.
5. Chạy [06-recovery-restore.rman](../../database/oracle/admin/06-recovery-restore.rman). `RESTORE DATAFILE` lấy dữ liệu từ backupset, `RECOVER DATAFILE` áp dụng redo để phục hồi thay đổi sau backup.
6. Đưa datafile online, đọc lại bảng và kiểm tra cả hai bản ghi. Bản ghi số 2 là bằng chứng khôi phục được thay đổi sau backup.
7. Xóa bảng probe và tablespace thực hành. Backupset, archived redo và file `.missing` được giữ trong volume lab để xem lại.

Backupset nằm trong `/opt/oracle/oradata/olong-lab-backup`. Có thể mở các log [sao lưu](evidence/phase-04-04-rman-backup.txt), [file đã mất khỏi đường dẫn](evidence/phase-04-04-datafile-missing.txt), [restore/recover](evidence/phase-04-04-rman-restore.txt), [đối chiếu sau phục hồi](evidence/phase-04-04-recovered.txt) và ảnh [backup](evidence/images/phase-04-backup.png), [phục hồi](evidence/images/phase-04-recovery.png). [Oracle phục hồi datafile bằng RMAN](https://docs.oracle.com/en/database/oracle/oracle-database/26/bradv/rman-complete-database-recovery.html)

## 5. Export và import schema

Bước `DataPump` dùng [07-datapump-prepare.sql](../../database/oracle/admin/07-datapump-prepare.sql) để tạo user thực hành, directory Oracle `OLONG_PUMP_DIR` và tablespace đích. Directory trỏ đến `/opt/oracle/oradata/olong-lab-pump` trong container. Tài khoản `OLONG_PUMP` có quyền export/import và được khóa khi demo kết thúc.

Runner gọi `expdp` để export schema `OLONG_APP` vào `olong_schema.dmp`, rồi gọi `impdp` với hai tham số sau.

```text
REMAP_SCHEMA=OLONG_APP:OLONG_COPY
REMAP_TABLESPACE=OLONG_DATA:OLONG_COPY_DATA
EXCLUDE=USER
```

Schema đích là `OLONG_COPY`. Script [08-datapump-verify.sql](../../database/oracle/admin/08-datapump-verify.sql) so sánh số dòng và dữ liệu của năm bảng, đối chiếu nội dung CLOB của mô tả trà, kiểm tra các đối tượng hợp lệ và ràng buộc đã bật, validated. Dump và log Data Pump nằm trong volume lab, có thể lấy dump ra máy Windows.

```powershell
docker cp olong-oracle-lab:/opt/oracle/oradata/olong-lab-pump/olong_schema.dmp .
```

Đối chiếu [log export](evidence/phase-04-05-export.txt), [log import](evidence/phase-04-05-import.txt), [kết quả so sánh](evidence/phase-04-05-import-verified.txt) và [ảnh export](evidence/images/phase-04-export.png), [ảnh import](evidence/images/phase-04-import.png). [Oracle Data Pump Import](https://docs.oracle.com/en/database/oracle/oracle-database/26/sutil/parameters-available-command-line-mode-import-oracle-data-pump.html)

## 6. Lấy ảnh cho báo cáo và kết thúc buổi thực hành

Ảnh PNG trong [thư mục images](evidence/images) được xuất từ log thực thi SQL*Plus, RMAN và Data Pump. Mỗi ảnh ghi tên log nguồn. File [sources.txt](evidence/images/sources.txt) có SHA256 để đối chiếu log nguồn của ảnh. Để xuất lại ảnh từ các log hiện có, cài Pillow và chạy script.

```powershell
python -m pip install Pillow
python scripts/render-oracle-evidence.py
```

Sau khi thực hành, có thể dừng lab để giảm tài nguyên máy bằng `docker stop olong-oracle-lab`. Lần sau dùng `docker start olong-oracle-lab` để xem lại schema đã import và các file backup. Website dùng cơ sở dữ liệu ở cổng 1522.

Để diễn tập lại toàn bộ từ lab trống, các lệnh dưới đây xóa container thực hành cùng volume chứa dữ liệu, dump và backup của lab, rồi dựng lại. Các log và ảnh đã lưu trong dự án vẫn có thể mở để đối chiếu.

```powershell
docker stop olong-oracle-lab
docker rm olong-oracle-lab
docker volume rm olong-oracle-lab-data
.\scripts\oracle-admin-lab.ps1 -Step All
```
