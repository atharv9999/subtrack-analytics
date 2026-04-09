# PHP 8.3 Apache with ODBC Driver for PostgreSQL
FROM php:8.3-apache

# 1. Download the 'Pro' extension installer script
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

# 2. Install extensions
# Added 'zip' which is required by Composer for handling packages
RUN chmod +x /usr/local/bin/install-php-extensions && \
    install-php-extensions odbc pdo_odbc pdo_pgsql pcov zip

# 3. Install system-level dependencies
# Added 'git' and 'unzip' as you requested for Composer functionality
RUN apt-get update && apt-get install -y --no-install-recommends \
    odbc-postgresql \
    postgresql-client \
    git \
    unzip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# 4. Install Composer the official way
# This replaces your manual curl/mv commands with a reliable, versioned binary
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 5. Enable Apache modules
RUN a2enmod proxy && a2enmod proxy_wstunnel && a2enmod rewrite && a2enmod headers

# Set working directory
WORKDIR /var/www/html

# 6. Optimized Composer Install (Layer Caching)
# We copy only composer files first so Docker doesn't re-run 'composer install' 
# every time you change a line of PHP code.
COPY php/composer.json php/composer.lock ./
RUN composer install --no-scripts --no-autoloader --no-interaction

# 7. Copy the rest of the application
COPY php/ /var/www/html/

# 8. Generate Autoloader
RUN composer dump-autoload --optimize

# Setup permissions
RUN chown -R www-data:www-data /var/www/html
RUN mkdir -p /var/www/logs && chown www-data:www-data /var/www/logs

# Setup VirtualHost with WebSocket reverse proxy
RUN cat > /etc/apache2/sites-available/subtrack.conf << 'EOF'
<VirtualHost *:80>
    ServerName subtrack.local
    DocumentRoot /var/www/html/public

    <Directory /var/www/html/public>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Reverse proxy WebSocket to Node.js server
    ProxyPreserveHost On
    ProxyPass /ws ws://realtime:3000/
    ProxyPassReverse /ws ws://realtime:3000/

    ErrorLog ${APACHE_LOG_DIR}/error.log
    CustomLog ${APACHE_LOG_DIR}/access.log combined
</VirtualHost>
EOF

RUN a2dissite 000-default && a2ensite subtrack

# Set PHP configuration for development
RUN echo "display_errors = On\nerror_reporting = E_ALL\nlog_errors = On\nerror_log = /var/www/logs/php_errors.log" >> /usr/local/etc/php/conf.d/learning.ini

EXPOSE 80

CMD ["apache2-foreground"]