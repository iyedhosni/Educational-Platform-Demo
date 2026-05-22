# Educational Platform Demo

A comprehensive, open-source educational platform built with PHP and MySQL, featuring a Reddit-style forum, student/teacher portals, and an advanced administration dashboard.

## 🌟 Features

### 👨‍🎓 Student Portal
- **Course Library:** Browse and access educational packs, chapters, and lessons.
- **Progress Tracking:** Monitor learning progress across different subjects.
- **Live Sessions:** Join live streaming sessions via YouTube integration.
- **Revision Tools:** Integrated Pomodoro timer and aesthetic study backgrounds.
- **PWA Support:** Installable as a Progressive Web App for mobile and desktop.

### 👩‍🏫 Teacher Portal
- **Subject Management:** View assigned subjects and student statistics.
- **Lesson Tracking:** Monitor recent lesson additions and upcoming live sessions.
- **Student Engagement:** Track student progress within assigned courses.

### 🛡️ Admin Dashboard
- **User Management:** Detailed control over students, teachers, and managers.
- **Content Management:** Full CRUD for levels, subjects, chapters, and lessons.
- **Pack System:** Create and manage educational packages and activation codes.
- **Forum Moderation:** Approve/reject posts and manage community reports.
- **Settings:** Global platform configuration (branding, colors, registration).

### 💬 Reddit-style Forum (ForumBeta)
- **Nested Replies:** Deeply threaded conversations for better discussion.
- **Upvoting System:** Karma-based content ranking.
- **Media Support:** Image uploads for posts and replies.
- **Follow System:** Follow users to see their latest contributions.
- **Anonymous Chat:** Real-time chat for quick interactions.

## 🚀 Tech Stack

- **Backend:** PHP 7.4+
- **Database:** MySQL 5.7+ / MariaDB
- **Frontend:** HTML5, CSS3, Vanilla JavaScript, React (for modern components)
- **Animation:** GSAP, Three.js, OGL
- **Styling:** Custom CSS with modern design principles

## 🛠️ Installation

1. **Clone the repository:**
   ```bash
   git clone https://github.com/your-username/educational-platform.git
   cd educational-platform
   ```

2. **Database Setup:**
   - Create a new MySQL database (e.g., `educational_platform`).
   - Import the `schema.sql` (or `database.sql`) file into your database.
   ```bash
   mysql -u your_user -p educational_platform < schema.sql
   ```

3. **Configuration:**
   - Open `config/config.php` and update the database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'educational_platform');
   define('DB_USER', 'your_user');
   define('DB_PASS', 'your_password');
   ```
   - Update `SITE_URL` to match your local development environment.

4. **Web Server:**
   - Point your web server (Apache/Nginx) to the project root.
   - Ensure `mod_rewrite` is enabled if using Apache (see `.htaccess`).

## 🔑 Default Credentials

- **Admin:**
  - Username: `admin`
  - Password: `admin123`

## 📁 Project Structure

- `/admin`: Administration dashboard and API.
- `/student`: Student portal and dashboard.
- `/teacher`: Teacher dashboard.
- `/ForumBeta`: Complete forum system.
- `/config`: Configuration and database connection.
- `/includes`: Core functions and reusable components.
- `/assets`: CSS, JS, and image assets.
- `/uploads`: User-uploaded content (PDFs, images).

## 📄 License

This project is open-source and available under the [MIT License](LICENSE).

---
*Developed for demo purposes by Educational Platform Team.*
