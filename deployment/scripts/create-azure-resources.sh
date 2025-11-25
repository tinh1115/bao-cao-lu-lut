#!/bin/bash
# Azure Resource Provisioning Script - Single VM Setup
# Region: Southeast Asia (Singapore)
# This script creates a single VM with MySQL and Redis installed locally

set -e

# Configuration
REGION="southeastasia"
RESOURCE_GROUP="yii-app-rg"
MYSQL_ADMIN="yiiadmin"
MYSQL_DATABASE="yii_app"
STORAGE_ACCOUNT="yiistorage$(date +%s | tail -c 9)"
STORAGE_CONTAINER="yii-app"
VM_NAME="yii-app-vm"
VM_ADMIN="azureuser"
VM_SIZE="Standard_B2s"  # 2 vCPUs, 4 GB RAM - enough for app + MySQL + Redis

echo "=========================================="
echo "Azure Resource Provisioning"
echo "Region: Southeast Asia (Singapore)"
echo "=========================================="
echo ""

# Check if logged in
echo "Checking Azure CLI authentication..."
if ! az account show &> /dev/null; then
    echo "Not logged in. Please login to Azure..."
    az login
fi

SUBSCRIPTION_ID=$(az account show --query id -o tsv)
SUBSCRIPTION_NAME=$(az account show --query name -o tsv)
echo "✓ Using subscription: $SUBSCRIPTION_NAME ($SUBSCRIPTION_ID)"
echo ""

# Generate secure password
MYSQL_PASSWORD="Yii$(openssl rand -base64 12)@2025"
REDIS_PASSWORD="Redis$(openssl rand -base64 12)@2025"
echo "Generated MySQL password (save this): $MYSQL_PASSWORD"
echo "Generated Redis password (save this): $REDIS_PASSWORD"
echo ""

# Create Resource Group
echo "Creating Resource Group..."
az group create \
  --name $RESOURCE_GROUP \
  --location $REGION \
  --tags Environment=Production Application=YiiApp
echo "✓ Resource Group created: $RESOURCE_GROUP"
echo ""

# Create Storage Account
echo "Creating Storage Account..."
az storage account create \
  --name $STORAGE_ACCOUNT \
  --resource-group $RESOURCE_GROUP \
  --location $REGION \
  --sku Standard_LRS \
  --kind StorageV2 \
  --access-tier Hot \
  --tags Environment=Production
echo "✓ Storage Account created: $STORAGE_ACCOUNT"

# Get storage account key
STORAGE_KEY=$(az storage account keys list \
  --resource-group $RESOURCE_GROUP \
  --account-name $STORAGE_ACCOUNT \
  --query '[0].value' -o tsv)

# Create Blob Container
echo "Creating Blob Container..."
az storage container create \
  --name $STORAGE_CONTAINER \
  --account-name $STORAGE_ACCOUNT \
  --account-key "$STORAGE_KEY" \
  --public-access off
echo "✓ Blob Container created: $STORAGE_CONTAINER"

# Create backup container
az storage container create \
  --name backups \
  --account-name $STORAGE_ACCOUNT \
  --account-key "$STORAGE_KEY" \
  --public-access off
echo "✓ Backup Container created"
echo ""

# Create Virtual Machine
echo "Creating Virtual Machine (this will host everything: Apache + PHP + MySQL + Redis)..."
az vm create \
  --resource-group $RESOURCE_GROUP \
  --name $VM_NAME \
  --image Ubuntu2204 \
  --size $VM_SIZE \
  --admin-username $VM_ADMIN \
  --generate-ssh-keys \
  --public-ip-sku Standard \
  --public-ip-address-allocation static \
  --location $REGION \
  --tags Environment=Production Application=YiiApp
echo "✓ VM created: $VM_NAME"

# Open ports
echo "Opening ports 80 and 443..."
az vm open-port --port 80 --resource-group $RESOURCE_GROUP --name $VM_NAME --priority 1001
az vm open-port --port 443 --resource-group $RESOURCE_GROUP --name $VM_NAME --priority 1002
echo "✓ Ports opened"
echo ""

# Get VM IP address
echo "=========================================="
echo "Retrieving VM details..."
echo "=========================================="
echo ""

VM_PUBLIC_IP=$(az vm show -d \
  --resource-group $RESOURCE_GROUP \
  --name $VM_NAME \
  --query "publicIps" -o tsv)

echo "✓ VM Public IP: $VM_PUBLIC_IP"
echo ""

# MySQL and Redis will be installed locally on the VM
MYSQL_HOST="localhost"
REDIS_HOST="127.0.0.1"

# Save configuration to file
CONFIG_FILE="azure-resources-config.sh"
cat > $CONFIG_FILE << EOF
#!/bin/bash
# Auto-generated Azure Resources Configuration
# Created: $(date)
# Region: Southeast Asia (Singapore)

