<?php
/** Author: Surajudeen Ologun
 * ============================================================
 * DATABASE SETUP & SEED SCRIPT
 * ============================================================
 * 
 * Run this script once after importing pattr_schema.sql to
 * populate the database with sample data for testing.
 * 
 * Usage: Navigate to /pattr/config/setup_database.php in browser
 * 
 * File: pattr/config/setup_database.php
 * ============================================================
 */

require_once __DIR__ . '/database.php';

$check = $pdo->query("SELECT COUNT(*) as c FROM User")->fetch();
if ($check['c'] == 0) {
    $pw = password_hash('password123', PASSWORD_DEFAULT);

    $pdo->exec("INSERT INTO User (username, full_name, email, password, level, bio, profile_picture, cover_picture) VALUES 
        ('sophie_styles', 'Sophie Styles', 'sophie@example.com', '$pw', 'diamond', 'Fashion & lifestyle content creator', 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=200', 'https://images.unsplash.com/photo-1618220179428-22790b46a0eb?w=800'),
        ('jake_adventure', 'Jake Wanderlust', 'jake@example.com', '$pw', 'platinum', 'Travel photographer & storyteller', 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=200', 'https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?w=800'),
        ('sarah_j', 'Sarah Johnson', 'sarah@example.com', '$pw', 'platinum', 'Music lover & coffee addict', 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=200', NULL),
        ('tunji_o', 'Tunji Ologun', 'tunji@example.com', '$pw', 'diamond', 'AI Service Provider', 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?w=200', NULL)
    ");

    $pdo->exec("INSERT INTO Posts (user_id, content, image_url) VALUES 
        (1, 'Beautiful sunset at the beach tonight! #SunsetVibes', 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=600'),
        (2, 'Having a blast at the concert!', 'https://images.unsplash.com/photo-1470229722913-7c0e2dbbafd3?w=600'),
        (3, 'Just finished reading an amazing book. Highly recommend!', NULL),
        (1, 'New collection dropping soon! Stay tuned...', 'https://images.unsplash.com/photo-1558618666-fcd25c85f82e?w=600')
    ");

    $pdo->exec("INSERT INTO Comments (post_id, user_id, content) VALUES 
        (1, 2, 'Wow, stunning view! Wish I was there!'),
        (1, 3, 'Absolutely gorgeous!'),
        (2, 1, 'Looks so fun!')
    ");

    $pdo->exec("INSERT INTO Likes (post_id, user_id) VALUES (1, 2), (1, 3), (1, 4), (2, 1), (2, 3), (3, 1)");

    $pdo->exec("INSERT INTO Friendships (requester_id, receiver_id, status) VALUES 
        (1, 2, 'accepted'),
        (3, 1, 'accepted'),
        (4, 1, 'pending')
    ");

    echo "Database seeded with sample data!";
} else {
    echo "Database already has data. No changes made.";
}
