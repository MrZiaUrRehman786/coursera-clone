# ============================================================================
# Dockerfile - Production PHP 8.2 + Apache Container for Railway / Render
# ============================================================================
FROM php:8.2-apache

# Install PDO MySQL extension (built-in PHP driver, zero external PHP libraries)
RUN docker-php-ext-install pdo pdo_mysql

# Enable Apache modules for clean routing, compression, and security headers
RUN a2enmod rewrite deflate headers

# Allow .htaccess rules inside /var/www/html
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Configure upload limits for course thumbnails and MP4 lecture videos
RUN { \
      echo "upload_max_filesize = 55M"; \
      echo "post_max_size = 60M"; \
      echo "memory_limit = 256M"; \
    } > /usr/local/etc/php/conf.d/uploads.ini

# Copy application files into Apache web root
WORKDIR /var/www/html
COPY . /var/www/html/

# Ensure upload directories exist and are writable by Apache
RUN mkdir -p uploads/thumbnails uploads/videos uploads/avatars \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod +x /var/www/html/docker-entrypoint.sh

EXPOSE 8080

ENTRYPOINT ["/var/www/html/docker-entrypoint.sh"]
