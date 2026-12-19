<?php
require __DIR__ . '/connect.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT CourseID, CourseName, Description, LengthWeeks, LevelID, CourseImage FROM Course WHERE CourseID = :id');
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

    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $imageFile = null;
    $imagePath = null;
    $mime = null;
    $file = $_FILES['file'] ?? null;

    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;
        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE Course
                 SET CourseName = :name,
                     Description = :desc,
                     LengthWeeks = :weeks,
                     LevelID = :level,
                     CourseImage = COALESCE(:image, CourseImage)
                 WHERE CourseID = :id'
            );
            $stmt->execute([
                'name' => $courseName,
                'desc' => $description !== '' ? $description : null,
                'weeks' => $weeksInt,
                'level' => $levelInt,
                'image' => $imageFile,
                'id' => $id,
            ]);

            if ($imageFile !== null && !empty($row['CourseImage'])) {
                $oldPath = __DIR__ . '/uploads/' . basename($row['CourseImage']);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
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

                <form method="post" enctype="multipart/form-data">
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

                    <div>
                        <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label><br>
                        <input type="file" id="file" name="file"
                               accept="image/jpeg,image/png,image/webp">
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
