"""Selenium tests for TangkapIN user stories US-03, US-21, and US-22.

Required PowerShell environment variables:
    TANGKAPIN_ADMIN_EMAIL
    TANGKAPIN_ADMIN_PASSWORD
    TANGKAPIN_SELENIUM_USER_EMAIL
    TANGKAPIN_SELENIUM_USER_PASSWORD

The dedicated Selenium account must already exist in the local TangkapIN database
with role='customer'. The tests change only that dedicated account's status.
"""

from __future__ import annotations

import os
from datetime import date
import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import Select, WebDriverWait


BASE_URL = os.getenv("TANGKAPIN_BASE_URL", "http://127.0.0.1:8000").rstrip("/")
ADMIN_LOGIN_PATH = "/admin/login"
USER_LOGIN_PATH = "/login"
ADMIN_CATCH_PATH = "/admin/data-panen"
ADMIN_USERS_PATH = "/admin/pengguna"

ADMIN_EMAIL = os.getenv("TANGKAPIN_ADMIN_EMAIL")
ADMIN_PASSWORD = os.getenv("TANGKAPIN_ADMIN_PASSWORD")
TEST_USER_EMAIL = os.getenv("TANGKAPIN_SELENIUM_USER_EMAIL")
TEST_USER_PASSWORD = os.getenv("TANGKAPIN_SELENIUM_USER_PASSWORD")

WAIT_SECONDS = 15


def wait_for(driver: webdriver.Chrome) -> WebDriverWait:
    return WebDriverWait(driver, WAIT_SECONDS)


def create_driver() -> webdriver.Chrome:
    options = webdriver.ChromeOptions()
    options.add_argument("--start-maximized")
    return webdriver.Chrome(options=options)


def login(driver: webdriver.Chrome, path: str, email: str, password: str) -> None:
    """Log in and wait until the browser leaves the login page."""
    login_url = f"{BASE_URL}{path}"
    driver.get(login_url)

    email_input = wait_for(driver).until(
        EC.visibility_of_element_located((By.ID, "email"))
    )
    password_input = wait_for(driver).until(
        EC.visibility_of_element_located((By.ID, "password"))
    )

    email_input.clear()
    email_input.send_keys(email)
    password_input.clear()
    password_input.send_keys(password)

    submit_button = wait_for(driver).until(
        EC.element_to_be_clickable((By.CSS_SELECTOR, "form button[type='submit']"))
    )
    submit_button.click()

    wait_for(driver).until(
        lambda current_driver: current_driver.current_url.rstrip("/")
        != login_url.rstrip("/")
    )


@pytest.fixture

def admin_driver() -> webdriver.Chrome:
    if not ADMIN_EMAIL or not ADMIN_PASSWORD:
        pytest.fail(
            "Environment variables admin belum diatur: "
            "TANGKAPIN_ADMIN_EMAIL dan TANGKAPIN_ADMIN_PASSWORD."
        )

    driver = create_driver()
    try:
        login(driver, ADMIN_LOGIN_PATH, ADMIN_EMAIL, ADMIN_PASSWORD)
        yield driver
    finally:
        driver.quit()


def first_non_empty_option(select_element) -> None:
    """Choose the first real option, skipping a blank placeholder if present."""
    select_control = Select(select_element)
    for option in select_control.options:
        value = option.get_attribute("value")
        if value and value.strip():
            select_control.select_by_value(value)
            return
    raise AssertionError("Dropdown tidak memiliki pilihan data yang valid.")


def set_date_input(driver: webdriver.Chrome, element, value: str) -> None:
    """Set an HTML date input reliably on Chrome for Windows."""
    driver.execute_script(
        """
        const input = arguments[0];
        const value = arguments[1];
        const setter = Object.getOwnPropertyDescriptor(
            HTMLInputElement.prototype, 'value'
        ).set;
        setter.call(input, value);
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        """,
        element,
        value,
    )
    assert element.get_property("value") == value, (
        f"Tanggal tidak berhasil diisi. Expected={value}, "
        f"Actual={element.get_property('value')}"
    )


