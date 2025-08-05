<?php
session_start();
$message = $_SESSION['message'] ?? null;
$type = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);
?>
<?php if ($message): ?>
    <div id="flash-message">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<?php
require_once 'config/config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
} else {
    echo "ID buku tidak ditemukan.";
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    $_SESSION['message'] = "Buku tidak ditemukan.";
    $_SESSION['message_type'] = "error";
    header("Location: index.php");
    exit;
}

try {
    $stmt_authors = $pdo->query("SELECT id, name FROM authors ORDER BY name");
    $authors = $stmt_authors->fetchAll();
} catch (PDOException $e) {
    echo "Gagal mengambil data penulis: " . $e->getMessage();
    exit;
}

if (isset($_POST['title'], $_POST['publication_year'], $_POST['author_id'])) {
    $title = $_POST['title'];
    $year = $_POST['publication_year'];
    $author_id = $_POST['author_id'];

    $stmt_update = $pdo->prepare("UPDATE books SET title = ?, publication_year = ?, author_id = ? WHERE id = ?");
    $success = $stmt_update->execute([$title, $year, $author_id, $id]);

    if ($success) {
        $_SESSION['message'] = "Buku berhasil diperbarui.";
        $_SESSION['message_type'] = "success";
        header("Location: index.php");
        exit;
    } else {
        $error = "Gagal mengupdate buku.";
    }
}

require 'views/edit_book_view.html';
?>
