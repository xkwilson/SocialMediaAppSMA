<?php
require_once __DIR__ . "/auth.php";

ini_set("display_errors", "1");
error_reporting(E_ALL);

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function nextId(mysqli $db, string $table, string $column): int {
    $allowed = [
        "post" => "post_ID",
        "story" => "story_ID",
        "media" => "media_ID",
        "page" => "page_ID"
    ];

    if (!isset($allowed[$table]) || $allowed[$table] !== $column) {
        throw new RuntimeException("Invalid table.");
    }

    $result = $db->query(
        "SELECT COALESCE(MAX($column), 0) + 1 AS next_id FROM `$table`"
    );

    return (int)$result->fetch_assoc()["next_id"];
}

function initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $letters = "";

    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= strtoupper(substr($part, 0, 1));
    }

    return $letters ?: "S";
}

function uploadMedia(string $field): ?array {
    if (
        !isset($_FILES[$field]) ||
        $_FILES[$field]["error"] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    if ($_FILES[$field]["error"] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("The file could not be uploaded.");
    }

    if ($_FILES[$field]["size"] > 15 * 1024 * 1024) {
        throw new RuntimeException("Files must be 15 MB or smaller.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES[$field]["tmp_name"]);

    $types = [
        "image/jpeg" => ["jpg", "photo"],
        "image/png" => ["png", "photo"],
        "image/gif" => ["gif", "photo"],
        "image/webp" => ["webp", "photo"],
        "video/mp4" => ["mp4", "video"],
        "video/webm" => ["webm", "video"],
        "video/quicktime" => ["mov", "video"]
    ];

    if (!isset($types[$mime])) {
        throw new RuntimeException("Use a JPG, PNG, GIF, WEBP, MP4, WEBM, or MOV file.");
    }

    $folder = __DIR__ . "/uploads";

    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        throw new RuntimeException("The uploads folder could not be created.");
    }

    $extension = $types[$mime][0];
    $mediaType = $types[$mime][1];
    $filename = bin2hex(random_bytes(16)) . "." . $extension;
    $destination = $folder . "/" . $filename;

    if (!move_uploaded_file($_FILES[$field]["tmp_name"], $destination)) {
        throw new RuntimeException("The uploaded file could not be saved.");
    }

    return [
        "url" => "uploads/" . $filename,
        "type" => $mediaType
    ];
}

function getMedia(mysqli $db, string $column, int $id): ?array {
    if (!in_array($column, ["post_ID", "story_ID"], true)) {
        return null;
    }

    $stmt = $db->prepare(
        "SELECT media_URL, media_TYPE
         FROM media
         WHERE $column = ?
         ORDER BY media_ID ASC
         LIMIT 1"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();
    $media = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $media ?: null;
}

function displayMedia(?array $media): void {
    if (!$media || empty($media["media_URL"])) {
        echo '<div class="media-placeholder">
                <div class="placeholder-icon">✦</div>
                <span>Share a moment</span>
              </div>';
        return;
    }

    $url = e($media["media_URL"]);

    if (($media["media_TYPE"] ?? "") === "video") {
        echo '<video class="post-media" controls preload="metadata">
                <source src="' . $url . '">
              </video>';
    } else {
        echo '<img class="post-media" src="' . $url . '" alt="Post media">';
    }
}

$currentUser = (int)$_SESSION["auth_user_id"];
$notice = "";
$error = "";

/* Load the logged-in user's profile page. */
$stmt = $db->prepare(
    "SELECT page_ID, bio, username
     FROM page
     WHERE u_ID = ?
     ORDER BY page_ID ASC
     LIMIT 1"
);
$stmt->bind_param("i", $currentUser);
$stmt->execute();
$myPage = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$myPage) {
    $pageID = nextId($db, "page", "page_ID");
    $bio = "Welcome to my SMA profile.";
    $username = $_SESSION["auth_username"];

    $stmt = $db->prepare(
        "INSERT INTO page (page_ID, u_ID, bio, username)
         VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param("iiss", $pageID, $currentUser, $bio, $username);
    $stmt->execute();
    $stmt->close();

    $myPage = [
        "page_ID" => $pageID,
        "bio" => $bio,
        "username" => $username
    ];
}

/* Handle profile editing. */
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "update_profile"
) {
    if (!auth_csrf_valid()) {
        $error = "Your session expired. Refresh and try again.";
    } else {
        $name = trim((string)($_POST["name"] ?? ""));
        $email = strtolower(trim((string)($_POST["email"] ?? "")));
        $username = strtolower(trim((string)($_POST["username"] ?? "")));
        $bio = trim((string)($_POST["bio"] ?? ""));

        if ($name === "" || mb_strlen($name) > 30) {
            $error = "Your name is required and must be 30 characters or fewer.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 50) {
            $error = "Enter a valid email address.";
        } elseif (!preg_match('/^[a-z0-9_.]{3,30}$/', $username)) {
            $error = "Username must be 3–30 characters and use letters, numbers, periods, or underscores.";
        } elseif (mb_strlen($bio) > 150) {
            $error = "Your bio must be 150 characters or fewer.";
        } else {
            $stmt = $db->prepare(
                "SELECT u.u_ID
                 FROM `user` u
                 LEFT JOIN page p ON p.u_ID = u.u_ID
                 WHERE (u.email = ? OR p.username = ?)
                 AND u.u_ID <> ?
                 LIMIT 1"
            );
            $stmt->bind_param("ssi", $email, $username, $currentUser);
            $stmt->execute();
            $duplicate = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($duplicate) {
                $error = "That email or username is already being used.";
            } else {
                $db->begin_transaction();

                try {
                    $stmt = $db->prepare(
                        "UPDATE `user`
                         SET name = ?, email = ?
                         WHERE u_ID = ?"
                    );
                    $stmt->bind_param("ssi", $name, $email, $currentUser);
                    $stmt->execute();
                    $stmt->close();

                    $pageID = (int)$myPage["page_ID"];

                    $stmt = $db->prepare(
                        "UPDATE page
                         SET username = ?, bio = ?
                         WHERE page_ID = ? AND u_ID = ?"
                    );
                    $stmt->bind_param("ssii", $username, $bio, $pageID, $currentUser);
                    $stmt->execute();
                    $stmt->close();

                    $db->commit();

                    $_SESSION["auth_name"] = $name;
                    $_SESSION["auth_username"] = $username;

                    header("Location: index.php?profile=" . $currentUser);
                    exit;

                } catch (Throwable $e) {
                    $db->rollback();
                    $error = "Your profile could not be updated. Please try again.";
                }
            }
        }
    }
}

/* Handle creating a post or story. */
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "publish"
) {
    if (!auth_csrf_valid()) {
        $error = "Your session expired. Refresh and try again.";
    } else {
        $type = (string)($_POST["publish_type"] ?? "");
        $caption = trim((string)($_POST["caption"] ?? ""));

        try {
            if (!in_array($type, ["post", "story"], true)) {
                throw new RuntimeException("Choose a valid post type.");
            }

            if (mb_strlen($caption) > 2200) {
                throw new RuntimeException("Your caption is too long.");
            }

            $uploaded = uploadMedia("media_file");

            if ($type === "story" && !$uploaded) {
                throw new RuntimeException("Stories need an image or video.");
            }

            if ($type === "post") {
                $postID = nextId($db, "post", "post_ID");

                $stmt = $db->prepare(
                    "INSERT INTO post (post_ID, u_ID, caption)
                     VALUES (?, ?, ?)"
                );
                $stmt->bind_param("iis", $postID, $currentUser, $caption);
                $stmt->execute();
                $stmt->close();

                if ($uploaded) {
                    $mediaID = nextId($db, "media", "media_ID");
                    $mediaURL = $uploaded["url"];
                    $mediaType = $uploaded["type"];

                    $stmt = $db->prepare(
                        "INSERT INTO media
                         (media_ID, post_ID, story_ID, media_TYPE, media_URL)
                         VALUES (?, ?, NULL, ?, ?)"
                    );
                    $stmt->bind_param(
                        "iiss",
                        $mediaID,
                        $postID,
                        $mediaType,
                        $mediaURL
                    );
                    $stmt->execute();
                    $stmt->close();
                }

            } else {
                $storyID = nextId($db, "story", "story_ID");
                $pageID = (int)$myPage["page_ID"];

                $stmt = $db->prepare(
                    "INSERT INTO story (story_ID, u_ID, page_ID)
                     VALUES (?, ?, ?)"
                );
                $stmt->bind_param("iii", $storyID, $currentUser, $pageID);
                $stmt->execute();
                $stmt->close();

                $mediaID = nextId($db, "media", "media_ID");
                $mediaURL = $uploaded["url"];
                $mediaType = $uploaded["type"];

                $stmt = $db->prepare(
                    "INSERT INTO media
                     (media_ID, post_ID, story_ID, media_TYPE, media_URL)
                     VALUES (?, NULL, ?, ?, ?)"
                );
                $stmt->bind_param(
                    "iiss",
                    $mediaID,
                    $storyID,
                    $mediaType,
                    $mediaURL
                );
                $stmt->execute();
                $stmt->close();
            }

            header("Location: index.php");
            exit;

        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

/* Decide whether the visitor is viewing the feed or a profile. */
$profileID = isset($_GET["profile"]) ? (int)$_GET["profile"] : 0;
$isProfile = $profileID > 0;

if ($isProfile) {
    $stmt = $db->prepare(
        "SELECT u.u_ID, u.name, u.email, p.username, p.bio, p.page_ID
         FROM `user` u
         LEFT JOIN page p ON p.u_ID = u.u_ID
         WHERE u.u_ID = ?
         ORDER BY p.page_ID ASC
         LIMIT 1"
    );
    $stmt->bind_param("i", $profileID);
    $stmt->execute();
    $profileUser = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$profileUser) {
        $isProfile = false;
    }
}

/* Get stories for the horizontal story strip. */
$stories = $db->query(
    "SELECT s.story_ID, s.u_ID, u.name, p.username
     FROM story s
     JOIN `user` u ON u.u_ID = s.u_ID
     LEFT JOIN page p ON p.page_ID = s.page_ID
     ORDER BY s.story_ID DESC
     LIMIT 30"
);

/* Get posts for the feed. */
if ($isProfile) {
    $stmt = $db->prepare(
        "SELECT post.post_ID, post.caption, post.u_ID,
                u.name, p.username
         FROM post
         JOIN `user` u ON u.u_ID = post.u_ID
         LEFT JOIN page p ON p.u_ID = u.u_ID
         WHERE post.u_ID = ?
         ORDER BY post.post_ID DESC"
    );
    $stmt->bind_param("i", $profileID);
    $stmt->execute();
    $posts = $stmt->get_result();
} else {
    $posts = $db->query(
        "SELECT post.post_ID, post.caption, post.u_ID,
                u.name, p.username
         FROM post
         JOIN `user` u ON u.u_ID = post.u_ID
         LEFT JOIN page p ON p.u_ID = u.u_ID
         ORDER BY post.post_ID DESC
         LIMIT 40"
    );
}

/* Small community list for the right-hand panel. */
$community = $db->query(
    "SELECT u.u_ID, u.name, p.username
     FROM `user` u
     LEFT JOIN page p ON p.u_ID = u.u_ID
     WHERE u.u_ID <> $currentUser
     ORDER BY u.u_ID DESC
     LIMIT 6"
);

$editMode = isset($_GET["edit"]) && $isProfile && $profileID === $currentUser;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SMA | Social Media App</title>

<style>
:root {
    --green: #245d40;
    --green-dark: #173f2d;
    --green-light: #e8f1e9;
    --sage: #9ab7a1;
    --ink: #24342a;
    --muted: #849087;
    --line: #e8ede8;
    --paper: #f5f7f4;
    --white: #ffffff;
}

* { box-sizing: border-box; }

html { scroll-behavior: smooth; }

body {
    margin: 0;
    background: var(--paper);
    color: var(--ink);
    font-family: Inter, Arial, sans-serif;
}

a {
    color: inherit;
    text-decoration: none;
}

button, input, textarea, select {
    font: inherit;
}

button { cursor: pointer; }

.app-shell {
    width: min(1540px, 100%);
    min-height: 100vh;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 245px minmax(0, 1fr) 285px;
    gap: 28px;
    padding: 0 28px;
}

/* LEFT SIDEBAR */

.sidebar {
    min-height: 100vh;
    position: sticky;
    top: 0;
    height: 100vh;
    padding: 34px 18px 24px 0;
    display: flex;
    flex-direction: column;
    border-right: 1px solid var(--line);
}

.logo {
    font-size: 32px;
    font-weight: 900;
    letter-spacing: -2px;
    color: var(--green-dark);
    margin: 0 0 42px 12px;
}

.logo span { color: #8caf94; }

.nav-links {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 15px;
    border-radius: 13px;
    color: #617066;
    font-size: 14px;
    font-weight: 650;
    transition: .18s ease;
}

.nav-link:hover,
.nav-link.active {
    color: var(--green);
    background: var(--green-light);
}

.nav-icon {
    width: 22px;
    text-align: center;
    font-size: 19px;
}

.sidebar-spacer { flex: 1; }

.sidebar-user {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 15px 8px 5px;
    border-top: 1px solid var(--line);
    margin-top: 25px;
}

.avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: linear-gradient(135deg, #d9e9dc, #9fbea7);
    color: var(--green-dark);
    display: grid;
    place-items: center;
    font-weight: 850;
    flex-shrink: 0;
}

.user-info { min-width: 0; }

.user-info strong {
    display: block;
    font-size: 13px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-info small {
    display: block;
    margin-top: 4px;
    color: var(--muted);
    font-size: 11px;
}

.logout {
    border: 0;
    padding: 5px 0 0;
    background: none;
    color: var(--green);
    font-size: 11px;
    font-weight: 800;
}

/* MAIN CONTENT */

.main {
    min-width: 0;
    padding: 34px 0 60px;
}

.topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 27px;
}

.page-heading h1 {
    font-size: 26px;
    letter-spacing: -1px;
    margin: 0;
}

.page-heading p {
    color: var(--muted);
    font-size: 13px;
    margin: 7px 0 0;
}

.top-user {
    display: flex;
    align-items: center;
    gap: 10px;
}

.top-user .avatar {
    width: 38px;
    height: 38px;
}

.top-user strong { font-size: 12px; }

/* STORIES */

.stories-card {
    background: var(--white);
    border: 1px solid var(--line);
    border-radius: 18px;
    padding: 18px 20px 13px;
    margin-bottom: 22px;
    overflow: hidden;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.section-heading h2 {
    font-size: 14px;
    margin: 0;
}

.section-heading span {
    color: var(--muted);
    font-size: 11px;
}

.story-strip {
    display: flex;
    gap: 20px;
    overflow-x: auto;
    overflow-y: hidden;
    padding: 3px 2px 14px;
    scroll-behavior: smooth;
    scrollbar-width: auto;
    scrollbar-color: #91ad98 #edf2ed;
}

.story-strip::-webkit-scrollbar {
    height: 9px;
    display: block;
}

.story-strip::-webkit-scrollbar-track {
    background: #edf2ed;
    border-radius: 20px;
}

.story-strip::-webkit-scrollbar-thumb {
    background: #91ad98;
    border-radius: 20px;
}

.story-item {
    flex: 0 0 76px;
    width: 76px;
    text-align: center;
}

.story-ring {
    width: 66px;
    height: 66px;
    margin: 0 auto 8px;
    padding: 3px;
    border-radius: 50%;
    background: linear-gradient(135deg, #2b714b, #a9c7ae);
}

.story-avatar {
    width: 100%;
    height: 100%;
    border: 3px solid white;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: #e4eee5;
    color: var(--green-dark);
    font-weight: 850;
    font-size: 17px;
}

.story-item a {
    display: block;
    font-size: 11px;
    color: #657268;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* CREATE POST */

.create-card {
    background: white;
    border: 1px solid var(--line);
    border-radius: 18px;
    padding: 20px;
    margin-bottom: 22px;
}

.create-top {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 15px;
}

.create-top .avatar {
    width: 42px;
    height: 42px;
}

.create-top strong { font-size: 13px; }

.create-top small {
    display: block;
    color: var(--muted);
    font-size: 11px;
    margin-top: 4px;
}

.create-card textarea {
    width: 100%;
    min-height: 75px;
    resize: vertical;
    padding: 14px;
    border: 1px solid var(--line);
    border-radius: 12px;
    outline: none;
    background: #fafcf9;
    font-size: 13px;
}

.create-card textarea:focus,
.edit-card input:focus,
.edit-card textarea:focus {
    border-color: #83a98d;
    box-shadow: 0 0 0 3px #83a98d1c;
}

.create-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 13px;
}

.file-label {
    font-size: 12px;
    font-weight: 700;
    color: var(--green);
    cursor: pointer;
}

.file-label input { display: none; }

.create-actions {
    display: flex;
    gap: 8px;
}

.primary-btn,
.secondary-btn {
    border: 0;
    border-radius: 10px;
    padding: 11px 16px;
    font-size: 12px;
    font-weight: 800;
}

.primary-btn {
    color: white;
    background: var(--green);
}

.primary-btn:hover { background: var(--green-dark); }

.secondary-btn {
    color: var(--green);
    background: var(--green-light);
}

/* POSTS */

.feed-title {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 27px 2px 14px;
}

.feed-title h2 {
    font-size: 16px;
    margin: 0;
}

.feed-title span {
    color: var(--muted);
    font-size: 11px;
}

.post-card {
    background: white;
    border: 1px solid var(--line);
    border-radius: 18px;
    overflow: hidden;
    margin-bottom: 20px;
}

.post-head {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 16px 18px;
}

.post-head .avatar {
    width: 40px;
    height: 40px;
}

.post-author {
    min-width: 0;
    flex: 1;
}

.post-author strong {
    display: block;
    font-size: 13px;
}

.post-author small {
    display: block;
    color: var(--muted);
    margin-top: 4px;
    font-size: 11px;
}

.post-caption {
    padding: 0 18px 15px;
    font-size: 13px;
    line-height: 1.6;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.post-media {
    display: block;
    width: 100%;
    max-height: 560px;
    aspect-ratio: 16 / 10;
    object-fit: cover;
    background: #edf1ed;
}

.media-placeholder {
    width: 100%;
    aspect-ratio: 16 / 9;
    min-height: 220px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 9px;
    color: #91a095;
    background: linear-gradient(135deg, #edf3ed, #e3ece4);
    font-size: 12px;
}

.placeholder-icon {
    font-size: 32px;
    color: #86a58d;
}

.post-footer {
    padding: 13px 18px;
    display: flex;
    gap: 18px;
    border-top: 1px solid #f0f3f0;
    color: #7b897f;
    font-size: 12px;
}

.post-footer span { display: flex; align-items: center; gap: 6px; }

/* PROFILE */

.profile-card {
    background: white;
    border: 1px solid var(--line);
    border-radius: 18px;
    padding: 26px;
    margin-bottom: 22px;
}

.profile-top {
    display: flex;
    align-items: center;
    gap: 20px;
}

.profile-avatar {
    width: 88px;
    height: 88px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    color: var(--green-dark);
    background: linear-gradient(135deg, #dcebdd, #9fbea7);
    font-size: 26px;
    font-weight: 900;
}

.profile-details { min-width: 0; flex: 1; }

.profile-details h2 {
    margin: 0 0 6px;
    font-size: 21px;
}

.profile-details .handle {
    color: var(--muted);
    font-size: 12px;
}

.profile-bio {
    margin-top: 17px;
    color: #59675e;
    font-size: 13px;
    line-height: 1.6;
}

.profile-actions {
    display: flex;
    gap: 8px;
    margin-top: 15px;
    flex-wrap: wrap;
}

.edit-card {
    background: white;
    border: 1px solid var(--line);
    border-radius: 18px;
    padding: 23px;
    margin-bottom: 22px;
}

.edit-card h2 {
    font-size: 17px;
    margin: 0 0 5px;
}

.edit-card p {
    color: var(--muted);
    font-size: 12px;
    margin: 0 0 18px;
}

.edit-card label {
    display: block;
    font-size: 12px;
    font-weight: 800;
    margin: 14px 0 7px;
}

.edit-card input,
.edit-card textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--line);
    border-radius: 10px;
    outline: none;
    font-size: 13px;
}

.edit-card textarea {
    min-height: 95px;
    resize: vertical;
}

/* RIGHT SIDEBAR */

.rightbar {
    padding: 36px 0 30px;
    min-width: 0;
}

.right-card {
    background: white;
    border: 1px solid var(--line);
    border-radius: 17px;
    padding: 19px;
    margin-bottom: 18px;
}

.right-card h3 {
    font-size: 13px;
    margin: 0 0 16px;
}

.community-person {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 14px;
}

.community-person:last-child { margin-bottom: 0; }

.community-person .avatar {
    width: 36px;
    height: 36px;
}

.community-person strong {
    display: block;
    font-size: 11px;
}

.community-person small {
    display: block;
    margin-top: 3px;
    color: var(--muted);
    font-size: 10px;
}

.about-card {
    background: #eaf2eb;
    border: 1px solid #dfeade;
    border-radius: 17px;
    padding: 19px;
    color: #47634e;
}

.about-card strong {
    display: block;
    font-size: 12px;
    margin-bottom: 8px;
}

.about-card p {
    font-size: 11px;
    line-height: 1.6;
    margin: 0;
}

/* FEEDBACK AND RESPONSIVE */

.notice {
    padding: 12px 14px;
    margin-bottom: 15px;
    border-radius: 11px;
    background: #e9f4eb;
    color: #28613e;
    font-size: 13px;
}

.error {
    padding: 12px 14px;
    margin-bottom: 15px;
    border-radius: 11px;
    background: #fff0ee;
    color: #a13d32;
    font-size: 13px;
}

.empty-state {
    background: white;
    border: 1px dashed #cbd9ce;
    border-radius: 17px;
    padding: 35px 20px;
    text-align: center;
    color: var(--muted);
    font-size: 13px;
}

.empty-state strong {
    display: block;
    color: var(--ink);
    margin-bottom: 7px;
}

@media (max-width: 1150px) {
    .app-shell {
        grid-template-columns: 215px minmax(0, 1fr);
        gap: 24px;
    }

    .rightbar { display: none; }
}

@media (max-width: 720px) {
    .app-shell {
        display: block;
        padding: 0 15px;
    }

    .sidebar {
        position: static;
        height: auto;
        min-height: 0;
        padding: 17px 0 12px;
        border-right: 0;
        border-bottom: 1px solid var(--line);
    }

    .logo {
        margin: 0 0 14px 4px;
        font-size: 27px;
    }

    .nav-links {
        flex-direction: row;
        overflow-x: auto;
        gap: 5px;
        padding-bottom: 5px;
    }

    .nav-link {
        flex: 0 0 auto;
        padding: 10px 12px;
        font-size: 12px;
    }

    .nav-icon { font-size: 16px; }

    .sidebar-spacer,
    .sidebar-user { display: none; }

    .main { padding-top: 23px; }

    .topbar { margin-bottom: 20px; }

    .page-heading h1 { font-size: 22px; }

    .stories-card { padding: 15px 13px 10px; }

    .story-strip { gap: 14px; }

    .profile-card { padding: 19px; }

    .profile-avatar {
        width: 70px;
        height: 70px;
    }

    .profile-top { gap: 14px; }

    .post-media { max-height: 420px; }

    .create-card { padding: 15px; }
}
</style>
</head>

<body>
<div class="app-shell">

    <!-- LEFT NAVIGATION -->
    <aside class="sidebar">

        <a class="logo" href="index.php">sma<span>.</span></a>

        <nav class="nav-links">
            <a class="nav-link <?= !$isProfile ? "active" : "" ?>" href="index.php">
                <span class="nav-icon">⌂</span> Home
            </a>

            <a class="nav-link <?= $isProfile && $profileID === $currentUser ? "active" : "" ?>"
               href="index.php?profile=<?= $currentUser ?>">
                <span class="nav-icon">◎</span> My profile
            </a>

            <a class="nav-link" href="index.php#new-post">
                <span class="nav-icon">＋</span> Create post
            </a>

            <a href="analytics.php" class="nav-item">
                📊 Database Analytics
            </a>
        </nav>

        <div class="sidebar-spacer"></div>

        <div class="sidebar-user">
            <div class="avatar"><?= e(initials($_SESSION["auth_name"])) ?></div>

            <div class="user-info">
                <strong><?= e($_SESSION["auth_name"]) ?></strong>
                <small>
                    @<?= e($_SESSION["auth_username"]) ?>
                    <?= !empty($_SESSION["auth_is_admin"]) ? " · ADMIN" : "" ?>
                </small>

                <form method="POST" action="index.php">
                    <input type="hidden" name="auth_action" value="logout">
                    <input type="hidden" name="csrf_token"
                           value="<?= e($_SESSION["csrf_token"]) ?>">
                    <button class="logout" type="submit">Log out</button>
                </form>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main">

        <div class="topbar">
            <div class="page-heading">
                <?php if ($isProfile): ?>
                    <h1>Profile</h1>
                    <p>Your SMA community, all in one place.</p>
                <?php else: ?>
                    <h1>Your feed</h1>
                    <p>See what your community has been sharing.</p>
                <?php endif; ?>
            </div>

            <div class="top-user">
                <div class="avatar"><?= e(initials($_SESSION["auth_name"])) ?></div>
                <strong><?= e($_SESSION["auth_name"]) ?></strong>
            </div>
        </div>

        <?php if ($notice): ?>
            <div class="notice"><?= e($notice) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($isProfile): ?>

            <!-- PROFILE HEADER -->
            <section class="profile-card">
                <div class="profile-top">

                    <div class="profile-avatar">
                        <?= e(initials((string)$profileUser["name"])) ?>
                    </div>

                    <div class="profile-details">
                        <h2><?= e($profileUser["name"]) ?></h2>
                        <div class="handle">
                            @<?= e($profileUser["username"] ?? "user" . $profileID) ?>
                        </div>

                        <?php if ($profileID === $currentUser): ?>
                            <div class="profile-actions">
                                <?php if (!$editMode): ?>
                                    <a class="primary-btn"
                                       href="index.php?profile=<?= $currentUser ?>&edit=1">
                                        Edit profile
                                    </a>
                                <?php else: ?>
                                    <a class="secondary-btn"
                                       href="index.php?profile=<?= $currentUser ?>">
                                        Cancel editing
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="profile-bio">
                    <?= nl2br(e($profileUser["bio"] ?? "")) ?>
                </div>
            </section>

            <!-- EDIT PROFILE FORM -->
            <?php if ($editMode): ?>
                <section class="edit-card">
                    <h2>Edit your profile</h2>
                    <p>Changes are saved directly to your SMA database account.</p>

                    <form method="POST" action="index.php?profile=<?= $currentUser ?>&edit=1">
                        <input type="hidden" name="action" value="update_profile">
                        <input type="hidden" name="csrf_token"
                               value="<?= e($_SESSION["csrf_token"]) ?>">

                        <label>Full name</label>
                        <input name="name" maxlength="30" required
                               value="<?= e($profileUser["name"]) ?>">

                        <label>Email address</label>
                        <input name="email" type="email" maxlength="50" required
                               value="<?= e($profileUser["email"]) ?>">

                        <label>Username</label>
                        <input name="username" maxlength="30" required
                               value="<?= e($profileUser["username"] ?? "") ?>">

                        <label>Bio</label>
                        <textarea name="bio" maxlength="150"
                                  placeholder="Tell people a little about yourself..."><?= e($profileUser["bio"] ?? "") ?></textarea>

                        <div style="margin-top:17px;display:flex;gap:9px;flex-wrap:wrap">
                            <button class="primary-btn" type="submit">Save changes</button>
                            <a class="secondary-btn"
                               href="index.php?profile=<?= $currentUser ?>">
                                Cancel
                            </a>
                        </div>
                    </form>
                </section>
            <?php endif; ?>

            <div class="feed-title">
                <h2>Posts</h2>
                <span>Your shared moments</span>
            </div>

        <?php else: ?>

            <!-- STORIES -->
            <section class="stories-card">
                <div class="section-heading">
                    <h2>Stories</h2>
                    <span>Scroll to see more →</span>
                </div>

                <div class="story-strip">

                    <div class="story-item">
                        <a href="index.php#new-post">
                            <div class="story-ring">
                                <div class="story-avatar">＋</div>
                            </div>
                            <span>Your story</span>
                        </a>
                    </div>

                    <?php while ($story = $stories->fetch_assoc()): ?>
                        <div class="story-item">
                            <a href="index.php?profile=<?= (int)$story["u_ID"] ?>">
                                <div class="story-ring">
                                    <div class="story-avatar">
                                        <?= e(initials((string)$story["name"])) ?>
                                    </div>
                                </div>
                                <?= e($story["username"] ?? $story["name"]) ?>
                            </a>
                        </div>
                    <?php endwhile; ?>

                </div>
            </section>

            <!-- CREATE POST -->
            <section class="create-card" id="new-post">
                <div class="create-top">
                    <div class="avatar"><?= e(initials($_SESSION["auth_name"])) ?></div>
                    <div>
                        <strong>Share something</strong>
                        <small>Posting as @<?= e($_SESSION["auth_username"]) ?></small>
                    </div>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="publish">
                    <input type="hidden" name="csrf_token"
                           value="<?= e($_SESSION["csrf_token"]) ?>">

                    <textarea name="caption" maxlength="2200"
                              placeholder="What's happening?"></textarea>

                    <div class="create-bottom">
                        <label class="file-label">
                            ＋ Add photo or video
                            <input type="file" name="media_file"
                                   accept="image/*,video/mp4,video/webm,video/quicktime">
                        </label>

                        <div class="create-actions">
                            <button class="secondary-btn" type="submit"
                                    name="publish_type" value="story">
                                Add story
                            </button>

                            <button class="primary-btn" type="submit"
                                    name="publish_type" value="post">
                                Publish post
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <div class="feed-title">
                <h2>Latest posts</h2>
                <span>Fresh from your community</span>
            </div>

        <?php endif; ?>

        <!-- POSTS -->
        <?php if ($posts->num_rows === 0): ?>

            <div class="empty-state">
                <strong>No posts yet</strong>
                This profile has not shared anything yet.
            </div>

        <?php else: ?>

            <?php while ($post = $posts->fetch_assoc()): ?>
                <?php
                    $postUserID = (int)$post["u_ID"];
                    $postMedia = getMedia($db, "post_ID", (int)$post["post_ID"]);
                ?>

                <article class="post-card">

                    <div class="post-head">
                        <a href="index.php?profile=<?= $postUserID ?>">
                            <div class="avatar">
                                <?= e(initials((string)$post["name"])) ?>
                            </div>
                        </a>

                        <div class="post-author">
                            <a href="index.php?profile=<?= $postUserID ?>">
                                <strong><?= e($post["name"]) ?></strong>
                            </a>
                            <small>
                                @<?= e($post["username"] ?? "user" . $postUserID) ?>
                            </small>
                        </div>
                    </div>

                    <?php if (trim((string)$post["caption"]) !== ""): ?>
                        <div class="post-caption"><?= e($post["caption"]) ?></div>
                    <?php endif; ?>

                    <?php displayMedia($postMedia); ?>

                    <div class="post-footer">
                        <span>♡ Like</span>
                        <span>○ Comment</span>
                        <span>↗ Share</span>
                    </div>

                </article>
            <?php endwhile; ?>

        <?php endif; ?>

    </main>

    <!-- RIGHT SIDEBAR -->
    <aside class="rightbar">

        <section class="right-card">
            <h3>People to discover</h3>

            <?php while ($person = $community->fetch_assoc()): ?>
                <a class="community-person"
                   href="index.php?profile=<?= (int)$person["u_ID"] ?>">

                    <div class="avatar">
                        <?= e(initials((string)$person["name"])) ?>
                    </div>

                    <div>
                        <strong><?= e($person["name"]) ?></strong>
                        <small>
                            @<?= e($person["username"] ?? "user" . $person["u_ID"]) ?>
                        </small>
                    </div>
                </a>
            <?php endwhile; ?>
        </section>

        <section class="about-card">
            <strong>About SMA</strong>
            <p>
                Share your moments, connect with people, and explore
                what your community is creating.
            </p>
        </section>

    </aside>

</div>
</body>
</html>