def submit_catch_form(driver: webdriver.Chrome, weight: str | None) -> None:
    driver.get(f"{BASE_URL}{ADMIN_CATCH_PATH}")

    open_button = wait_for(driver).until(
        EC.element_to_be_clickable((By.ID, "btn-catat-panen"))
    )
    open_button.click()

    user_select = wait_for(driver).until(
        EC.visibility_of_element_located(
            (
                By.XPATH,
                "//label[contains(normalize-space(.), 'Nelayan Penyetor')]/following-sibling::select",
            )
        )
    )
    species_select = driver.find_element(
        By.XPATH,
        "//label[contains(normalize-space(.), 'Jenis Spesies Ikan')]/following-sibling::select",
    )
    first_non_empty_option(user_select)
    first_non_empty_option(species_select)

    weight_input = driver.find_element(
        By.XPATH,
        "//label[contains(normalize-space(.), 'Berat Tangkapan (Kg)')]/following-sibling::div//input",
    )
    if weight is not None:
        weight_input.clear()
        # The browser's min=0.01 constraint would stop a negative value before
        # it reaches Laravel. Remove only that client-side constraint so the
        # backend validation rule gt:0 can be tested.
        if weight.startswith("-"):
            driver.execute_script(
                "arguments[0].removeAttribute('min');", weight_input
            )
        weight_input.send_keys(weight)

    date_input = driver.find_element(
        By.XPATH,
        "//label[contains(normalize-space(.), 'Tanggal Tangkap')]/following-sibling::input",
    )
    set_date_input(driver, date_input, date.today().isoformat())

    submit_button = wait_for(driver).until(
        EC.element_to_be_clickable((By.ID, "btn-submit-panen"))
    )
    submit_button.click()


def find_user_row(driver: webdriver.Chrome, email: str):
    row_xpath = f"//tbody/tr[td[2][normalize-space()='{email}']]"
    return wait_for(driver).until(
        EC.visibility_of_element_located((By.XPATH, row_xpath))
    )


def search_user(driver: webdriver.Chrome, email: str):
    search_input = wait_for(driver).until(
        EC.visibility_of_element_located(
            (By.CSS_SELECTOR, "input[placeholder='Cari nama atau email...']")
        )
    )
    search_input.clear()
    search_input.send_keys(email)
    search_input.send_keys(Keys.ENTER)
    return find_user_row(driver, email)


def read_user_status(driver: webdriver.Chrome, email: str) -> str:
    row = find_user_row(driver, email)
    return row.find_element(By.XPATH, "./td[4]").text.strip()


def change_user_status(driver: webdriver.Chrome, email: str, target_status: str) -> None:
    """Change status through the Admin Pengguna UI, including its modal."""
    if target_status not in {"Aktif", "Diblokir"}:
        raise ValueError(f"Status target tidak dikenal: {target_status}")

    row = find_user_row(driver, email)
    current_status = row.find_element(By.XPATH, "./td[4]").text.strip()
    if current_status == target_status:
        return

    action_button = row.find_element(By.XPATH, "./td[5]//button")
    action_button.click()

    expected_modal_title = (
        "Blokir Pengguna?" if current_status == "Aktif" else "Aktifkan Pengguna?"
    )
    wait_for(driver).until(
        EC.visibility_of_element_located(
            (
                By.XPATH,
                f"//h3[normalize-space()='{expected_modal_title}']",
            )
        )
    )

    confirm_text = "Ya, Blokir" if target_status == "Diblokir" else "Ya, Aktifkan"
    confirm_button = wait_for(driver).until(
        EC.element_to_be_clickable(
            (By.XPATH, f"//button[normalize-space()='{confirm_text}']")
        )
    )
    confirm_button.click()

    wait_for(driver).until(
        lambda current_driver: read_user_status(current_driver, email)
        == target_status
    )