export RESOURCE_GROUP="$RESOURCE_GROUP"
export REGION="$REGION"

# MySQL Configuration (Local on VM)
export MYSQL_HOST="$MYSQL_HOST"
export MYSQL_DATABASE="$MYSQL_DATABASE"
export MYSQL_USER="$MYSQL_ADMIN"
export MYSQL_PASSWORD="$MYSQL_PASSWORD"

# Redis Configuration (Local on VM)
export REDIS_HOST="$REDIS_HOST"
export REDIS_PORT="6379"
export REDIS_PASSWORD="$REDIS_PASSWORD"

# Azure Blob Storage
export AZURE_STORAGE_ACCOUNT="$STORAGE_ACCOUNT"
export AZURE_STORAGE_KEY="$STORAGE_KEY"
export AZURE_STORAGE_CONTAINER="$STORAGE_CONTAINER"

# Virtual Machine
export VM_NAME="$VM_NAME"
export VM_ADMIN="$VM_ADMIN"
export VM_PUBLIC_IP="$VM_PUBLIC_IP"

# Application
export ADMIN_EMAIL="admin@example.com"

# Azure DevOps
export AZURE_VM_RESOURCE_GROUP="$RESOURCE_GROUP"
export AZURE_VM_NAME="$VM_NAME"
EOF

chmod +x $CONFIG_FILE

echo "✓ Configuration saved to: $CONFIG_FILE"
echo ""

# Display summary
echo "=========================================="
echo "DEPLOYMENT SUMMARY"
echo "=========================================="
echo ""
echo "Resource Group: $RESOURCE_GROUP"
echo "Region: $REGION (Southeast Asia - Singapore)"
echo ""
echo "MySQL (Local on VM):"
echo "  Host: $MYSQL_HOST"
echo "  Database: $MYSQL_DATABASE"
echo "  User: $MYSQL_ADMIN"
echo "  Password: $MYSQL_PASSWORD"
echo ""
echo "Redis (Local on VM):"
echo "  Host: $REDIS_HOST"
echo "  Port: 6379"
echo "  Password: ${REDIS_PASSWORD:0:20}..."
echo ""
echo "Storage Account:"
echo "  Name: $STORAGE_ACCOUNT"
echo "  Container: $STORAGE_CONTAINER"
echo "  Key: ${STORAGE_KEY:0:20}..."
echo ""
echo "Virtual Machine:"
echo "  Name: $VM_NAME"
echo "  Public IP: $VM_PUBLIC_IP"
echo "  Admin User: $VM_ADMIN"
echo "  SSH: ssh $VM_ADMIN@$VM_PUBLIC_IP"
echo ""
echo "=========================================="
echo "NEXT STEPS"
echo "=========================================="
echo ""
echo "1. SSH into the VM:"
echo "   ssh $VM_ADMIN@$VM_PUBLIC_IP"
echo ""
echo "2. Run the setup script on the VM"
echo ""
echo "3. Import the configuration:"
echo "   source azure-resources-config.sh"
echo ""
echo "4. Set up Azure DevOps with these credentials"
echo ""
echo "5. Deploy the application!"
echo ""
echo "Configuration file: $CONFIG_FILE"
echo "Keep this file secure - it contains credentials!"
echo ""
echo "=========================================="
echo "Cost Estimate (Approximate Monthly):"
echo "  - VM B2s (with MySQL + Redis): ~\$30-35"
echo "  - Storage (LRS): ~\$1-2"
echo "  Total: ~\$32-37/month"
echo ""
echo "Note: MySQL and Redis run locally on the VM"
echo "=========================================="

# Create a .env file for the application
ENV_FILE=".env"
cat > $ENV_FILE << EOF
# MySQL Configuration
MYSQL_HOST=$MYSQL_HOST
MYSQL_DATABASE=$MYSQL_DATABASE
MYSQL_USER=$MYSQL_ADMIN
MYSQL_PASSWORD=$MYSQL_PASSWORD

# Redis Configuration
REDIS_HOST=$REDIS_HOST
REDIS_PORT=6379
REDIS_PASSWORD=$REDIS_PASSWORD

# Azure Blob Storage
AZURE_STORAGE_ACCOUNT=$STORAGE_ACCOUNT
AZURE_STORAGE_KEY=$STORAGE_KEY
AZURE_STORAGE_CONTAINER=$STORAGE_CONTAINER

# Application Settings
ADMIN_EMAIL=admin@example.com
APP_ENV=production
YII_DEBUG=false
EOF

echo ""
echo "Environment file created: $ENV_FILE"
echo ""
echo "All resources created successfully! ✓"
