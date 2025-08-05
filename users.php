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

// CREATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    if ($name && $email && $address) {
        try {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, address) VALUES (?, ?, ?)");
            $stmt->execute([$name, $email, $address]);

            $_SESSION['message'] = "User berhasil ditambahkan.";
            $_SESSION['message_type'] = "success";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $_SESSION['message'] = "Email sudah terdaftar.";
            } else {
                $_SESSION['message'] = "Gagal menambahkan user: " . $e->getMessage();
            }
            $_SESSION['message_type'] = "error";
        }
    } else {
        $_SESSION['message'] = "Semua field harus diisi.";
        $_SESSION['message_type'] = "error";
    }
    header("Location: users.php");
    exit;
}

//UPDATE
$edit_id = isset($_GET['edit']) ? (int) $_GET['edit'] : null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $id = (int) $_POST['id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);

    if ($name && $email && $address) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, address = ? WHERE id = ?");
            $stmt->execute([$name, $email, $address, $id]);

            $_SESSION['message'] = "User berhasil diperbarui.";
            $_SESSION['message_type'] = "success";
        } catch (PDOException $e) {
            $_SESSION['message'] = "Gagal update user: " . $e->getMessage();
            $_SESSION['message_type'] = "error";
        }
    } else {
        $_SESSION['message'] = "Semua field wajib diisi.";
        $_SESSION['message_type'] = "error";
    }

    header("Location: users.php");
    exit;
}

//DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = (int) $_POST['delete_id'];

    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM borrow_transactions WHERE user_id = ?");
    $stmt_check->execute([$id]);
    $transCount = $stmt_check->fetchColumn();
    if ($transCount > 0) {
        $_SESSION['message'] = "Tidak dapat menghapus Users ini karena masih ada {$transCount} transaksi yang terkait.";
        $_SESSION['message_type'] = 'error';
    }else{
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['message'] = "User berhasil dihapus.";
            $_SESSION['message_type'] = "success";
        } catch (PDOException $e) {
            $_SESSION['message'] = "Gagal menghapus user: " . $e->getMessage();
            $_SESSION['message_type'] = "error";
        }
    }
    header("Location: users.php");
    exit;
}

//GET
$stmt = $pdo->query("SELECT * FROM users ORDER BY name");
$users = $stmt->fetchAll();

require 'views/users_list.html';