def prepare_test_user(driver: webdriver.Chrome, target_status: str) -> None:
    if not TEST_USER_EMAIL:
        pytest.fail(
            "Set TANGKAPIN_SELENIUM_USER_EMAIL ke email akun khusus Selenium."
        )
    driver.get(f"{BASE_URL}{ADMIN_USERS_PATH}")
    search_user(driver, TEST_USER_EMAIL)
    change_user_status(driver, TEST_USER_EMAIL, target_status)


def try_login_as_test_user(driver: webdriver.Chrome) -> bool:
    """Return True only when the dedicated user is redirected away from /login."""
    if not TEST_USER_EMAIL or not TEST_USER_PASSWORD:
        pytest.fail(
            "Set TANGKAPIN_SELENIUM_USER_EMAIL dan "
            "TANGKAPIN_SELENIUM_USER_PASSWORD untuk akun khusus Selenium."
        )

    # Remove the Admin session before testing the customer's own login.
    driver.delete_all_cookies()
    login_url = f"{BASE_URL}{USER_LOGIN_PATH}"
    driver.get(login_url)

    email_input = wait_for(driver).until(
        EC.visibility_of_element_located((By.ID, "email"))
    )
    password_input = wait_for(driver).until(
        EC.visibility_of_element_located((By.ID, "password"))
    )
    email_input.clear()
    email_input.send_keys(TEST_USER_EMAIL)
    password_input.clear()
    password_input.send_keys(TEST_USER_PASSWORD)

    submit_button = wait_for(driver).until(
        EC.element_to_be_clickable((By.CSS_SELECTOR, "form button[type='submit']"))
    )
    submit_button.click()

    def login_finished(current_driver: webdriver.Chrome) -> bool:
        if current_driver.current_url.rstrip("/") != login_url.rstrip("/"):
            return True
        visible_errors = current_driver.find_elements(
            By.CSS_SELECTOR, "p.text-red-500"
        )
        return any(error.is_displayed() and error.text.strip() for error in visible_errors)

    wait_for(driver).until(login_finished)
    return driver.current_url.rstrip("/") != login_url.rstrip("/")


@pytest.mark.parametrize(
    ("weight_value", "expected_message"),
    [
        (None, "Berat hasil panen wajib diisi."),
        ("-5", "Berat hasil panen harus lebih besar dari 0."),
    ],
    ids=["TC_US03_001_01-berat-kosong", "TC_US03_001_01-berat-minus"],
)
def test_us03_rejects_empty_or_negative_catch_weight(
    admin_driver: webdriver.Chrome,
    weight_value: str | None,
    expected_message: str,
) -> None:
    """US-03: empty and negative catch weights must be rejected."""
    submit_catch_form(admin_driver, weight_value)

    error = wait_for(admin_driver).until(
        EC.visibility_of_element_located(
            (By.XPATH, f"//p[contains(normalize-space(.), '{expected_message}')]" )
        )
    )
    assert expected_message in error.text


def test_us21_admin_blocks_account_and_revokes_login(
    admin_driver: webdriver.Chrome,
) -> None:
    """US-21: admin blocks an active account and it can no longer log in."""
    prepare_test_user(admin_driver, "Aktif")
    change_user_status(admin_driver, TEST_USER_EMAIL, "Diblokir")

    assert read_user_status(admin_driver, TEST_USER_EMAIL) == "Diblokir"
    assert try_login_as_test_user(admin_driver) is False


def test_us22_admin_unblocks_account_and_restores_login(
    admin_driver: webdriver.Chrome,
) -> None:
    """US-22: admin reactivates a blocked account and it can log in again."""
    prepare_test_user(admin_driver, "Diblokir")
    change_user_status(admin_driver, TEST_USER_EMAIL, "Aktif")

    assert read_user_status(admin_driver, TEST_USER_EMAIL) == "Aktif"
    assert try_login_as_test_user(admin_driver) is True