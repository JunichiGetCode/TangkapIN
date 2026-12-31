from __future__ import annotations

import os
from pathlib import Path

import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import WebDriverWait

BASE_URL = os.getenv("TANGKAPIN_BASE_URL", "http://127.0.0.1:8000").rstrip("/")
CATALOG_URL = f"{BASE_URL}/katalog"
LOGIN_URL = f"{BASE_URL}/login"

CUSTOMER_EMAIL = os.getenv("TANGKAPIN_CUSTOMER_EMAIL") or os.getenv("CUSTOMER_EMAIL")
CUSTOMER_PASSWORD = os.getenv("TANGKAPIN_CUSTOMER_PASSWORD") or os.getenv("CUSTOMER_PASSWORD")

WAIT_SECONDS = 15
SCREENSHOT_DIR = Path("TangkapIN-Selenium/screenshots")


@pytest.fixture
def driver():
    options = webdriver.ChromeOptions()
    options.add_argument("--start-maximized")
    if os.getenv("HEADLESS") == "1":
        options.add_argument("--headless=new")

    browser = webdriver.Chrome(options=options)
    yield browser
    browser.quit()


def login_customer(browser: webdriver.Chrome, wait: WebDriverWait) -> None:
    if not CUSTOMER_EMAIL or not CUSTOMER_PASSWORD:
        pytest.fail(
            "Set TANGKAPIN_CUSTOMER_EMAIL dan TANGKAPIN_CUSTOMER_PASSWORD "
            "sebelum menjalankan test_us26_katalog.py."
        )

    browser.get(LOGIN_URL)

    email_input = wait.until(EC.visibility_of_element_located((By.ID, "email")))
    password_input = wait.until(EC.visibility_of_element_located((By.ID, "password")))

    email_input.clear()
    email_input.send_keys(CUSTOMER_EMAIL)
    password_input.clear()
    password_input.send_keys(CUSTOMER_PASSWORD)

    submit_btn = wait.until(
        EC.element_to_be_clickable((By.CSS_SELECTOR, "form button[type='submit']"))
    )
    submit_btn.click()

    wait.until(lambda d: d.current_url.rstrip("/") != LOGIN_URL.rstrip("/"))


def safe_click(browser: webdriver.Chrome, wait: WebDriverWait, locator: tuple[str, str]) -> None:
    element = wait.until(EC.element_to_be_clickable(locator))
    browser.execute_script("arguments[0].scrollIntoView({block: 'center'});", element)
    element.click()


def test_us26_catalog_search_modal_and_stock_states(driver: webdriver.Chrome) -> None:
    wait = WebDriverWait(driver, WAIT_SECONDS)

    try:
        login_customer(driver, wait)
        driver.get(CATALOG_URL)

        # AC 1: Katalog menampilkan kartu produk aktif
        cards = wait.until(
            EC.presence_of_all_elements_located((By.CSS_SELECTOR, "[data-testid='catalog-card']"))
        )
        initial_count = len(cards)
        assert initial_count > 0, "AC 1 gagal: katalog harus menampilkan minimal 1 kartu produk"

        first_title = cards[0].find_element(By.TAG_NAME, "h2").text.strip()
        sample_keyword = first_title.split()[0] if first_title else ""

        # AC 4: Klik kartu membuka & menutup modal detail
        safe_click(driver, wait, (By.CSS_SELECTOR, "[data-testid='catalog-card']"))
        modal = wait.until(
            EC.visibility_of_element_located((By.CSS_SELECTOR, "[data-testid='product-detail-modal']"))
        )
        assert modal.is_displayed(), "AC 4 gagal: modal detail produk tidak tampil"
        assert len(modal.text.strip()) > 0, "AC 4 gagal: konten detail produk kosong"

        safe_click(driver, wait, (By.CSS_SELECTOR, "[data-testid='close-detail-modal']"))
        wait.until(
            EC.invisibility_of_element_located((By.CSS_SELECTOR, "[data-testid='product-detail-modal']"))
        )

        # AC 2: Pencarian real-time berdasarkan nama spesies
        search_input = wait.until(
            EC.visibility_of_element_located(
                (By.CSS_SELECTOR, "input[type='search'], input[placeholder*='Cari']")
            )
        )
        search_input.clear()
        if sample_keyword:
            search_input.send_keys(sample_keyword)
            wait.until(
                lambda d: len(d.find_elements(By.CSS_SELECTOR, "[data-testid='catalog-card']")) >= 1
            )

        # AC 5: Pencarian tidak cocok -> empty state -> Reset Pencarian
        search_input.clear()
        search_input.send_keys("SpesiesTidakAdaXYZ")

        empty_state = wait.until(
            EC.visibility_of_element_located((By.CSS_SELECTOR, "[data-testid='empty-catalog']"))
        )
        assert empty_state.is_displayed(), "AC 5 gagal: empty state tidak muncul"

        safe_click(driver, wait, (By.CSS_SELECTOR, "[data-testid='reset-search-btn']"))
        wait.until(
            lambda d: len(d.find_elements(By.CSS_SELECTOR, "[data-testid='catalog-card']"))
            == initial_count
        )

        # AC 3: Produk stok 0 punya badge 'Stok Habis' & tombol aksi nonaktif
        badges = driver.find_elements(By.CSS_SELECTOR, "[data-testid='stock-badge']")
        for badge in badges:
            if "Stok Habis" in badge.text:
                card = badge.find_element(By.XPATH, "./ancestor::*[@data-testid='catalog-card']")
                action_buttons = card.find_elements(By.TAG_NAME, "button")
                assert any(
                    not btn.is_enabled() for btn in action_buttons
                ), "AC 3 gagal: produk Stok Habis harus menonaktifkan tombol aksi"
    except Exception:
        SCREENSHOT_DIR.mkdir(parents=True, exist_ok=True)
        driver.save_screenshot(str(SCREENSHOT_DIR / "us26_failure.png"))
        raise