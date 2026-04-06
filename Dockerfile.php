# PHP 8.3 Apache with ODBC Driver for PostgreSQL
# Learning project: demonstrates Docker multi-stage builds and PHP extensions

FROM php:8.3-apache

# 1. Download the 'Pro' extension installer script
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

# 2. Install everything in one clean command
# This script handles the headers, symlinks, and dependencies automatically.
RUN chmod +x /usr/local/bin/install-php-extensions && \
    install-php-extensions odbc pdo_odbc pdo_pgsql

# 3. Keep your system-level PostgreSQL driver (required for ODBC to talk to PgSQL)
RUN apt-get update && apt-get install -y --no-install-recommends \
    odbc-postgresql \
    postgresql-client \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# 4. Enable Apache modules
RUN a2enmod proxy && a2enmod proxy_wstunnel && a2enmod rewrite && a2enmod headers

# Enable Apache modules needed for reverse proxy to WebSocket server
RUN a2enmod proxy && a2enmod proxy_wstunnel && a2enmod rewrite && a2enmod headers

# Set working directory
WORKDIR /var/www/html

# Copy PHP application
COPY php/ /var/www/html/

# Setup Apache configuration
RUN chown -R www-data:www-data /var/www/html

# Create log directory with proper permissions
RUN mkdir -p /var/www/logs && chown www-data:www-data /var/www/logs

# Setup VirtualHost with WebSocket reverse proxy
RUN cat > /etc/apache2/sites-available/subtrack.conf << 'EOF'
<VirtualHost *:80>
    ServerName subtrack.local
    DocumentRoot /var/www/html/public

    # Enable mod_rewrite for .htaccess
    <Directory /var/www/html/public>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Reverse proxy WebSocket to Node.js server
    ProxyPreserveHost On
    ProxyPass /ws ws://realtime:3000/
    ProxyPassReverse /ws ws://realtime:3000/

    # Logging
    ErrorLog ${APACHE_LOG_DIR}/error.log
    CustomLog ${APACHE_LOG_DIR}/access.log combined
</VirtualHost>
EOF

# Disable default site and enable subtrack
RUN a2dissite 000-default && a2ensite subtrack

# Set PHP configuration for development (learning purposes)
RUN echo "display_errors = On\nerror_reporting = E_ALL\nlog_errors = On\nerror_log = /var/www/logs/php_errors.log" >> /usr/local/etc/php/conf.d/learning.ini

EXPOSE 80

CMD ["apache2-foreground"]
