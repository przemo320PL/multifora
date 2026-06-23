<?php
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    $checkUser = $pdo->prepare("SELECT id FROM users WHERE id = ?");
    $checkUser->execute([$_SESSION['user_id']]);
    if (!$checkUser->fetch()) {
        session_destroy();
        session_start();
        header("Location: index.php");
        exit;
    }
}

$errors = [];
$userId = $_SESSION['user_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $userId) {
    if (!check_csrf($_POST['csrf_token'] ?? '')) die("Błąd CSRF.");

    if (isset($_POST['join_forum_id'])) {
        $forumId = (int)$_POST['join_forum_id'];
        $stmt = $pdo->prepare("INSERT IGNORE INTO forum_members (forum_id, user_id) VALUES (?, ?)");
        $stmt->execute([$forumId, $userId]);
    }
    
    if (isset($_POST['leave_forum_id'])) {
        $forumId = (int)$_POST['leave_forum_id'];
        $stmt = $pdo->prepare("DELETE FROM forum_members WHERE forum_id = ? AND user_id = ?");
        $stmt->execute([$forumId, $userId]);
    }

    if (isset($_POST['create_forum'])) {
        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (strlen($name) < 3 || strlen($name) > 50) {
            $errors[] = "Nazwa forum musi mieć od 3 do 50 znaków.";
        }
        $allowed_categories = ['Technologia', 'Gry', 'Muzyka', 'Inne'];
        if (!in_array($category, $allowed_categories)) {
            $errors[] = "Wybrano nieprawidłową kategorię.";
        }
        if (strlen($description) < 10 || strlen($description) > 500) {
            $errors[] = "Opis forum musi mieć od 10 do 500 znaków.";
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("INSERT INTO forums (name, category, description, admin_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $category, $description, $userId]);
            $newForumId = $pdo->lastInsertId();
            
            $pdo->prepare("INSERT INTO forum_members (forum_id, user_id) VALUES (?, ?)")->execute([newForumId, $userId]);
            header("Location: index.php");
            exit;
        }
    }
}

$sql = "SELECT f.*, u.username AS admin_name,
        (SELECT COUNT(*) FROM forum_members fm WHERE fm.forum_id = f.id AND fm.user_id = :uid) AS is_member
        FROM forums f 
        JOIN users u ON f.admin_id = u.id 
        ORDER BY f.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':uid' => $userId ?? 0]);
