# Azure Deployment Checklist

## Pre-Deployment

### Azure Resources
- [ ] Resource Group created
- [ ] Azure Database for MySQL created
  - [ ] Database `yii_app` created
  - [ ] Firewall rules configured (allow Azure services)
  - [ ] SSL enforcement configured
  - [ ] Connection string saved
- [ ] Azure Cache for Redis created
  - [ ] Access keys saved
  - [ ] SSL port enabled (6380)
- [ ] Azure Storage Account created
  - [ ] Container `yii-app` created
  - [ ] Access keys saved
- [ ] Azure Virtual Machine created (Ubuntu 22.04)
  - [ ] SSH key configured
  - [ ] Public IP assigned
  - [ ] NSG rules: Port 80, 443, 22 open
  - [ ] VM size adequate (min: Standard_B2s)

### Azure DevOps
- [ ] Project created
- [ ] Repository imported/created
- [ ] Service Connection configured
  - Name: `Azure-Service-Connection`
  - Type: Azure Resource Manager
  - Scope: Subscription
- [ ] Variable Group created: `yii-app-variables`
  - [ ] MYSQL_HOST (secret)
  - [ ] MYSQL_DATABASE
  - [ ] MYSQL_USER (secret)
  - [ ] MYSQL_PASSWORD (secret)
  - [ ] REDIS_HOST (secret)
  - [ ] REDIS_PORT
  - [ ] REDIS_KEY (secret)
  - [ ] AZURE_STORAGE_ACCOUNT
  - [ ] AZURE_STORAGE_KEY (secret)
  - [ ] AZURE_STORAGE_CONTAINER
  - [ ] ADMIN_EMAIL
- [ ] SSH keys configured for VM access
- [ ] Pipeline variables updated
  - [ ] AZURE_VM_RESOURCE_GROUP
  - [ ] AZURE_VM_NAME

## Initial VM Setup

### SSH into VM
```bash
ssh azureuser@<VM_PUBLIC_IP>
```

### Run Setup Script
- [ ] Clone repository to `/tmp`
- [ ] Run `deployment/scripts/setup-server.sh`
- [ ] Verify all services installed:
  - [ ] Apache 2.4
  - [ ] PHP 8.2 + extensions
  - [ ] PHP-FPM
  - [ ] Supervisor
  - [ ] MySQL client
  - [ ] Redis CLI

### Configure Environment
- [ ] Edit `/etc/environment` with all variables
- [ ] Run `source /etc/environment`
- [ ] Verify variables: `echo $MYSQL_HOST`

### Database Setup
- [ ] Import schema: `mysql -h $MYSQL_HOST -u $MYSQL_USER -p$MYSQL_PASSWORD $MYSQL_DATABASE < deployment/database/schema.sql`
- [ ] Verify connection: `mysql -h $MYSQL_HOST -u $MYSQL_USER -p$MYSQL_PASSWORD -e "SELECT 1"`

### Test Connections
- [ ] MySQL: `mysql -h $MYSQL_HOST -u $MYSQL_USER -p`
- [ ] Redis: `redis-cli -h $REDIS_HOST -p $REDIS_PORT -a $REDIS_KEY --tls ping`
- [ ] Azure Storage: Verify credentials in portal

## Deployment

### First Deployment
- [ ] Push code to Azure DevOps repository
- [ ] Trigger pipeline (automatic on push to main)
- [ ] Monitor pipeline execution
- [ ] Check deployment logs
- [ ] Verify services started:
  ```bash
  sudo systemctl status apache2
  sudo systemctl status php8.2-fpm
  sudo supervisorctl status
  ```

### Manual Deployment (Alternative)
```bash
cd /var/www/html
sudo git clone <repo-url> .
sudo bash deployment/scripts/deploy.sh
```

## Post-Deployment Verification

### Application Tests
- [ ] Visit: `http://<VM_PUBLIC_IP>/`
- [ ] Verify Hello World page loads
- [ ] Check MySQL status: Connected (green)
- [ ] Check Redis status: Connected (green)
- [ ] Check Blob Storage: Configured (green/orange)

### Health Check
- [ ] Visit: `http://<VM_PUBLIC_IP>/site/health`
- [ ] Verify JSON response
- [ ] All checks show "status": "ok"

