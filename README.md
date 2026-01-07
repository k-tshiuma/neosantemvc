# NéoSanté - Newborn Registration System

## Installation

1. Clone repository
2. Copy `.env.example` to `.env` and configure
3. Run `composer install`
4. Import database schema
5. Run `php scripts/migrate_passwords.php` (one-time)
6. Configure web server to point to `public/` directory

## Configuration

- Database: Edit `.env` file
- Hospital info: Edit `.env` file
- Logo: Place in `public/assets/images/logo.png`

## Directory Structure

- `public/` - Web-accessible files
- `src/Config/` - Configuration files
- `src/Views/` - HTML templates
- `src/Helpers/` - Utility functions
- `scripts/` - Maintenance scripts

## Default Login

- Username: admin
- Password: (set during installation)