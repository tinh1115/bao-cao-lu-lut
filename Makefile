.PHONY: help install setup deploy status logs clean test

# Variables
PHP := php
DEPLOY_SCRIPT := deployment/scripts/deploy.sh
APP_DIR := app/protected

help: ## Show this help message
	@echo 'Usage: make [target]'
	@echo ''
	@echo 'Available targets:'
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  %-20s %s\n", $$1, $$2}'

install: ## Install dependencies
	@echo "Installing dependencies..."
	composer install --no-dev --optimize-autoloader
	@echo "Setting up directories..."
	mkdir -p $(APP_DIR)/runtime
	mkdir -p app/assets
	chmod -R 777 $(APP_DIR)/runtime
	chmod -R 777 app/assets
	@echo "Done!"

setup: ## Setup development environment
	@echo "Setting up development environment..."
	composer install
	mkdir -p $(APP_DIR)/runtime
	mkdir -p app/assets
	chmod -R 777 $(APP_DIR)/runtime
	chmod -R 777 app/assets
	@echo "Done! Copy .env.example to .env and configure your settings."

deploy: ## Deploy application (run on server)
	@echo "Deploying application..."
	chmod +x $(DEPLOY_SCRIPT)
	sudo bash $(DEPLOY_SCRIPT)

status: ## Check service status
	@echo "=== Service Status ==="
	@echo "\n[Apache]"
	@sudo systemctl status apache2 --no-pager | head -n 10
	@echo "\n[PHP-FPM]"
	@sudo systemctl status php8.2-fpm --no-pager | head -n 10
	@echo "\n[Supervisor]"
	@sudo supervisorctl status

logs: ## Tail all logs
	@echo "Tailing logs (Ctrl+C to exit)..."
	@sudo tail -f /var/log/apache2/yii-app-error.log \
		/var/log/php-fpm/www-error.log \
		/var/log/supervisor/*.log

apache-logs: ## Tail Apache logs
	@sudo tail -f /var/log/apache2/yii-app-error.log /var/log/apache2/yii-app-access.log

php-logs: ## Tail PHP-FPM logs
	@sudo tail -f /var/log/php-fpm/www-error.log /var/log/php-fpm/php-error.log

app-logs: ## Tail application logs
	@tail -f $(APP_DIR)/runtime/application.log

supervisor-logs: ## Tail supervisor logs
	@sudo tail -f /var/log/supervisor/*.log

clean: ## Clean cache and temporary files
	@echo "Cleaning cache and temporary files..."
	rm -rf $(APP_DIR)/runtime/*
	rm -rf app/assets/*
	$(PHP) $(APP_DIR)/yiic.php cache clear
	@echo "Done!"

cache-clear: ## Clear application cache
	$(PHP) $(APP_DIR)/yiic.php cache clear

cache-warm: ## Warm up cache
	$(PHP) $(APP_DIR)/yiic.php cache warm

test: ## Run tests
	@echo "Running tests..."
	cd $(APP_DIR)/tests && $(PHP) ../../../vendor/bin/phpunit

restart: ## Restart all services
	@echo "Restarting services..."
	sudo systemctl restart php8.2-fpm
	sudo systemctl restart apache2
	sudo supervisorctl restart all
	@echo "Done!"

restart-apache: ## Restart Apache
	sudo systemctl restart apache2

restart-php: ## Restart PHP-FPM
	sudo systemctl restart php8.2-fpm

restart-supervisor: ## Restart Supervisor workers
	sudo supervisorctl restart all

backup-db: ## Backup database
	@echo "Backing up database..."
	bash deployment/scripts/backup-database.sh

health: ## Check application health
	@curl -s http://localhost/site/health | $(PHP) -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT);'

permissions: ## Fix file permissions
	@echo "Fixing permissions..."
	sudo chown -R www-data:www-data .
	sudo chmod -R 755 .
	sudo chmod -R 777 $(APP_DIR)/runtime
	sudo chmod -R 777 app/assets
	@echo "Done!"

console: ## Access Yii console
	$(PHP) $(APP_DIR)/yiic.php
