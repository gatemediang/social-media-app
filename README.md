# Pattr Social Media Application - Implementation Guide

## Table of Contents
1. [Running Locally on XAMPP (Windows PC)](#part-1-running-locally-on-xampp-windows-pc)
2. [Running Online Using a Web Host with FileZilla and phpMyAdmin](#part-2-running-online-using-a-web-host-with-filezilla-and-phpmyadmin)

---

## Part 1: Running Locally on XAMPP (Windows PC)

### Step 1: Download and Install XAMPP
1. Go to [https://www.apachefriends.org/download.html](https://www.apachefriends.org/download.html)
2. Download the latest version of XAMPP for Windows (make sure it includes PHP 8.x)
3. Run the installer and follow the on-screen instructions
4. Install to the default location: `C:\xampp`
5. During installation, ensure **Apache** and **MySQL** are selected

### Step 2: Start XAMPP Services
1. Open the **XAMPP Control Panel** (search "XAMPP" in your Start menu)
2. Click **Start** next to **Apache** — this is the web server that runs PHP
3. Click **Start** next to **MySQL** — this is the database server
4. Both should show a green highlight indicating they are running
5. If port 80 is in use by another application (e.g., Skype), click **Config > Apache (httpd.conf)** and change `Listen 80` to `Listen 8080`

### Step 3: Copy the Pattr Project Files
1. Download/export the `pattr` folder from this project
2. Copy the entire `pattr` folder into the XAMPP web directory:
   ```
   C:\xampp\htdocs\pattr
   ```
3. Your folder structure should look like this:
   ```
   C:\xampp\htdocs\
       pattr\
           config\
               database.php
           includes\
           ajax\
           css\
           js\
           images\
           uploads\
               profile\
               cover\
               posts\
           index.php
           register.php
           home.php
           profile.php
           friends.php
           search.php
           logout.php
           pattr_schema.sql
   ```

### Step 4: Create the Database Using phpMyAdmin
1. Open your web browser and go to: `http://localhost/phpmyadmin`
2. Click the **Databases** tab at the top
3. In the "Create database" field, type: `pattr_db`
4. Select **utf8mb4_general_ci** from the collation dropdown
5. Click **Create**
6. Now click on `pattr_db` in the left sidebar to select it
7. Click the **Import** tab at the top
8. Click **Choose File** and navigate to: `C:\xampp\htdocs\pattr\pattr_schema.sql`
9. Select the file and click **Open**
10. Scroll down and click **Go** to import
11. You should see a success message and 5 tables created: `users`, `posts`, `comments`, `likes`, `friendships`

### Step 5: Configure the Database Connection
1. Open the file `C:\xampp\htdocs\pattr\config\database.php` in a text editor (e.g., Notepad++, VS Code)
2. Find this section (around line 17-26):
   ```php
   // For Replit (SQLite - development only):
   define('DB_TYPE', 'sqlite');
   define('DB_PATH', __DIR__ . '/../pattr.db');

   // For MySQL on XAMPP, uncomment these:
   // define('DB_TYPE', 'mysql');
   // define('DB_HOST', 'localhost');
   // define('DB_NAME', 'pattr_db');
   // define('DB_USER', 'root');
   // define('DB_PASS', '');
   ```
3. Change it to:
   ```php
   // For Replit (SQLite - development only):
   // define('DB_TYPE', 'sqlite');
   // define('DB_PATH', __DIR__ . '/../pattr.db');

   // For MySQL on XAMPP:
   define('DB_TYPE', 'mysql');
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'pattr_db');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```
   (Comment out the SQLite lines and uncomment the MySQL lines)
4. Save the file

### Step 6: Set Folder Permissions for Uploads
1. Navigate to `C:\xampp\htdocs\pattr\uploads\`
2. Make sure these three subfolders exist:
   - `profile\`
   - `cover\`
   - `posts\`
3. If they don't exist, create them manually
4. On Windows, XAMPP usually has full write access to htdocs, so no extra permissions are needed

### Step 7: Access the Application
1. Open your web browser
2. Go to: `http://localhost/pattr/`
3. You should see the Pattr login page
4. Click **Create new account** to register your first user
5. Choose either **Platinum** or **Diamond** account level
6. After registering, you will be redirected to the login page
7. Log in with your new credentials
8. You should now see the home feed page

### Step 8: Testing the Application
- **Register** two or more users to test friend requests and interactions
- **Create posts** with text and/or images
- **Like and comment** on posts
- **Send friend requests** between users (log out and log in as different users)
- **Upload profile and cover photos** on the profile page
- **Search** for users using the search bar
- **Diamond users** can delete any post or comment; **Platinum users** can only create

### Troubleshooting (XAMPP)
| Problem | Solution |
|---------|----------|
| "This site can't be reached" | Make sure Apache is running in XAMPP Control Panel |
| "Database connection failed" | Make sure MySQL is running and database.php is configured correctly |
| Page shows blank or errors | Press Ctrl+Shift+J in Chrome to see browser console errors |
| Images not uploading | Ensure the `uploads/` subfolders exist and are writable |
| phpMyAdmin won't open | Make sure MySQL is running; try `http://localhost:8080/phpmyadmin` if you changed the port |
| "Table doesn't exist" error | Re-import `pattr_schema.sql` in phpMyAdmin |

---

## Part 2: Running Online Using a Web Host with FileZilla and phpMyAdmin

### Prerequisites
- A web hosting account that supports PHP 8.x and MySQL (e.g., Hostinger, Bluehost, GoDaddy, Namecheap)
- FileZilla installed on your PC — download from [https://filezilla-project.org](https://filezilla-project.org)
- Your hosting account's FTP credentials (provided by your host):
  - FTP Host/Server (e.g., `ftp.yourdomain.com`)
  - FTP Username
  - FTP Password
  - FTP Port (usually `21`)

### Step 1: Create the MySQL Database on Your Web Host
1. Log in to your hosting account's **cPanel** (or equivalent control panel)
2. Find and click **MySQL Databases**
3. Under "Create New Database", enter: `pattr_db` and click **Create Database**
4. Under "MySQL Users > Create New User":
   - Username: `pattr_user` (your host may prefix it, e.g., `yourname_pattr_user`)
   - Password: Choose a strong password and note it down
   - Click **Create User**
5. Under "Add User to Database":
   - Select the user you just created
   - Select the `pattr_db` database
   - Click **Add**
   - On the privileges page, check **ALL PRIVILEGES** and click **Make Changes**

### Step 2: Import the Database Schema via phpMyAdmin
1. In cPanel, find and click **phpMyAdmin**
2. In the left sidebar, click on your `pattr_db` database
3. Click the **Import** tab
4. Click **Choose File** and select `pattr_schema.sql` from the `pattr` folder on your PC
5. Click **Go** to import
6. Verify that 5 tables are created: `users`, `posts`, `comments`, `likes`, `friendships`

### Step 3: Update the Database Configuration
1. Before uploading, open `pattr/config/database.php` on your PC in a text editor
2. Update the MySQL configuration with your hosting credentials:
   ```php
   // Comment out SQLite lines:
   // define('DB_TYPE', 'sqlite');
   // define('DB_PATH', __DIR__ . '/../pattr.db');

   // MySQL for web hosting:
   define('DB_TYPE', 'mysql');
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'yourname_pattr_db');
   define('DB_USER', 'yourname_pattr_user');
   define('DB_PASS', 'your_password_here');
   ```
   - Replace `yourname_pattr_db` with the full database name shown in cPanel
   - Replace `yourname_pattr_user` with the full username shown in cPanel
   - Replace `your_password_here` with the password you created
   - `DB_HOST` is usually `localhost` on most hosts (check your host's documentation)
3. Save the file

### Step 4: Update BASE_URL (if needed)
1. In the same `database.php` file, check the `BASE_URL` line:
   ```php
   define('BASE_URL', '/pattr');
   ```
2. If you are uploading to a subfolder called `pattr` in your web root, keep it as `/pattr`
3. If you are uploading the contents directly to the web root (public_html), change it to:
   ```php
   define('BASE_URL', '');
   ```

### Step 5: Connect to Your Web Host Using FileZilla
1. Open **FileZilla**
2. At the top, fill in the connection bar:
   - **Host**: `ftp.yourdomain.com` (provided by your host)
   - **Username**: Your FTP username
   - **Password**: Your FTP password
   - **Port**: `21` (or as provided)
3. Click **Quickconnect**
4. You should see your hosting files on the right side panel
5. On the right side, navigate to `public_html/` (this is your web root)

### Step 6: Upload the Pattr Files
1. On the **left side** of FileZilla (your local PC), navigate to the `pattr` folder on your computer
2. On the **right side** (remote server), you should be inside `public_html/`
3. Drag and drop the entire `pattr` folder from the left side to the right side
4. FileZilla will begin uploading all files — wait for the transfer to complete
5. Check the bottom panel for any failed transfers and retry if needed
6. Your remote structure should now look like:
   ```
   public_html/
       pattr/
           config/
           includes/
           ajax/
           css/
           js/
           images/
           uploads/
               profile/
               cover/
               posts/
           index.php
           home.php
           ...
   ```

### Step 7: Set File Permissions on the Server
1. In FileZilla, on the right side, navigate into `public_html/pattr/uploads/`
2. Right-click the `profile` folder and select **File Permissions...**
3. Set the numeric value to `755` and click **OK**
4. Repeat for the `cover` and `posts` folders
5. This allows PHP to write uploaded images to these folders

### Step 8: Delete Unnecessary Files
1. In FileZilla, navigate to `public_html/pattr/`
2. Delete these files that are only needed for development, not production:
   - `pattr.db` (SQLite database file, if it was uploaded)
   - `config/setup_database.php` (database seeder for development)

### Step 9: Access Your Live Application
1. Open your web browser
2. Go to: `http://yourdomain.com/pattr/`
3. You should see the Pattr login page
4. Register a new account and start using the application

### Step 10: Verify Everything Works
Test the following features on your live site:
- [ ] Login page loads correctly
- [ ] Registration creates a new account
- [ ] Home feed displays after login
- [ ] Creating a post with text works
- [ ] Creating a post with an image uploads correctly
- [ ] Liking a post works (heart icon toggles)
- [ ] Adding a comment works
- [ ] Profile page loads and shows user info
- [ ] Uploading a profile picture works
- [ ] Uploading a cover photo works
- [ ] Searching for users returns results
- [ ] Sending and accepting friend requests works
- [ ] Diamond users can delete posts and comments
- [ ] Logout works and redirects to login

### Troubleshooting (Web Hosting)
| Problem | Solution |
|---------|----------|
| 500 Internal Server Error | Check PHP version in cPanel (needs PHP 8.x); check `database.php` for typos |
| "Database connection failed" | Verify DB_HOST, DB_NAME, DB_USER, DB_PASS match exactly what cPanel shows |
| Images not uploading | Set folder permissions to 755 for the `uploads/` subfolders |
| CSS/JS not loading | Check that BASE_URL is set correctly in `database.php` |
| Blank white page | Enable error display: add `ini_set('display_errors', 1);` at the top of `index.php` temporarily |
| FileZilla connection refused | Double-check FTP credentials; try SFTP (port 22) if FTP (port 21) doesn't work |
| "Access denied" for database | Make sure the MySQL user is added to the database with ALL PRIVILEGES in cPanel |

---

## Summary of Key Configuration Changes

| Setting | XAMPP (Local) | Web Host (Online) |
|---------|--------------|-------------------|
| DB_TYPE | `mysql` | `mysql` |
| DB_HOST | `localhost` | `localhost` (usually) |
| DB_NAME | `pattr_db` | `yourprefix_pattr_db` |
| DB_USER | `root` | `yourprefix_pattr_user` |
| DB_PASS | `` (empty) | `your_secure_password` |
| BASE_URL | `/pattr` | `/pattr` or `` |

---

## Technologies Used
- **Frontend**: HTML5, CSS3, Bootstrap 5, JavaScript (Vanilla)
- **Backend**: PHP 8.x
- **Database**: MySQL (via PDO)
- **Fonts**: Google Fonts (Poppins)
- **Icons**: Bootstrap Icons
