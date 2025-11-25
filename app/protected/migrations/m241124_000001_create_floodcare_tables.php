<?php

class m241124_000001_create_floodcare_tables extends CDbMigration
{
    public function up()
    {
        // Users table
        $this->createTable('users', array(
            'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
            'username' => 'VARCHAR(100) UNIQUE NOT NULL',
            'email' => 'VARCHAR(255) UNIQUE NOT NULL',
            'password_hash' => 'VARCHAR(255) NOT NULL',
            'role' => "ENUM('user','inspector','admin') NOT NULL DEFAULT 'user'",
            'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
        ), 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        // Reports table
        $this->createTable('reports', array(
            'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
            'user_id' => 'INT NOT NULL',
            'title' => 'VARCHAR(255)',
            'description' => 'LONGTEXT',
            'category' => "ENUM('housing','crop','livestock','fishing','infrastructure') NOT NULL",
            'location_lat' => 'DECIMAL(10, 8) NULL',
            'location_lng' => 'DECIMAL(11, 8) NULL',
            'address' => 'VARCHAR(255)',
            'status' => "ENUM('submitted','inspected','verified','completed') DEFAULT 'submitted'",
            'data_json' => 'LONGTEXT',
            'is_public' => 'TINYINT(1) DEFAULT 0',
            'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
            'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ), 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $this->createIndex('idx_user_id', 'reports', 'user_id');
        $this->createIndex('idx_status', 'reports', 'status');
        $this->createIndex('idx_category', 'reports', 'category');

        // Report versions table
        $this->createTable('report_versions', array(
            'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
            'report_id' => 'INT NOT NULL',
            'author_id' => 'INT NOT NULL',
            'data_json' => 'LONGTEXT',
            'note' => 'VARCHAR(255)',
            'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
        ), 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $this->createIndex('idx_report_id', 'report_versions', 'report_id');

        // Assets table
        $this->createTable('assets', array(
            'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
            'user_id' => 'INT NOT NULL',
            'report_id' => 'INT NULL',
            'filename' => 'VARCHAR(255)',
            'blob_path' => 'VARCHAR(500)',
            'mime' => 'VARCHAR(100)',
            'size' => 'INT',
            'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
        ), 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $this->createIndex('idx_report_id', 'assets', 'report_id');
        $this->createIndex('idx_user_id', 'assets', 'user_id');

        // Exports table
        $this->createTable('exports', array(
            'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
            'report_id' => 'INT NOT NULL',
            'user_id' => 'INT NULL',
            'type' => "ENUM('pdf','summary') DEFAULT 'pdf'",
            'blob_path' => 'VARCHAR(500)',
            'status' => "ENUM('queued','processing','ready','error') DEFAULT 'queued'",
            'error_message' => 'TEXT NULL',
            'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
            'completed_at' => 'TIMESTAMP NULL',
        ), 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $this->createIndex('idx_report_id', 'exports', 'report_id');
        $this->createIndex('idx_status', 'exports', 'status');

        // Insert default admin user
        $this->insert('users', array(
            'username' => 'admin',
            'email' => 'admin@floodcare.local',
            'password_hash' => password_hash('admin', PASSWORD_DEFAULT),
            'role' => 'admin',
        ));

        // Insert demo users
        $this->insert('users', array(
            'username' => 'demo',
            'email' => 'demo@floodcare.local',
            'password_hash' => password_hash('demo', PASSWORD_DEFAULT),
            'role' => 'user',
        ));

        $this->insert('users', array(
            'username' => 'inspector',
            'email' => 'inspector@floodcare.local',
            'password_hash' => password_hash('inspector', PASSWORD_DEFAULT),
            'role' => 'inspector',
        ));
    }

    public function down()
    {
        $this->dropTable('exports');
        $this->dropTable('assets');
        $this->dropTable('report_versions');
        $this->dropTable('reports');
        $this->dropTable('users');
    }
}
