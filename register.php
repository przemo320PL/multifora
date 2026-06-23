<?php
require_once 'config.php';
if (isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf_token'] ?? '')) die("Błąd CSRF.");

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if (strlen($username) < 3 || strlen($username) > 20) {
        $errors[] = "Nazwa użytkownika musi mieć od 3 do 20 znaków.";
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = "Nazwa użytkownika może zawierać tylko litery, cyfry i podkreślenia.";
    }
    if (strlen($password) < 8) {
        $errors[] = "Hasło musi mieć co najmniej 8 znaków.";
    }
    if ($password !== $password_confirm) {
        $errors[] = "Podane hasła nie są identyczne.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->execute([':username' => $username]);
        if ($stmt->fetch()) {
            $errors[] = "Ta nazwa użytkownika jest już zajęta.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (:username, :password)");
            $stmt->execute([':username' => $username, ':password' => $hashed]);
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Multifora - Rejestracja</title>
    <style>
        body { background: #050505; color: #ffffff; font-family: "Courier New", monospace; padding: 10px; margin: 0; box-sizing: border-box; }
        .box { max-width: 450px; margin: 30px auto; border: 2px solid #005511; padding: 20px; background: #0c0c0c; box-shadow: 0 0 15px rgba(0,170,68,0.05); }
        h2 { text-align: center; border-bottom: 2px dashed #005511; padding-bottom: 10px; margin-top: 0; color: #ffffff; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #ffffff; }
        input { width: 100%; background: #050505; border: 1px solid #004411; color: #ffffff; padding: 12px; box-sizing: border-box; font-family: inherit; font-size: 16px; }
        input:focus { background: #111; outline: none; border-color: #00aa33; }
        button { background: #111; color: #ffffff; border: 1px solid #007722; padding: 12px; width: 100%; font-weight: bold; cursor: pointer; font-family: inherit; font-size: 16px; text-transform: uppercase; margin-top: 10px; }
        button:hover { background: #004411; color: #fff; border: 1px solid #00aa33; }
        .error { color: #ff3333; border: 1px solid #551111; padding: 10px; margin-bottom: 15px; background: #140202; }
        .success { color: #ffffff; border: 1px solid #005511; padding: 10px; margin-bottom: 15px; background: #021402; text-align: center; }
        a { color: #ffffff; text-decoration: underline; }
        p { text-align: center; }
    </style>
</head>
<body>
<div class="box">
    <h2>[REJESTRACJA]</h2>
    
    <?php if (!empty($errors)): ?>
        <div class="error"><?php foreach($errors as $e) echo "<div>• ".htmlspecialchars($e)."</div>"; ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success">Konto zostało utworzone!<br><br><a href="login.php">ZALOGUJ SIĘ</a></div>
    <?php else: ?>
        <form action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <div class="form-group">
                <label>Login:</label>
                <input type="text" name="username" required minlength="3" maxlength="20" pattern="^[a-zA-Z0-9_]+$" autocomplete="off" value="<?php echo htmlspecialchars($username ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Hasło:</label>
                <input type="password" name="password" required minlength="8">
            </div>
            <div class="form-group">
                <label>Powtórz hasło:</label>
                <input type="password" name="password_confirm" required minlength="8">
            </div>
            <button type="submit">Załóż konto</button>
        </form>
    <?php endif; ?>
    <p><a href="index.php"><- Powrót</a></p>
</div>
</body>
</html>