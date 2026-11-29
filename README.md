# Wasla (وصلة)

A school–parent communication platform. Instead of 10+ WhatsApp groups, parents get homework, exams, announcements, files and teacher chat in one place, organized per student.

> Status: working MVP running locally. Not deployed yet.

## The problem

A parent with more than one child can end up in many school WhatsApp groups. Homework and exam dates get buried between messages, and often only one parent sees them.

## Features

**Parents**
- One account for all their children
- Father and mother each have their own login and see the same updates
- A page per child with tabs: homework, exams, announcements, files and teachers
- Notifications with an unread counter (new homework, exams, announcements, files and messages)
- "Seen" button on urgent announcements, so the school knows who has read them
- Private chat with teachers and the school about a specific student
- Download files shared by teachers
- A short welcome guide on first login

**Teachers**
- Publish announcements, homework and exams
- Upload files for their classes
- See which parents have read each urgent announcement, and who hasn't yet
- Can only publish to the classes and subjects assigned to them (enforced on the server)
- Chat with the parents of their students

**Admin**
- Manage classes, subjects, teachers, parents and students
- Link students to their guardians
- Assign teachers to classes and subjects
- Reset user passwords

All pages are responsive and work on phones.

## Tech stack

| Layer | Technology |
|---|---|
| Frontend | React, React Router, Vite |
| Backend | PHP (OOP, MVC-style, PDO), REST API |
| Database | MySQL / MariaDB |
| Auth | JWT, bcrypt password hashing, role-based access |

## Screenshots

![Parent home](docs/screenshots/parent-home.png)
![Teacher form](docs/screenshots/teacher-form.png)
![Admin: teaching assignments](docs/screenshots/admin-teaching.png)
![Chat](docs/screenshots/chat.png)

## Getting started

Requirements: PHP 8+, MySQL or MariaDB, Composer, Node.js 18+ (XAMPP works well on Windows).

1. **Get the code** into your web root (for XAMPP: `C:\xampp\htdocs\wasla`)

   ```bash
   git clone https://github.com/mead20044-ctrl/wasla.git
   cd wasla
   composer install
   ```

2. **Configure the environment**

   ```bash
   cp .env.example .env
   ```

   Generate a secret and put it in `.env` as `JWT_SECRET`:

   ```bash
   php -r "echo bin2hex(random_bytes(32));"
   ```

3. **Create the database** and import the schema

   ```sql
   CREATE DATABASE wasla CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

   Then import `database/schema.sql` (phpMyAdmin > Import, or `mysql -u root wasla < database/schema.sql`).

4. **Optional: load demo data**

   ```bash
   php database/seed.php
   ```

5. **Run the frontend**

   ```bash
   cd frontend
   npm install
   npm run dev
   ```

   Open http://localhost:5173 (the dev server proxies `/api` to `http://localhost/wasla/api`).

## Demo accounts

Created by `php database/seed.php`. Password for all: `Demo12345`

| Email | Role |
|---|---|
| admin@example.com | Admin |
| teacher@example.com | Teacher |
| father@example.com | Parent |
| mother@example.com | Parent |

For local development only. Never use these on a real deployment.

## Project structure

```
api/          REST endpoints (one file per resource)
models/       Database access (PDO, prepared statements)
middleware/   Token verification and permission checks
config/       Environment loading and database connection
database/     schema.sql and the demo seed script
frontend/     React app (pages, components, API helper)
```

## Security notes

- Passwords are hashed with bcrypt
- All queries use prepared statements
- Every request is authenticated with a JWT and checked against the user's role
- Cross-school and cross-class access is checked on the server, not only in the UI
- File uploads: extension whitelist, real content-type check, random stored names, and the uploads folder is blocked from direct access (downloads go through a permission-checked endpoint)
- Secrets live in `.env`, which is not committed

Known limitations: no rate limiting, tokens are kept in `localStorage`, tokens stay valid until they expire even after a password change, notifications are polled every 20 seconds (no push yet), and there are no automated tests yet.

## Roadmap

- Hosted demo with demo logins
- Rate limiting on login
- Push notifications and a mobile app
- Automated tests

## Author

Built by Mead Alali.