# Yii Hello World - Quick Start Guide

## For Azure Deployment

### 1. Create Azure Resources

Use Azure Portal or Azure CLI to create:

```bash
# Login to Azure
az login

# Create Resource Group
az group create --name yii-app-rg --location eastus

# Create MySQL Server
az mysql flexible-server create \
  --resource-group yii-app-rg \
  --name yii-mysql-server \
  --location eastus \
  --admin-user adminuser \
  --admin-password 'YourSecurePassword123!' \
  --sku-name Standard_B1ms \
  --tier Burstable \
  --storage-size 32

# Create Database
az mysql flexible-server db create \
  --resource-group yii-app-rg \
  --server-name yii-mysql-server \
  --database-name yii_app

# Create Redis Cache
az redis create \
  --resource-group yii-app-rg \
  --name yii-redis-cache \
  --location eastus \
  --sku Basic \
  --vm-size c0

# Create Storage Account
az storage account create \
  --name yiistorage123 \
  --resource-group yii-app-rg \
  --location eastus \
  --sku Standard_LRS

# Create Blob Container
az storage container create \
  --name yii-app \
  --account-name yiistorage123

# Create Virtual Machine
az vm create \
  --resource-group yii-app-rg \
  --name yii-app-vm \
  --image Ubuntu2204 \
  --size Standard_B2s \
  --admin-username azureuser \
  --generate-ssh-keys \
  --public-ip-sku Standard

# Open HTTP port
az vm open-port --port 80 --resource-group yii-app-rg --name yii-app-vm
az vm open-port --port 443 --resource-group yii-app-rg --name yii-app-vm
```

### 2. Get Connection Strings

```bash
# Get MySQL connection string
az mysql flexible-server show --resource-group yii-app-rg --name yii-mysql-server

# Get Redis connection string
az redis show --resource-group yii-app-rg --name yii-redis-cache
az redis list-keys --resource-group yii-app-rg --name yii-redis-cache

# Get Storage account key
az storage account keys list --resource-group yii-app-rg --account-name yiistorage123

# Get VM IP
az vm show -d --resource-group yii-app-rg --name yii-app-vm --query publicIps -o tsv
```

### 3. Setup VM

```bash
# SSH into VM
ssh azureuser@<VM_PUBLIC_IP>

# Download setup script
curl -O https://raw.githubusercontent.com/yourusername/yourrepo/main/deployment/scripts/setup-server.sh

# Run setup
chmod +x setup-server.sh
sudo ./setup-server.sh

# Configure environment
sudo nano /etc/environment
# Add all the environment variables from .env.example
```

### 4. Setup Azure DevOps

1. Create new project in Azure DevOps
2. Import your repository
3. Create Service Connection:
   - Project Settings → Service connections
   - New service connection → Azure Resource Manager
   - Select your subscription
   - Name: `Azure-Service-Connection`

4. Create Variable Group:
   - Pipelines → Library → + Variable group
   - Name: `yii-app-variables`
   - Add variables (mark secrets):
     - MYSQL_HOST
     - MYSQL_DATABASE
     - MYSQL_USER
     - MYSQL_PASSWORD
     - REDIS_HOST
     - REDIS_PORT
     - REDIS_KEY
     - AZURE_STORAGE_ACCOUNT
     - AZURE_STORAGE_KEY
     - AZURE_STORAGE_CONTAINER

5. Update `azure-pipelines.yml`:
   - Set AZURE_VM_RESOURCE_GROUP
   - Set AZURE_VM_NAME

6. Configure SSH:
   ```bash
   # Generate SSH key for Azure DevOps
   ssh-keygen -t rsa -b 4096 -f ~/.ssh/azuredevops_rsa
   
   # Copy public key to VM
   ssh-copy-id -i ~/.ssh/azuredevops_rsa.pub azureuser@<VM_IP>
   
   # Add private key to Azure DevOps
   # Project Settings → Service connections → SSH → New service connection
   ```

### 5. Deploy

```bash
# Clone repository
git clone <your-repo-url>
cd yii-app

# Push to Azure DevOps
git remote add azure <azure-devops-repo-url>
git push azure main
```

The pipeline will automatically deploy to your VM!

### 6. Verify Deployment

Visit: `http://<VM_PUBLIC_IP>/`

You should see the Hello World page with connection statuses.

## Manual Deployment (without Azure DevOps)

```bash
# SSH into VM
ssh azureuser@<VM_PUBLIC_IP>

# Clone repository
cd /var/www/html
sudo git clone <your-repo-url> .

# Run deployment script
sudo bash deployment/scripts/deploy.sh

# Setup cron
sudo crontab deployment/cron/crontab.txt
```

## Troubleshooting

### Check services
```bash
sudo systemctl status apache2
sudo systemctl status php8.2-fpm
sudo supervisorctl status
```

### Check logs
```bash
sudo tail -f /var/log/apache2/yii-app-error.log
sudo tail -f /var/log/php-fpm/www-error.log
```

### Test connections
```bash
# MySQL
mysql -h <MYSQL_HOST> -u <MYSQL_USER> -p

# Redis
redis-cli -h <REDIS_HOST> -p 6380 -a <REDIS_KEY> --tls ping
```

## Next Steps

1. Configure domain name in Azure DNS
2. Setup SSL with Let's Encrypt:
   ```bash
   sudo certbot --apache -d yourdomain.com
   ```
3. Enable Azure Application Insights
4. Configure backup retention policies
5. Setup monitoring and alerts

## Support

See full README.md for detailed documentation.
