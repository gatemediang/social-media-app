# Pattr

**A place to share your patter.**

Pattr is a social networking web application for creating a profile, sharing updates, and connecting with other people. Its name takes inspiration from *patter*, a Scots word for conversation.

![Pattr member profile and social feed](assets/pattr-hero.png)

| | |
| --- | --- |
| **Live demo** | [Open Pattr](http://mayar.abertay.ac.uk/~2408768/pattr/) |
| **Product walkthrough** | [Watch the video](https://drive.google.com/file/d/1C69vF0PHKEvVFr5osHNaRMsfJPOyKUXH/view?usp=sharing) |

## Product overview

Pattr brings the familiar parts of a social network into one responsive experience: member profiles, a home feed, post and comment interactions, people search, and friend connections. Members can share text and images, personalize their profile, and follow requests through to accepted friendships.

### What you can do

- Create an account and sign in with a username or email address.
- Build a profile with a biography, profile picture, and cover photo.
- Share text posts, image posts, or a combination of both.
- Browse the home feed, like posts, and join conversations with comments.
- Search for members and send or accept friend requests.
- Use the responsive interface on desktop and mobile-sized screens.

### Account levels

Pattr offers two account levels:

- **Platinum** — create posts and comments and participate in the community.
- **Diamond** — includes the ability to delete posts and comments.

Deletion permissions are checked by the server, not only by whether a control is displayed in the interface.

## Experience and implementation

The application pairs a custom visual identity with Bootstrap-based responsive layouts, profile imagery, and interactive feed controls. PHP renders the core pages and handles account and community workflows; JavaScript and AJAX support interactions such as likes, comments, and friend requests.

### Technology

- **Frontend:** HTML5, CSS3, Bootstrap 5, JavaScript
- **Backend:** PHP 8.x
- **Database:** MySQL, accessed through PDO
- **UI resources:** Bootstrap Icons and Google Fonts (Poppins)

### Data model

The MySQL schema in [`pattr/pattr_schema.sql`](pattr/pattr_schema.sql) defines the core records for users, posts, comments, likes, and friendships. Foreign keys connect content to its authors and posts, with cascading cleanup for related records.

### Security measures

The application uses PHP password hashing and verification, PDO prepared statements for database queries, escaped output for user-provided content, and session-based login checks. These are implementation measures, not a guarantee that the project has undergone a production security audit.

## Run locally

### Requirements

- Windows with [XAMPP](https://www.apachefriends.org/download.html), or an equivalent Apache, PHP, and MySQL environment
- PHP 8.x with PDO MySQL enabled
- phpMyAdmin or another way to create a MySQL database and import a schema

### Setup

1. Start Apache and MySQL in XAMPP.
2. Copy the [`pattr`](pattr/) application folder to `C:\xampp\htdocs\pattr`.
3. In phpMyAdmin, create a database (for example, `pattr_db`) and import [`pattr/pattr_schema.sql`](pattr/pattr_schema.sql) into it.
4. Update the database connection settings in [`pattr/config/database.php`](pattr/config/database.php) to match your local MySQL host, database, username, and password. Set `BASE_URL` to `/pattr` for this local folder path.
5. Ensure the `pattr/uploads/profile`, `pattr/uploads/cover`, and `pattr/uploads/posts` directories exist and are writable by the web server.
6. Visit [http://localhost/pattr/](http://localhost/pattr/) and create an account.

To exercise social features, register more than one account, then try publishing posts, liking and commenting, searching for members, and sending friend requests.

## Deployment notes

The application can be hosted on a PHP 8.x and MySQL-compatible web server. Before deployment, configure the database and `BASE_URL` for the hosting path, import the schema, and ensure the upload directories are writable by PHP. Use HTTPS and keep database credentials private; do not deploy development-only test or setup files.

## Current scope

Pattr is a compact social-networking project. The current implementation does not include feed pagination, automatic image compression, or client-side form validation. Database indexing and other scaling improvements may be needed as the amount of content grows.
