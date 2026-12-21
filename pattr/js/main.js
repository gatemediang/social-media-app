/**
 * ============================================================
 * Pattr Social Media - Main JavaScript File
 * ============================================================
 * 
 * This file handles all client-side interactivity using vanilla
 * JavaScript DOM Events and XMLHttpRequest (AJAX) calls.
 * 
 * No external JavaScript libraries are used (no jQuery, no React).
 * All interactions use native browser APIs:
 * - XMLHttpRequest for AJAX communication with PHP backend
 * - DOM manipulation for updating UI elements without page reload
 * - Event listeners for user interaction handling
 * 
 * Functions Overview:
 * - toggleLike()           : Like/unlike a post via AJAX
 * - toggleComments()       : Show/hide comments section
 * - submitComment()        : Submit a comment via AJAX
 * - deletePost()           : Delete a post via AJAX (with permission check)
 * - deleteComment()        : Delete a comment via AJAX (with permission check)
 * - sendFriendRequest()    : Send friend request via AJAX
 * - acceptFriendRequest()  : Accept pending friend request via AJAX
 * - previewPostImage()     : Preview image before uploading
 * - removeImage()          : Remove selected image preview
 * 
 * Event Listeners:
 * - Enter key to submit comments
 * - Auto-resize textarea on input
 * 
 * File: pattr/js/main.js
 * ============================================================
 */

/**
 * Global BASE_URL variable
 * 
 * This value is set by a <script> tag in includes/header.php
 * which passes the PHP BASE_URL constant to JavaScript.
 * This ensures AJAX URLs always match the server configuration.
 * 
 * Fallback to '/pattr' if not already defined (e.g. landing page).
 */
if (typeof BASE_URL === 'undefined') {
    var BASE_URL = '/pattr';
}

/**
 * Toggle Like on a Post
 * 
 * Called when user clicks the heart/like button on a post.
 * Sends an AJAX POST request to toggle_like.php which:
 * - Likes the post if not already liked
 * - Unlikes the post if already liked
 * 
 * The response contains the new like state and count,
 * which are used to update the UI without reloading.
 * 
 * DOM Event: onclick on the like button element
 * 
 * @param {number} postId - The ID of the post to like/unlike
 * @param {HTMLElement} button - The like button element (for DOM updates)
 */
function toggleLike(postId, button) {
    // Create a new XMLHttpRequest (AJAX) object
    var xhr = new XMLHttpRequest();
    xhr.open('POST', BASE_URL + '/ajax/toggle_like.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

    // Handle the server response
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            // Parse the JSON response from the server
            var response = JSON.parse(xhr.responseText);
            if (response.success) {
                // Get the heart icon inside the button
                var icon = button.querySelector('i');

                if (response.liked) {
                    // Post was LIKED - show filled heart icon
                    button.classList.add('liked');
                    icon.classList.remove('bi-heart');
                    icon.classList.add('bi-heart-fill');
                } else {
                    // Post was UNLIKED - show outline heart icon
                    button.classList.remove('liked');
                    icon.classList.remove('bi-heart-fill');
                    icon.classList.add('bi-heart');
                }

                // Update the like count and liker names displayed on the post
                var postCard = document.getElementById('post-' + postId);
                var likesCount = postCard.querySelector('.likes-count');
                if (likesCount) {
                    var html = '<i class="bi bi-heart-fill"></i> ' + response.count;
                    if (response.likerNames && response.likerNames.length > 0) {
                        var displayNames = response.likerNames.slice(0, 3).join(', ');
                        var extra = response.likerNames.length > 3 ? ' and ' + (response.likerNames.length - 3) + ' more' : '';
                        html += ' <small class="liked-by-names">&mdash; ' + displayNames + extra + '</small>';
                        likesCount.setAttribute('title', 'Liked by: ' + response.likerNames.join(', '));
                    } else {
                        likesCount.removeAttribute('title');
                    }
                    likesCount.innerHTML = html;
                }

                // Visual feedback: brief scale animation on the button
                button.style.transform = 'scale(1.15)';
                setTimeout(function() {
                    button.style.transform = 'scale(1)';
                }, 200);
            }
        }
    };

    // Send the post ID to the server
    xhr.send('post_id=' + postId);
}

