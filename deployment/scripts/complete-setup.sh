#!/bin/bash
# Complete VM Setup and Deployment Script
# Run this script on the Azure VM to install and deploy everything

set -e

# Load configuration
if [ -f "/tmp/azure-resources-config.sh" ]; then
    source /tmp/azure-resources-config.sh
    echo "✓ Configuration loaded"
else
    echo "⚠ Configuration file not found. Using environment variables or defaults."
fi

echo "=========================================="
echo "Complete Yii Application Setup"
echo "=========================================="
echo ""

# Update system
echo "[1/10] Updating system packages..."
sudo DEBIAN_FRONTEND=noninteractive apt-get update -y
sudo DEBIAN_FRONTEND=noninteractive apt-get upgrade -y

# Install required packages
echo "[2/10] Installing base packages..."
sudo DEBIAN_FRONTEND=noninteractive apt-get install -y \
    software-properties-common \
    curl \
    wget \
    git \
    unzip \
    supervisor \
    cron \
    vim

# Install Apache
echo "[3/10] Installing Apache..."
sudo DEBIAN_FRONTEND=noninteractive apt-get install -y apache2
sudo systemctl enable apache2
sudo systemctl start apache2

# Install PHP 8.2
echo "[4/10] Installing PHP 8.2..."
sudo add-apt-repository ppa:ondrej/php -y
sudo apt-get update
sudo DEBIAN_FRONTEND=noninteractive apt-get install -y \
    php8.2 \
    php8.2-cli \
    php8.2-fpm \
    php8.2-mysql \
    php8.2-redis \
    php8.2-mbstring \
    php8.2-curl \
    php8.2-xml \
    php8.2-zip \
    php8.2-gd \
    php8.2-intl \
    php8.2-bcmath \
    libapache2-mod-fcgid

sudo systemctl enable php8.2-fpm
sudo systemctl start php8.2-fpm

# Install MySQL
echo "[5/10] Installing MySQL 8.0..."
sudo DEBIAN_FRONTEND=noninteractive apt-get install -y mysql-server

# Secure MySQL and create database
echo "[6/10] Configuring MySQL..."
sudo mysql << EOF
ALTER USER 'root'@'localhost' IDENTIFIED WITH mysql_native_password BY '${MYSQL_PASSWORD}';
DELETE FROM mysql.user WHERE User='';
DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');
DROP DATABASE IF EXISTS test;
DELETE FROM mysql.db WHERE Db='test' OR Db='test\\_%';
CREATE DATABASE IF NOT EXISTS ${MYSQL_DATABASE} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${MYSQL_USER}'@'localhost' IDENTIFIED BY '${MYSQL_PASSWORD}';
GRANT ALL PRIVILEGES ON ${MYSQL_DATABASE}.* TO '${MYSQL_USER}'@'localhost';
FLUSH PRIVILEGES;
EOF

echo "✓ MySQL configured"

# Install Redis
echo "[7/10] Installing Redis..."
sudo DEBIAN_FRONTEND=noninteractive apt-get install -y redis-server

# Configure Redis
sudo sed -i 's/^supervised no/supervised systemd/' /etc/redis/redis.conf
sudo sed -i 's/^bind 127.0.0.1/bind 127.0.0.1/' /etc/redis/redis.conf
sudo sed -i "s/^# requirepass foobared/requirepass ${REDIS_PASSWORD}/" /etc/redis/redis.conf

sudo systemctl enable redis-server
sudo systemctl restart redis-server

echo "✓ Redis configured"

# Clone or update repository
echo "[8/10] Setting up application..."
sudo mkdir -p /var/www/html
cd /var/www/html

if [ -d ".git" ]; then
    echo "Repository exists, pulling latest changes..."
    sudo git pull
