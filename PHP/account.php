<?php
session_start();
function escapeHtml($value): string
{
	return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
$user = $_SESSION['user_ID'] ?? [];
$name = $user['name'] ?? $_SESSION['username'] ?? 'Guest';
$email = $user['email'] ?? $_SESSION['email'] ?? '';
$isSignedIn = !empty($_SESSION['login']) && !empty($_SESSION['id']);
$message = '';
$messageType = '';
$worlds = [];
$initials = strtoupper(substr(trim($name), 0, 1));
if ($initials === '') {
	$initials = 'A';
}
;


if ($isSignedIn) {
	require_once __DIR__ . '/config.php';
	$accountUserId = filter_var($_SESSION['id'], FILTER_VALIDATE_INT);

	if ($accountUserId === false || $accountUserId < 1 || !isset($conn) || !($conn instanceof PDO)) {
		http_response_code(500);
		exit('Unable to load your account worlds.');
	}

	if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'start_new_world') {
		$csrfToken = $_POST['csrf_token'] ?? '';
		if (
			!isset($_SESSION['world_csrf_token'])
			|| !is_string($csrfToken)
			|| !hash_equals($_SESSION['world_csrf_token'], $csrfToken)
		) {
			$message = 'Your session expired. Reload the page and try again.';
			$messageType = 'error';
		} else {
			try {
				$conn->beginTransaction();
				$lockAccount = $conn->prepare(
					'SELECT user_ID FROM accounts WHERE user_ID = :user_id FOR UPDATE'
				);
				$lockAccount->execute(['user_id' => $accountUserId]);
				if ($lockAccount->fetchColumn() === false) {
					throw new RuntimeException('The signed-in account no longer exists.');
				}

				$deactivateWorlds = $conn->prepare(
					'UPDATE player_worlds SET is_active = 0 WHERE user_ID = :user_id'
				);
				$deactivateWorlds->execute(['user_id' => $accountUserId]);

				$countWorlds = $conn->prepare(
					'SELECT COUNT(*) FROM player_worlds WHERE user_ID = :user_id'
				);
				$countWorlds->execute(['user_id' => $accountUserId]);
				$worldName = 'World ' . ((int) $countWorlds->fetchColumn() + 1);

				$createWorld = $conn->prepare(
					'INSERT INTO player_worlds
						(user_ID, world_name, highest_unlocked_dungeon, is_active)
					VALUES (:user_id, :world_name, 1, 1)'
				);
				$createWorld->execute([
					'user_id' => $accountUserId,
					'world_name' => $worldName,
				]);
				$conn->commit();

				header('Location: account.php?world_started=1');
				exit;
			} catch (Throwable $error) {
				if ($conn->inTransaction()) {
					$conn->rollBack();
				}
				error_log('Unable to start a new player world: ' . $error->getMessage());
				$message = 'Could not start a new world. Your saved worlds have not been changed.';
				$messageType = 'error';
			}
		}
	}

	if (!isset($_SESSION['world_csrf_token'])) {
		$_SESSION['world_csrf_token'] = bin2hex(random_bytes(32));
	}

	$getWorlds = $conn->prepare(
		'SELECT world_name, highest_unlocked_dungeon, is_active, created_at
		 FROM player_worlds
		 WHERE user_ID = :user_id
		 ORDER BY world_ID DESC'
	);
	$getWorlds->execute(['user_id' => $accountUserId]);
	$worlds = $getWorlds->fetchAll(PDO::FETCH_ASSOC);

	if (isset($_GET['world_started'])) {
		$message = 'A new world is ready. Your previous world and its progress are saved below.';
		$messageType = 'success';
	}
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="icon" type="image/png" sizes="32x32" href="../images/Neon Violet Crystal Portal Emblem.png">
	<link rel="stylesheet" href="../CSS/style.css">
	<title>My Account | Draedonia</title>
</head>

<body class="account-page">
	<header class="topbar">
		<a class="brand" href="index.php">Drae<span>donia</span></a>
		<a class="top-link" href="<?= escapeHtml($_SERVER['HTTP_REFERER'] ?? 'index.php') ?>">Back to site</a>
	</header>

	<main>
		<div class="heading">
			<h1>My account</h1>
			<p class="subtitle">Manage your profile and account details.</p>
		</div>

		<div class="layout">
			<aside class="card sidebar" aria-label="Account navigation">
				<div class="identity">
					<div class="avatar" aria-hidden="true"><?= escapeHtml($initials) ?></div>
					<div>
						<strong><?= escapeHtml($name) ?></strong>
						<small><?= $email !== '' ? escapeHtml($email) : 'Account profile' ?></small>
					</div>
				</div>
				<nav class="menu">
					<a class="active" href="account.php" aria-current="page">Profile overview</a>
					<a href="account.php#security">Security</a>
				</nav>
			</aside>

			<section class="card content" aria-labelledby="profile-title">
				<h2 class="section-title" id="profile-title">Profile overview</h2>
				<p class="section-copy">Your personal account information.</p>
				<?php if ($isSignedIn): ?>
					<?php if ($message !== ''): ?>
						<div class="notice <?= escapeHtml($messageType) ?>" role="status"><?= escapeHtml($message) ?></div>
					<?php endif; ?>
					<div class="details">

						<label for="" id="accountdetails" class="accountSection">ACCOUNT DETAILS</label>
						<div class="detail-row">
							<span class="detail-label">Name</span>
							<span class="detail-value"><?= escapeHtml($name) ?></span>
						</div>

						<div class="detail-row">
							<span class="detail-label">Email address</span>
							<span class="detail-value"><?= escapeHtml($email !== '' ? $email : 'Not provided') ?></span>
						</div>

						<div class="detail-row" id="security">
							<span class="detail-label password">Password</span>
							<span>
								<span id="Password" class="detail-value">•••••••• </span>
								<a id="changePassword" href="changePassword.php">
									<button class="changePassword">Change Password</button>
								</a>
							</span>
						</div>

						<label class="accountSection">WORLDS</label>
						<ul class="world-list">
							<?php foreach ($worlds as $world): ?>
								<li>
									<strong><?= escapeHtml($world['world_name']) ?></strong>
									<span><?= $world['is_active'] ? 'Current world' : 'Saved world' ?> · Up to dungeon
										<?= (int) $world['highest_unlocked_dungeon'] ?> unlocked</span>
								</li>
							<?php endforeach; ?>
						</ul>
						<p class="section-copy">Starting a new world keeps this world and its progress saved. The new world
							starts at dungeon 1.</p>
						<form method="post" class="new-world-form"
							onsubmit="return confirm('Start a new world? Your current world will be saved.');">
							<input type="hidden" name="action" value="start_new_world">
							<input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['world_csrf_token']) ?>">
							<button class="button" type="submit">Start a new world</button>
						</form>
						<label for="" id="extra" class="accountSection">EXTRA</label>
						<div class="detail-row" id="extra">
							<a id="deleteAccount" href="delete_account.php">
								<button class="button" id="deleteAccountButton">Delete account</button>
							</a>
						</div>
					</div>
				<?php else: ?>
					<div class="notice">You are viewing this page as a guest. Sign in to see your account information.</div>
					<a class="button" href="login.php">Sign in</a>
				<?php endif; ?>
			</section>
		</div>
	</main>
	<footer>&copy; <?= date('Y') ?> Draedonia. All rights reserved.</footer>
</body>

</html>