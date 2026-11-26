# HOSTECH Properties

A responsive, full-stack real estate web application for property discovery and listing management.

Developed by **HOSTECH**.

## Project Overview

HOSTECH Properties is a database-driven real estate application designed to simplify property browsing and management through a responsive user interface and dynamic backend functionality.

This project demonstrates practical full-stack web development skills, including frontend design, asynchronous communication, database integration, and CRUD operations.

## Features

- Responsive website interface
- Dynamic property listings
- Property search interface
- Property creation and image uploads
- Property information updates
- Property image replacement
- Property deletion and image cleanup
- Custom edit and delete confirmation modals
- Asynchronous API requests
- Duplicate submission prevention
- Success and error notifications
- Database operations using PHP PDO

## Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Website structure |
| CSS3 | Styling and responsive design |
| JavaScript | Interactivity and DOM manipulation |
| Fetch API | Asynchronous communication |
| PHP | Backend development |
| MySQL / MariaDB | Database management |
| PDO | Database connectivity |
| Font Awesome | Interface icons |
| XAMPP | Local development environment |

## Project Structure

```text
HOSTECH-Properties/
├── asset/
│   └── database.example.php
├── css/
├── database/
│   └── schema.sql
├── execute/
├── images/
├── js/
├── screenshots/
├── uploads/
│   └── .gitkeep
├── .gitignore
├── create.html
├── index.html
├── result.html
├── search.html
└── README.md
```

## Installation and Setup

### Requirements

- PHP 8 or later
- MySQL or MariaDB
- Apache web server
- XAMPP or an equivalent local development environment

### Installation

1. Download or clone this repository.
2. Place the project folder inside the XAMPP `htdocs` directory.
3. Start Apache and MySQL.
4. Open phpMyAdmin.
5. Create a database named `project_database`.
6. Import `database/schema.sql` into the new database.
7. Copy `asset/database.example.php` to `asset/database.php`.
8. Update the database connection credentials.
9. Ensure the `uploads` directory exists and is writable.
10. Open the project through localhost.

For example, if the project folder is named `HOSTECH-Properties`:

```text
http://localhost/HOSTECH-Properties/
```

The database starts without property records. Use `create.html` to add demonstration properties.

## Project Screenshots

### Homepage

![Homepage](screenshots/homepage.png)

### Property Search

![Property Search](screenshots/property-search.png)

### Property Listings

![Property Listings](screenshots/property-listings.png)

### Add Property

![Add Property](screenshots/add-property.png)

### Edit Property

![Edit Property](screenshots/edit-property.png)

### Delete Confirmation

![Delete Confirmation](screenshots/delete-property.png)

### Mobile Responsiveness

![Mobile Homepage](screenshots/mobile-homepage.png)


## Skills Demonstrated

- Full-stack web development
- Responsive web design
- Relational database management
- CRUD implementation
- Asynchronous JavaScript
- File upload and management
- Error handling and debugging
- User interface development

## Project Status

Functional portfolio project developed and tested in a local environment.

The project is intended for demonstration and educational purposes. Authentication, authorization, CSRF protection and additional production security measures are required before public deployment.

## Future Improvements

- Secure administrator authentication
- Dedicated property management dashboard
- Advanced property filtering
- Property details page
- Pagination
- Production deployment

## Developer

**HOSTECH**

Full-Stack Web Developer

Focused on building responsive, functional and database-driven web applications.