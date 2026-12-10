<?php
require __DIR__ . '/includes/bootstrap.php';

require_post();

if (!same_origin_request()) {
    http_response_code(403);
    exit('Forbidden.');
}

verify_csrf();

$return = safe_contact_return((string) ($_POST['return'] ?? ''));
$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));
$honeypot = trim((string) ($_POST['website'] ?? ''));

$_SESSION['old_contact'] = ['name' => $name, 'email' => $email, 'message' => $message];

$errors = [];
if ($honeypot !== '') {
    $errors[] = 'Could not send your message.';
}
if (strlen($name) < 2 || strlen($name) > 60) {
    $errors[] = 'Please enter a name between 2 and 60 characters.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
if (strlen($message) < 5 || strlen($message) > 3000) {
    $errors[] = 'Please enter a message between 5 and 3000 characters.';
}

$ipHash = client_ip_hash();
if ($errors === [] && !contact_allowed($ipHash)) {
    $errors[] = 'Too many messages in a short time. Please try again later.';
}

if ($errors !== []) {
    contact_flash('error', implode(' ', $errors));
    redirect($return);
}

$name = str_replace(["\r", "\n"], ' ', $name);
$email = str_replace(["\r", "\n"], '', $email);

$subject = 'New message from the blog contact form';
$body = "Name: " . $name . "\n"
    . "Email: " . $email . "\n"
    . "Sent: " . now() . "\n\n"
    . "Message:\n" . $message . "\n";

$headers = [
    'From: ' . CONTACT_FROM_NAME . ' <' . CONTACT_FROM . '>',
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'X-Mailer: PHP/' . phpversion(),
];

$sent = false;
if (function_exists('mail')) {
    $sent = @mail(CONTACT_EMAIL, $subject, $body, implode("\r\n", $headers));
}

if (!$sent) {
    contact_flash('error', 'Sorry, the message could not be sent. Please email ' . CONTACT_EMAIL . ' directly.');
    redirect($return);
}

record_contact_attempt($ipHash);
unset($_SESSION['old_contact']);
contact_flash('success', 'Thanks! Your message has been sent.');
redirect($return);