else
    echo "Cloning repository..."
    # For now, we'll copy from /tmp if uploaded, or you can clone from git
    if [ -d "/tmp/yii-app" ]; then
        sudo cp -r /tmp/yii-app/* /var/www/html/
    else
        echo "⚠ No repository to clone. Please upload your code."
    fi
fi

# Set permissions
sudo chown -R www-data:www-data /var/www/html
sudo chmod -R 755 /var/www/html
sudo mkdir -p /var/www/html/app/protected/runtime
sudo mkdir -p /var/www/html/app/assets
sudo chmod -R 777 /var/www/html/app/protected/runtime
sudo chmod -R 777 /var/www/html/app/assets

# Configure environment variables
echo "[9/10] Setting environment variables..."
sudo tee -a /etc/environment > /dev/null << EOF

# Yii Application Configuration
MYSQL_HOST=${MYSQL_HOST}
MYSQL_DATABASE=${MYSQL_DATABASE}
MYSQL_USER=${MYSQL_USER}
MYSQL_PASSWORD=${MYSQL_PASSWORD}
REDIS_HOST=${REDIS_HOST}
REDIS_PORT=${REDIS_PORT}
REDIS_PASSWORD=${REDIS_PASSWORD}
AZURE_STORAGE_ACCOUNT=${AZURE_STORAGE_ACCOUNT}
AZURE_STORAGE_KEY=${AZURE_STORAGE_KEY}
AZURE_STORAGE_CONTAINER=${AZURE_STORAGE_CONTAINER}
ADMIN_EMAIL=${ADMIN_EMAIL}
EOF

# Import database schema
if [ -f "/var/www/html/deployment/database/schema.sql" ]; then
    echo "Importing database schema..."
    mysql -u${MYSQL_USER} -p${MYSQL_PASSWORD} ${MYSQL_DATABASE} < /var/www/html/deployment/database/schema.sql
    echo "✓ Database schema imported"
fi

# Configure Apache
if [ -f "/var/www/html/deployment/apache/yii-app.conf" ]; then
    sudo cp /var/www/html/deployment/apache/yii-app.conf /etc/apache2/sites-available/
    sudo a2ensite yii-app.conf
    sudo a2dissite 000-default.conf || true
fi

# Configure PHP-FPM
if [ -f "/var/www/html/deployment/php-fpm/www.conf" ]; then
    # Update placeholders
    sudo sed -i "s/REDIS_HOST/${REDIS_HOST}/g" /var/www/html/deployment/php-fpm/www.conf
    sudo sed -i "s/REDIS_PASSWORD/${REDIS_PASSWORD}/g" /var/www/html/deployment/php-fpm/www.conf
    sudo cp /var/www/html/deployment/php-fpm/www.conf /etc/php/8.2/fpm/pool.d/
fi

# Configure Supervisor
if [ -f "/var/www/html/deployment/supervisor/yii-app.conf" ]; then
    sudo cp /var/www/html/deployment/supervisor/yii-app.conf /etc/supervisor/conf.d/
fi

# Enable Apache modules
echo "[10/10] Configuring Apache..."
sudo a2enmod rewrite
sudo a2enmod headers
sudo a2enmod proxy
sudo a2enmod proxy_fcgi
sudo a2enmod expires
sudo a2enmod deflate

# Create log directories
sudo mkdir -p /var/log/php-fpm
sudo mkdir -p /var/log/supervisor
sudo mkdir -p /var/log/cron
sudo chown -R www-data:www-data /var/log/php-fpm

# Configure firewall
echo "Configuring firewall..."
sudo ufw allow 'Apache Full'
sudo ufw allow OpenSSH
echo "y" | sudo ufw enable || true

# Restart all services
echo "Restarting services..."
sudo systemctl restart php8.2-fpm
sudo systemctl restart apache2
sudo systemctl enable supervisor
sudo systemctl restart supervisor
sudo supervisorctl reread
sudo supervisorctl update

echo ""
echo "=========================================="
echo "✓ SETUP COMPLETE!"
echo "=========================================="
echo ""
echo "Services Status:"
echo "  Apache: $(sudo systemctl is-active apache2)"
echo "  PHP-FPM: $(sudo systemctl is-active php8.2-fpm)"
echo "  MySQL: $(sudo systemctl is-active mysql)"
echo "  Redis: $(sudo systemctl is-active redis-server)"
echo "  Supervisor: $(sudo systemctl is-active supervisor)"
echo ""
echo "Application URL: http://$(curl -s ifconfig.me)/"
echo ""
echo "To check logs:"
echo "  sudo tail -f /var/log/apache2/yii-app-error.log"
echo ""
echo "=========================================="
