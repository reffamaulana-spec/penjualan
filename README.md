# Penjualan

Sales management web application built with PHP and MySQL — login, dashboard, and modular sales management.

## Features

- User login and logout
- Dashboard overview
- Modular sales management (`modul/`)
- Database schema included (`penjualan.sql`)

## Tech stack

PHP · MySQL · HTML/CSS · Laragon/XAMPP for local development

## Getting started

1. Clone this repository into your local server folder (e.g. Laragon `www` or XAMPP `htdocs`).
2. Create a MySQL database and import `penjualan.sql`.
3. Update the database connection in `config/database.php` with your local credentials.
4. Open the project in your browser and log in.

## Project structure

```
config/       Database connection and helper functions
database/     Database-related files
modul/        Sales modules
dashboard.php Main dashboard
index.php     Entry point
login.php     Login page
logout.php    Logout handler
penjualan.sql Database schema
```

Built as a school project at SMKN 7 Baleendah (Software Engineering / PPLG).
