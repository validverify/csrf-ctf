<?php
	require_once 'db.php';

	if (!is_admin()) {
		header('Location: login.php');
		exit;
	}

	$pending = get_pending_requests();
	$message = '';
	$error   = '';

	if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve'])) {
		$request_id = $_POST['request_id'] ?? '';
		if ($request_id && approve_request($request_id)) {
			$message = 'Заявка одобрена';
			$pending = get_pending_requests();
		} else {
			$error = 'Ошибка';
		}
	}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<title>HR Панель</title>
	<style>
		body { font-family: Arial, sans-serif; margin: 40px; background: #f0f0f0; }
		.container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border: 1px solid #ddd; }
		.btn { display: inline-block; padding: 8px 16px; background: #333; color: white; text-decoration: none; border: none; cursor: pointer; margin: 2px; }
		.btn:hover { background: #555; }
		.btn-green { background: #090; }
		.btn-green:hover { background: #070; }
		.success { background: #dfd; padding: 10px; margin: 10px 0; border: 1px solid #0a0; }
		.error   { background: #fdd; padding: 10px; margin: 10px 0; border: 1px solid #f00; color: #f00; }
		table { width: 100%; border-collapse: collapse; }
		td, th { padding: 8px; border-bottom: 1px solid #ddd; text-align: left; }
	</style>
</head>
<body>
	<div class="container">
		<h1>HR Панель управления</h1>
		<p><?php echo find_user(get_curr_user())['name']; ?> (HR-менеджер)</p>

		<?php if ($message): ?>
			<div class="success"><?php echo $message; ?></div>
		<?php endif; ?>
		<?php if ($error): ?>
			<div class="error"><?php echo $error; ?></div>
		<?php endif; ?>

		<h3>Ожидающие заявки</h3>

		<?php if (empty($pending)): ?>
			<p>Нет ожидающих заявок</p>
		<?php else: ?>
			<table>
				<tr>
					<th>Сотрудник</th>
					<th>Отдел</th>
					<th>Причина</th>
					<th>Дата</th>
					<th>Действие</th>
				</tr>
				<?php foreach ($pending as $req): ?>
				<tr>
					<td><?php echo $req['user_name']; ?></td>
					<td><?php echo find_user($req['user'])['department'] ?? '?'; ?></td>
					<td><?php echo htmlspecialchars(substr($req['reason'], 0, 50)) . '...'; ?></td>
					<td><?php echo $req['created']; ?></td>
					<td>
						<form method="POST" style="display: inline;">
							<input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
							<button type="submit" name="approve" class="btn btn-green">✅</button>
						</form>
					</td>
				</tr>
				<?php endforeach; ?>
			</table>
		<?php endif; ?>

		<p><a href="index.php">← На главную</a></p>
	</div>
</body>
</html>
