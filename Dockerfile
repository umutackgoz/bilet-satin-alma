FROM php:8.2-apache

# Sistem paketlerini güncelle ve gerekli paketleri yükle
RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    sqlite3 \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    && rm -rf /var/lib/apt/lists/*

# PHP extensions'ları etkinleştir
RUN docker-php-ext-configure gd --with-freetype --with-jpeg
RUN docker-php-ext-install pdo_sqlite gd

# Apache modüllerini etkinleştir
RUN a2enmod rewrite
RUN a2enmod headers

# Çalışma dizinini ayarla
WORKDIR /var/www/html

# Dosya izinlerini ayarla
RUN chown -R www-data:www-data /var/www/html
RUN chmod -R 755 /var/www/html

# Database klasörü için özel izinler
RUN mkdir -p /var/www/html/database
RUN chown -R www-data:www-data /var/www/html/database
RUN chmod -R 777 /var/www/html/database

# Apache'yi başlat
CMD ["apache2-foreground"]
