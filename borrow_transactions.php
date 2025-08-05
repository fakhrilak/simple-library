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

# ADD TRANSACTION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_transaction'])) {
    $user_id = (int)$_POST['user_id'];
    $book_id = (int)$_POST['book_id'];
    $borrow_date = $_POST['borrow_date'];
    $return_date = !empty($_POST['return_date']) ? $_POST['return_date'] : null;
    $status = 0;

    $stmt = $pdo->prepare("INSERT INTO borrow_transactions (user_id, book_id, borrow_date, return_date, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $book_id, $borrow_date, $return_date, $status]);

    $_SESSION['message'] = "Transaksi berhasil ditambahkan.";
    $_SESSION['message_type'] = "success";
    header("Location: borrow_transactions.php");
    exit;
}

# UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id = (int)$_POST['id'];
    $status = (int)$_POST['status'];

    $stmt = $pdo->prepare("UPDATE borrow_transactions SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);

    $_SESSION['message'] = "Status transaksi berhasil diperbarui.";
    $_SESSION['message_type'] = "success";
    header("Location: borrow_transactions.php");
    exit;
}

# HANDLE UPDATE MODE
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : null;

# DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM borrow_transactions WHERE id = ?");
    $stmt->execute([$id]);

    $_SESSION['message'] = "Transaksi berhasil dihapus.";
    $_SESSION['message_type'] = "success";
    header("Location: borrow_transactions.php");
    exit;
}

# pencarian transaksi
try{
    $search_query_list = $_GET['search'] ?? '';
    $search_param_list = '%' . strtolower($search_query_list) . '%';

    $sql = "SELECT bt.*, u.name AS user_name, b.title AS book_title, b.book_code
            FROM borrow_transactions bt
            JOIN users u ON bt.user_id = u.id
            JOIN books b ON bt.book_id = b.id";

    if (!empty($search_query_list)) {
        $sql .= " WHERE LOWER(b.title) LIKE ? OR LOWER(b.book_code) LIKE ?";
    }

    $sql .= " ORDER BY bt.borrow_date DESC";

    $stmt = $pdo->prepare($sql);
    if (!empty($search_query_list)) {
        $stmt->execute([$search_param_list, $search_param_list]);
    } else {
        $stmt->execute();
    }
    $transactions = $stmt->fetchAll();
}catch (PDOException $e) {
    $_SESSION['message'] = "Error";
    $_SESSION['message_type'] = "error";
    header("Location: borrow_transactions.php");
    exit;
}

# pencarian buku untuk dilakukan transaksi
$books_search_term = $_GET['book_search'] ?? '';
$books_search_param = '%' . strtolower($books_search_term) . '%';

$books_sql = "SELECT id, title, book_code FROM books";
if (!empty($books_search_term)) {
    $books_sql .= " WHERE LOWER(title) LIKE ? OR LOWER(book_code) LIKE ?";
}
$books_sql .= " ORDER BY title ASC";
$stmt_books = $pdo->prepare($books_sql);
if (!empty($books_search_term)) {
    $stmt_books->execute([$books_search_param, $books_search_param]);
} else {
    $stmt_books->execute();
}
$books = $stmt_books->fetchAll();

# mengambil user untuk dilakukan transaksi
$users = $pdo->query("SELECT id, name FROM users")->fetchAll();

require 'views/borrow_transactions_list.html';
?>