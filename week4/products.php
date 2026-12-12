
<?php
require 'connect.php';
$stmt = $pdo->query('SELECT * FROM Products ORDER BY ProductID');
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Products</title>
</head>
<body>
    <h1>Products</h1>

<p><a href="add.php">Add product</a></p>


    
<table>
    <tr><th>Name</th><th>Price</th><th>Actions</th></tr>
    <?php foreach ($products as $row): ?>
        <tr>
            <td><?= htmlspecialchars($row['ProductName']) ?></td>
            <td><?= htmlspecialchars($row['Price']) ?></td>
            <td>
                <a href="edit.php?id=<?= (int) $row['ProductID'] ?>">Edit</a>
                <a href="delete.php?id=<?= (int) $row['ProductID'] ?>">Delete</a>
            </td>
        </tr>
    <?php endforeach; ?>
</table>


</body>
</html>

