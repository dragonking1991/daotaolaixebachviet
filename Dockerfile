FROM php:7.4-apache

# Enable Apache modules
RUN a2enmod rewrite headers expires deflate

# Install PHP extensions + MariaDB server in one layer
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libcurl4-openssl-dev \
    unzip \
    mariadb-server \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_mysql \
        mysqli \
        gd \
        curl \
        zip \
        intl \
        mbstring \
        exif \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Configure Apache to allow .htaccess overrides
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# LibreOffice (headless Calc) để đọc/chuyển đổi file .xlsb khi import xăng dầu.
# Cài tối thiểu (không kèm gói khuyến nghị) để giảm dung lượng image.
RUN apt-get update && apt-get install -y --no-install-recommends \
    libreoffice-calc \
    libreoffice-core \
    fonts-dejavu \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# LibreOffice Writer + font Liberation để xuất PDF Mẫu 03/BV. Bullseye đã EOL nên lấy gói từ archive;
# lỗi cài đặt không làm hỏng build (hệ thống tự chuyển sang xuất .docx gộp).
RUN (apt-get update && curl -fsSL -o /tmp/lo-writer.deb http://archive.debian.org/debian-security/pool/updates/main/libr/libreoffice/libreoffice-writer_7.0.4-4+deb11u13_$(dpkg --print-architecture).deb \
    && apt-get install -y --no-install-recommends /tmp/lo-writer.deb fonts-liberation) || echo "Bo qua cai libreoffice-writer"; \
    rm -f /tmp/lo-writer.deb; apt-get clean; rm -rf /var/lib/apt/lists/*

# Set PHP config
RUN echo "upload_max_filesize = 64M" > /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size = 64M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "memory_limit = 256M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "max_execution_time = 300" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "date.timezone = Asia/Ho_Chi_Minh" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "pdo_mysql.default_socket = /run/mysqld/mysqld.sock" >> /usr/local/etc/php/conf.d/uploads.ini

# Set working directory
WORKDIR /var/www/html

# Configure Apache ServerName
RUN echo 'ServerName localhost' >> /etc/apache2/apache2.conf

# Initialize MariaDB data directory (before COPY to cache this layer)
RUN mkdir -p /run/mysqld && chown mysql:mysql /run/mysqld \
    && mysql_install_db --user=mysql --datadir=/var/lib/mysql 2>/dev/null

# Copy application files
COPY . /var/www/html/

# Set permissions
RUN chmod +x /var/www/html/start.sh \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/upload

ENV PORT=10000
EXPOSE 10000
CMD ["/var/www/html/start.sh"]
