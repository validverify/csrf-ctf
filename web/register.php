<?php
require_once 'db.php';

if (is_auth()) {
	header('Location: index.php');
	exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$username   = trim($_POST['username']   ?? '');
	$password   = trim($_POST['password']   ?? '');
	$name       = trim($_POST['name']       ?? '');
	$department = trim($_POST['department'] ?? '');

	if (!$username || !$password || !$name || !$department) {
		$error = 'Заполните все поля';
	} elseif (strlen($username) < 3 || strlen($username) > 32) {
		$error = 'Логин должен быть от 3 до 32 символов';
	} elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
		$error = 'Логин может содержать только буквы, цифры и _';
	} elseif (strlen($password) < 4) {
		$error = 'Пароль должен быть не менее 4 символов';
	} else {
		if (register_user($username, $password, $name, $department)) {
			$_SESSION['username'] = $username;
			header('Location: profile.php');
			exit;
		} else {
			$error = 'Такой логин уже занят';
		}
	}
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<title>Регистрация — HR Portal</title>
	<style>
		body { font-family: Arial, sans-serif; margin: 40px; background: #f0f0f0; }
		.container { max-width: 420px; margin: 0 auto; background: white; padding: 20px; border: 1px solid #ddd; }
		.btn { padding: 8px 16px; background: #333; color: white; border: none; cursor: pointer; width: 100%; font-size: 14px; }
		.btn:hover { background: #555; }
		.form-group { margin-bottom: 14px; }
		.form-group label { display: block; margin-bottom: 5px; font-size: 14px; }
		.form-group input, .form-group select { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ddd; }
		.error   { background: #fdd; padding: 10px; margin-bottom: 15px; border: 1px solid #f00; color: #c00; }
		.success { background: #dfd; padding: 10px; margin-bottom: 15px; border: 1px solid #0a0; color: #060; }
		.login-link { margin-top: 16px; font-size: 13px; text-align: center; }
	</style>
</head>
<body>
	<div class="container">
		<h1>Регистрация</h1>

		<?php if ($error): ?>
			<div class="error"><?php echo htmlspecialchars($error); ?></div>
		<?php endif; ?>
		<?php if ($success): ?>
			<div class="success"><?php echo htmlspecialchars($success); ?></div>
		<?php endif; ?>

		<form method="POST">
			<div class="form-group">
				<label>Логин:</label>
				<input type="text" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
			</div>
			<div class="form-group">
				<label>Пароль:</label>
				<input type="password" name="password" required>
			</div>
			<div class="form-group">
				<label>Имя (ФИО):</label>
				<input type="text" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
			</div>
			<div class="form-group">
				<label>Отдел:</label>
				<select name="department">
					<option value="Разработка">Разработка</option>
					<option value="Тестирование">Тестирование</option>
					<option value="Маркетинг">Маркетинг</option>
					<option value="Аналитика">Аналитика</option>
					<option value="Безопасность">Безопасность</option>
					<option value="Другое">Другое</option>
				</select>
			</div>
			<button type="submit" class="btn">Зарегистрироваться</button>
		</form>

		<div class="login-link">
			Уже есть аккаунт? <a href="login.php">Войти</a>
		</div>
	</div>
</body>
</html>
