
<?php
require_once __DIR__ . "/auth.php";

// Escape output
function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// 1. Total registered users
$userCount = $db->query(
    "SELECT COUNT(*) AS total FROM `user`"
)->fetch_assoc()["total"];

// 2. Total posts
$postCount = $db->query(
    "SELECT COUNT(*) AS total FROM post"
)->fetch_assoc()["total"];

// 3. Total stories
$storyCount = $db->query(
    "SELECT COUNT(*) AS total FROM story"
)->fetch_assoc()["total"];

// 4. Top 5 users by number of posts
$topUsers = $db->query("
    SELECT
        u.name,
        (SELECT username FROM page
         WHERE page.u_ID = u.u_ID
         ORDER BY page_ID ASC LIMIT 1) AS username,
        COUNT(p.post_ID) AS total_posts
    FROM `user` u
    LEFT JOIN post p ON p.u_ID = u.u_ID
    GROUP BY u.u_ID, u.name
    ORDER BY total_posts DESC, u.name ASC
    LIMIT 5
");

// 5. Photo and video breakdown
$mediaStats = $db->query("
    SELECT media_TYPE, COUNT(*) AS total
    FROM media
    GROUP BY media_TYPE
");

// 6. Top 5 most-commented posts
$popularPosts = $db->query("
    SELECT
        p.post_ID,
        p.caption,
        u.name,
        COUNT(pc.c_ID) AS total_comments
    FROM post p
    JOIN `user` u ON u.u_ID = p.u_ID
    LEFT JOIN post_comments pc ON pc.post_ID = p.post_ID
    GROUP BY p.post_ID, p.caption, u.name
    ORDER BY total_comments DESC, p.post_ID DESC
    LIMIT 5
");

$mediaRows = [];
$mediaTotal = 0;

while ($row = $mediaStats->fetch_assoc()) {
    $mediaRows[] = $row;
    $mediaTotal += (int)$row["total"];
}

$topUserRows = [];
while ($row = $topUsers->fetch_assoc()) {
    $topUserRows[] = $row;
}

$popularPostRows = [];
while ($row = $popularPosts->fetch_assoc()) {
    $popularPostRows[] = $row;
}

$maxPosts = 1;
foreach ($topUserRows as $row) {
    $maxPosts = max($maxPosts, (int)$row["total_posts"]);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SMA | Database Analytics</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 35px;
    background: #f4f6f1;
    color: #263b32;
    font-family: Arial, sans-serif;
}

.container {
    max-width: 1100px;
    margin: auto;
}

header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 15px;
}

h1 {
    margin: 0;
    color: #315c49;
}

.subtitle {
    color: #78877e;
    margin-top: 8px;
}

.back {
    background: #315c49;
    color: white;
    text-decoration: none;
    padding: 11px 18px;
    border-radius: 9px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.card, .panel {
    background: white;
    padding: 23px;
    border-radius: 15px;
    box-shadow: 0 3px 15px rgba(0,0,0,.04);
}

.card p {
    color: #829087;
    margin: 0 0 12px;
}

.number {
    font-size: 32px;
    font-weight: bold;
    color: #315c49;
}

.panel {
    margin-bottom: 22px;
}

h2 {
    font-size: 19px;
    margin-top: 0;
    margin-bottom: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 13px 10px;
    text-align: left;
    border-bottom: 1px solid #edf0eb;
}

th {
    color: #829087;
    font-size: 13px;
}

.bar {
    height: 9px;
    background: #e8eee8;
    border-radius: 10px;
    margin-top: 8px;
    overflow: hidden;
}

.bar-fill {
    height: 100%;
    background: #608b70;
    border-radius: 10px;
}

.media-row {
    margin-bottom: 17px;
}

.media-label {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}

.muted {
    color: #829087;
    font-size: 13px;
}

@media(max-width: 650px) {
    body { padding: 18px; }
    .stats { grid-template-columns: 1fr; }
    table { font-size: 13px; }
}
</style>
</head>

<body>
<div class="container">

<header>
    <div>
        <h1>SMA Analytics</h1>
        <div class="subtitle">Database statistics and content insights</div>
    </div>

    <a class="back" href="index.php">← Back to SMA</a>
</header>

<!-- Summary statistics -->
<div class="stats">
    <div class="card">
        <p>Total Registered Users</p>
        <div class="number"><?= number_format((int)$userCount) ?></div>
    </div>

    <div class="card">
        <p>Total Posts</p>
        <div class="number"><?= number_format((int)$postCount) ?></div>
    </div>

    <div class="card">
        <p>Total Stories</p>
        <div class="number"><?= number_format((int)$storyCount) ?></div>
    </div>
</div>

<!-- Analysis 1: Most active users -->
<div class="panel">
    <h2>Most Active Users</h2>
    <p class="muted">Top 5 users ranked by number of posts created.</p>

    <table>
        <tr>
            <th>User</th>
            <th>Posts Created</th>
        </tr>

        <?php foreach ($topUserRows as $row): ?>
        <tr>
            <td>
                <strong><?= h($row["name"]) ?></strong><br>
                <span class="muted">
                    @<?= h($row["username"] ?? "user") ?>
                </span>
                <div class="bar">
                    <div class="bar-fill"
                         style="width: <?= ((int)$row["total_posts"] / $maxPosts) * 100 ?>%">
                    </div>
                </div>
            </td>
            <td><?= (int)$row["total_posts"] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<!-- Analysis 2: Media breakdown -->
<div class="panel">
    <h2>Media Breakdown</h2>
    <p class="muted">Distribution of uploaded photos and videos.</p>

    <?php if (count($mediaRows) === 0): ?>
        <p>No media records found.</p>
    <?php endif; ?>

    <?php foreach ($mediaRows as $row): ?>
        <?php
            $percentage = $mediaTotal > 0
                ? ((int)$row["total"] / $mediaTotal) * 100
                : 0;
        ?>
        <div class="media-row">
            <div class="media-label">
                <strong><?= h(ucfirst($row["media_TYPE"])) ?></strong>
                <span><?= (int)$row["total"] ?> (<?= round($percentage, 1) ?>%)</span>
            </div>
            <div class="bar">
                <div class="bar-fill" style="width: <?= $percentage ?>%"></div>
            </div>
        </div>
    <?php endforeach; ?>

    <p class="muted">Total media records: <?= $mediaTotal ?></p>
</div>

<!-- Analysis 3: Most commented posts -->
<div class="panel">
    <h2>Most Commented Posts</h2>
    <p class="muted">Top 5 posts ranked by number of comment records.</p>

    <table>
        <tr>
            <th>Post</th>
            <th>Created By</th>
            <th>Comments</th>
        </tr>

        <?php foreach ($popularPostRows as $row): ?>
        <tr>
            <td>
                #<?= (int)$row["post_ID"] ?><br>
                <span class="muted">
                    <?= h($row["caption"] ?: "No caption") ?>
                </span>
            </td>
            <td><?= h($row["name"]) ?></td>
            <td><?= (int)$row["total_comments"] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<div class="muted" style="text-align:center; padding:15px;">
    SMA Database Analytics · Connected to socialmediaapp
</div>

</div>
</body>
</html>
