<?php
require __DIR__ . '/connect.php';

$levelsStmt = $pdo->query('SELECT LevelID, LevelName FROM CourseLevel ORDER BY LevelID');
$levels = $levelsStmt->fetchAll();

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'c.CourseName LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if ($filter !== '') {
    $where[] = 'c.LevelID = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM Course c LEFT JOIN CourseLevel l ON c.LevelID = l.LevelID';

$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();

$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT c.CourseID, c.CourseName, c.Description, c.LengthWeeks, c.CourseImage, l.LevelName'
     . $fromSql . $whereSql
     . ' ORDER BY c.CourseID DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$courses = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Learning Resource Platform</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header>
        <h1>Student Learning Resource Platform</h1>
        <p>Your place to learn and explore</p>
    </header>

    <nav>
        <a href="#home">Home</a>
        <a href="#resources">Learning Resources</a>
        <a href="#courses">Courses</a>
        <a href="#media">Media</a>
        <a href="add.php">Add Course</a>
    </nav>

    <main class="container">

        <div class="content">

            <section id="home" class="hero">

                <div>
                    <h2>Welcome to Our Learning Platform</h2>

                    <p>
                        This platform provides useful learning materials
                        to help students improve their knowledge and skills.
                        Explore different resources and learn something new.
                    </p>
                </div>

                <figure>
                    <img src="photo1.jfif" alt="Students studying together">
                    <figcaption>Learning together makes studying easier.</figcaption>
                </figure>

            </section>

            <section id="resources">

                <h2>Learning Resources</h2>

                <p>Explore different resources to support your learning.</p>

                <div class="resource-grid">

                    <article class="resource-card">
                        <img src="photo2.jfif" alt="Books and study materials">

                        <h3>Study Notes</h3>

                        <p>
                            Read helpful notes and learn important topics
                            from different subjects.
                        </p>
                    </article>

                    <article class="resource-card">
                        <img src="photo3.jfif" alt="Online learning">

                        <h3>Online Tutorials</h3>

                        <p>
                            Learn new skills through online lessons
                            and educational websites.
                        </p>
                    </article>

                    <article class="resource-card">
                        <img src="photo4.jfif" alt="Student writing notes">

                        <h3>Practice Materials</h3>

                        <p>
                            Improve your understanding by practising
                            different questions and exercises.
                        </p>
                    </article>

                    <article class="resource-card">
                        <img src="photo5.jfif" alt="Computer showing programming work">

                        <h3>Coding Resources</h3>

                        <p>
                            Explore programming tutorials and
                            learn the basics of coding.
                        </p>
                    </article>

                </div>

            </section>

            <!-- Learning Courses Section -->
            <section id="courses">

                <h2>Learning Courses</h2>

                <p>
                    Explore these courses and start learning new skills
                    through online educational platforms.
                </p>

                <form method="get" action="index.php">
                    <input type="search" name="q" placeholder="Search"
                           value="<?= htmlspecialchars($search) ?>">

                    <select name="filter">
                        <option value="">All Levels</option>
                        <?php foreach ($levels as $lvl): ?>
                            <option value="<?= (int) $lvl['LevelID'] ?>"
                                <?= ((string) $filter === (string) $lvl['LevelID']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($lvl['LevelName']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit">Search</button>
                    <a href="index.php">Reset</a>
                </form>
                <br>

                <div class="resource-grid">
                    <?php if (!$courses): ?>
                        <p>No records found.</p>
                    <?php endif; ?>

                    <?php foreach ($courses as $course): ?>
                        <article class="resource-card">
                            <?php if (!empty($course['CourseImage'])): ?>
                                <img src="uploads/<?= rawurlencode($course['CourseImage']) ?>" alt="">
                            <?php endif; ?>

                            <h3><?= htmlspecialchars($course['CourseName']) ?></h3>

                            <p><?= htmlspecialchars($course['Description'] ?? '') ?></p>

                            <?php if (!empty($course['LevelName'])): ?>
                                <p><strong>Level:</strong> <?= htmlspecialchars($course['LevelName']) ?></p>
                            <?php endif; ?>

                            <?php if (!empty($course['LengthWeeks'])): ?>
                                <p><strong>Duration:</strong> <?= (int) $course['LengthWeeks'] ?> weeks</p>
                            <?php endif; ?>

                            <div class="card-actions">
                                <a href="edit.php?id=<?= (int) $course['CourseID'] ?>">Edit</a>
                                <a href="delete.php?id=<?= (int) $course['CourseID'] ?>">Delete</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="pagination">
                    <?php
                    for ($i = 1; $i <= $totalPages; $i++) {
                        $linkParams = ['page' => $i];
                        if ($search !== '') {
                            $linkParams['q'] = $search;
                        }
                        if ($filter !== '') {
                            $linkParams['filter'] = $filter;
                        }
                        $url = 'index.php?' . http_build_query($linkParams);
                        echo '<a href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
                    }
                    ?>
                </div>

            </section>

            <section id="media">

                <h2>Learning Media</h2>

                <p>Use these media resources to support your learning.</p>

                <div class="media-container">

                    <article>
                        <h3>Learning Video</h3>

                        <video controls>
                            <source src="video.mp4" type="video/mp4">
                            Your browser does not support video.
                        </video>
                    </article>

                    <article>
                        <h3>Learning Audio</h3>

                        <audio controls>
                            <source src="video.mp3" type="audio/mpeg">
                            Your browser does not support audio.
                        </audio>
                    </article>

                </div>

            </section>

        </div>

        <aside>

            <section>
                <h2>About Us</h2>

                <p>
                    Student Learning Resource Platform is designed
                    to help students find useful educational materials
                    in one place.
                </p>
            </section>

            <section>
                <h2>What We Provide</h2>

                <ul>
                    <li>Study Notes</li>
                    <li>Online Tutorials</li>
                    <li>Practice Materials</li>
                    <li>Coding Resources</li>
                    <li>Learning Courses</li>
                </ul>
            </section>

            <section>
                <h2>Useful Websites</h2>

                <ul>
                    <li><a href="https://khanacademy.org" target="_blank" rel="noopener noreferrer">Khan Academy</a></li>
                    <li><a href="https://w3schools.com" target="_blank" rel="noopener noreferrer">W3Schools</a></li>
                    <li><a href="https://mozilla.org" target="_blank" rel="noopener noreferrer">MDN Web Docs</a></li>
                    <li><a href="https://coursera.org" target="_blank" rel="noopener noreferrer">Coursera</a></li>
                </ul>
            </section>

        </aside>

    </main>

    <footer>
        <p>&copy; 2026 Student Learning Resource Platform</p>
    </footer>

</body>
</html>
