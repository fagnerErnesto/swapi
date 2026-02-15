<?php

// Test email script for mailhog
$to = getenv('MAIL_FROM_ADDRESS') ?: 'test@example.com';
$subject = 'Test Email from Task App';
$message = 'This is a test email sent from the Task App backend development environment.';
$headers = 'From: ' . (getenv('MAIL_FROM_ADDRESS') ?: 'noreply@taskapp.local') . "\r\n" .
           'Reply-To: ' . (getenv('MAIL_FROM_ADDRESS') ?: 'noreply@taskapp.local') . "\r\n" .
           'X-Mailer: PHP/' . phpversion();

// Configure mail to use mailhog
ini_set('SMTP', getenv('MAIL_HOST') ?: 'mailhog');
ini_set('smtp_port', getenv('MAIL_PORT') ?: 1025);

if (mail($to, $subject, $message, $headers)) {
    echo "<h1>✓ Email sent successfully!</h1>";
    echo "<p>Check mailhog at <a href='http://localhost:8025'>http://localhost:8025</a></p>";
    echo "<hr>";
    echo "<p><strong>To:</strong> $to</p>";
    echo "<p><strong>Subject:</strong> $subject</p>";
    echo "<p><strong>Message:</strong> $message</p>";
} else {
    echo "<h1>✗ Email failed to send</h1>";
    echo "<p>Check your mailhog configuration</p>";
}
