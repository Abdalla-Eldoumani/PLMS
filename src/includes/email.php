<?php

function sendEmail($to, $subject, $body) {
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        'From: UCalgary Parking <noreply@ucalgary.ca>',
        'Reply-To: parking@ucalgary.ca',
        'X-Mailer: PHP/' . phpversion()
    ];
    
    return mail($to, $subject, $body, implode("\r\n", $headers));
}

function sendPasswordResetEmail($email, $resetLink) {
    $subject = "Password Reset Request - UCalgary Parking";
    
    $message = "Hello,\n\n";
    $message .= "You have requested to reset your password for your UCalgary Parking account.\n\n";
    $message .= "To reset your password, please click the following link:\n";
    $message .= $resetLink . "\n\n";
    $message .= "This link will expire in 1 hour.\n\n";
    $message .= "If you did not request a password reset, please ignore this email.\n\n";
    $message .= "Best regards,\nUCalgary Parking Team";
    
    return sendEmail($email, $subject, nl2br(htmlspecialchars($message)));
}
