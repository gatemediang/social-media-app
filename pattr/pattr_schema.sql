-- ============================================================
-- Pattr Social Media - MySQL Database Schema
-- ============================================================
-- Author: Surajudeen Ologun
-- 
-- This SQL file creates the complete database structure for the
-- Pattr social media application when using MySQL (XAMPP/web hosting).
-- 
-- How to use on XAMPP:
-- 1. Open phpMyAdmin (http://localhost/phpmyadmin)
-- 2. Click "Import" tab at the top
-- 3. Click "Choose File" and select this file (pattr_schema.sql)
-- 4. Click "Go" to execute
-- 
-- Or via MySQL command line:
--   mysql -u root -p < pattr_schema.sql
-- 
-- Tables created:
-- 1. Users       - User accounts and profile information
-- 2. Posts       - User-created posts (text and/or images)
-- 3. Comments    - Comments on posts
-- 4. Likes       - Post like records (many-to-many relationship)
-- 5. Friendships - Friend connections between users
-- ============================================================

-- Disable foreign key checks for clean table creation
SET FOREIGN_KEY_CHECKS = 0;

-- Drop existing tables if they exist (for clean re-import)
DROP TABLE IF EXISTS Likes;
DROP TABLE IF EXISTS Comments;
DROP TABLE IF EXISTS Friendships;
DROP TABLE IF EXISTS Posts;
DROP TABLE IF EXISTS User;

-- Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- USER TABLE
-- Stores all registered user accounts and profile information.
-- 
-- Fields:
-- - id:              Auto-incrementing unique identifier
-- - username:        Unique login name (used for @mentions)
-- - full_name:       Display name shown on posts and profile
-- - email:           Unique email address for the account
-- - password:        Bcrypt-hashed password (NEVER plain text)
-- - level:           Account permission level:
--                    'platinum' = Can create posts and comments
--                    'diamond'  = Can create AND delete ANY posts/comments
-- - profile_picture: URL path to uploaded profile image file
-- - cover_picture:   URL path to uploaded cover photo file
-- - bio:             User's biography / about text
-- - created_at:      Account registration timestamp
-- ============================================================
CREATE TABLE User (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    level VARCHAR(20) NOT NULL DEFAULT 'platinum',
    profile_picture VARCHAR(255),
    cover_picture VARCHAR(255),
    bio TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ============================================================
-- POSTS TABLE
-- Stores all user-created posts. Each post can contain:
-- - Text content only
-- - Image only
-- - Both text and image
-- At least one (text or image) must be present.
-- 
-- Foreign Key: user_id -> User(id)
--   ON DELETE CASCADE: Deleting a user removes all their posts
-- ============================================================
CREATE TABLE Posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    content TEXT,
    image_url VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES User(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ============================================================
-- COMMENTS TABLE
-- Stores comments made on posts. Each comment belongs to
-- exactly one post and is authored by exactly one user.
-- 
-- Foreign Keys:
--   post_id -> Posts(id): Deleting a post removes all its comments
--   user_id -> User(id): Deleting a user removes all their comments
-- ============================================================
CREATE TABLE Comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES Posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES User(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ============================================================
-- LIKES TABLE
-- Records which users have liked which posts.
-- Implements a many-to-many relationship between users and posts.
-- 
-- A user can only like a post once. This is enforced by the
-- application logic in toggle_like.php (checks before inserting).
-- 
-- Foreign Keys:
--   post_id -> Posts(id): Deleting a post removes all its likes
--   user_id -> User(id): Deleting a user removes all their likes
-- ============================================================
CREATE TABLE Likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    FOREIGN KEY (post_id) REFERENCES Posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES User(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ============================================================
-- FRIENDSHIPS TABLE
-- Manages friend connections between users using a
-- request/accept workflow.
-- 
-- Status values:
-- - 'pending':  Friend request sent, waiting for acceptance
-- - 'accepted': Both users are now friends
-- 
-- Friendship Flow:
-- 1. User A clicks "Add Friend" -> INSERT with status='pending'
-- 2. User B sees request on Friends page
-- 3. User B clicks "Confirm" -> UPDATE status='accepted'
-- 4. Both users now appear in each other's friends list
-- 
-- Foreign Keys:
--   requester_id -> User(id): The user who sent the request
--   receiver_id  -> User(id): The user who received the request
-- ============================================================
CREATE TABLE Friendships (
    id INT AUTO_INCREMENT PRIMARY KEY,
    requester_id INT NOT NULL,
    receiver_id INT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (requester_id) REFERENCES User(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES User(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
