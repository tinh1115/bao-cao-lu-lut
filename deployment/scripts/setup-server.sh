#!/bin/bash
# Initial server setup script for Ubuntu VM
# Run this script once when setting up a new VM

set -e

echo "=== Azure VM Initial Setup for Yii Application ==="

# Update system
echo "Updating system packages..."
sudo apt-get update
sudo apt-get upgrade -y

# Install required packages
echo "Installing required packages..."
sudo apt-get install -y \
    software-properties-common \
    curl \
    wget \
    git \
    unzip \
    supervisor \
    cron

# Install Apache
echo "Installing Apache..."
sudo apt-get install -y apache2
sudo systemctl enable apache2

# Install PHP 8.2 and extensions
echo "Installing PHP 8.2..."
sudo add-apt-repository ppa:ondrej/php -y
sudo apt-get update
sudo apt-get install -y \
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

# Enable PHP-FPM
echo "Configuring PHP-FPM..."
sudo systemctl enable php8.2-fpm
sudo systemctl start php8.2-fpm

# Install MySQL client (for connecting to Azure MySQL)
echo "Installing MySQL Server 8.0..."
sudo apt-get install -y mysql-server

# Secure MySQL installation
echo "Securing MySQL installation..."
sudo mysql -e "ALTER USER 'root'@'localhost' IDENTIFIED WITH mysql_native_password BY '${MYSQL_PASSWORD:-TempPassword123!}';"
sudo mysql -e "DELETE FROM mysql.user WHERE User='';"
sudo mysql -e "DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');"
sudo mysql -e "DROP DATABASE IF EXISTS test;"
sudo mysql -e "DELETE FROM mysql.db WHERE Db='test' OR Db='test\\_%';"
sudo mysql -e "FLUSH PRIVILEGES;"

# Create application database and user
echo "Creating application database..."
sudo mysql -uroot -p${MYSQL_PASSWORD:-TempPassword123!} << EOF
CREATE DATABASE IF NOT EXISTS ${MYSQL_DATABASE:-yii_app} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${MYSQL_USER:-yiiadmin}'@'localhost' IDENTIFIED BY '${MYSQL_PASSWORD:-TempPassword123!}';
GRANT ALL PRIVILEGES ON ${MYSQL_DATABASE:-yii_app}.* TO '${MYSQL_USER:-yiiadmin}'@'localhost';
FLUSH PRIVILEGES;
EOF

echo "✓ MySQL installed and configured"

# Install Redis CLI (for connecting to Azure Redis)
echo "Installing Redis Server..."
sudo apt-get install -y redis-server

# Configure Redis
echo "Configuring Redis..."
sudo sed -i 's/^supervised no/supervised systemd/' /etc/redis/redis.conf
sudo sed -i 's/^bind 127.0.0.1/bind 127.0.0.1/' /etc/redis/redis.conf

# Set Redis password if provided
if [ ! -z "${REDIS_PASSWORD}" ]; then
    sudo sed -i "s/^# requirepass foobared/requirepass ${REDIS_PASSWORD}/" /etc/redis/redis.conf
fi

# Restart Redis
sudo systemctl enable redis-server
sudo systemctl restart redis-server

echo "✓ Redis installed and configured"

# Create application directory
echo "Creating application directory..."
sudo mkdir -p /var/www/html
sudo chown -R www-data:www-data /var/www/html

# Create log directories
echo "Creating log directories..."
sudo mkdir -p /var/log/php-fpm
sudo mkdir -p /var/log/supervisor
sudo mkdir -p /var/log/cron
sudo chown -R www-data:www-data /var/log/php-fpm

# Configure firewall
echo "Configuring firewall..."
sudo ufw allow 'Apache Full'
sudo ufw allow OpenSSH
echo "y" | sudo ufw enable

# Enable Apache modules
echo "Enabling Apache modules..."
sudo a2enmod rewrite
sudo a2enmod headers
sudo a2enmod proxy
sudo a2enmod proxy_fcgi
sudo a2enmod expires
sudo a2enmod deflate
sudo a2enmod ssl

# Configure PHP for production
echo "Configuring PHP..."
sudo sed -i 's/^expose_php = On/expose_php = Off/' /etc/php/8.2/fpm/php.ini
sudo sed -i 's/^display_errors = On/display_errors = Off/' /etc/php/8.2/fpm/php.ini
sudo sed -i 's/^memory_limit = .*/memory_limit = 256M/' /etc/php/8.2/fpm/php.ini
sudo sed -i 's/^upload_max_filesize = .*/upload_max_filesize = 50M/' /etc/php/8.2/fpm/php.ini
sudo sed -i 's/^post_max_size = .*/post_max_size = 50M/' /etc/php/8.2/fpm/php.ini

# Restart services
echo "Restarting services..."
sudo systemctl restart php8.2-fpm
sudo systemctl restart apache2

# Enable Supervisor
echo "Enabling Supervisor..."
sudo systemctl enable supervisor
sudo systemctl start supervisor

# Display status
echo ""
echo "=== Setup Complete ==="
echo "PHP Version: $(php -v | head -n 1)"
echo "Apache Status: $(sudo systemctl is-active apache2)"
echo "PHP-FPM Status: $(sudo systemctl is-active php8.2-fpm)"
echo "MySQL Status: $(sudo systemctl is-active mysql)"
echo "Redis Status: $(sudo systemctl is-active redis-server)"
echo "Supervisor Status: $(sudo systemctl is-active supervisor)"
echo ""
echo "Next steps:"
echo "1. Set environment variables with MySQL/Redis passwords"
echo "2. Import database schema"
echo "3. Deploy the application using Azure DevOps pipeline"
echo "4. Set up SSL certificate (Let's Encrypt recommended)"
