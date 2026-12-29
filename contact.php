<?php
// Contact form: validate the input, then INSERT it into "messages"
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';

$name = $email = $message = '';
$errors = [];

// This runs only when the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Server-side validation
    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Enter your name (up to 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($message) < 10 || strlen($message) > 2000) {
        $errors[] = 'Your message must be 10 to 2000 characters.';
    }

    if (!$errors) {
        $stmt = mysqli_prepare($conn, "INSERT INTO messages (name, email, message) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $name, $email, $message);
        mysqli_stmt_execute($stmt);

        // Redirect so that refreshing does not send the message twice
        header('Location: contact.php?sent=1');
        exit;
    }
}

// HTML starts here, after any redirect
require_once __DIR__ . '/includes/header.php';
?>
<h2>Contact us</h2>

<?php if (isset($_GET['sent'])): ?>
    <p class="success">Your message has been sent.</p>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <p class="error"><?= e($error) ?></p>
<?php endforeach; ?>

<form method="post" action="contact.php">
    <label for="name">Name</label>
    <input type="text" id="name" name="name" maxlength="100" required value="<?= e($name) ?>">

    <label for="email">Email</label>
    <input type="email" id="email" name="email" maxlength="100" required value="<?= e($email) ?>">

    <label for="message">Message</label>
    <textarea id="message" name="message" rows="6" minlength="10" maxlength="2000" required><?= e($message) ?></textarea>

    <button type="submit">Send message</button>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
