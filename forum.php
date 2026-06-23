<?php
require_once 'config.php';

$forumId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$userId = $_SESSION['user_id'] ?? null;

$stmt = $pdo->prepare("SELECT f.*, u.username AS admin_name FROM forums f JOIN users u ON f.admin_id = u.id WHERE f.id = ?");
$stmt->execute([$forumId]);
$forum = $stmt->fetch();

if (!$forum) { die("Forum nie istnieje."); }

$isMember = false;
if ($userId) {
    $stmt = $pdo->prepare("SELECT id FROM forum_members WHERE forum_id = ? AND user_id = ?");
    $stmt->execute([$forumId, $userId]);
    if ($stmt->fetch()) $isMember = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $userId && $isMember) {
    if (!check_csrf($_POST['csrf_token'] ?? '')) die("Błąd CSRF.");
    $message = trim($_POST['message'] ?? '');

    if (strlen($message) < 2 || strlen($message) > 2000) {
        $error_msg = "Wiadomość musi mieć od 2 do 2000 znaków.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO posts (forum_id, user_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$forumId, $userId, $message]);
        header("Location: forum.php?id=" . $forumId);
        exit;
    }
}

$stmt = $pdo->prepare("SELECT p.*, u.username FROM posts p JOIN users u ON p.user_id = u.id WHERE p.forum_id = ? ORDER BY p.created_at ASC");
$stmt->execute([$forumId]);
$posts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Multifora - <?php echo htmlspecialchars($forum['name']); ?></title>
    <style>
        body { background-color: #050505; color: #ffffff; font-family: "Courier New", monospace; padding: 10px; margin: 0; box-sizing: border-box; font-size: 15px; }
        .container { max-width: 900px; margin: 10px auto; border: 2px solid #005511; padding: 15px; background: #0c0c0c; }
        .forum-title-box { border-bottom: 2px dashed #005511; padding-bottom: 15px; margin-bottom: 20px; }
        
        .post { border-left: 3px solid #006622; margin-bottom: 15px; background: #111; padding: 12px; }
        .post-meta { font-size: 0.85em; color: #00cc44; margin-bottom: 8px; display: flex; flex-direction: column; gap: 2px; }
        @media (min-width: 600px) { .post-meta { flex-direction: row; gap: 10px; } }
        .post-content { word-break: break-word; white-space: pre-wrap; color: #ffffff; }
        
        form { background: #111; padding: 15px; border: 1px solid #004411; margin-top: 30px; }
        textarea { width: 100%; background: #050505; border: 1px solid #004411; color: #ffffff; padding: 12px; box-sizing: border-box; font-family: inherit; font-size: 15px; resize: vertical; }
        textarea:focus { outline: none; border-color: #00aa33; }
        
        button { background: #151515; color: #ffffff; border: 1px solid #006622; padding: 12px 25px; font-weight: bold; cursor: pointer; font-family: inherit; font-size: 15px; text-transform: uppercase; width: 100%; box-sizing: border-box; }
        button:hover { background: #004411; color: #fff; border-color: #00aa33; }
        @media (min-width: 600px) { button { width: auto; } }
        
        .badge { color:#050505; background:#00aa33; padding:1px 5px; font-size:0.8em; font-weight: bold; display: inline-block; }
        .error { color: #ff3333; border: 1px solid #551111; padding: 10px; margin-bottom: 15px; background: #140202; }
        a { color: #ffffff; text-decoration: none; border-bottom: 1px dashed #00aa33; }
        a:hover { color: #00cc44; border-bottom-style: solid; }
    </style>
</head>
<body>
<div class="container">
    <p><a href="index.php"><- Powrót do listy forów</a></p>
    
    <div class="forum-title-box">
        <h1 style="word-break: break-word; margin-top:0; color: #ffffff;"><?php echo htmlspecialchars($forum['name']); ?></h1>
        <p>Kategoria: <strong><?php echo htmlspecialchars($forum['category']); ?></strong> | Założyciel: <strong><?php echo htmlspecialchars($forum['admin_name']); ?></strong></p>
        <p style="color: #bbb; margin-bottom:0; word-break: break-word;"><?php echo htmlspecialchars($forum['description']); ?></p>
    </div>

    <h2>Wątek dyskusyjny</h2>
    <?php if (empty($posts)): ?>
        <p style="text-align: center; font-style: italic; color: #555; padding: 20px;">Brak postów. Bądź pierwszym użytkownikiem, który rozpocznie dyskusję!</p>
    <?php else: ?>
        <?php foreach ($posts as $post): ?>
            <div class="post">
                <div class="post-meta">
                    <div>Autor: <strong><?php echo htmlspecialchars($post['username']); ?></strong>
                    <?php if($post['user_id'] == $forum['admin_id']) echo "<span class='badge'>ADMINISTRATOR</span>"; ?></div>
                    <div style="color: #555;">Dnia: <?php echo $post['created_at']; ?></div>
                </div>
                <div class="post-content"><?php echo htmlspecialchars($post['message']); ?></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (isset($error_msg)) echo "<div class='error'>".htmlspecialchars($error_msg)."</div>"; ?>

    <?php if ($userId): ?>
        <?php if ($isMember): ?>
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <h3 style="margin-top:0; color: #ffffff;">Dodaj odpowiedź</h3>
                <textarea name="message" rows="4" required minlength="2" maxlength="2000" placeholder="Wpisz treść swojej wiadomości (2-2000 znaków)..."></textarea>
                <button type="submit">Wyślij na forum</button>
            </form>
        <?php else: ?>
            <p style="text-align: center; color: #ffaa00; border: 1px dashed #aa7700; padding: 12px; background: #140d00;">
                Musisz dołączyć do tego forum na stronie głównej, aby móc brać udział w dyskusji.
            </p>
        <?php endif; ?>
    <?php else: ?>
        <p style="text-align: center; color: #ffaa00; border: 1px dashed #aa7700; padding: 12px; background: #140d00;">
            Musisz się <a href="login.php">zalogować</a>, aby móc pisać posty.
        </p>
    <?php endif; ?>
</div>
</body>
</html>