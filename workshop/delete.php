<?php
require __DIR__ . '/connect.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT CourseID, CourseName, CourseImage FROM Course WHERE CourseID = :id');
$stmt->execute(['id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $pdo->prepare('DELETE FROM Course WHERE CourseID = :id');
        $stmt->execute(['id' => $id]);

        if (!empty($row['CourseImage'])) {
            $path = __DIR__ . '/uploads/' . basename($row['CourseImage']);
            if (is_file($path)) {
                unlink($path);
            }
        }

        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        exit('Something went wrong. Please try again.');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Course - Student Learning Resource Platform</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <h1>Student Learning Resource Platform</h1>
        <p>Your place to learn and explore</p>
    </header>

    <nav>
        <a href="index.php">Home</a>
        <a href="index.php#resources">Learning Resources</a>
        <a href="index.php#courses">Courses</a>
        <a href="index.php#media">Media</a>
        <a href="add.php">Add Course</a>
    </nav>

    <main class="container">
        <div class="content">
            <section>
                <h2>Delete Course</h2>
                <p>Are you sure you want to delete <strong><?= htmlspecialchars($row['CourseName']) ?></strong>?</p>

                <form method="post">
                    <button type="submit">Yes, delete</button>
                    <a href="index.php">Cancel</a>
                </form>
            </section>
        </div>
    </main>

    <footer>
        <p>&copy; 2026 Student Learning Resource Platform</p>
    </footer>

</body>
</html>