### Service Status
```bash
# Check all services
make status

# Or manually:
sudo systemctl status apache2
sudo systemctl status php8.2-fpm
sudo supervisorctl status
```

### Logs Check
```bash
# View all logs
make logs

# Or specific logs:
sudo tail -f /var/log/apache2/yii-app-error.log
sudo tail -f /var/log/php-fpm/www-error.log
```

### Cron Jobs
- [ ] Install crontab: `sudo crontab deployment/cron/crontab.txt`
- [ ] Verify: `sudo crontab -l`
- [ ] Check cron logs: `tail -f /var/log/cron/*.log`

## Security Hardening

### SSL Certificate
- [ ] Install Certbot: `sudo apt-get install certbot python3-certbot-apache`
- [ ] Obtain certificate: `sudo certbot --apache -d yourdomain.com`
- [ ] Auto-renewal configured: `sudo certbot renew --dry-run`

### Firewall
- [ ] UFW enabled: `sudo ufw status`
- [ ] Only necessary ports open (22, 80, 443)

### File Permissions
- [ ] Application owned by www-data: `ls -la /var/www/html`
- [ ] Runtime directories writable (777)
- [ ] Other files readable (755)
- [ ] Fix if needed: `make permissions`

### Environment Variables
- [ ] No secrets in code
- [ ] All credentials in /etc/environment or Azure Key Vault
- [ ] `.env` file not committed to git

## Monitoring Setup

### Application Monitoring
- [ ] Health check endpoint working
- [ ] Logs being written
- [ ] Supervisor processes running

### Azure Monitoring (Optional)
- [ ] Application Insights configured
- [ ] VM monitoring enabled
- [ ] Alert rules created:
  - [ ] High CPU usage
  - [ ] High memory usage
  - [ ] Service down
  - [ ] Failed deployments

## Backup Configuration

### Database Backups
- [ ] Backup script tested: `make backup-db`
- [ ] Cron job configured for daily backups
- [ ] Backups uploading to Azure Blob Storage
- [ ] Retention policy configured

### Application Backups
- [ ] Deployment backups in `/var/backups/yii-app/`
- [ ] Retention: 10 backups
- [ ] Test rollback: `sudo bash deployment/scripts/rollback.sh <backup-file>`

## Performance Tuning

### PHP-FPM
- [ ] Pool settings optimized for traffic
- [ ] OPcache enabled
- [ ] Memory limits appropriate

### Apache
- [ ] Compression enabled (mod_deflate)
- [ ] Caching headers set (mod_expires)
- [ ] KeepAlive configured

### Redis
- [ ] Used for sessions
- [ ] Used for cache
- [ ] Max memory policy set

### MySQL
- [ ] Indexes created
- [ ] Query cache enabled (if supported)
- [ ] Connection pooling configured

## Documentation

- [ ] README.md reviewed
- [ ] QUICKSTART.md reviewed
- [ ] Environment variables documented
- [ ] Team members have access
- [ ] Credentials shared securely (Azure Key Vault)

## Final Checks

### Application
- [x] Hello World page displays correctly
- [x] All service connections working
- [x] Health endpoint returns 200 OK
- [x] No errors in logs
- [x] Background workers running
- [x] Cron jobs executing

### Infrastructure
- [x] All Azure resources tagged
- [x] Resource costs monitored
- [x] Auto-shutdown configured (if dev)
- [x] Backup and disaster recovery plan documented

### CI/CD
- [x] Pipeline runs successfully
- [x] Automated tests passing
- [x] Deployment smoke tests working
- [x] Rollback procedure tested

## Troubleshooting Commands

```bash
# Check service status
make status

# View logs
make logs

# Restart services
make restart

# Clear cache
make cache-clear

# Fix permissions
make permissions

# Health check
make health

# Database backup
make backup-db
```

## Success Criteria

✅ Application accessible via public IP
✅ All managed services (MySQL, Redis, Blob) connected
✅ Health check returns all OK
✅ No errors in logs
✅ Supervisor workers running
✅ Cron jobs executing
✅ Pipeline deploys successfully
✅ Can rollback to previous version

---

**Deployment Date:** _______________
**Deployed By:** _______________
**Environment:** Production / Staging / Development
**Notes:** _______________________________________________
