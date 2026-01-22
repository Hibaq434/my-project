# 🌱 Eco Tracker

A comprehensive web-based platform for tracking and promoting eco-friendly habits, environmental challenges, and sustainable living practices. Eco Tracker gamifies environmental consciousness by rewarding users with eco points, achievements, and community engagement features.

## ✨ Features

### User Features
- **🏠 Dashboard**: Personalized dashboard with habit tracking, eco score, and progress charts
- **✅ Habit Tracking**: Create, track, and complete daily eco-friendly habits across multiple categories
- **🏆 Challenges**: Participate in individual, team, or community environmental challenges
- **📊 Progress Monitoring**: Visual analytics and charts for habit completion and environmental impact
- **🎯 Achievements**: Earn badges and rewards for reaching environmental milestones
- **👥 Community**: Share experiences, create posts, and engage with other eco-warriors
- **📈 Leaderboard**: Compete with others and track rankings based on eco points
- **👤 Profile Management**: Customize profiles with avatars and track personal statistics
- **💬 Support System**: Contact support and track submission responses

### Admin Features
- **📊 Admin Dashboard**: Comprehensive overview of platform statistics and user activity
- **👥 User Management**: Manage user accounts, roles, and permissions
- **🎯 Challenge Management**: Create, approve, and monitor environmental challenges
- **✅ Habit Management**: Oversee habit categories and user habit submissions
- **🏆 Achievement System**: Manage achievement criteria and rewards
- **✉️ Contact Management**: Handle user inquiries and support requests
- **🔔 Notifications**: System-wide notification management
- **⚙️ Settings**: Configure platform settings and preferences

## 🛠️ Tech Stack

- **Backend**: PHP 8.2+
- **Database**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Charts**: Chart.js
- **Email**: PHPMailer
- **Server**: Apache (XAMPP)

## 📋 Prerequisites

- PHP 8.2 or higher
- MySQL/MariaDB 10.4 or higher
- Apache server (XAMPP recommended)
- Composer (for dependency management)

## 🚀 Installation

### 1. Clone the Repository
```bash
git clone https://github.com/Hibaq434/eco-tracker.git
cd eco-tracker
```

### 2. Database Setup
1. Start your MySQL server (via XAMPP or standalone)
2. Create a new database named `eco_tracker`
3. Import the database schema:
```bash
mysql -u root -p eco_tracker < database/schema.sql
```

### 3. Configure Database Connection
Edit the database configuration file at [backend/config/db.php](backend/config/db.php):
```php
<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'eco_tracker');
define('DB_USER', 'root');
define('DB_PASS', '');
?>
```

### 4. Configure Email Settings
Update email configuration in [mails/config.php](mails/config.php):
```php
<?php
define('SMTP_HOST', 'your-smtp-host');
define('SMTP_USER', 'your-email@example.com');
define('SMTP_PASS', 'your-password');
define('SMTP_PORT', 587);
?>
```

### 5. Set Up File Permissions
Ensure proper permissions for upload directories:
```bash
chmod 755 public/assets/uploads/avatars
chmod 755 public/assets/uploads/proof
chmod 755 public/uploads/challenge_proofs
```

### 6. Start the Server
If using XAMPP:
- Place the project in `C:\xampp\htdocs\echo`
- Start Apache and MySQL from XAMPP Control Panel
- Access the application at `http://localhost/echo`

## 📁 Project Structure

```
eco-tracker/
├── admin/              # Admin panel pages and functionality
│   ├── api/           # Admin-specific API endpoints
│   └── includes/      # Admin header and footer templates
├── backend/           # Backend logic and APIs
│   ├── api/          # RESTful API endpoints
│   ├── auth/         # Authentication handlers
│   ├── config/       # Configuration files
│   └── utils/        # Utility functions and helpers
├── database/          # Database schema and migrations
├── landing/           # Landing page assets
├── mails/            # Email configuration and templates
│   └── templates/    # Email templates for various notifications
├── PHPMailer/        # PHPMailer library
├── public/           # Public-facing pages
│   ├── assets/      # CSS, JS, images, and uploads
│   └── includes/    # Shared header and footer templates
└── 404 page/         # Custom 404 error page
```

## 🎮 Usage

### For Users
1. **Register**: Create a new account at `/public/register.php`
2. **Login**: Access your account at `/public/login.php`
3. **Create Habits**: Navigate to the Habits page and start tracking eco-friendly habits
4. **Join Challenges**: Participate in environmental challenges and compete with others
5. **Track Progress**: View your dashboard for comprehensive statistics and charts
6. **Engage**: Share your achievements in the community section

### For Administrators
1. **Access Admin Panel**: Login with admin credentials and navigate to `/admin`
2. **Manage Users**: View and manage user accounts
3. **Create Challenges**: Design new environmental challenges for the community
4. **Review Submissions**: Approve or reject challenge proof submissions
5. **Monitor Activity**: Track platform-wide statistics and engagement

## 🎯 Key Features Explained

### Habit Tracking System
- **6 Categories**: Transportation, Energy, Water, Waste, Food, and Lifestyle
- **Daily Tracking**: Mark habits as complete each day
- **Streak System**: Build and maintain completion streaks
- **Eco Points**: Earn points for each completed habit

### Challenge System
- **Individual Challenges**: Personal goals for self-improvement
- **Team Challenges**: Collaborate with invited team members
- **Community Challenges**: Platform-wide challenges for all users
- **Proof Submission**: Upload images or videos as proof of completion
- **Admin Approval**: Challenge completions reviewed by administrators

### Achievement System
- Automatic achievement unlocking based on criteria
- Multiple achievement types: habits completed, streaks, posts, eco points
- Visual badges and point rewards

### Community Features
- Create posts to share achievements
- Like and comment on community posts
- Category-based post organization
- Admin announcements

## 🔐 Security Features

- Session-based authentication
- Password hashing with secure algorithms
- CSRF protection
- SQL injection prevention through prepared statements
- XSS protection
- Secure file upload validation

## 📧 Email Notifications

The platform sends automated emails for:
- Welcome messages for new users
- Password reset requests
- Habit creation confirmations
- Challenge join notifications
- Team challenge invitations
- Admin notifications

## 📊 Database Schema

Key tables:
- **users**: User accounts and profiles
- **habits**: User-created habits
- **habit_completions**: Daily habit tracking records
- **challenges**: Environmental challenges
- **challenge_participants**: User participation in challenges
- **achievements**: Achievement definitions
- **user_achievements**: User-earned achievements
- **community_posts**: Community content
- **contact_submissions**: Support inquiries

## 🤝 Contributing

Contributions are welcome! Please follow these steps:

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📝 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 👥 Authors

- Your Name - Initial work

## 🙏 Acknowledgments

- Chart.js for beautiful data visualizations
- PHPMailer for email functionality
- The open-source community for inspiration and support

## 📞 Support

For support, email support@ecotracker.com or create an issue in this repository.

## 🗺️ Roadmap

- [ ] Mobile application (iOS/Android)
- [ ] Social media integration
- [ ] API for third-party integrations
- [ ] Advanced analytics and reporting
- [ ] Multi-language support
- [ ] Carbon footprint calculator
- [ ] Rewards marketplace

## 📸 Screenshots

_Add screenshots of your application here_

---

Made with 💚 for a sustainable future
