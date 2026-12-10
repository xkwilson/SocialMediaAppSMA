<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/* Use your local AMPPS MySQL password here. */
$db = new mysqli("localhost", "root", "mysql", "socialmediaapp");

if ($db->connect_error) {
    http_response_code(500);
    exit("Database connection failed. Check AMPPS MySQL and your password in auth.php.");
}

$db->set_charset("utf8mb4");

/* Add admin support if it does not exist yet. */
$column = $db->query("SHOW COLUMNS FROM `user` LIKE 'is_admin'");
if ($column && $column->num_rows === 0) {
    $db->query("ALTER TABLE `user` ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0");
}

/* Make sure password hashes fit in the password column. */
$db->query("ALTER TABLE `user` MODIFY password VARCHAR(255) NOT NULL");

function auth_redirect(string $url = "index.php"): never {
    header("Location: " . $url);
    exit;
}

function auth_csrf_valid(): bool {
    return isset($_POST["csrf_token"], $_SESSION["csrf_token"])
        && hash_equals($_SESSION["csrf_token"], (string)$_POST["csrf_token"]);
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

/* Create the demo admin account if it does not exist. */
$adminEmail = "admin@sma.local";

$check = $db->prepare("SELECT u_ID FROM `user` WHERE email = ? LIMIT 1");
$check->bind_param("s", $adminEmail);
$check->execute();
$adminExists = $check->get_result()->fetch_assoc();
$check->close();

if (!$adminExists) {
    $nextUser = (int)$db->query(
        "SELECT COALESCE(MAX(u_ID), 0) + 1 AS id FROM `user`"
    )->fetch_assoc()["id"];

    $adminName = "SMA Admin";
    $adminPassword = password_hash("admin", PASSWORD_DEFAULT);
    $isAdmin = 1;

    $insert = $db->prepare(
        "INSERT INTO `user` (u_ID, name, email, password, is_admin)
         VALUES (?, ?, ?, ?, ?)"
    );
    $insert->bind_param(
        "isssi",
        $nextUser,
        $adminName,
        $adminEmail,
        $adminPassword,
        $isAdmin
    );
    $insert->execute();
    $insert->close();

    $nextPage = (int)$db->query(
        "SELECT COALESCE(MAX(page_ID), 0) + 1 AS id FROM page"
    )->fetch_assoc()["id"];

    $bio = "SMA administrator";
    $username = "admin";

    $insert = $db->prepare(
        "INSERT INTO page (page_ID, u_ID, bio, username)
         VALUES (?, ?, ?, ?)"
    );
    $insert->bind_param("iiss", $nextPage, $nextUser, $bio, $username);
    $insert->execute();
    $insert->close();
}

$authError = "";
$mode = (($_GET["mode"] ?? "login") === "register")
    ? "register"
    : "login";

/* Handle login, signup, and logout. */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["auth_action"])) {

    if (!auth_csrf_valid()) {
        $authError = "Your session expired. Refresh the page and try again.";
    } else {

        $action = (string)$_POST["auth_action"];

        if ($action === "logout") {
            $_SESSION = [];
            session_destroy();
            auth_redirect("index.php");
        }

        if ($action === "login") {
            $login = trim((string)($_POST["login"] ?? ""));
            $password = (string)($_POST["password"] ?? "");

            $stmt = $db->prepare(
                "SELECT u.u_ID, u.name, u.email, u.password,
                        u.is_admin, p.username
                 FROM `user` u
                 LEFT JOIN page p ON p.u_ID = u.u_ID
                 WHERE u.email = ? OR p.username = ?
                 ORDER BY p.page_ID ASC
                 LIMIT 1"
            );

            $stmt->bind_param("ss", $login, $login);
            $stmt->execute();
            $account = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (
                $account &&
                password_verify($password, (string)$account["password"])
            ) {
                session_regenerate_id(true);

                $_SESSION["auth_user_id"] = (int)$account["u_ID"];
                $_SESSION["auth_name"] = (string)$account["name"];
                $_SESSION["auth_username"] = (string)(
                    $account["username"] ?: "user" . $account["u_ID"]
                );
                $_SESSION["auth_is_admin"] = (int)$account["is_admin"] === 1;

                auth_redirect();
            }

            $authError = "Incorrect username/email or password.";
        }

        if ($action === "register") {
            $name = trim((string)($_POST["name"] ?? ""));
            $username = strtolower(trim((string)($_POST["username"] ?? "")));
            $email = strtolower(trim((string)($_POST["email"] ?? "")));
            $password = (string)($_POST["password"] ?? "");
            $confirm = (string)($_POST["confirm_password"] ?? "");

            if ($name === "" || mb_strlen($name) > 30) {
                $authError = "Enter a name that is 30 characters or fewer.";
            } elseif (!preg_match('/^[a-z0-9_.]{3,30}$/', $username)) {
                $authError = "Username must be 3–30 characters and use letters, numbers, periods, or underscores.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 50) {
                $authError = "Enter a valid email address (50 characters maximum).";
            } elseif (strlen($password) < 8) {
                $authError = "Password must be at least 8 characters.";
            } elseif ($password !== $confirm) {
                $authError = "Passwords do not match.";
            } else {
                $stmt = $db->prepare(
                    "SELECT u.u_ID
                     FROM `user` u
                     LEFT JOIN page p ON p.u_ID = u.u_ID
                     WHERE u.email = ? OR p.username = ?
                     LIMIT 1"
                );

                $stmt->bind_param("ss", $email, $username);
                $stmt->execute();
                $exists = (bool)$stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($exists) {
                    $authError = "That email or username is already being used.";
                } else {
                    $nextUser = (int)$db->query(
                        "SELECT COALESCE(MAX(u_ID), 0) + 1 AS id FROM `user`"
                    )->fetch_assoc()["id"];

                    $nextPage = (int)$db->query(
                        "SELECT COALESCE(MAX(page_ID), 0) + 1 AS id FROM page"
                    )->fetch_assoc()["id"];

                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $isAdmin = 0;
                    $bio = "Welcome to my SMA profile.";

                    $db->begin_transaction();

                    try {
                        $stmt = $db->prepare(
                            "INSERT INTO `user`
                             (u_ID, name, email, password, is_admin)
                             VALUES (?, ?, ?, ?, ?)"
                        );
                        $stmt->bind_param(
                            "isssi",
                            $nextUser,
                            $name,
                            $email,
                            $hash,
                            $isAdmin
                        );
                        $stmt->execute();
                        $stmt->close();

                        $stmt = $db->prepare(
                            "INSERT INTO page (page_ID, u_ID, bio, username)
                             VALUES (?, ?, ?, ?)"
                        );
                        $stmt->bind_param(
                            "iiss",
                            $nextPage,
                            $nextUser,
                            $bio,
                            $username
                        );
                        $stmt->execute();
                        $stmt->close();

                        $db->commit();

                        session_regenerate_id(true);
                        $_SESSION["auth_user_id"] = $nextUser;
                        $_SESSION["auth_name"] = $name;
                        $_SESSION["auth_username"] = $username;
                        $_SESSION["auth_is_admin"] = false;

                        auth_redirect();

                    } catch (Throwable $e) {
                        $db->rollback();
                        $authError = "Account could not be created. Please try again.";
                    }
                }
            }

            $mode = "register";
        }
    }
}

