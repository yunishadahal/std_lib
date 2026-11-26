<?php

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

error_reporting(E_ALL);

require_once __DIR__ . '/inc/bootstrap.php';
require_once __DIR__ . '/inc/captcha.php';

// Redirect authenticated users
if (is_logged_in()) {

    header('Location: ' . BASE_URL . 'index.php');

    exit;
}

// Default form values
$fullName = '';
$username = '';
$email = '';

$errors = [];


/**
 * Safely retrieve submitted form values.
 */
function registrationInput(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}


/**
 * Process registration form submission.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Retrieve form inputs
    $fullName = registrationInput('full_name');
    $username = registrationInput('username');
    $email = strtolower(registrationInput('email'));

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $csrfToken = $_POST['csrf_token'] ?? '';

    $captchaAnswer = $_POST['captcha_answer'] ?? '';

    // Validate CSRF token
    if (!validate_csrf_token($csrfToken)) {

        $errors[] =
            'Invalid security token. Please try again.';
    }

    // Validate full name
    if (
        mb_strlen($fullName) < 2 ||
        mb_strlen($fullName) > 100
    ) {

        $errors[] =
            'Full name must contain between 2 and 100 characters.';
    }

    // Validate username
    if (
        !preg_match(
            '/^[a-zA-Z0-9_]{3,50}$/',
            $username
        )
    ) {

        $errors[] =
            'Username must contain 3–50 letters, numbers or underscores.';
    }

    // Validate email address
    if (
        strlen($email) > 191 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $errors[] =
            'Please enter a valid email address.';
    }

    // Validate password input types
    if (
        !is_string($password) ||
        !is_string($confirmPassword)
    ) {

        $errors[] = 'Invalid password input.';

    } else {

        // Password length validation
        if (
            strlen($password) < 12 ||
            strlen($password) > 72 ||
            str_contains($password, "\0")
        ) {

            $errors[] =
                'Password must contain between 12 and 72 bytes and no null characters.';
        }

        // Password confirmation
        if ($password !== $confirmPassword) {

            $errors[] =
                'Passwords do not match.';
        }
    }

    // Only validate CAPTCHA after a valid CSRF check
    if (validate_csrf_token($csrfToken)) {

        if (!verifyCaptcha($captchaAnswer)) {

            $errors[] =
                'Incorrect or expired CAPTCHA. Please try again.';
        }
    }

    // Continue only when validation succeeds
    if (empty($errors)) {

        try {

            $pdo = getPDO();

            // Check for an existing username or email
            $check = $pdo->prepare(
                'SELECT id
                 FROM users
                 WHERE username = :username
                 OR email = :email
                 LIMIT 1'
            );

            $check->execute([
                'username' => $username,
                'email' => $email
            ]);

            if ($check->fetch()) {

                $errors[] =
                    'Unable to register with these account details.';

            } else {

                // Hash the password securely
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Insert new student account
                $stmt = $pdo->prepare(
                    'INSERT INTO users (
                        full_name,
                        username,
                        email,
                        password_hash,
                        role,
                        status
                    ) VALUES (
                        :full_name,
                        :username,
                        :email,
                        :password_hash,
                        :role,
                        :status
                    )'
                );

                $stmt->execute([

                    'full_name' => $fullName,

                    'username' => $username,

                    'email' => $email,

                    'password_hash' => $passwordHash,

                    'role' => 'student',

                    'status' => 'active'

                ]);

                // Store success notification
                $_SESSION['success_message'] =
                    'Registration successful! You can now log in.';

                // Redirect to login page
                header(
                    'Location: ' . BASE_URL . 'login.php',
                    true,
                    303
                );

                exit;
            }

        } catch (PDOException $e) {

            // Log the error privately
            error_log(
                'Registration error: ' . $e->getMessage()
            );

            // Handle duplicate records safely
            if ((string) $e->getCode() === '23000') {

                $errors[] =
                    'Unable to register with these account details.';

            } else {

                $errors[] =
                    'Registration is currently unavailable. Please try again later.';
            }
        }
    }
}

// Generate security tokens
$csrfToken = generate_csrf_token();

$captchaQuestion = getCaptcha();

// Render registration template
echo $twig->render('register.twig', [

    'site_name' => SITE_NAME,

    'errors' => $errors,

    'csrf_token' => $csrfToken,

    'captcha_question' => $captchaQuestion,

    'form' => [

        'full_name' => $fullName,

        'username' => $username,

        'email' => $email

    ]

]);