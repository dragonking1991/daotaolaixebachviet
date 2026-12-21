<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/INFRASTRUCTURE.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Hạ tầng

## Tổng quan

Ứng dụng được phát hành dưới dạng **một Docker image** chứa Apache + PHP và, trên production,
một MariaDB server khởi động bên trong cùng container. Dữ liệu lâu dài nằm trên một volume Fly.io.

```mermaid
flowchart LR
  U[Trình duyệt] -->|HTTPS| FLY[Fly.io edge<br/>force_https]
  FLY -->|:10000| AP[Apache 2 + mod_php 8.3<br/>php:8.3-apache-bookworm]
  AP --> APP[/var/www/html<br/>PHP app/]
  APP -->|unix socket /run/mysqld/mysqld.sock| DB[(MariaDB 10.11<br/>cùng container)]
  DB --- VOL[(Fly volume mysql_data<br/>/var/lib/mysql)]
  APP --> LO[LibreOffice headless<br/>xlsb → xlsx, docx → pdf]
```

## Image ([Dockerfile](../../Dockerfile))

| Lớp | Chi tiết |
|-------|---------|
| Base | `php:8.3-apache-bookworm` (Debian 12). Xem [ADR 0002](adr/0002-debian-bookworm-base-image.md). |
| Module Apache | `rewrite headers expires deflate`; `AllowOverride All` để [.htaccess](../../.htaccess) ở thư mục gốc có hiệu lực. |
| Extension PHP | `pdo pdo_mysql mysqli gd(freetype,jpeg) curl zip intl mbstring exif` (+ các extension mặc định đi kèm). |
| Database | `mariadb-server` từ Debian (10.11 trên Bookworm). |
| Office | `libreoffice-calc libreoffice-writer libreoffice-core` + `fonts-dejavu fonts-liberation`, cài không kèm gói recommends. Dùng để đọc file import đào tạo xăng dầu `.xlsb` và render tài liệu Mẫu 03/BV sang PDF. |
| PHP ini | `upload_max_filesize=64M`, `post_max_size=64M`, `memory_limit=256M`, `max_execution_time=300`, `date.timezone=Asia/Ho_Chi_Minh`, `pdo_mysql.default_socket=/run/mysqld/mysqld.sock`. |
| Cổng | `ENV PORT=10000`, `EXPOSE 10000`. |
| Entrypoint | [start.sh](../../start.sh) |

Bản build đã kiểm chứng (nhánh nâng cấp): PHP 8.3.38, MariaDB 10.11.19, LibreOffice 7.4.7.

### Loại trừ khỏi build context ([.dockerignore](../../.dockerignore))

Bị loại khỏi image: `.git`, các file compose/fly, README, log, cache, thumbs, `backups/`,
`*.zip`, `openspec/`, `verification-fixtures/`, `mau_import_daotao/`, `*.xlsx`, `*.xls`, `*.csv`,
và các script debug ở thư mục gốc `xd_*.php` / `test_xd_*.php`.
Bản dump khởi tạo `daotaola6686_db.sql` và `migration_*.sql` được đưa vào. `start.sh` chỉ import
bản dump và `migration_kysathach.sql` khi database nhúng có ít hơn năm bảng.
Build context hiện tại cũng bao gồm `docs/`; hãy loại thư mục này khỏi mọi image phục vụ ứng dụng
ra public.

## Trình tự khởi động ([start.sh](../../start.sh))

1. Ghi lại `Listen` của Apache và vhost mặc định sang `$PORT` (mặc định 10000).
2. **Chế độ DB ngoài** — nếu `MYSQLHOST` được đặt và không phải `localhost`/`127.0.0.1`
   (docker-compose), chờ tối đa 60 s cho DB rồi khởi động Apache. Không có MariaDB cục bộ.
3. **Chế độ DB nhúng** (Fly/Render):
   1. `mysql_install_db` nếu thiếu `/var/lib/mysql/mysql`.
   2. Dọn pid/socket cũ, sửa quyền sở hữu, khởi động `mysqld` ở chế độ nền.
   3. Chờ tối đa 60 s cho `mysqladmin ping`.
   4. `mariadb-upgrade -u root --silent` — nâng cấp các bảng hệ thống khi thư mục dữ liệu được
      tạo bởi MariaDB cũ hơn (10.5 từ image Bullseye). Hiện tại quá trình khởi động chỉ ghi cảnh báo
      và tiếp tục nếu lệnh nâng cấp thất bại; hãy kiểm tra log trước khi chấp nhận instance.
   5. Tạo database `daotaola6686_db` (utf8mb4_unicode_ci) và user `daotaola6686_db@localhost`
      với mật khẩu `${MYSQLPASSWORD:-localpass123}`.
   6. Nếu schema có ít hơn 5 bảng, import `daotaola6686_db.sql` và
      `migration_kysathach.sql`.
4. `apache2-foreground`.

> `CREATE USER IF NOT EXISTS` không đổi mật khẩu của user đã tồn tại. Khi rotate
> `MYSQLPASSWORD` trên một volume đã có, hãy chạy thủ công `ALTER USER 'daotaola6686_db'@'localhost' IDENTIFIED BY '…';`
> (xem [SECURITY.md](SECURITY.md)).

## Biến môi trường

Được đọc trong [libraries/config.php](../../libraries/config.php) qua `getenv()`; mỗi biến đều có
giá trị dự phòng cũ viết sẵn để bản triển khai chưa cấu hình vẫn chạy được.

