# MindEase — Wellbeing Web Application

An academic web development project built using PHP, MySQL, vanilla JavaScript, HTML and CSS. It demonstrates account-based stress tracking, wellbeing activities and an administrator dashboard. This portfolio snapshot is based on a saved October 2026 project archive, with credentials removed.

## Features

- Registration and sign-in using hashed passwords
- Daily stress check-ins on a 1–10 scale, with optional notes and history
- Visual stress trends, guided breathing and sensory grounding
- Wellbeing activity planner, bookings and personal diary in this snapshot
- Separate administrator views
- PDO prepared statements and CSRF protection

## Installation

1. Install a local PHP web server (such as XAMPP) with PDO MySQL and MySQL/MariaDB.
2. Copy the project into its web document root.
3. Import `schema.sql` into a fresh database. It contains schema and two example wellbeing activities, not exported user records.
4. Copy `config.example.php` to `config.php` and set your own local database credentials. For optional administration, set a separate email and a locally generated PHP password hash.
5. Open the application through your local web server.

## Privacy and limitations

This is an academic prototype, not a production health service or clinical tool. Use synthetic data only. Never commit config.php or live user records. Before any real-world deployment, review access control, session configuration, data minimisation, encryption, retention, accessibility and security testing. This source snapshot has not been runtime-tested as part of portfolio preparation.

## Technology

PHP · MySQL · JavaScript · HTML · CSS · PDO · relational database design