$forums = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Multifora - Strona Główna</title>
    <style>
        body { background-color: #050505; color: #ffffff; font-family: "Courier New", monospace; padding: 10px; margin: 0; box-sizing: border-box; font-size: 15px; }
        .container { max-width: 950px; margin: 10px auto; border: 2px solid #005511; padding: 15px; background: #0c0c0c; box-shadow: 0 0 15px rgba(0,170,68,0.05); }
        h1, h2 { text-align: center; border-bottom: 2px dashed #005511; padding-bottom: 10px; text-transform: uppercase; color: #ffffff; }
        
        .nav-panel { background: #111; border: 1px dotted #004411; padding: 12px; margin-bottom: 20px; display: flex; flex-direction: column; gap: 10px; text-align: center; color: #ffffff; }
        @media (min-width: 600px) { .nav-panel { flex-direction: row; justify-content: space-between; text-align: left; } }

        form { margin-bottom: 30px; background: #111; padding: 15px; border: 1px solid #004411; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #ffffff; }
        input, select, textarea { width: 100%; background: #050505; border: 1px solid #004411; color: #ffffff; padding: 12px; box-sizing: border-box; font-family: inherit; font-size: 15px; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #00aa33; }
        
        button, .btn-link { background: #151515; color: #ffffff; border: 1px solid #006622; padding: 12px 20px; font-weight: bold; cursor: pointer; font-family: inherit; font-size: 15px; text-transform: uppercase; display: inline-block; text-align: center; width: 100%; box-sizing: border-box; }
        button:hover { background: #004411; color: #fff; border-color: #00aa33; }
        button.btn-danger { background: #220505; color: #ff5555; border: 1px solid #661111; }
        button.btn-danger:hover { background: #551111; color: #fff; }
        button.btn-nav { background: #050505; color: #ffffff; border: 1px solid #005511; }
        button.btn-nav:hover { background: #004411; color: #fff; }
        @media (min-width: 600px) { button { width: auto; } }

        .forum-card { border: 1px solid #003311; padding: 15px; margin-bottom: 15px; background: #0e0e0e; }
        .forum-header { display: flex; flex-direction: column; gap: 5px; border-bottom: 1px dotted #003311; padding-bottom: 8px; margin-bottom: 10px; color: #ffffff; }
        @media (min-width: 600px) { .forum-header { flex-direction: row; justify-content: space-between; align-items: center; } }
        
        .forum-footer { display: flex; flex-direction: column; gap: 10px; margin-top: 15px; border-top: 1px solid #151515; padding-top: 10px; }
        @media (min-width: 600px) { .forum-footer { flex-direction: row; justify-content: space-between; align-items: center; } }
        .actions-group { display: flex; flex-direction: column; gap: 10px; width: 100%; }
        @media (min-width: 600px) { .actions-group { flex-direction: row; width: auto; } }

        .error { color: #ff3333; border: 1px solid #551111; padding: 10px; margin-bottom: 15px; background: #140202; }
        a { color: #ffffff; text-decoration: none; border-bottom: 1px dashed #00aa33; }
        a:hover { color: #00cc44; border-bottom-style: solid; }
        .tag { background: #002205; color: #00cc44; border: 1px solid #004411; padding: 3px 8px; font-size: 0.85em; font-weight: bold; display: inline-block; }
    </style>
</head>
<body>
<div class="container">
    <h1>=== MULTIFORA ===</h1>

    <div class="nav-panel">
        <?php if ($userId): ?>
            <div>Zalogowany jako: <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></div>
            <div><a href="logout.php">[Wyloguj się]</a></div>
        <?php else: ?>
            <div>Przeglądasz w trybie gościa</div>
            <div><a href="login.php">[Logowanie]</a> | <a href="register.php">[Rejestracja]</a></div>
        <?php endif; ?>
    </div>

    <?php if(!empty($errors)) echo "<div class='error'>".implode('<br>', $errors)."</div>"; ?>

    <?php if ($userId): ?>
        <form action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="create_forum" value="1">
            <h2>Stwórz własne Forum</h2>
            <div class="form-group">
                <label>Nazwa Forum (3-50 znaków):</label>
                <input type="text" name="name" required minlength="3" maxlength="50" placeholder="np. Programowanie Mobilne">
            </div>
            <div class="form-group">
                <label>Kategoria:</label>
                <select name="category" required>
                    <option value="Technologia">Technologia</option>
                    <option value="Gry">Gry</option>
                    <option value="Muzyka">Muzyka</option>
                    <option value="Inne">Inne</option>
                </select>
            </div>
            <div class="form-group">
                <label>Opis Forum (10-500 znaków):</label>
                <textarea name="description" rows="3" required minlength="10" maxlength="500" placeholder="Opisz krótko tematykę forum..."></textarea>
            </div>
            <button type="submit">Utwórz i zarządzaj</button>
        </form>
    <?php else: ?>
        <p style="text-align: center; border: 1px dashed #aa7700; padding: 12px; color: #ffaa00; background: #140d00;">
            Zaloguj się, aby założyć własne forum.
        </p>
    <?php endif; ?>

    <h2>Dostępne Fora dyskusyjne</h2>
    <?php if (empty($forums)): ?>
        <p style="text-align: center; font-style: italic; color: #555;">Brak utworzonych forów.</p>
    <?php else: ?>
        <?php foreach ($forums as $forum): ?>
            <div class="forum-card">
                <div class="forum-header">
                    <div>
                        <span class="tag"><?php echo htmlspecialchars($forum['category']); ?></span>
                        <strong style="font-size: 1.15em; margin-left: 5px; color: #ffffff;"><?php echo htmlspecialchars($forum['name']); ?></strong>
                    </div>
                    <div>Admin: <strong><?php echo htmlspecialchars($forum['admin_name']); ?></strong></div>
                </div>
                <p style="word-break: break-word; margin: 5px 0; color: #ffffff;"><?php echo nl2br(htmlspecialchars($forum['description'])); ?></p>
                <div class="forum-footer">
                    <span style="font-size: 0.85em; color: #666;">Dodano: <?php echo $forum['created_at']; ?></span>
                    <div class="actions-group">
                        <?php if ($userId): ?>
                            <form action="" method="POST" style="margin:0; padding:0; border:none; background:none; width:100%;">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                <?php if ($forum['is_member'] > 0): ?>
                                    <input type="hidden" name="leave_forum_id" value="<?php echo $forum['id']; ?>">
                                    <button type="submit" class="btn-danger">Opuść</button>
                                <?php else: ?>
                                    <input type="hidden" name="join_forum_id" value="<?php echo $forum['id']; ?>">
                                    <button type="submit">Dołącz</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                        <a href="forum.php?id=<?php echo $forum['id']; ?>" style="width: 100%; border:none;">
                            <button type="button" class="btn-nav">Wejdź -></button>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>