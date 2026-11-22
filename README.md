\# Wasla (وصلة)



A school–parent communication platform. Instead of 10+ WhatsApp groups, parents get homework, exams, announcements and teacher chat in one place, organized per student.



> Status: working MVP running locally. Not deployed yet.



\## The problem



A parent with more than one child can end up in many school WhatsApp groups. Homework and exam dates get buried between messages, and often only one parent sees them.



\## Features



\*\*Parents\*\*

\- One account for all their children

\- Father and mother each have their own login and see the same updates

\- Homework, exams and announcements per child

\- Notifications with an unread counter

\- Private chat with teachers and the school about a specific student



\*\*Teachers\*\*

\- Publish announcements, homework and exams

\- Can only publish to the classes and subjects assigned to them (enforced on the server)

\- Chat with the parents of their students



\*\*Admin\*\*

\- Manage classes, subjects, teachers, parents and students

\- Link students to their guardians

\- Assign teachers to classes and subjects

\- Reset user passwords



\## Tech stack



| Layer | Technology |

|---|---|

| Frontend | React, React Router, Vite |

| Backend | PHP (OOP, MVC-style, PDO), REST API |

| Database | MySQL / MariaDB |

| Auth | JWT, bcrypt password hashing, role-based access |



\## Screenshots



<!-- Add your screenshots to docs/screenshots and update these links -->

!\[Parent home](docs/screenshots/parent-home.png)

!\[Teacher form](docs/screenshots/teacher-form.png)

!\[Admin: teaching assignments](docs/screenshots/admin-teaching.png)

!\[Chat](docs/screenshots/chat.png)



\## Getting started



Requirements: PHP 8+, MySQL or MariaDB, Composer, Node.js 18+ (XAMPP works well on Windows).



1\. \*\*Get the code\*\* into your web root (for XAMPP: `C:\\xampp\\htdocs\\wasla`)



&#x20;  ```bash

&#x20;  git clone https://github.com/mead20044-ctrl/wasla.git

&#x20;  cd wasla

&#x20;  composer install

&#x20;  ```



2\. \*\*Configure the environment\*\*



&#x20;  ```bash

&#x20;  cp .env.example .env

&#x20;  ```



&#x20;  Generate a secret and put it in `.env` as `JWT\_SECRET`:



&#x20;  ```bash

&#x20;  php -r "echo bin2hex(random\_bytes(32));"

&#x20;  ```



3\. \*\*Create the database\*\* and import the schema



&#x20;  ```sql

&#x20;  CREATE DATABASE wasla CHARACTER SET utf8mb4 COLLATE utf8mb4\_unicode\_ci;

&#x20;  ```



&#x20;  Then import `database/schema.sql` (phpMyAdmin > Import, or `mysql -u root wasla < database/schema.sql`).



4\. \*\*Optional: load demo data\*\*



&#x20;  ```bash

&#x20;  php database/seed.php

&#x20;  ```



5\. \*\*Run the frontend\*\*



&#x20;  ```bash

&#x20;  cd frontend

&#x20;  npm install

&#x20;  npm run dev

&#x20;  ```



&#x20;  Open http://localhost:5173 (the dev server proxies `/api` to `http://localhost/wasla/api`).



\## Demo accounts



Created by `php database/seed.php`. Password for all: `Demo12345`



| Email | Role |

|---|---|

| admin@example.com | Admin |

| teacher@example.com | Teacher |

| father@example.com | Parent |

| mother@example.com | Parent |



For local development only. Never use these on a real deployment.



\## Project structure



```

api/          REST endpoints (one file per resource)

models/       Database access (PDO, prepared statements)

middleware/   Token verification and permission checks

config/       Environment loading and database connection

database/     schema.sql and the demo seed script

frontend/     React app (pages, components, API helper)

```



\## Security notes



\- Passwords are hashed with bcrypt

\- All queries use prepared statements

\- Every request is authenticated with a JWT and checked against the user's role

\- Cross-school and cross-class access is checked on the server, not only in the UI

\- Secrets live in `.env`, which is not committed



Known limitations: no rate limiting, tokens are kept in `localStorage`, tokens stay valid until they expire even after a password change, and there are no automated tests yet.



\## Roadmap



\- File sharing from the UI (the API is already there)

\- Student detail page

\- Mobile-friendly layout

\- Push notifications and a mobile app

\- Automated tests and deployment



\## Author



Built by Mead Alali.

