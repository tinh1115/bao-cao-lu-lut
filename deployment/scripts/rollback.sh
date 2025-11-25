#!/bin/bash
# Rollback script - restore previous version
# Usage: ./rollback.sh [backup-file]

set -e

BACKUP_FILE=${1:-""}
BACKUP_PATH="/var/backups/yii-app"
APP_PATH="/var/www/html"

echo "=== Rollback Process ==="

if [ -z "$BACKUP_FILE" ]; then
    echo "Available backups:"
    ls -lht $BACKUP_PATH/app-backup-*.tar.gz | head -n 5
    echo ""
    echo "Please specify a backup file:"
    echo "Usage: $0 <backup-filename>"
    exit 1
fi

FULL_BACKUP_PATH="$BACKUP_PATH/$BACKUP_FILE"

if [ ! -f "$FULL_BACKUP_PATH" ]; then
    echo "Error: Backup file not found: $FULL_BACKUP_PATH"
    exit 1
fi

echo "Rolling back to: $BACKUP_FILE"
read -p "Are you sure? (yes/no): " CONFIRM

if [ "$CONFIRM" != "yes" ]; then
    echo "Rollback cancelled"
    exit 0
fi

# Stop services
echo "Stopping services..."
sudo supervisorctl stop all || true
sudo systemctl stop apache2
sudo systemctl stop php8.2-fpm

# Create backup of current state
echo "Creating backup of current state..."
CURRENT_BACKUP="app-backup-before-rollback-$(date +%Y%m%d-%H%M%S).tar.gz"
sudo tar -czf "$BACKUP_PATH/$CURRENT_BACKUP" -C $APP_PATH app

# Remove current application
echo "Removing current application..."
sudo rm -rf $APP_PATH/app

# Restore from backup
echo "Restoring from backup..."
sudo tar -xzf "$FULL_BACKUP_PATH" -C $APP_PATH

# Set permissions
echo "Setting permissions..."
sudo chown -R www-data:www-data $APP_PATH
sudo chmod -R 755 $APP_PATH
sudo chmod -R 777 $APP_PATH/app/protected/runtime
sudo chmod -R 777 $APP_PATH/app/assets

# Restart services
echo "Restarting services..."
sudo systemctl restart php8.2-fpm
sudo systemctl restart apache2
sudo supervisorctl start all

# Health check
echo "Running health check..."
sleep 5
HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" http://localhost/)

if [ "$HTTP_CODE" == "200" ]; then
    echo "✓ Rollback successful! Application is responding."
else
    echo "✗ Warning: Application returned HTTP $HTTP_CODE"
fi

echo "=== Rollback completed ==="
