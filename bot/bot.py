#!/usr/bin/env python3
import os
import time
import threading
from flask import Flask, render_template_string, request
from selenium import webdriver
from selenium.webdriver.firefox.options import Options
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import TimeoutException, NoSuchElementException


ADMIN_USERNAME = os.getenv('ADMIN_USERNAME', 'hr_manager')
ADMIN_PASSWORD = os.getenv('ADMIN_PASSWORD', 'hr123')
WEB_PANEL_URL = os.getenv('WEB_PANEL_URL', 'http://web:80')
WEB_INTERFACE_BOT_PORT = int(os.getenv('WEB_INTERFACE_BOT_PORT', 5000))

app = Flask(__name__)
last_link = None

HTML_TEMPLATE = '''
<!DOCTYPE html>
<html>
<head><title>Канал общения с ботом</title></head>
<body>
	<h2>Введите ссылку боту</h2>
	<form method="POST">
		<textarea name="user_message" rows="4" required></textarea><br>
		<button type="submit">Отправить</button>
	</form>
	{% if response %}<p>{{ response }}</p>{% endif %}
</body>
</html>
'''

@app.route('/', methods=['GET', 'POST'])
def index():
	global last_link
	response = None
	if request.method == 'POST':
		user_message = request.form.get('user_message', '').strip()
		if user_message:
			last_link = user_message
			response  = 'Бот получил данные.'
		else:
			response = 'Ошибка: сообщение не может быть пустым'
	return render_template_string(HTML_TEMPLATE, response=response)

def run_flask():
	app.run(host='0.0.0.0', port=WEB_INTERFACE_BOT_PORT, debug=False, use_reloader=False)


# Selenium
firefox_options = Options()
firefox_options.add_argument('--headless')
firefox_options.add_argument('--no-sandbox')
firefox_options.add_argument('--disable-dev-shm-usage')
firefox_options.add_argument('--window-size=1920,1080')
firefox_options.set_preference('security.warn_submit_insecure', False)
firefox_options.set_preference('security.warn_submit_insecure.show_once', False)
firefox_options.set_preference('dom.security.https_only_mode', False)
firefox_options.set_preference('dom.webnotifications.enabled', False)

driver = webdriver.Firefox(options=firefox_options)
driver.implicitly_wait(3)

wait = WebDriverWait(driver, 10)


def handle_alert():
	try:
		alert = WebDriverWait(driver, 2).until(EC.alert_is_present())
		alert.accept()
		time.sleep(1)
		return True
	except (TimeoutException, Exception):
		return False

def safe_get(url):
	try:
		print(f'Переход по URL: {url}')
		driver.get(url)
		handle_alert()
	except Exception as e:
		print(f'Ошибка при переходе: {e}')
		handle_alert()

def approve_task():
	try:
		if driver.title != 'HR Панель':
			print('Ссылка ведёт не на панель администратора')
			return False

		try:
			WebDriverWait(driver, 3).until(EC.presence_of_element_located((By.TAG_NAME, 'table')))
		except TimeoutException:
			return False

		rows = driver.find_elements(By.CSS_SELECTOR, 'table tr')
		if len(rows) <= 1:
			return False

		try:
			approve_button = rows[1].find_element(By.CSS_SELECTOR, 'button.btn.btn-green')
		except NoSuchElementException:
			try:
				approve_button = driver.find_element(By.CSS_SELECTOR, 'button.btn.btn-green')
			except NoSuchElementException:
				return False

		driver.execute_script('arguments[0].scrollIntoView(true);', approve_button)
		time.sleep(1)
		approve_button.click()
		handle_alert()
		time.sleep(2)
		return True

	except Exception as e:
		print(f'Ошибка: {e}')
		return False


if __name__ == '__main__':
	threading.Thread(target=run_flask, daemon=True).start()
	print(f'Интерфейс бота запущен на порту: {WEB_INTERFACE_BOT_PORT}')

	print('Выполняется вход в учётную запись администратора...')
	driver.get(f'{WEB_PANEL_URL}/login.php')

	try:
		wait.until(EC.presence_of_element_located((By.NAME, 'username'))).send_keys(ADMIN_USERNAME)
		driver.find_element(By.NAME, 'password').send_keys(ADMIN_PASSWORD)
		wait.until(EC.element_to_be_clickable(
			(By.XPATH, "//button[contains(@class,'btn') and text()='Войти']")
		)).click()
		handle_alert()
		print('Ожидание ссылок...')

		while True:
			try:
				if last_link:
					link     = last_link
					last_link = None
					print(f'Новая ссылка: {link}')
					safe_get(link)
					time.sleep(3)
					approve_task()
			except Exception as e:
				print(f'Ошибка: {e}')
			time.sleep(3)

	finally:
		driver.quit()
