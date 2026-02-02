# 📅 WhatsApp Scheduler

<div align="center">

![WhatsApp Scheduler Banner](https://via.placeholder.com/1200x600/25D366/ffffff?text=WhatsApp+Scheduler+Pro)

*A comprehensive PHP-based web application for scheduling and managing WhatsApp messages with advanced features like bulk messaging, campaigns, and analytics.*

[![PHP Version](https://img.shields.io/badge/PHP-8.0+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3+-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Responsive](https://img.shields.io/badge/Responsive-Design-25D366?style=for-the-badge&logo=web&logoColor=white)](https://developer.mozilla.org)
[![License](https://img.shields.io/badge/License-MIT-blue?style=for-the-badge)](LICENSE)

**Developer:** 👨‍💻 [Lalit Patil](https://github.com/LalitPatil05)  
**Project Status:** 🟢 Active Development  
**Version:** 2.0  

</div>

---

## 🎯 Overview

**WhatsApp Scheduler** is a feature-rich PHP-based web application designed to streamline WhatsApp communication through intelligent scheduling and automation. Whether you're managing personal reminders or running marketing campaigns, this application provides a comprehensive solution for message scheduling, contact management, and communication analytics.

### Key Highlights
- 📱 **Smart Scheduling** - Schedule messages with precision down to the minute
- 📊 **Advanced Analytics** - Track message performance and engagement
- 🎯 **Campaign Management** - Launch and monitor targeted message campaigns
- 👥 **Bulk Messaging** - Send personalized messages to multiple contacts simultaneously
- 🔐 **Secure Authentication** - User registration and login system
- 📱 **Responsive Design** - Seamless experience across all devices

This project showcases professional **full-stack development skills** with robust backend architecture, database management, and modern UI/UX design principles.

---

## ✨ Features

### 🎯 Core Features
- 📅 **Message Scheduling**
  - Schedule messages for specific date and time
  - Time zone support (Asia/Kolkata)
  - Countdown timers for upcoming messages
  - Edit or delete scheduled messages

- 👥 **Contact Management**
  - Add, edit, and delete contacts
  - Import contacts from CSV
  - Organize contacts into groups
  - Contact search and filtering

- 💬 **Message Composition**
  - Rich text message editor
  - Character counter
  - Message preview
  - Quick WhatsApp link generation

### 🚀 Advanced Features
- 📤 **Bulk Messaging**
  - Send messages to multiple contacts at once
  - Group selection support
  - Personalized message templates with variables
  - Schedule bulk sends

- 🎯 **Campaign Management**
  - Create and launch marketing campaigns
  - Target specific contact groups
  - Campaign performance tracking
  - Scheduled campaign launches

- 📊 **Analytics Dashboard**
  - Message delivery statistics
  - Contact engagement metrics
  - Campaign performance reports
  - Visual charts and graphs

- 📝 **Message Templates**
  - Save frequently used messages
  - Template categories
  - Quick template insertion
  - Template variables support

- ⚙️ **Admin Settings**
  - User profile management
  - Application configuration
  - Database management
  - System preferences

### 📜 Additional Features
- 🕐 **Message History** - Complete log of all messages
- 🔍 **Search & Filter** - Find messages and contacts quickly
- 🔄 **Auto-refresh** - Real-time updates on dashboard
- 📱 **Mobile-Optimized** - Perfect experience on smartphones
- 🔒 **Session Management** - Secure user sessions
- 🎨 **Modern UI** - Clean, intuitive interface with Bootstrap 5

---

## 🧠 Tech Stack

| Category | Technology |
|-----------|-------------|
| **Frontend** | HTML5, CSS3, Bootstrap 5.3, JavaScript (ES6+) |
| **Backend** | PHP 8.0+ (PDO, Sessions) |
| **Database** | MySQL 5.7+ / MariaDB |
| **Server** | Apache 2.4+ |
| **Development Environment** | XAMPP / WAMP / Local Server |
| **Version Control** | Git & GitHub |
| **Icons** | Font Awesome 6.0 |
| **Hosting** | Compatible with shared hosting (InfinityFree, 000webhost, etc.) |

### Architecture
- **MVC Pattern** - Organized code structure
- **PDO** - Prepared statements for SQL injection prevention
- **Session-based Authentication** - Secure user management
- **Responsive Design** - Mobile-first approach

---

## 🧩 Project Structure

```bash
whatsapp-scheduler/
├── admin/                      # Admin panel and settings
│   ├── settings.php           # Application settings
│   └── user-management.php    # User administration
├── analytics/                  # Analytics and reporting
│   ├── index.php              # Analytics dashboard
│   └── reports.php            # Detailed reports
├── assets/                     # Static resources
│   ├── css/                   # Custom stylesheets
│   ├── js/                    # JavaScript files
│   └── images/                # Image assets
├── bulk/                       # Bulk messaging module
│   ├── compose.php            # Bulk message composition
│   └── history.php            # Bulk message history
├── campaigns/                  # Campaign management
│   ├── index.php              # Campaign dashboard
│   ├── create.php             # Create new campaign
│   └── launch.php             # Launch campaign
├── config/                     # Configuration files
│   └── database.php           # Database connection
├── groups/                     # Contact groups management
│   ├── index.php              # Groups listing
│   └── manage.php             # Create/edit groups
├── database.sql                # Database schema
├── index.php                   # Landing page / Dashboard
├── login.php                   # User login
├── register.php                # New user registration
├── logout.php                  # Logout handler
├── dashboard.php               # Main dashboard
├── contacts.php                # Contact list view
├── contact.php                 # Contact form / Contact page
├── compose.php                 # Single message composition
├── schedule.php                # Scheduled messages view
├── history.php                 # Message history log
├── templates.php               # Message templates
├── header.php                  # Common header include
├── footer.php                  # Common footer include
└── README.md                   # Project documentation
```

---

## ⚙️ Installation & Setup

Follow these steps to set up and run the **WhatsApp Scheduler** on your local machine.

### 📋 Prerequisites

Before you begin, ensure you have the following installed:

- **PHP 8.0 or higher** ([Download PHP](https://www.php.net/downloads))
- **MySQL 5.7+ or MariaDB** (Included with XAMPP/WAMP)
- **Apache Server** (Included with XAMPP/WAMP)
- **Git** (Optional - for cloning) ([Download Git](https://git-scm.com/))
- **XAMPP/WAMP/MAMP** (Recommended for local development) ([Download XAMPP](https://www.apachefriends.org/))

### 🚀 Step-by-Step Installation

#### 1️⃣ Clone the Repository

```bash
git clone https://github.com/LalitPatil05/whatsapp-scheduler.git
cd whatsapp-scheduler
```

Or download the ZIP file and extract it to your web server directory.

#### 2️⃣ Move to Web Server Directory

For XAMPP:
```bash
# Windows
move whatsapp-scheduler C:\xampp\htdocs\

# Linux/Mac
mv whatsapp-scheduler /opt/lampp/htdocs/
```

For WAMP:
```bash
move whatsapp-scheduler C:\wamp64\www\
```

#### 3️⃣ Configure Database Connection

1. Open `config/database.php`
2. Update the database credentials:

```php
$host = 'localhost';  
$port = '3306';       // Default MySQL port (3307 for some XAMPP installations)
$username = 'root';   // Your MySQL username
$password = '';       // Your MySQL password (empty for XAMPP default)
$dbname = 'whatsapp_scheduler';
```

#### 4️⃣ Create Database

The application will automatically create the database if it doesn't exist. Alternatively, you can manually create it:

1. Open phpMyAdmin (`http://localhost/phpmyadmin`)
2. Create a new database named `whatsapp_scheduler`
3. Import the `database.sql` file:
   - Click on the database
   - Go to "Import" tab
   - Select `database.sql` file
   - Click "Go"

#### 5️⃣ Start the Server

1. Start Apache and MySQL from XAMPP/WAMP Control Panel
2. Verify services are running (Apache on port 80, MySQL on port 3306)

#### 6️⃣ Access the Application

Open your browser and navigate to:
```
http://localhost/whatsapp-scheduler/
```

#### 7���⃣ Create an Account

1. Click on "Register" or navigate to `http://localhost/whatsapp-scheduler/register.php`
2. Fill in your details:
   - Name
   - Email
   - Password
3. Click "Register"
4. Login with your credentials

---

## 🎮 Usage Guide

### Scheduling a Message

1. **Login** to your account
2. Navigate to **Compose Message**
3. Select a contact or enter phone number
4. Type your message
5. Select date and time
6. Click **Schedule Message**

### Bulk Messaging

1. Go to **Bulk Message** section
2. Select multiple contacts or groups
3. Compose your message (use variables for personalization)
4. Choose immediate send or schedule for later
5. Click **Send Bulk Message**

### Creating a Campaign

1. Navigate to **Campaigns**
2. Click **Create New Campaign**
3. Set campaign name and description
4. Select target audience (groups/contacts)
5. Compose campaign message
6. Set launch time
7. Click **Launch Campaign**

### Managing Contacts

1. Go to **Contacts** page
2. Click **Add Contact** to add new contact
3. Fill in contact details (Name, Phone, Email, Groups)
4. Save contact
5. Use search/filter to find contacts

### Viewing Analytics

1. Navigate to **Analytics** dashboard
2. View message statistics:
   - Total messages sent
   - Pending messages
   - Success rate
   - Contact engagement
3. Filter by date range
4. Export reports

---


---

## 🔮 Roadmap & Future Enhancements

### Version 3.0 (Planned)

- [ ] 🌐 **WhatsApp Cloud API Integration**
  - Real-time message delivery
  - Delivery status tracking
  - Read receipts

- [ ] 🤖 **Automation & CRON Jobs**
  - Automatic background message dispatch
  - Scheduled campaign execution
  - Automatic retry for failed messages

- [ ] 📊 **Enhanced Analytics**
  - Advanced engagement metrics
  - Conversion tracking
  - A/B testing for campaigns

- [ ] 📱 **Mobile App (PWA)**
  - Progressive Web App support
  - Offline functionality
  - Push notifications

- [ ] 👨‍💼 **Multi-User System**
  - Admin panel with user roles
  - Team collaboration features
  - Permission management

- [ ] 🎨 **UI/UX Improvements**
  - Dark mode
  - Custom themes
  - Drag-and-drop interface

- [ ] 🔌 **API Development**
  - RESTful API for third-party integration
  - Webhook support
  - API documentation

- [ ] 📎 **Attachments Support**
  - Send images
  - Send documents
  - Media library management

---


---

## 🤝 Contributing

Contributions are what make the open-source community such an amazing place to learn, inspire, and create. Any contributions you make are **greatly appreciated**.

### How to Contribute

1. **Fork** the Project
2. Create your Feature Branch (`git checkout -b feature/AmazingFeature`)
3. Commit your Changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the Branch (`git push origin feature/AmazingFeature`)
5. Open a **Pull Request**

### Contribution Guidelines

- Follow PSR-12 coding standards for PHP
- Write clear commit messages
- Add comments for complex logic
- Test your changes thoroughly
- Update documentation if needed

---

## 📄 License

This project is licensed under the **MIT License** - see the [LICENSE](LICENSE) file for details.

You are free to:
- ✅ Use commercially
- ✅ Modify
- ✅ Distribute
- ✅ Private use

**Attribution is appreciated but not required.**

---

## 👨‍💻 About the Developer

<div align="center">

### **Lalit Patil**

*Full-Stack Web Developer | PHP Specialist | Open Source Enthusiast*

🚀 Passionate about creating functional, secure, and scalable web applications that solve real-world problems.

[![GitHub](https://img.shields.io/badge/GitHub-LalitPatil05-181717?style=for-the-badge&logo=github)](https://github.com/LalitPatil05)
[![Email](https://img.shields.io/badge/Email-lalitpatil4636%40gmail.com-D14836?style=for-the-badge&logo=gmail&logoColor=white)](mailto:lalitpatil4636@gmail.com)
[![Portfolio](https://img.shields.io/badge/Portfolio-Visit-25D366?style=for-the-badge&logo=google-chrome&logoColor=white)](https://lalitportfolio.kesug.com)

</div>

---

## 🌟 Show Your Support

If you find this project useful, please consider:

- ⭐ **Starring** the repository
- 🍴 **Forking** for your own use
- 📢 **Sharing** with others
- 🐛 **Reporting bugs** or suggesting features
- 💝 **Contributing** to the codebase

---

## 📊 Project Stats

![GitHub stars](https://img.shields.io/github/stars/LalitPatil05/whatsapp-scheduler?style=social)
![GitHub forks](https://img.shields.io/github/forks/LalitPatil05/whatsapp-scheduler?style=social)
![GitHub watchers](https://img.shields.io/github/watchers/LalitPatil05/whatsapp-scheduler?style=social)

---

## 🙏 Acknowledgments

- [Bootstrap](https://getbootstrap.com/) - UI Framework
- [Font Awesome](https://fontawesome.com/) - Icons
- [PHP](https://www.php.net/) - Backend Language
- [MySQL](https://www.mysql.com/) - Database
- [WhatsApp](https://www.whatsapp.com/) - Inspiration

---

<div align="center">

**Made with ❤️ by [Lalit Patil](https://github.com/LalitPatil05)**

*Last Updated: February 2026*

</div>
