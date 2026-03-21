<?php

session_start();

define('BASE', __DIR__ . '/users.json');

$admin_username = getenv('ADMIN_USERNAME') ?: 'hr_manager';
$admin_password = getenv('ADMIN_PASSWORD') ?: 'hr123';

if (!file_exists(BASE)) {
	$data = [
		'users' => [
			$admin_username => [
				'password'   => password_hash($admin_password, PASSWORD_DEFAULT),
				'role'       => 'admin',
				'name'       => 'Анна Петровна',
				'department' => 'HR'
			]
		],
		'requests' => []
	];
	file_put_contents(BASE, json_encode($data, JSON_PRETTY_PRINT));
}

function get_data() {
	return json_decode(file_get_contents(BASE), true);
}

function save_data($data) {
	file_put_contents(BASE, json_encode($data, JSON_PRETTY_PRINT));
}

function get_users() {
	$data = get_data();
	return $data['users'];
}

function save_users($users) {
	$data = get_data();
	$data['users'] = $users;
	save_data($data);
}

function find_user($username) {
	$users = get_users();
	return $users[$username] ?? null;
}

function check_password($username, $password) {
	$user = find_user($username);
	return $user && password_verify($password, $user['password']);
}

function register_user($username, $password, $name, $department) {
	$users = get_users();
	if (isset($users[$username])) {
		return false;
	}
	$users[$username] = [
		'password'   => password_hash($password, PASSWORD_DEFAULT),
		'role'       => 'user',
		'name'       => $name,
		'department' => $department
	];
	save_users($users);
	return true;
}

function is_auth() {
	return isset($_SESSION['username']);
}

function get_curr_user() {
	return $_SESSION['username'] ?? null;
}

function is_admin() {
	if (!is_auth()) return false;
	$user = find_user($_SESSION['username']);
	return $user && $user['role'] === 'admin';
}

function create_request($username, $reason) {
	$data = get_data();
	$id = uniqid();
	$data['requests'][$id] = [
		'user'    => $username,
		'reason'  => $reason,
		'status'  => 'pending',
		'created' => date('Y-m-d H:i:s')
	];
	save_data($data);
	return $id;
}

function get_user_requests($username) {
	$data = get_data();
	$result = [];
	foreach ($data['requests'] as $id => $req) {
		if ($req['user'] === $username) {
			$req['id'] = $id;
			$result[] = $req;
		}
	}
	return $result;
}

function get_pending_requests() {
	if (!is_admin()) return [];
	$data = get_data();
	$result = [];
	foreach ($data['requests'] as $id => $req) {
		if ($req['status'] === 'pending') {
			$req['id'] = $id;
			$user = find_user($req['user']);
			$req['user_name'] = $user['name'] ?? $req['user'];
			$result[] = $req;
		}
	}
	return $result;
}

function approve_request($request_id) {
	if (!is_admin()) return false;
	$data = get_data();
	if (isset($data['requests'][$request_id])) {
		$data['requests'][$request_id]['status']      = 'approved';
		$data['requests'][$request_id]['approved_by'] = $_SESSION['username'];
		$data['requests'][$request_id]['approved_at'] = date('Y-m-d H:i:s');
		$data['requests'][$request_id]['flag']        = get_flag();
		save_data($data);
		return true;
	}
	return false;
}

function get_flag() {
	return getenv('FLAG') ?: 'practice{csrf_ctf}';
}
