<?php
session_start();
$_SESSION['message'] = $_SESSION['message'] ?? null;
$type = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);
?>
<?php if ($message): ?>
    <div id="flash-message">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>
<script>
    // Hilangkan pesan setelah 3 detik (3000ms)
    setTimeout(() => {
        const flash = document.getElementById('flash-message');
        if (flash) {
            flash.style.transition = 'opacity 0.5s ease';
            flash.style.opacity = '0';
            setTimeout(() => flash.remove(), 500); // hapus dari DOM
        }
    }, 3000);
</script>
<?php
require_once 'config/config.php';
session_start();

// MODE EDIT : untuk switch tampilan dari table html ke form
$edit_author_id = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_mode'])) {
    $edit_author_id = (int)$_POST['edit_author_id'];
}

# CREATE AUTHOR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_author'])) {
    $author_name = trim($_POST['author_name']);

    if (!empty($author_name)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM authors WHERE name = ?");
            $stmt->execute([$author_name]);
            if ($stmt->fetch()) {
                $_SESSION['message'] = "Penulis '$author_name' sudah ada dalam database.";
                $_SESSION['message_type'] = 'warning';
            } else {
                $stmt = $pdo->prepare("INSERT INTO authors (name) VALUES (?)");
                $stmt->execute([$author_name]);
                $_SESSION['message'] = "Penulis '$author_name' berhasil ditambahkan!";
                $_SESSION['message_type'] = 'success';
            }
        } catch (PDOException $e) {
            $_SESSION['message'] = "Error menambahkan penulis: " . $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }
    } else {
        $_SESSION['message'] = "Nama penulis tidak boleh kosong.";
        $_SESSION['message_type'] = 'warning';
    }
    header("Location: authors.php");
    exit();
}

# DELETE AUTHOR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_author'])) {
    $author_id = (int)$_POST['delete_author'];
    try {
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM books WHERE author_id = ?");
        $stmt_check->execute([$author_id]);
        $book_count = $stmt_check->fetchColumn();

        if ($book_count > 0) {
            $_SESSION['message'] = "Tidak dapat menghapus penulis ini karena masih ada {$book_count} buku yang terkait.";
            $_SESSION['message_type'] = 'error';
        } else {
            $stmt = $pdo->prepare("DELETE FROM authors WHERE id = ?");
            $stmt->execute([$author_id]);
            if ($stmt->rowCount() > 0) {
                $_SESSION['message'] = "Penulis berhasil dihapus!";
                $_SESSION['message_type'] = 'success';
            } else {
                $_SESSION['message'] = "Penulis tidak ditemukan.";
                $_SESSION['message_type'] = 'warning';
            }
        }
    } catch (PDOException $e) {
        $_SESSION['message'] = "Error menghapus penulis: " . $e->getMessage();
        $_SESSION['message_type'] = 'error';
    }
    header("Location: authors.php");
    exit();
}

#UPDATE AUTHOR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_author'])) {
    $author_id = (int)$_POST['edit_author_id'];
    $new_name = trim($_POST['new_author_name']);

    if (!empty($new_name)) {
        try {
            $stmt_check = $pdo->prepare("SELECT id FROM authors WHERE name = ? AND id != ?");
            $stmt_check->execute([$new_name, $author_id]);
            if ($stmt_check->fetch()) {
                $_SESSION['message'] = "Penulis dengan nama '$new_name' sudah ada.";
                $_SESSION['message_type'] = 'warning';
            } else {
                $stmt = $pdo->prepare("UPDATE authors SET name = ? WHERE id = ?");
                $stmt->execute([$new_name, $author_id]);
                $_SESSION['message'] = "Penulis berhasil diperbarui.";
                $_SESSION['message_type'] = 'success';
            }
        } catch (PDOException $e) {
            $_SESSION['message'] = "Gagal memperbarui penulis: " . $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }
    } else {
        $_SESSION['message'] = "Nama penulis tidak boleh kosong.";
        $_SESSION['message_type'] = 'warning';
    }
    header("Location: authors.php");
    exit();
}

# GET AUTHOR
try {
    $stmt = $pdo->query("SELECT id, name FROM authors ORDER BY name");
    $authors = $stmt->fetchAll();
} catch (PDOException $e) {
    $_SESSION['message'] = "Error mengambil data penulis: " . $e->getMessage();
    $_SESSION['message_type'] = 'error';
    $authors = [];
}
include 'views/authors_list.html';
?>