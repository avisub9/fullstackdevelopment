<?php
require __DIR__ . '/connect.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT CourseID, CourseName, Description, LengthWeeks, LevelID FROM Course WHERE CourseID = :id');
$stmt->execute(['id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    header('Location: index.php');
    exit;
}

$levelsStmt = $pdo->query('SELECT LevelID, LevelName FROM CourseLevel ORDER BY LevelID');
$levels = $levelsStmt->fetchAll();

$errors = [];
$courseName = $row['CourseName'];
$description = $row['Description'] ?? '';
$lengthWeeks = $row['LengthWeeks'] !== null ? (string) $row['LengthWeeks'] : '';
$levelId = $row['LevelID'] !== null ? (string) $row['LevelID'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $courseName = trim($_POST['course_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $lengthWeeks = trim($_POST['length_weeks'] ?? '');
    $levelId = $_POST['level_id'] ?? '';

    if ($courseName === '' || mb_strlen($courseName) > 150) {
        $errors[] = 'Course name is required and must be 150 characters or less.';
    }

    $weeksInt = null;
    if ($lengthWeeks !== '') {
        $weeksInt = filter_var($lengthWeeks, FILTER_VALIDATE_INT);
        if ($weeksInt === false || $weeksInt < 1) {
            $errors[] = 'Length in weeks must be a positive whole number.';
        }
    }

    $levelInt = null;
    if ($levelId !== '') {
        $levelInt = filter_var($levelId, FILTER_VALIDATE_INT);
        $validLevelIds = array_column($levels, 'LevelID');
        if ($levelInt === false || !in_array($levelInt, $validLevelIds)) {
            $errors[] = 'Please select a valid course level.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE Course
             SET CourseName = :name,
                 Description = :desc,
                 LengthWeeks = :weeks,
                 LevelID = :level
             WHERE CourseID = :id'
        );
        $stmt->execute([
            'name' => $courseName,
            'desc' => $description !== '' ? $description : null,
            'weeks' => $weeksInt,
            'level' => $levelInt,
            'id' => $id,
        ]);
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Course - Student Learning Resource Platform</title>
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
                <h2>Edit Course</h2>

                <?php if ($errors): ?>
                    <ul class="errors">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form method="post">
                    <div>
                        <label for="course_name">Course Name *</label><br>
                        <input type="text" id="course_name" name="course_name"
                               value="<?= htmlspecialchars($courseName) ?>">
                    </div>
                    <br>

                    <div>
                        <label for="description">Description</label><br>
                        <textarea id="description" name="description" rows="4"><?= htmlspecialchars($description) ?></textarea>
                    </div>
                    <br>

                    <div>
                        <label for="length_weeks">Length (Weeks)</label><br>
                        <input type="number" id="length_weeks" name="length_weeks" min="1"
                               value="<?= htmlspecialchars($lengthWeeks) ?>">
                    </div>
                    <br>

                    <div>
                        <label for="level_id">Course Level</label><br>
                        <select id="level_id" name="level_id">
                            <option value="">-- Select Level --</option>
                            <?php foreach ($levels as $lvl): ?>
                                <option value="<?= (int) $lvl['LevelID'] ?>"
                                    <?= ((string) $levelId === (string) $lvl['LevelID']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($lvl['LevelName']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <br>

                    <button type="submit">Save Changes</button>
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
