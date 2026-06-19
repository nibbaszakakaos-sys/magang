<?php
include 'db.php';
$res = mysqli_query($conn, "SELECT id, password FROM users");
while ($u = mysqli_fetch_assoc($res)) {
    // Only hash if not already hashed (bcrypt hashes start with $2y$)
    if (!str_starts_with($u['password'], '$2y$')) {
        $hash = password_hash($u['password'], PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'si', $hash, $u['id']);
        mysqli_stmt_execute($stmt);
    }
}
echo "Migration complete!";
?>