/**
 * Toggle Comments Section Visibility
 * 
 * Shows or hides the comments section below a post.
 * When showing, automatically focuses the comment input
 * for immediate typing.
 * 
 * DOM Event: onclick on the comment button element
 * 
 * @param {number} postId - The ID of the post whose comments to toggle
 */
function toggleComments(postId) {
    var section = document.getElementById('comments-' + postId);
    if (section.style.display === 'none' || section.style.display === '') {
        // Show the comments section
        section.style.display = 'block';
        // Focus on the comment input for immediate typing
        var input = document.getElementById('comment-input-' + postId);
        if (input) input.focus();
    } else {
        // Hide the comments section
        section.style.display = 'none';
    }
}

/**
 * Submit a Comment on a Post
 * 
 * Sends the comment text to add_comment.php via AJAX.
 * Validates that the comment is not empty before sending.
 * Reloads the page after successful submission to show
 * the new comment in the comments section.
 * 
 * DOM Event: called by button click or Enter keypress
 * 
 * @param {number} postId - The ID of the post to comment on
 */
function submitComment(postId) {
    var input = document.getElementById('comment-input-' + postId);
    var content = input.value.trim();

    // Validate: don't allow empty comments
    if (!content) {
        // Visual feedback: show red border on empty input
        input.style.border = '1px solid #EF4444';
        setTimeout(function() {
            input.style.border = '1px solid #FBCFE8';
        }, 1500);
        return;
    }

    // Send comment to server via AJAX
    var xhr = new XMLHttpRequest();
    xhr.open('POST', BASE_URL + '/ajax/add_comment.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            var response = JSON.parse(xhr.responseText);
            if (response.success) {
                // Reload page to display the new comment
                location.reload();
            } else {
                alert(response.message || 'Failed to add comment');
            }
        }
    };

    // Send post ID and comment content (URL-encoded)
    xhr.send('post_id=' + postId + '&content=' + encodeURIComponent(content));

    // Clear the input immediately for better UX
    input.value = '';
}

/**
 * Enter Key Event Listener for Comments
 * 
 * Listens for Enter key presses on comment input fields.
 * When detected, extracts the post ID from the input's ID
 * attribute and calls submitComment().
 * 
 * DOM Event: keypress event on document (delegated)
 */
document.addEventListener('keypress', function(e) {
    if (e.key === 'Enter' && e.target.classList.contains('comment-input')) {
        // Extract post ID from input ID (format: "comment-input-{postId}")
        var inputId = e.target.id;
        var postId = inputId.replace('comment-input-', '');
        submitComment(parseInt(postId));
    }
});

/**
 * Delete a Post
 * 
 * Sends a delete request to delete_post.php via AJAX.
 * The server checks permissions (owner or Diamond user).
 * On success, removes the post from the DOM with a
 * fade-out animation (no page reload needed).
 * 
 * Shows a confirmation dialog before proceeding.
 * 
 * DOM Event: onclick on the delete button element
 * 
 * @param {number} postId - The ID of the post to delete
 */
function deletePost(postId) {
    // Show browser confirmation dialog
    if (!confirm('Are you sure you want to delete this post?')) return;

    var xhr = new XMLHttpRequest();
    xhr.open('POST', BASE_URL + '/ajax/delete_post.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            var response = JSON.parse(xhr.responseText);
            if (response.success) {
                // Remove the post element from the page with fade animation
                var postCard = document.getElementById('post-' + postId);
                postCard.style.transition = 'opacity 0.3s, transform 0.3s';
                postCard.style.opacity = '0';
                postCard.style.transform = 'translateY(-10px)';
                // Remove from DOM after animation completes
                setTimeout(function() {
                    postCard.remove();
                }, 300);
            } else {
                alert(response.message || 'Failed to delete post');
            }
        }
    };

    xhr.send('post_id=' + postId);
}

/**
 * Delete a Comment
 * 
 * Sends a delete request to delete_comment.php via AJAX.
 * The server checks permissions (owner or Diamond user).
 * On success, removes the comment from the DOM with a
 * fade-out animation.
 * 
 * Shows a confirmation dialog before proceeding.
 * 
 * DOM Event: onclick on the comment delete button
 * 
 * @param {number} commentId - The ID of the comment to delete
 * @param {number} postId - The ID of the parent post (unused, for context)
 */
