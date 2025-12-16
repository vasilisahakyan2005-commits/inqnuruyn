<?php
session_start();
// 🔌 Database Connection
$pdo = new PDO("mysql:host=localhost;dbname=forum;charset=utf8", "root", "", [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);
// 📦 Classes
class User {
    public static function register($pdo, $email, $password, $name, $avatar) {
        $stmt = $pdo->prepare("INSERT INTO users (email, password, name, avatar) VALUES (?, ?, ?, ?)");
        $hash = password_hash($password, PASSWORD_BCRYPT);
        return $stmt->execute([$email, $hash, $name, $avatar]);
    }
    public static function isEmailUnique($pdo, $email) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->rowCount() === 0;
    }
    public static function login($pdo, $email, $password) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }
}

class Question {
    public static function add($pdo, $title, $content, $user_id) {
        $stmt = $pdo->prepare("INSERT INTO questions (title, content, user_id) VALUES (?, ?, ?)");
        return $stmt->execute([$title, $content, $user_id]);
    }
    public static function all($pdo) {
        return $pdo->query("SELECT * FROM questions ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    }
}

class Comment {
    public static function add($pdo, $content, $user_id, $question_id) {
        $stmt = $pdo->prepare("INSERT INTO comments (content, user_id, question_id) VALUES (?, ?, ?)");
        return $stmt->execute([$content, $user_id, $question_id]);
    }
    public static function all($pdo, $question_id) {
        $stmt = $pdo->prepare("SELECT * FROM comments WHERE question_id = ?");
        $stmt->execute([$question_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
// 🔁 Actions
if (isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'register':
            if (User::isEmailUnique($pdo, $_POST['email'])) {
                $avatar = '';
                if ($_FILES['avatar']['name']) {
                    $avatar = 'uploads/' . basename($_FILES['avatar']['name']);
                    move_uploaded_file($_FILES['avatar']['tmp_name'], $avatar);
                }
                User::register($pdo, $_POST['email'], $_POST['password'], $_POST['name'], $avatar);
                echo "<p>Registered! You can now <a href='?page=login'>login</a>.</p>";
            } else {
                echo "<p>Email already taken.</p>";
            }
            break;

        case 'login':
            $user = User::login($pdo, $_POST['email'], $_POST['password']);
            if ($user) {
                $_SESSION['user'] = $user;
                header("Location: forum.php");
                exit;
            } else {
                echo "<p>Invalid credentials</p>";
            }
            break;

        case 'logout':
            session_destroy();
            header("Location: forum.php");
            exit;

        case 'ask':
            if (isset($_SESSION['user'])) {
                Question::add($pdo, $_POST['title'], $_POST['content'], $_SESSION['user']['id']);
            }
            break;

        case 'comment':
            if (isset($_SESSION['user'])) {
                Comment::add($pdo, $_POST['content'], $_SESSION['user']['id'], $_POST['question_id']);
            }
            break;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Mini Forum</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>🗣️ Mini Forum</h1>
    <?php if (isset($_SESSION['user'])): ?>
        <p>Welcome, <?= htmlspecialchars($_SESSION['user']['name']) ?> |
        <form method="post" style="display:inline;">
            <input type="hidden" name="action" value="logout">
            <button type="submit">Logout</button>
        </form>
        </p>

        <!-- Ask Question -->
        <h3>Ask a question</h3>
        <form method="post">
            <input type="hidden" name="action" value="ask">
            Title: <input type="text" name="title" required><br>
            Content:<br>
            <textarea name="content" required></textarea><br>
            <button type="submit">Post</button>
        </form>
    <?php else: ?>
        <h3>Register</h3>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="register">
            Email: <input type="email" name="email" required><br>
            Name: <input type="text" name="name" required><br>
            Password: <input type="password" name="password" required><br>
            Avatar: <input type="file" name="avatar"><br>
            <button type="submit">Register</button>
        </form>
        <h3>Login</h3>
        <form method="post">
            <input type="hidden" name="action" value="login">
            Email: <input type="email" name="email" required><br>
            Password: <input type="password" name="password" required><br>
            <button type="submit">Login</button>
        </form>
    <?php endif; ?>
    <hr>
    <h2>All Questions</h2>
    <?php foreach (Question::all($pdo) as $q): ?>
        <div style="border:1px solid #ccc; margin:10px; padding:10px;">
            <strong><?= htmlspecialchars($q['title']) ?></strong><br>
            <p><?= nl2br(htmlspecialchars($q['content'])) ?></p>
            <h4>Comments:</h4>
            <?php foreach (Comment::all($pdo, $q['id']) as $c): ?>
                <p>- <?= htmlspecialchars($c['content']) ?></p>
            <?php endforeach; ?>
            <?php if (isset($_SESSION['user'])): ?>
                <form method="post">
                    <input type="hidden" name="action" value="comment">
                    <input type="hidden" name="question_id" value="<?= $q['id'] ?>">
                    <input type="text" name="content" placeholder="Write comment..." required>
                    <button type="submit">Comment</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</body>
</html>