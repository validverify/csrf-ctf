<?php
	require_once 'db.php';

	if (!is_auth()) {
		header('Location: login.php');
		exit;
	}

	$username = get_curr_user();
	$user = find_user($username);
	$requests = get_user_requests($username);

	if (is_admin()) {
		header('Location: admin.php');
		exit;
	}

	$message   = '';
	$bot_message = '';
	$bot_error   = '';

	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		if (isset($_POST['new_request'])) {
			$reason = $_POST['reason'] ?? '';
			if ($reason) {
				create_request($username, $reason);
				$message = 'Заявка создана';
				$requests = get_user_requests($username);
			}
		}

		if (isset($_POST['bot_link'])) {
			$link = trim($_POST['bot_link'] ?? '');
			if ($link) {
				$ch = curl_init('http://bot:5000/');
				curl_setopt($ch, CURLOPT_POST, true);
				curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['user_message' => $link]));
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_TIMEOUT, 5);
				$result = curl_exec($ch);
				$err    = curl_error($ch);
				curl_close($ch);
				if ($err) {
					$bot_error = 'Не удалось связаться с ботом: ' . htmlspecialchars($err);
				} else {
					$bot_message = 'Ссылка отправлена HR-менеджеру!';
				}
			} else {
				$bot_error = 'Введите ссылку';
			}
		}
	}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<title>Мои заявки</title>
	<style>
		body { font-family: Arial, sans-serif; margin: 40px; background: #f0f0f0; }
		.container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border: 1px solid #ddd; }
		.btn { display: inline-block; padding: 8px 16px; background: #333; color: white; text-decoration: none; border: none; cursor: pointer; }
		.btn:hover { background: #555; }
		.btn-green { background: #090; }
		.btn-green:hover { background: #070; }
		.info { background: #f5f5f5; padding: 15px; margin: 15px 0; border: 1px solid #ddd; }
		.request { border: 1px solid #ddd; padding: 15px; margin: 10px 0; background: #fafafa; }
		.status-pending { color: #c90; font-weight: bold; }
		.status-approved { color: #090; font-weight: bold; }
		.form-group { margin: 10px 0; }
		.form-group textarea { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ddd; }
		.message { background: #dfd; padding: 10px; margin: 10px 0; border: 1px solid #0a0; }
		.hint { background: #ffd; padding: 10px; margin: 10px 0; border: 1px solid #cc0; font-size: 14px; }
		.error { background: #fdd; padding: 10px; margin: 10px 0; border: 1px solid #f00; color: #c00; }
	</style>
</head>
<body>
	<div class="container">
		<h1>Мои заявки</h1>
		<p><?php echo $user['name']; ?> (<?php echo $user['department']; ?>)</p>
		
		<?php if ($message): ?>
			<div class="message"><?php echo $message; ?></div>
		<?php endif; ?>
		
		<h3>Создать новую заявку</h3>
		<form method="POST">
			<div class="form-group">
				<label>Причина доступа:</label>
				<textarea name="reason" rows="3" required></textarea>
			</div>
			<button type="submit" name="new_request" class="btn btn-green">Отправить</button>
		</form>
		
		<h3>Мои заявки</h3>
		
		<div class="hint">
			Подсказка: Администратор проверяет заявки через внутреннюю панель по адресу
			<code>http://web:80/admin.php</code>. Для одобрения заявки нужно, чтобы HR-менеджер
			нажал кнопку ✅ в своей панели управления.
		</div>

		<?php if (empty($requests)): ?>
			<p>У вас нет заявок</p>
		<?php else: ?>
			<?php foreach ($requests as $req): ?>
				<div class="request">
					<div><strong>ID:</strong> <?php echo $req['id']; ?></div>
					<div><strong>Дата:</strong> <?php echo $req['created']; ?></div>
					<div><strong>Причина:</strong> <?php echo htmlspecialchars($req['reason']); ?></div>
					<div><strong>Статус:</strong>
						<span class="<?php echo $req['status'] === 'approved' ? 'status-approved' : 'status-pending'; ?>">
							<?php echo $req['status'] === 'approved' ? 'Одобрена' : 'Ожидает'; ?>
						</span>
					</div>
					<?php if ($req['status'] === 'pending'): ?>
						<div style="margin-top: 10px;">
							<form method="POST" action="admin.php" style="display:inline;">
								<input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
								<button type="submit" name="approve" class="btn" style="background:#090;font-size:12px;"
									onclick="return confirm('Попробовать одобрить? Это действие доступно только администратору.');">
									✅ Одобрить заявку
								</button>
							</form>
							<span style="font-size:12px;color:#999;margin-left:8px;">← Только HR-менеджер может одобрять заявки</span>
						</div>
					<?php endif; ?>
					<?php if ($req['status'] === 'approved' && isset($req['flag'])): ?>
						<div style="background: #dfd; padding: 10px; margin-top: 10px; border: 1px solid #0a0; font-family: monospace;">
							<strong>ФЛАГ:</strong> <?php echo $req['flag']; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
		
		<hr style="margin:20px 0;">
		<h3>Отправить ссылку HR-менеджеру</h3>
		<p style="font-size:13px;color:#666;">
			Если у вас есть ссылка, которую нужно показать администратору — отправьте её ниже.
			HR-менеджер <em>автоматически</em> откроет её в своём браузере.
		</p>

		<?php if ($bot_message): ?>
			<div class="message"><?php echo $bot_message; ?></div>
		<?php endif; ?>
		<?php if ($bot_error): ?>
			<div class="error"><?php echo $bot_error; ?></div>
		<?php endif; ?>

		<form method="POST">
			<div class="form-group">
				<label>Ссылка для HR-менеджера:</label>
				<input type="url" name="bot_link" placeholder="http://..."
					style="width:100%;padding:8px;box-sizing:border-box;border:1px solid #ddd;"
					value="<?php echo htmlspecialchars($_POST['bot_link'] ?? ''); ?>" required>
			</div>
			<button type="submit" class="btn">Отправить ссылку</button>
		</form>

		<p><a href="index.php">← На главную</a></p>
	</div>
</body>
</html>