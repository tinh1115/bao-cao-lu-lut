#!/bin/bash
# Database backup script for MySQL
# This script backs up the MySQL database to Azure Blob Storage

set -e

TIMESTAMP=$(date +%Y%m%d-%H%M%S)
BACKUP_FILE="database-backup-$TIMESTAMP.sql.gz"
TEMP_DIR="/tmp/backups"

echo "Starting database backup at $(date)"

# Create temp directory
mkdir -p $TEMP_DIR

# Dump database
echo "Dumping database..."
mysqldump -h $MYSQL_HOST \
          -u $MYSQL_USER \
          -p$MYSQL_PASSWORD \
          $MYSQL_DATABASE \
          | gzip > "$TEMP_DIR/$BACKUP_FILE"

echo "Database dumped to $TEMP_DIR/$BACKUP_FILE"

# Upload to Azure Blob Storage using Azure CLI (if installed)
if command -v az &> /dev/null; then
    echo "Uploading to Azure Blob Storage..."
    az storage blob upload \
        --account-name $AZURE_STORAGE_ACCOUNT \
        --account-key $AZURE_STORAGE_KEY \
        --container-name "backups" \
        --name "database/$BACKUP_FILE" \
        --file "$TEMP_DIR/$BACKUP_FILE"
    
    echo "Backup uploaded successfully"
else
    echo "Azure CLI not found. Backup saved locally at $TEMP_DIR/$BACKUP_FILE"
fi

# Cleanup old local backups (keep last 7 days)
find $TEMP_DIR -name "database-backup-*.sql.gz" -mtime +7 -delete

echo "Backup completed at $(date)"
