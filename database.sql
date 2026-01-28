CREATE DATABASE whatsapp_scheduler;
USE whatsapp_scheduler;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    name VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    contact_id INT,
    phone_number VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    scheduled_time DATETIME NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (contact_id) REFERENCES contacts(id)
);



-- First drop the existing foreign key
ALTER TABLE messages DROP FOREIGN KEY messages_ibfk_2;

-- Then add new foreign key with ON DELETE SET NULL
ALTER TABLE messages 
ADD CONSTRAINT messages_ibfk_2 
FOREIGN KEY (contact_id) REFERENCES contacts(id) 
ON DELETE SET NULL;


-- Contact Groups Table
CREATE TABLE contact_groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Campaigns Table
CREATE TABLE campaigns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    status ENUM('active', 'paused', 'completed') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Campaign Messages Table
CREATE TABLE campaign_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT,
    message TEXT NOT NULL,
    scheduled_delay INT DEFAULT 0, -- hours after previous message
    status ENUM('pending', 'sent') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id)
);

-- Contact Group Relations
CREATE TABLE contact_group_relations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    contact_id INT,
    group_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contact_id) REFERENCES contacts(id),
    FOREIGN KEY (group_id) REFERENCES contact_groups(id)
);

-- Message Analytics Table
CREATE TABLE message_analytics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message_id INT,
    user_id INT,
    delivered_at DATETIME,
    read_at DATETIME,
    response_received BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (message_id) REFERENCES messages(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Add new columns to messages table
ALTER TABLE messages ADD COLUMN campaign_id INT NULL AFTER contact_id;
ALTER TABLE messages ADD COLUMN is_bulk BOOLEAN DEFAULT FALSE;
ALTER TABLE messages ADD COLUMN group_id INT NULL;

-- Add new columns to users table  
ALTER TABLE users ADD COLUMN timezone VARCHAR(50) DEFAULT 'Asia/Kolkata';
ALTER TABLE users ADD COLUMN company_name VARCHAR(100);
ALTER TABLE users ADD COLUMN phone VARCHAR(20);