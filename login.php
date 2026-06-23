<?php
require_once 'config.php';
if (isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf_token'] ?? '')) die("Błąd CSRF.");
    
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Wypełnij wszystkie pola.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            header("Location: index.php");
            exit;
        } else {
            $error = "Niepoprawny login lub hasło.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Multifora - Logowanie</title>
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
        .error { color: #ff3333; border: 1px solid #551111; padding: 10px; margin-bottom: 15px; background: #140202; text-align: center; }
        a { color: #ffffff; text-decoration: underline; }
        p { text-align: center; }
    </style>
</head>
<body>
<div class="box">
    <h2>[LOGOWANIE]</h2>
    
    <?php if(!empty($error)) echo "<div class='error'>".htmlspecialchars($error)."</div>"; ?>
    
    <form action="" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <div class="form-group">
            <label>Login:</label>
            <input type="text" name="username" required autocomplete="off" value="<?php echo htmlspecialchars($username ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>Hasło:</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit">Zaloguj się</button>
    </form>
    <p>Nie masz konta? <a href="register.php">Zarejestruj się</a></p>
    <p><a href="index.php"><- Powrót</a></p>
</div>
</body>
</html>