# Báo Cáo Lũ Lụt - Flood Disaster Reporting System

[![PHP Version](https://img.shields.io/badge/PHP-8.2-blue.svg)](https://www.php.net/)
[![Yii Framework](https://img.shields.io/badge/Yii-1.1.29-green.svg)](https://www.yiiframework.com/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3.0-purple.svg)](https://getbootstrap.com/)

A modern, responsive flood disaster reporting and management system built with **Yii Framework 1** and **PHP 8.2**. This application demonstrates enterprise-level development practices, modern UI/UX design with Bootstrap 5, and full Vietnamese localization.

🔗 **Live Demo**: [https://fpt-test.tinhdang.com/app/](https://fpt-test.tinhdang.com/app/)

## 📋 Overview

**Báo Cáo Lũ Lụt** is a comprehensive disaster reporting system designed for Vietnamese communities to report and track flood-related incidents. The system enables citizens to:

- Report flood damage to residential, commercial, agricultural, and infrastructure properties
- Track report status through verification workflow (Draft → Submitted → In Review → Verified → Closed)
- View reports on interactive Google Maps with precise geolocation
- Browse historical disaster data by location and category
- Access public reports via RESTful API

This project showcases modern web development practices with **legacy framework migration** (Yii 1 running on PHP 8.2), demonstrating expertise in maintaining and upgrading existing systems while implementing new features.

## ✨ Key Features

### 📝 Disaster Reporting
- **Multi-category reporting**: Residential, Commercial, Infrastructure, Agriculture, Other
- **Interactive Google Maps**: Click-to-select location, draggable markers, current location detection
- **Rich text editor**: HTML-sanitized descriptions with XSS protection
- **Visibility control**: Public/private report toggle
- **Required validation**: Ensures all critical data is captured

### 🗺️ Geographic Features
- **Interactive map view** with clickable/draggable markers
- **Address geocoding** and reverse geocoding
- **Province-based categorization** (10 sample reports across Vietnam)
- **Nearby report discovery** using GPS coordinates

### 👥 User Management
- **Role-based access**: Admin, Inspector, Citizen roles
- **Secure authentication**: Bcrypt password hashing, cookie-based sessions
- **Ownership permissions**: Users can only edit their own reports

### 📊 System Dashboard
- **Real-time health monitoring**: MySQL, Redis, Azure Blob status
- **Recent reports feed**: Latest disaster submissions
- **Statistics overview**: Total reports, categories, status breakdown

### 🌐 RESTful API
- **JSON endpoints** for report listing and details
- **Nearby search** by coordinates
- **Public data access** with privacy respect
- **CORS-ready** for third-party integrations

### 🎨 Modern UI/UX
- **Responsive design**: Mobile-first approach, works on all devices
- **Bootstrap 5.3**: Latest component library
- **Bootstrap Icons**: 1000+ icons included
- **Smooth animations**: CSS transitions for better UX
- **Vietnamese localization**: 100% Vietnamese interface

## 🛠️ Technology Stack

### Backend
- **PHP 8.2** - Named arguments, enums, readonly properties, type declarations
- **Yii Framework 1.1.29** - MVC architecture, Active Record ORM, component-based
- **MySQL 8.0** - Relational database, InnoDB storage engine
- **Apache 2.4** - Web server with mod_rewrite for clean URLs

### Frontend
- **Bootstrap 5.3.0** - Responsive grid system, modern components
- **Bootstrap Icons 1.10.0** - SVG-based icons
- **Google Maps JavaScript API** - Interactive mapping
- **Vanilla JavaScript** - No jQuery dependency, modern ES6+

### Infrastructure
- **Azure Virtual Machine** - Ubuntu 22.04 LTS, Standard B2s
- **Let's Encrypt SSL** - Free HTTPS certificates
- **Cloudflare CDN** - DNS management and caching
- **Git** - Version control with Azure DevOps

### Optional Services
- **Redis** - Caching and session storage (configured)
- **Azure Blob Storage** - File upload storage (configured)

## 🏗️ Architecture

```
┌─────────────────────────────────────────────────────────┐
│                     User Browser                        │
│            (Bootstrap 5 + Google Maps JS)              │
└────────────────┬────────────────────────────────────────┘
                 │ HTTPS
┌────────────────▼────────────────────────────────────────┐
│              Cloudflare CDN                             │
│         (SSL, DNS, DDoS Protection)                     │
└────────────────┬────────────────────────────────────────┘
                 │
┌────────────────▼────────────────────────────────────────┐
│           Azure VM (Ubuntu 22.04)                       │
│   ┌─────────────────────────────────────────────────┐  │
│   │        Apache 2.4 + PHP-FPM 8.2                │  │
│   └──────────────┬──────────────────────────────────┘  │
│                  │                                       │
│   ┌──────────────▼──────────────────────────────────┐  │
│   │      Yii Framework 1.1.29 (MVC)                │  │
│   │  ┌────────────┬────────────┬─────────────┐     │  │
│   │  │Controllers │   Models   │    Views    │     │  │
│   │  └────────────┴────────────┴─────────────┘     │  │
│   └──────────────┬──────────────────────────────────┘  │
│                  │                                       │
│   ┌──────────────▼──────────────────────────────────┐  │
│   │           MySQL 8.0 Database                   │  │
│   │  (users, reports, assets, versions, exports)   │  │
│   └────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────┘
```

### MVC Structure
```
app/protected/
├── models/              # Active Record models
│   ├── Report.php       # Report model with geo-location
│   ├── User.php         # User authentication
│   ├── Asset.php        # File attachments
│   ├── ReportVersion.php # Version history
│   └── Export.php       # PDF export queue
├── controllers/         # Request handlers
│   ├── ReportController.php  # CRUD operations
│   ├── SiteController.php    # Home, login, system status
│   └── ApiController.php     # RESTful JSON API
├── views/               # HTML templates
│   ├── layouts/main.php      # Master template
│   ├── report/              # Report views
│   └── site/                # Site views
└── config/              # Configuration
    └── main.php         # App config, DB, components
```

## 📦 Installation

### Prerequisites
- PHP 8.2+ with extensions: pdo_mysql, mbstring, gd, curl, json
- MySQL 8.0+
- Apache 2.4+ with mod_rewrite
- Git

### Quick Start

1. **Clone Repository**
```bash
git clone <repository-url>
cd fpt_yii
```

2. **Create Database**
```sql
CREATE DATABASE floodcare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'floodcare_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON floodcare.* TO 'floodcare_user'@'localhost';
FLUSH PRIVILEGES;
```

3. **Import Database Schema**
```bash
mysql -u root -p floodcare < database/schema.sql
```

4. **Configure Application**

Edit `app/protected/config/main.php`:
```php
'db' => array(
    'connectionString' => 'mysql:host=localhost;dbname=floodcare',
    'username' => 'floodcare_user',
    'password' => 'secure_password',
    'charset' => 'utf8mb4',
),
```

5. **Set Permissions**
```bash
chmod -R 755 app/
chmod -R 777 app/protected/runtime
chmod -R 777 app/assets
```

6. **Configure Apache Virtual Host**
```apache
<VirtualHost *:80>
    ServerName localhost
    DocumentRoot /path/to/fpt_yii
    
    <Directory /path/to/fpt_yii/app>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

7. **Access Application**
```
http://localhost/app/
```

### Default Credentials
- **Admin**: `admin` / `admin`
- **Demo User**: `demo` / `demo`

⚠️ **Change these immediately in production!**

## 📖 Usage Guide

### Creating a Report

1. Click **"Tạo báo cáo"** (Create Report)
2. Select damage category from dropdown
3. Enter title and description
4. Click on map to set location (or use "Vị trí hiện tại" for current location)
5. Drag marker to fine-tune position
6. Fill in address details
7. Choose visibility (public/private)
8. Submit

### Admin Functions

- **Change status**: Draft → Submitted → In Review → Verified/Rejected → Closed
- **Edit any report**: Admin can modify all reports
- **Delete reports**: Remove inappropriate submissions
- **View statistics**: System dashboard with metrics

### API Usage

**List Public Reports:**
```bash
curl https://fpt-test.tinhdang.com/app/index.php?r=api/reports
```

**Get Report Details:**
```bash
curl https://fpt-test.tinhdang.com/app/index.php?r=api/report&id=14
```

**Find Nearby Reports:**
```bash
curl "https://fpt-test.tinhdang.com/app/index.php?r=api/nearby&lat=10.7769&lng=106.7009&radius=100"
```

## 🗄️ Database Schema

### Core Tables

**reports** - Main disaster reports
- `id`, `user_id`, `category`, `status`, `title`, `description`
- `address`, `latitude`, `longitude`
- `data_json` (additional structured data)
- `is_public`, `created_at`, `updated_at`

**users** - User accounts
- `id`, `username`, `password` (bcrypt), `email`, `full_name`
- `role` (admin, inspector, citizen)
- `created_at`, `updated_at`

**report_versions** - Change history
- `id`, `report_id`, `version_number`, `changed_by`
- `change_summary`, `snapshot_data` (JSON)
- `created_at`

**assets** - File uploads (images, videos, PDFs)
- `id`, `report_id`, `user_id`, `file_name`, `file_type`
- `file_size`, `blob_path`, `created_at`

**exports** - PDF export queue
- `id`, `report_id`, `format`, `status`, `requested_by`
- `blob_path`, `error_message`, `created_at`, `completed_at`

## 🚀 Deployment

### Production Checklist

- [x] Change default passwords
- [x] Enable HTTPS with Let's Encrypt
- [x] Set `YII_DEBUG = false`
- [x] Configure error logging to files
- [x] Set up database backups (daily at 2 AM)
- [x] Enable firewall (UFW: ports 80, 443, 22 only)
- [x] Configure Cloudflare CDN
- [x] Set proper file permissions (755/777)
- [x] Remove development tools

### Current Deployment

**Server**: Azure VM Standard_B2s (Ubuntu 22.04 LTS)  
**Domain**: fpt-test.tinhdang.com  
**SSL**: Let's Encrypt (auto-renewal)  
**CDN**: Cloudflare  
**Monitoring**: Apache logs + application logs

### Manual Deployment
```bash
# On server
cd /var/www/html
sudo git pull origin main
sudo chown -R www-data:www-data app/
sudo chmod -R 755 app/
sudo chmod -R 777 app/protected/runtime
sudo systemctl restart apache2
```

### Automated CI/CD

See [AZURE_DEVOPS_DEPLOYMENT.md](AZURE_DEVOPS_DEPLOYMENT.md) for complete Azure Pipelines setup with:
- Automatic build on push
- PHP syntax validation
- Artifact packaging
- SSH deployment to VM
- Health checks
- Automatic rollback on failure

## 🔒 Security Features

### Implemented Protections

1. **SQL Injection Prevention**
   - Parameterized queries via Yii Active Record
   - Input validation on all forms

2. **XSS Protection**
   - CHtmlPurifier for user-generated content
   - HTML encoding on output
   - Content Security Policy headers

3. **CSRF Protection**
   - Token validation on all forms
   - Enabled by default in Yii

4. **Authentication Security**
   - Bcrypt password hashing (cost factor 10)
   - Secure session management
   - Cookie-based "remember me" with encryption

5. **Authorization**
   - Role-based access control (RBAC)
   - Ownership checks on resources
   - Protected routes for admin functions

6. **Data Validation**
   - Server-side validation rules
   - Type checking and sanitization
   - Required field enforcement

7. **HTTPS Enforcement**
   - SSL/TLS certificates
   - Secure cookie flag
   - HSTS headers

## 🧪 Development

### Code Standards
- PSR-12 compliant
- Yii 1 best practices
- PHPDoc for all methods
- Meaningful variable names
- Small, focused functions

### Local Development
```bash
# Enable debug mode
# In app/index.php:
defined('YII_DEBUG') or define('YII_DEBUG', true);
defined('YII_TRACE_LEVEL') or define('YII_TRACE_LEVEL', 3);

# Check error logs
tail -f app/protected/runtime/application.log

# Clear cache
rm -rf app/protected/runtime/cache/*
rm -rf app/assets/*
```

### Adding Features
1. Create model in `protected/models/`
2. Create controller in `protected/controllers/`
3. Create views in `protected/views/[controller]/`
4. Update routes if needed
5. Add validation rules in model
6. Test functionality
7. Commit and push

## 📊 Sample Data

The system includes **10 realistic disaster reports** from various Vietnamese provinces:

1. **Đắk Lắk** - Severe flooding, thousands isolated
2. **Tây Ninh** - Dam discharge causes flooding
3. **Quảng Bình** - Typhoon #5 damage
4. **Lào Cai** - Landslide destroys 15 houses
5. **Nghệ An** - Flooding damages livestock
6. **Hà Tĩnh** - Heavy rainfall damage
7. **Quảng Nam** - Fishermen lose equipment to storm
8. **Lai Châu** - Serious landslide
9. **Cần Thơ** - Mekong Delta flooding
10. **Yên Bái** - Hail and tornado damage

All reports include:
- Realistic GPS coordinates
- Vietnamese descriptions
- Appropriate categories
- Various status levels

## 📞 Project Context

### Purpose
Portfolio demonstration project showcasing expertise for **Senior PHP Developer (Yii 1, PHP 8.2)** position at **FPT Software**.

### Skills Demonstrated
- ✅ Legacy PHP framework maintenance (Yii 1)
- ✅ Modern PHP 8.2 features and migration
- ✅ Database design and optimization
- ✅ RESTful API development
- ✅ Responsive UI/UX with Bootstrap 5
- ✅ Google Maps API integration
- ✅ Security best practices
- ✅ Azure cloud deployment
- ✅ CI/CD pipeline setup (Azure DevOps)
- ✅ Git version control
- ✅ Vietnamese localization
- ✅ Full-stack development

## 👨‍💻 Author

**Tinh Dang**

Developed as a demonstration of technical expertise in:
- PHP 8.2 development
- Yii Framework 1 mastery
- Modern web application architecture
- Cloud deployment (Azure)
- DevOps practices

## 📄 License

MIT License - This is a portfolio/demonstration project.

## 🙏 Acknowledgments

- **Yii Framework Team** - Excellent MVC framework
- **Bootstrap Team** - Beautiful, responsive components
- **Google Maps Platform** - Powerful mapping APIs
- **FPT Software** - Opportunity to demonstrate skills
- **Vietnamese Community** - Inspiration for disaster reporting needs

---

**Built with ❤️ in Vietnam | © 2025 Tinh Dang | Portfolio Project for FPT Software**
