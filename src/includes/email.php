<?php
/**
 * Email notification utility for the parking management system
 * 
 * This file contains functions for sending various types of email notifications
 * to users regarding their parking bookings, payments, and other system events.
 */

/**
 * Send an email notification
 * 
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $body Email body (HTML)
 * @param string $textBody Plain text version of the email body
 * @return bool Whether the email was sent successfully
 */
function sendEmail($to, $subject, $body, $textBody = '') {
    // If no plain text version is provided, create one by stripping HTML
    if (empty($textBody)) {
        $textBody = strip_tags($body);
    }
    
    // Email headers
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        'From: UCalgary Parking <noreply@ucalgary.ca>',
        'Reply-To: parking@ucalgary.ca',
        'X-Mailer: PHP/' . phpversion()
    ];
    
    // Send the email
    return mail($to, $subject, $body, implode("\r\n", $headers));
}

/**
 * Send a password reset email to the user
 * 
 * @param string $email User's email address
 * @param string $resetLink The password reset link
 * @return bool Whether the email was sent successfully
 */
function sendPasswordResetEmail($email, $resetLink) {
    $subject = "Password Reset Request - UCalgary Parking";
    
    $message = "Hello,\n\n";
    $message .= "You have requested to reset your password for your UCalgary Parking account.\n\n";
    $message .= "To reset your password, please click the following link:\n";
    $message .= $resetLink . "\n\n";
    $message .= "This link will expire in 1 hour.\n\n";
    $message .= "If you did not request a password reset, please ignore this email.\n\n";
    $message .= "Best regards,\nUCalgary Parking Team";
    
    return sendEmail($email, $subject, '', $message);
}