/* Show login/signup screen until a user is logged in. */
if (empty($_SESSION["auth_user_id"])) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SMA | Welcome</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    min-height: 100vh;
    display: grid;
    place-items: center;
    padding: 24px;
    font-family: Arial, sans-serif;
    color: #20372b;
    background: linear-gradient(135deg, #edf4ee, #dce9df);
}

.auth-wrap {
    width: min(950px, 100%);
    display: grid;
    grid-template-columns: 1fr 420px;
    background: white;
    border-radius: 25px;
    overflow: hidden;
    box-shadow: 0 25px 70px #1c49301c;
}

.auth-brand {
    padding: 55px;
    color: white;
    background: linear-gradient(145deg, #173f2d, #347653);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 570px;
}

.brand-logo {
    font-size: 32px;
    font-weight: 900;
    letter-spacing: -2px;
}

.brand-logo span { color: #b4d8bd; }

.brand-copy h1 {
    font-size: 43px;
    line-height: 1.05;
    letter-spacing: -2px;
}

.brand-copy p {
    color: #d7e8dc;
    line-height: 1.7;
    max-width: 340px;
}

.brand-foot {
    color: #c4d9ca;
    font-size: 11px;
    letter-spacing: 1px;
}

.auth-panel {
    padding: 45px 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.auth-panel h2 {
    font-size: 28px;
    margin: 0 0 8px;
}

.muted {
    color: #829087;
    font-size: 14px;
    margin: 0 0 25px;
}

label {
    display: block;
    margin: 15px 0 7px;
    font-size: 12px;
    font-weight: bold;
    color: #4b5e51;
}

input {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid #dce6de;
    border-radius: 11px;
    font-size: 14px;
    outline: none;
}

input:focus {
    border-color: #4e956b;
    box-shadow: 0 0 0 3px #4e956b18;
}

.submit {
    width: 100%;
    margin-top: 22px;
    padding: 14px;
    border: 0;
    border-radius: 11px;
    color: white;
    background: #245d40;
    font-weight: bold;
    cursor: pointer;
}

.submit:hover { background: #194a31; }

.switch {
    text-align: center;
    font-size: 13px;
    margin-top: 20px;
    color: #718078;
}

.switch a {
    color: #245d40;
    font-weight: bold;
    text-decoration: none;
}

.error {
    background: #fff0ee;
    color: #a13d32;
    border: 1px solid #f3d5d0;
    border-radius: 10px;
    padding: 11px;
    font-size: 13px;
    margin: 12px 0;
}

.demo {
    margin-top: 22px;
    padding: 13px;
    border-radius: 11px;
    background: #f1f6f1;
    color: #65756a;
    font-size: 12px;
    line-height: 1.7;
}

.demo strong { color: #245d40; }

@media (max-width: 760px) {
    .auth-wrap { grid-template-columns: 1fr; max-width: 470px; }
    .auth-brand { min-height: auto; padding: 28px; }
    .brand-copy { margin: 25px 0; }
    .brand-copy h1 { font-size: 32px; }
    .auth-panel { padding: 30px 25px; }
}
</style>
</head>

<body>
<div class="auth-wrap">

    <section class="auth-brand">
        <div class="brand-logo">sma<span>.</span></div>

        <div class="brand-copy">
            <h1>Your people.<br>Your moments.</h1>
            <p>
                A place to share what you're doing, keep up with your
                community, and make your own corner of SMA.
            </p>
        </div>

        <div class="brand-foot">SOCIAL MEDIA APP · CLASS PROJECT</div>
    </section>

    <section class="auth-panel">

        <?php if ($mode === "register"): ?>
            <h2>Create your account</h2>
            <p class="muted">Set up your profile and start sharing.</p>
        <?php else: ?>
            <h2>Welcome back</h2>
            <p class="muted">Sign in to continue to your SMA feed.</p>
        <?php endif; ?>

        <?php if ($authError): ?>
            <div class="error">
                <?= htmlspecialchars($authError, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <?php if ($mode === "register"): ?>

            <form method="POST">
                <input type="hidden" name="auth_action" value="register">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">

                <label>Full name</label>
                <input name="name" maxlength="30" required>

                <label>Username</label>
                <input name="username" maxlength="30" required placeholder="your_name">

                <label>Email</label>
                <input name="email" type="email" maxlength="50" required>

                <label>Password</label>
                <input name="password" type="password" minlength="8" required>

                <label>Confirm password</label>
                <input name="confirm_password" type="password" minlength="8" required>

                <button class="submit" type="submit">Create account</button>
            </form>

            <div class="switch">
                Already have an account? <a href="index.php">Log in</a>
            </div>

        <?php else: ?>

            <form method="POST">
                <input type="hidden" name="auth_action" value="login">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">

                <label>Username or email</label>
                <input name="login" required placeholder="Enter username or email">

                <label>Password</label>
                <input name="password" type="password" required placeholder="Enter password">

                <button class="submit" type="submit">Log in</button>
            </form>

            <div class="switch">
                New to SMA? <a href="index.php?mode=register">Create an account</a>
            </div>

            <div class="demo">
                <strong>Local demo admin</strong><br>
                Username: <strong>admin</strong><br>
                Password: <strong>admin</strong>
            </div>

        <?php endif; ?>

    </section>
</div>
</body>
</html>
<?php
    exit;
}