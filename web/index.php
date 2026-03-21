<?php
	require_once 'db.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<title>CSRF HR Portal</title>
	<style>
		body { font-family: Arial, sans-serif; margin: 40px; background: #f0f0f0; }
		.container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border: 1px solid #ddd; }
		.btn { display: inline-block; padding: 8px 16px; background: #333; color: white; text-decoration: none; margin: 4px; }
		.btn:hover { background: #555; }
		.header { background: #f5f5f5; padding: 15px; margin-bottom: 20px; border-left: 4px solid #333; }
		.company-name { color: #666; font-size: 14px; }
		h1 { margin: 0 0 10px 0; }
	</style>
</head>
<body>
	<div class="container">
		<div class="company-name">CSRF HR Portal</div>
		<h1>HR Portal</h1>
		
		<?php if (is_auth()): ?>
			<div class="header">
				<p><?php echo find_user(get_curr_user())['name']; ?> (<?php echo get_curr_user(); ?>)</p>
				<p>Отдел: <?php echo find_user(get_curr_user())['department']; ?></p>
				<div>
					<a href="profile.php" class="btn">Мои заявки</a>
					<?php if (is_admin()): ?>
						<a href="admin.php" class="btn">Админ-панель</a>
					<?php endif; ?>
					<a href="logout.php" class="btn">Выйти</a>
				</div>
			</div>
		<?php else: ?>
			<div class="header">
				<p>Добро пожаловать в портал управления заявками</p>
				<a href="login.php" class="btn">Войти</a>
			</div>
		<?php endif; ?>
	</div>
</body>
</html>