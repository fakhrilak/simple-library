<?php
session_start();
$_SESSION['message'] =$_SESSION['message'] ?? null;
$type = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);
?>
<?php if ($message): ?>
    <div id="flash-message">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>
<script>
    setTimeout(() => {
        const flash = document.getElementById('flash-message');
        if (flash) {
            flash.style.transition = 'opacity 0.5s ease';
            flash.style.opacity = '0';
            setTimeout(() => flash.remove(), 500);
        }
    }, 3000);
</script>

<?php
require_once 'config/config.php';
session_start();


// CREATE BOOK
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    $title = trim($_POST['title']);
    $publication_year = (int)$_POST['publication_year'];
    $author_id = (int)$_POST['author_id'];

    if (!empty($title) && $publication_year > 0 && $author_id > 0) {
        try {
            do {
                $random_number = str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
                $book_code = 'BOOK-' . $random_number;

                $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM books WHERE book_code = ?");
                $stmt_check->execute([$book_code]);
                $exists = $stmt_check->fetchColumn();
            } while ($exists > 0);

            $stmt = $pdo->prepare("INSERT INTO books (title, publication_year, author_id, book_code) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $publication_year, $author_id, $book_code]);

            $stmt_author = $pdo->prepare("SELECT name FROM authors WHERE id = ?");
            $stmt_author->execute([$author_id]);
            $author_name_for_msg = $stmt_author->fetchColumn();

            $_SESSION['message'] ="Buku '$title' oleh '$author_name_for_msg' berhasil ditambahkan dengan kode <strong>$book_code</strong>!";
            $_SESSION['message_type'] = 'success';
        } catch (PDOException $e) {
            $_SESSION['message'] ="Error menambahkan buku: " . $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }
    } else {
        $_SESSION['message'] ="Semua kolom harus diisi dengan benar.";
        $_SESSION['message_type'] = 'warning';
    }
    header("Location: index.php");
    exit();
}

// DELETE BOOK
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_book'])) {
    $book_id = (int)$_POST['delete_book'];

    try {
        $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
        $stmt->execute([$book_id]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['message'] ="Buku berhasil dihapus.";
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] ="Buku tidak ditemukan.";
            $_SESSION['message_type'] = 'warning';
        }
    } catch (PDOException $e) {
        $_SESSION['message'] ="Gagal menghapus buku: " . $e->getMessage();
        $_SESSION['message_type'] = 'error';
    }

    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $message_type;
    header("Location: index.php");
    exit();
}


// GET BOOK
try {
    $stmt_books = $pdo->query("SELECT b.id, b.title, b.publication_year, a.name AS author_name
                               FROM books b
                               JOIN authors a ON b.author_id = a.id
                               ORDER BY a.name, b.title");
    $books = $stmt_books->fetchAll();
} catch (PDOException $e) {
    $_SESSION['message'] ="Error mengambil data buku: " . $e->getMessage();
    $_SESSION['message_type'] = 'error';
    $books = [];
}

// GET USER
try {
    $stmt_authors_dropdown = $pdo->query("SELECT id, name FROM authors ORDER BY name");
    $authors_dropdown = $stmt_authors_dropdown->fetchAll();
} catch (PDOException $e) {
    $_SESSION['message'] ="Error mengambil daftar penulis untuk dropdown: " . $e->getMessage();
    $_SESSION['message_type'] = 'error';
    $authors_dropdown = [];
}


include 'views/books_list.html';
?>