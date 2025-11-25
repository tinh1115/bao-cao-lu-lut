#!/usr/bin/env bash
# FloodCare Cleanup Script
# Cleans up old temporary files and export artifacts

set -euo pipefail

echo "[$(date)] Starting cleanup..."

# Clean up old temporary files
find /tmp -name "report_*.html" -type f -mtime +1 -delete 2>/dev/null || true
find /tmp -name "report_*.pdf" -type f -mtime +1 -delete 2>/dev/null || true
find /tmp -name "export_*.tmp" -type f -mtime +1 -delete 2>/dev/null || true

echo "[$(date)] Cleaned temporary files"

# Clean up old application runtime files
if [ -d "/var/www/floodcare/app/protected/runtime" ]; then
    find /var/www/floodcare/app/protected/runtime -name "*.tmp" -type f -mtime +7 -delete 2>/dev/null || true
    find /var/www/floodcare/app/protected/runtime/cache -type f -mtime +30 -delete 2>/dev/null || true
    echo "[$(date)] Cleaned runtime cache"
fi

# Clean up old releases (keep last 5)
if [ -d "/var/www/floodcare/releases" ]; then
    cd /var/www/floodcare/releases
    ls -t | tail -n +6 | xargs -r rm -rf
    echo "[$(date)] Cleaned old releases"
fi

# Optimize application cache
if [ -f "/var/www/floodcare/protected/yiic" ]; then
    php /var/www/floodcare/protected/yiic cache flush 2>/dev/null || true
    echo "[$(date)] Flushed application cache"
fi

# Clean up old exports from blob (keep last 90 days)
if command -v az &> /dev/null; then
    CUTOFF_DATE=$(date -d '90 days ago' +%Y-%m-%d 2>/dev/null || date -v-90d +%Y-%m-%d 2>/dev/null)
    echo "[$(date)] Cleaning up exports older than ${CUTOFF_DATE}..."
    
    az storage blob list \
        --account-name "${AZURE_STORAGE_ACCOUNT}" \
        --account-key "${AZURE_STORAGE_KEY}" \
        --container-name "exports" \
        --query "[?properties.creationTime < '${CUTOFF_DATE}'].name" \
        --output tsv | while read blob; do
            if [ -n "$blob" ]; then
                az storage blob delete \
                    --account-name "${AZURE_STORAGE_ACCOUNT}" \
                    --account-key "${AZURE_STORAGE_KEY}" \
                    --container-name "exports" \
                    --name "$blob"
                echo "[$(date)] Deleted old export: $blob"
            fi
        done
fi

echo "[$(date)] Cleanup complete"
