#!/bin/bash
# Deployment script for Yii application on Azure VM
# This script will be executed by Azure DevOps pipeline

set -e  # Exit on error

BUILD_ID=${1:-"latest"}
APP_PATH="/var/www/html"
BACKUP_PATH="/var/backups/yii-app"
DEPLOYMENT_PATH="/tmp/deployment"

echo "=== Starting Deployment Process ==="
echo "Build ID: $BUILD_ID"
echo "Date: $(date)"

# Create backup of current application
echo "Creating backup of current application..."
sudo mkdir -p $BACKUP_PATH
if [ -d "$APP_PATH/app" ]; then
    sudo tar -czf "$BACKUP_PATH/app-backup-$(date +%Y%m%d-%H%M%S).tar.gz" -C $APP_PATH app
    echo "Backup created successfully"
fi

# Stop services
echo "Stopping services..."
sudo supervisorctl stop all || true
sudo systemctl stop apache2 || true
sudo systemctl stop php8.2-fpm || true

# Extract new version
echo "Extracting new application version..."
sudo mkdir -p $APP_PATH
cd $DEPLOYMENT_PATH
sudo tar -xzf "app-$BUILD_ID.tar.gz" -C $APP_PATH

# Set proper permissions
echo "Setting permissions..."
sudo chown -R www-data:www-data $APP_PATH
sudo chmod -R 755 $APP_PATH
sudo chmod -R 777 $APP_PATH/app/protected/runtime
sudo chmod -R 777 $APP_PATH/app/assets

# Copy configuration files
echo "Installing configuration files..."
if [ -f "$APP_PATH/deployment/apache/yii-app.conf" ]; then
    sudo cp $APP_PATH/deployment/apache/yii-app.conf /etc/apache2/sites-available/
    sudo a2ensite yii-app.conf
    sudo a2dissite 000-default.conf || true
fi

if [ -f "$APP_PATH/deployment/php-fpm/www.conf" ]; then
    sudo cp $APP_PATH/deployment/php-fpm/www.conf /etc/php/8.2/fpm/pool.d/
fi

if [ -f "$APP_PATH/deployment/supervisor/yii-app.conf" ]; then
    sudo cp $APP_PATH/deployment/supervisor/yii-app.conf /etc/supervisor/conf.d/
fi

# Enable Apache modules
echo "Enabling Apache modules..."
sudo a2enmod rewrite
sudo a2enmod headers
sudo a2enmod proxy
sudo a2enmod proxy_fcgi
sudo a2enmod expires
sudo a2enmod deflate

# Create log directories
echo "Creating log directories..."
sudo mkdir -p /var/log/php-fpm
sudo mkdir -p /var/log/supervisor
sudo mkdir -p /var/log/cron
sudo chown -R www-data:www-data /var/log/php-fpm
sudo chown -R www-data:www-data /var/log/supervisor

# Clear cache
echo "Clearing application cache..."
sudo -u www-data php $APP_PATH/app/protected/yiic.php cache clear || true

# Run database migrations (if any)
echo "Running database migrations..."
# sudo -u www-data php $APP_PATH/app/protected/yiic.php migrate --interactive=0 || true

# Restart services
echo "Restarting services..."
sudo systemctl restart php8.2-fpm
sudo systemctl restart apache2
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start all

# Health check
echo "Running health check..."
sleep 5
HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" http://localhost/ || echo "000")

if [ "$HTTP_CODE" == "200" ]; then
    echo "✓ Deployment successful! Application is responding."
else
    echo "✗ Warning: Application returned HTTP $HTTP_CODE"
    echo "Checking logs..."
    sudo tail -n 50 /var/log/apache2/yii-app-error.log || true
    exit 1
fi

# Cleanup old backups (keep last 10)
echo "Cleaning up old backups..."
cd $BACKUP_PATH
ls -t app-backup-*.tar.gz 2>/dev/null | tail -n +11 | xargs -r sudo rm -f

echo "=== Deployment completed successfully ==="
echo "Application is running at: http://$(curl -s ifconfig.me)"
