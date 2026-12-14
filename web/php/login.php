<?php
session_start();

const USER_ACCESS = "ADM";
const PASSWORD_ACCESS = "gabriel";

function render_login(int $status, ?string $errorMessage = null): void
{
    http_response_code($status);

    $html = file_get_contents(__DIR__ . "../login.html");

    if ($errorMessage !== null) {
        // Substituição exata casando com o HTML
        $html = str_replace(
            '<div id="erro" style="display:none;" class="error-box">',
            '<div id="erro" style="display:block;" class="error-box">',
            $html
        );

        $html = str_replace(
            '<!-- ERROR_MSG -->',
            htmlspecialchars($errorMessage),
            $html
        );
    }

    echo $html;
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    render_login(200);
}

$username = isset($_POST['user']) ? trim((string) $_POST['user']) : '';
$password = isset($_POST['password']) ? trim((string) $_POST['password']) : '';

$isUserValid = hash_equals(USER_ACCESS, $username);
$isPasswordValid = hash_equals(PASSWORD_ACCESS, $password);

if ($isUserValid && $isPasswordValid) {
    session_regenerate_id(true);
    $_SESSION['auth'] = true;

    header('Location: ../nomines.html');
    exit;
}

if ($isUserValid && !$isPasswordValid) {
    render_login(401, "Incorrect Password");
}

render_login(401, "Incorrect User or Password");