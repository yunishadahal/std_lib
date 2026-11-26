<?php

declare(strict_types=1);

// Load centralised authentication and secure session handling
require_once __DIR__ . '/auth.php';

/**
 * Generate a random mathematical CAPTCHA.
 */
function generateCaptcha(): string
{
    $number1 = random_int(1, 20);
    $number2 = random_int(1, 20);

    $operator = random_int(0, 1);

    if ($operator === 0) {

        // Addition
        $answer = $number1 + $number2;

        $question = "$number1 + $number2";

    } else {

        // Subtraction without negative answers
        $larger = max($number1, $number2);
        $smaller = min($number1, $number2);

        $answer = $larger - $smaller;

        $question = "$larger - $smaller";
    }

    // Store CAPTCHA information in the server-side session
    $_SESSION['captcha_answer'] = $answer;

    $_SESSION['captcha_question'] = $question;

    // CAPTCHA expires after five minutes
    $_SESSION['captcha_expiry'] = time() + 300;

    return $question;
}


/**
 * Retrieve the current CAPTCHA question.
 * Generate a new challenge if missing or expired.
 */
function getCaptcha(): string
{
    if (
        !isset(
            $_SESSION['captcha_question'],
            $_SESSION['captcha_answer'],
            $_SESSION['captcha_expiry']
        )
        ||
        time() >= $_SESSION['captcha_expiry']
    ) {

        return generateCaptcha();
    }

    return $_SESSION['captcha_question'];
}


/**
 * Validate the CAPTCHA answer submitted by the user.
 */
function verifyCaptcha(mixed $input): bool
{
    $expectedAnswer = $_SESSION['captcha_answer'] ?? null;

    $expiry = $_SESSION['captcha_expiry'] ?? 0;

    // Clear CAPTCHA to prevent answer reuse
    clearCaptcha();

    // Reject missing or expired CAPTCHA
    if (
        $expectedAnswer === null ||
        time() >= $expiry
    ) {

        return false;
    }

    // Reject invalid input types
    if (!is_string($input)) {

        return false;
    }

    // Remove unnecessary whitespace
    $input = trim($input);

    // Validate numeric input
    if (
        $input === '' ||
        strlen($input) > 3 ||
        !ctype_digit($input)
    ) {

        return false;
    }

    // Compare the submitted and expected answers
    return (int) $input === $expectedAnswer;
}


/**
 * Remove the current CAPTCHA from the session.
 */
function clearCaptcha(): void
{
    unset(
        $_SESSION['captcha_answer'],
        $_SESSION['captcha_question'],
        $_SESSION['captcha_expiry']
    );
}