function deleteComment(commentId, postId) {
    // Show browser confirmation dialog
    if (!confirm('Delete this comment?')) return;

    var xhr = new XMLHttpRequest();
    xhr.open('POST', BASE_URL + '/ajax/delete_comment.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            var response = JSON.parse(xhr.responseText);
            if (response.success) {
                // Remove comment element with fade animation
                var commentEl = document.getElementById('comment-' + commentId);
                commentEl.style.transition = 'opacity 0.3s';
                commentEl.style.opacity = '0';
                setTimeout(function() {
                    commentEl.remove();
                }, 300);
            }
        }
    };

    xhr.send('comment_id=' + commentId);
}

/**
 * Send a Friend Request
 * 
 * Sends a friend request to friend_request.php via AJAX.
 * Creates a new friendship record with 'pending' status.
 * Updates the button to show "Request Sent" and disables it.
 * 
 * DOM Event: onclick on the "Add Friend" button
 * 
 * @param {number} userId - The ID of the user to send request to
 * @param {HTMLElement} button - The button element (for visual update)
 */
function sendFriendRequest(userId, button) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', BASE_URL + '/ajax/friend_request.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            var response = JSON.parse(xhr.responseText);
            if (response.success) {
                // Update button to show sent state
                button.textContent = 'Request Sent';
                button.disabled = true;
                button.style.background = '#E5E7EB';
                button.style.color = '#6B7280';
            }
        }
    };

    xhr.send('user_id=' + userId);
}

/**
 * Accept a Friend Request
 * 
 * Sends acceptance to accept_friend.php via AJAX.
 * Updates the friendship status from 'pending' to 'accepted'.
 * Changes button text to "Accepted!" and reloads the page
 * after a brief delay to update the friends list.
 * 
 * DOM Event: onclick on the "Confirm" button on friends page
 * 
 * @param {number} requestId - The friendship record ID
 * @param {HTMLElement} button - The confirm button element
 */
function acceptFriendRequest(requestId, button) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', BASE_URL + '/ajax/accept_friend.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            var response = JSON.parse(xhr.responseText);
            if (response.success) {
                // Update button to show accepted state
                button.textContent = 'Accepted!';
                button.disabled = true;
                button.style.opacity = '0.7';
                // Reload page after brief delay to update friends list
                setTimeout(function() {
                    location.reload();
                }, 800);
            }
        }
    };

    xhr.send('friendship_id=' + requestId);
}

/**
 * Preview Image Before Uploading
 * 
 * Called when user selects an image file in the create post form.
 * Uses the FileReader API to read the file and display it as a
 * preview thumbnail before the form is submitted.
 * 
 * DOM Event: onchange on the file input element
 * 
 * @param {HTMLInputElement} input - The file input element
 */
function previewPostImage(input) {
    var container = document.getElementById('imagePreviewContainer');
    var preview = document.getElementById('imagePreview');

    if (input.files && input.files[0]) {
        // Use FileReader to read the file as a data URL (base64)
        var reader = new FileReader();
        reader.onload = function(e) {
            // Set the preview image source and show the container
            preview.src = e.target.result;
            container.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

/**
 * Remove Selected Image Preview
 * 
 * Hides the image preview and clears the file input,
 * allowing the user to remove a selected image before posting.
 * 
 * DOM Event: onclick on the remove/close button
 */
function removeImage() {
    var container = document.getElementById('imagePreviewContainer');
    container.style.display = 'none';
    // Clear the file input value so no image is uploaded
    var fileInput = document.querySelector('#createPostForm input[type="file"]');
    if (fileInput) fileInput.value = '';
}

/**
 * Auto-Resize Textarea on Input
 * 
 * Event listener that automatically adjusts the height of the
 * "create post" textarea to fit its content as the user types.
 * This prevents the textarea from showing a scrollbar and
 * provides a smoother typing experience.
 * 
 * DOM Event: input event (delegated via document)
 */
document.addEventListener('input', function(e) {
    if (e.target.classList.contains('create-post-textarea')) {
        // Reset height to auto to get correct scrollHeight
        e.target.style.height = 'auto';
        // Set height to match content
        e.target.style.height = (e.target.scrollHeight) + 'px';
    }
});
