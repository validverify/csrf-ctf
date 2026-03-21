<?php
require_once 'db.php';

if (is_auth()) {
	header('Location: index.php');
	exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$username = $_POST['username'] ?? '';
	$password = $_POST['password'] ?? '';
	
	if (check_password($username, $password)) {
		$_SESSION['username'] = $username;
		header('Location: profile.php');
		exit;
	} else {
		$error = 'Неверные данные';
	}
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<title>Вход</title>
	<style>
		body { font-family: Arial, sans-serif; margin: 40px; background: #f0f0f0; }
		.container { max-width: 400px; margin: 0 auto; background: white; padding: 20px; border: 1px solid #ddd; }
		.btn { padding: 8px 16px; background: #333; color: white; border: none; cursor: pointer; }
		.btn:hover { background: #555; }
		.form-group { margin-bottom: 15px; }
		.form-group label { display: block; margin-bottom: 5px; }
		.form-group input { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ddd; }
		.error { background: #fdd; padding: 10px; margin-bottom: 15px; border: 1px solid #f00; color: #f00; }
		.hint { margin-top: 20px; padding: 10px; background: #f5f5f5; border: 1px solid #ddd; font-size: 14px; }
	</style>
</head>
<body>
	<div class="container">
		<h1>Вход</h1>
		
		<?php if ($error): ?>
			<div class="error"><?php echo $error; ?></div>
		<?php endif; ?>
		
		<form method="POST">
			<div class="form-group">
				<label>Логин:</label>
				<input type="text" name="username" required>
			</div>
			<div class="form-group">
				<label>Пароль:</label>
				<input type="password" name="password" required>
			</div>
			<button type="submit" class="btn">Войти</button>
		</form>
		
		<div style="margin-top: 16px; font-size: 13px; text-align: center;">
			Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
		</div>
	</div>
</body>
</html>