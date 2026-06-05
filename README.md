# Software Engineer Web Application by Stephy Wong

## Instructions on Starting the Application
### Prerequisites
- PHP 8.0 or above
- A local web server such as:
  - XAMPP
  - MAMP
  - WAMP
  - PHP Built-in Server
- Internet connection

### Running the Application
#### PHP Built-in Server:
- Open a terminal in the project directory: 
  - php -S localhost:8000

- Open the application in your browser:
  - http://localhost:8000/index.php

#### XAMPP:
1. Copy the project folder into: xampp/htdocs/
2. Start Apache.
3. Open: http://localhost/software-engineer-web-application/index.php


## Instructions on Creating a Production Build
This project is a PHP application and does not require a compilation or bundling step.

### Production Deployment
1. Upload all project files to the web server.
2. Ensure PHP 8.0+ is installed.
3. Enable the PHP cURL extension.
4. Configure the web server document root to point to the project directory.
5. Verify outbound HTTPS connections are allowed so the application can access external API.
6. Access the application via: https://example-domain.com/index.php
