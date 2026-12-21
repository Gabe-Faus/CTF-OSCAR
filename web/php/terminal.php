<?php
session_start();

header('Content-Type: text/plain');

$cmd = trim($_POST['cmd'] ?? '');
if ($cmd === '') {
    exit;
}

// Diretorio onde o invasor começa
$HOME_RESET = '/home';
if (!isset($_SESSION['cwd']) || !is_dir($_SESSION['cwd'])) {
    $_SESSION['cwd'] = $HOME_RESET;
}

// Aqui eu bloqueio os comandos que quero
$blacklist = [
    '/\bcat\b/i',
    '/\bpython3?\b/i',
    '/\bsteghide\b/i',
    '/\bless\b/i',
    '/\bsudo\b/i'
];
foreach ($blacklist as $pattern) {
    if (preg_match($pattern, $cmd)) {
        echo "bash: command not found or permission denied\n";
        exit;
    }
}

// Aqui a gnt trata o cd e mantem o pwd atualizado
if (preg_match('/^cd(\s+(.*))?$/', $cmd, $m)) {
    $target = trim($m[2] ?? '');
    if ($target === '' || $target === '~') {
        $_SESSION['cwd'] = $HOME_RESET;
        exit;
    }
    $candidate = $target[0] === '/'
        ? $target
        : $_SESSION['cwd'] . '/' . $target;

    $real = realpath($candidate);
    if ($real !== false && is_dir($real)) {
        $_SESSION['cwd'] = $real;
    } else {
        echo "bash: cd: $target: No such file or directory\n";
    }
    exit;
}

// Executa o resto normalmente, sempre a partir do cwd guardado na sessão
$safeCwd = escapeshellarg($_SESSION['cwd']);
$output = shell_exec("cd $safeCwd 2>&1 && ($cmd) 2>&1");
echo htmlspecialchars($output ?? '', ENT_QUOTES, 'UTF-8');