| Biến | Mục đích | Giá trị dự phòng |
|----------|---------|----------|
| `PORT` | Cổng lắng nghe của Apache | `10000` |
| `MYSQLHOST` | Host DB; giá trị không phải cục bộ sẽ chuyển start.sh sang chế độ DB ngoài | `localhost` |
| `MYSQLPORT` | Cổng DB | `3306` |
| `MYSQLDATABASE` | Tên DB | `daotaola6686_db` |
| `MYSQLUSER` | User DB | `daotaola6686_db` |
| `MYSQLPASSWORD` | Mật khẩu DB (ứng dụng và start.sh) | giá trị cục bộ cũ — **phải đặt trên production** |
| `APP_SECRET` / `APP_SALT` | Pepper/salt cũ dùng để hash mật khẩu admin (vẫn cần để xác minh các hash md5 chưa được chuyển đổi) | giá trị cũ |
| `APP_HOST` | Host chuẩn cho link tuyệt đối; nếu không có thì dùng header `Host` đã được kiểm tra hợp lệ | — |
| `RECAPTCHA_SITEKEY` / `RECAPTCHA_SECRET` | Key Google reCAPTCHA | key cũ — **cần rotate** |
| `ONESIGNAL_APP_ID` / `ONESIGNAL_REST_KEY` | Thông báo đẩy | key cũ — **cần rotate** |

Đặt trên Fly bằng `fly secrets set NAME=value -a bachviet-daotao`.

## Nền tảng hosting

### Fly.io ([fly.toml](../../fly.toml))

- App `bachviet-daotao`, region `sin`, `internal_port = 10000`, `force_https = true`.
- Tự động dừng/khởi động machine, `min_machines_running = 0` (cold start: khởi động MariaDB tốn thêm vài giây).
- VM `shared-cpu-1x`, RAM 512 MB — chuyển đổi bằng LibreOffice và import Excel lớn tốn nhiều bộ nhớ.
- Volume `mysql_data` mount tại `/var/lib/mysql`. **Chỉ database là được lưu lâu dài**; các file
  ghi vào `upload/` lúc chạy sẽ mất khi redeploy trừ khi được lưu ở nơi khác (xem
  [KNOWN_LIMITATIONS.md](KNOWN_LIMITATIONS.md)).

### Render ([render.yaml](../../render.yaml))

Docker web service `bachviet-daotao`, region singapore, gói free, health check `/robots.txt`,
`PORT=10000`. Không khai báo ổ đĩa lâu dài, nên DB nhúng ở đó là tạm thời.

### Phát triển cục bộ ([docker-compose.yml](../../docker-compose.yml))

- `web`: build image, bind repo vào `/var/www/html`, cổng `8080:80`, chế độ DB ngoài.
- `db`: `mysql:8.0` với `mysql_native_password`, `NO_ENGINE_SUBSTITUTION`, cổng `3307:3306`,
  khởi tạo dữ liệu từ `daotaola6686_db.sql`. Thông tin đăng nhập ở đây là giá trị mặc định chỉ dùng cục bộ.

```bash
docker compose up --build
# site:  http://localhost:8080
# admin: http://localhost:8080/admin/
```

## Chạy kiểm tra khi không có PHP cục bộ

Máy host không cần cài PHP; hãy dùng image:

```bash
# Lint every tracked PHP file on 8.3
git ls-files '*.php' | docker run --rm -i --network none -v "$PWD:/app:ro" -w /app \
  --entrypoint sh php:8.3-cli -c 'result=0; while IFS= read -r f; do php -l "$f" >/dev/null || result=1; done; exit "$result"'

# DB-free regression tests
docker run --rm --network none -v "$PWD:/app:ro" -w /app php:8.3-cli \
  php scripts/regression_security_hardening.php
```

Các script in ra `Usage: … --local-db` cần một database cục bộ dùng một lần — tuyệt đối không trỏ chúng
vào production.

## Triển khai & rollback (nâng cấp PHP 8.3)

1. **Tạo snapshot volume Fly** trước lần deploy Bookworm đầu tiên (MariaDB 10.5 → 10.11 là nâng cấp
   thư mục dữ liệu một chiều): `fly volumes snapshots create <volume-id>`.
2. Đặt các secret liệt kê ở trên. Không rotate các đầu vào hash mật khẩu cũ cho đến khi mọi hash
   admin cũ đã được chuyển đổi hoặc đặt lại. Thử nghiệm nâng cấp volume và rollback trên một bản khôi phục dùng một lần.
3. Deploy image `feat/php83-upgrade` lên app staging trước; chạy các kiểm tra trong
   [ROADMAP.md](ROADMAP.md#staging-checklist).
4. Deploy production.
5. Rollback: deploy lại image trước đó **và** khôi phục snapshot volume (MariaDB cũ hơn
   không thể mở ổn định thư mục dữ liệu đã được 10.11 nâng cấp). Điểm rollback code:
   git tag `backup/pre-php83-e72c9b4`.

## Sao lưu

- Trong ứng dụng: module đào tạo có tính năng sao lưu/khôi phục (xem [MODULES.md](MODULES.md));
  file sao lưu được lưu trong `backups/`, thư mục này bị `.htaccess` chặn truy cập qua HTTP và bị loại
  khỏi image.
- Hạ tầng: giữ lại snapshot volume Fly và một bản export database dạng logic lưu trữ riêng.
  Tag code không sao lưu nội dung database hay các file đã upload.
