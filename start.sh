#!/bin/bash
set -e

# Configure Apache to listen on $PORT (set by Render/Fly/Railway)
PORT=${PORT:-10000}
echo "Listen ${PORT}" > /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
echo "Starting on port ${PORT}"

# Docker Compose provides MariaDB as a separate `db` service. Do not start a
# second database inside the web container in that mode.
if [ -n "${MYSQLHOST:-}" ] && [ "${MYSQLHOST}" != "localhost" ] && [ "${MYSQLHOST}" != "127.0.0.1" ]; then
  echo "Using external MariaDB at ${MYSQLHOST}:${MYSQLPORT:-3306}."
  for i in $(seq 1 60); do
    if mysqladmin ping -h "${MYSQLHOST}" -P "${MYSQLPORT:-3306}" -u "${MYSQLUSER:-root}" -p"${MYSQLPASSWORD:-}" --silent 2>/dev/null; then
      echo "External MariaDB is ready."
      break
    fi
    if [ "$i" -eq 60 ]; then
      echo "ERROR: external MariaDB failed to start in 60s"
      exit 1
    fi
    echo "Waiting for external MariaDB... ($i)"
    sleep 1
  done
  exec apache2-foreground
fi

# Initialize MariaDB data directory if empty
if [ ! -d "/var/lib/mysql/mysql" ]; then
  echo "Initializing MariaDB data directory..."
  mysql_install_db --user=mysql --datadir=/var/lib/mysql
fi

# Ensure socket/run directory exists
mkdir -p /run/mysqld
chown mysql:mysql /run/mysqld

# Clean stale PID/socket files from previous crash or stop
rm -f /run/mysqld/mysqld.pid /run/mysqld/mysqld.sock

# Ensure correct ownership on data dir
chown -R mysql:mysql /var/lib/mysql

# Start MariaDB directly (not via mysqld_safe to avoid PID issues)
mysqld --user=mysql --datadir=/var/lib/mysql --socket=/run/mysqld/mysqld.sock --pid-file=/run/mysqld/mysqld.pid &

# Wait for MySQL to be ready (up to 60 seconds)
for i in $(seq 1 60); do
  if mysqladmin ping -h localhost --silent 2>/dev/null; then
    echo "MariaDB is ready."
    break
  fi
  if [ "$i" -eq 60 ]; then
    echo "ERROR: MariaDB failed to start in 60s"
    exit 1
  fi
  echo "Waiting for MariaDB... ($i)"
  sleep 1
done

# Datadir tạo bởi MariaDB cũ hơn (vd 10.5 của image Bullseye) cần nâng cấp bảng hệ thống; đã đúng phiên bản thì bỏ qua.
mariadb-upgrade -u root --silent || echo "WARNING: mariadb-upgrade failed, check MariaDB logs"

# Create database and user if not exists
mysql -u root -e "CREATE DATABASE IF NOT EXISTS daotaola6686_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE USER IF NOT EXISTS 'daotaola6686_db'@'localhost' IDENTIFIED BY '${MYSQLPASSWORD:-localpass123}';"
mysql -u root -e "GRANT ALL PRIVILEGES ON daotaola6686_db.* TO 'daotaola6686_db'@'localhost';"
mysql -u root -e "FLUSH PRIVILEGES;"

# Import SQL if tables do not exist yet
TABLE_COUNT=$(mysql -u root -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='daotaola6686_db';")
if [ "$TABLE_COUNT" -lt 5 ]; then
  echo "Importing database..."
  mysql -u root daotaola6686_db < /var/www/html/daotaola6686_db.sql 2>/dev/null || true
  mysql -u root daotaola6686_db < /var/www/html/migration_kysathach.sql 2>/dev/null || true
  echo "Database imported."
fi

# Start Apache in foreground
apache2-foreground
