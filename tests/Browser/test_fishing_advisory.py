import os
import re
from datetime import datetime
from pathlib import Path
from urllib.parse import parse_qs, urlencode, urlsplit

import pytest
from selenium import webdriver
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as conditions
from selenium.webdriver.support.ui import Select, WebDriverWait


BASE_URL = "http://127.0.0.1:8000"
ADVISORY_PATH = "/nelayan/rekomendasi"
SUNDA = "UAT US34 - Selat Sunda"
JAWA = "UAT US34 - Laut Jawa"
BALI = "UAT US34 - Selat Bali"
FLORES = "UAT US34 - Laut Flores"
ZONE_LABELS = {
    SUNDA: "Selat Sunda",
    JAWA: "Laut Jawa",
    BALI: "Selat Bali",
    FLORES: "Laut Flores",
}
FIXTURE_MARKER = re.compile(r"\b(?:UAT|US[-_ ]?34|TAN[-_ ]?74|Simulasi|TC[_-]US[-_ ]?34(?:[_-]\d+)*)\b", re.I)
CASE_IDS = ("TC_US34_001_01", "TC_US34_002_01")

ROOT = Path(__file__).resolve().parents[2]
EVIDENCE_DIR = Path(
    os.environ.get(
        "TANGKAPIN_UAT_EVIDENCE_DIR",
        ROOT / "storage" / "app" / "private" / "selenium-us34" / "evidence"
        / datetime.now().strftime("%Y%m%d-%H%M%S"),
    )
)


def advisory_url(month, year, zone=None):
    filters = {"month": month, "year": year}
    if zone:
        filters["zone"] = zone
    return f"{BASE_URL}{ADVISORY_PATH}?{urlencode(filters)}"


def wait_for_advisory(driver):
    heading = (By.XPATH, '//h1[normalize-space()="Rekomendasi Spesies Ikan"]')
    WebDriverWait(driver, 15).until(conditions.visibility_of_element_located(heading))


def save_evidence(driver, filename):
    EVIDENCE_DIR.mkdir(parents=True, exist_ok=True)
    path = EVIDENCE_DIR / f"{filename}.png"
    assert driver.save_screenshot(str(path)), f"Screenshot gagal disimpan: {path}"


@pytest.fixture
def nelayan_browser(request):
    email = os.environ.get("TANGKAPIN_UAT_EMAIL")
    password = os.environ.get("TANGKAPIN_UAT_PASSWORD")
    assert email and password, "Isi TANGKAPIN_UAT_EMAIL dan TANGKAPIN_UAT_PASSWORD."

    options = webdriver.ChromeOptions()
    options.page_load_strategy = "eager"
    options.add_argument("--headless")
    options.add_argument("--window-size=1600,1400")
    driver_path = os.environ.get("CHROMEDRIVER_PATH")
    service = Service(executable_path=driver_path) if driver_path else Service()
    driver = webdriver.Chrome(options=options, service=service)
    case_id = next(case for case in CASE_IDS if case.lower() in request.node.name)
    try:
        driver.set_page_load_timeout(30)
        driver.get(advisory_url(11, 2026))
        wait = WebDriverWait(driver, 15)
        wait.until(conditions.url_contains("/login"))
        wait.until(conditions.visibility_of_element_located((By.ID, "email"))).send_keys(email)
        driver.find_element(By.ID, "password").send_keys(password)
        driver.find_element(By.CSS_SELECTOR, 'form button[type="submit"]').click()
        wait_for_advisory(driver)
        assert_filters(driver, 11, 2026)
        yield driver
    finally:
        try:
            save_evidence(driver, f"{case_id}-akhir")
        finally:
            driver.quit()


def assert_filters(driver, month, year, zone=None):
    expected = {"month": [str(month)], "year": [str(year)]}
    if zone:
        expected["zone"] = [zone]

    def filters_loaded(browser):
        url = urlsplit(browser.current_url)
        return url.path == ADVISORY_PATH and parse_qs(url.query) == expected

    WebDriverWait(driver, 15).until(filters_loaded, f"URL tidak memakai filter {expected}")
    assert Select(driver.find_element(By.ID, "advisory-month")).first_selected_option.get_attribute("value") == str(month)
    assert Select(driver.find_element(By.ID, "advisory-year")).first_selected_option.get_attribute("value") == str(year)
    selected_zone = Select(driver.find_element(By.ID, "advisory-zone")).first_selected_option
    assert selected_zone.get_attribute("value") == (zone or "")
    assert selected_zone.text == (ZONE_LABELS[zone] if zone else "Semua Zona")
    page_text = driver.find_element(By.TAG_NAME, "body").text
    assert FIXTURE_MARKER.search(page_text) is None
    assert "Catatan panduan" not in page_text


def set_filter(driver, filter_id, value):
    Select(driver.find_element(By.ID, f"advisory-{filter_id}")).select_by_value(str(value))


def assert_zones(driver, *expected_zones):
    zones = Select(driver.find_element(By.ID, "advisory-zone")).options
    assert {option.get_attribute("value"): option.text for option in zones} == {
        "": "Semua Zona",
        **{zone: ZONE_LABELS[zone] for zone in expected_zones},
    }


def assert_cards(driver, *species):
    actual = [heading.text for heading in driver.find_elements(By.CSS_SELECTOR, "article h3")]
    assert sorted(actual) == sorted(species)


def card_field(card, label):
    return card.find_element(By.XPATH, f'.//div[span[normalize-space()="{label}"]]/strong').text


def assert_card(driver, species, category, price, trend, absorption):
    cards = driver.find_elements(By.XPATH, f'//article[.//h3[normalize-space()="{species}"]]')
    assert len(cards) == 1, f"Kartu {species} seharusnya tampil satu kali pada zona ini."
    card = cards[0]
    heading = card.find_element(By.XPATH, "./ancestor::section[1]/div[1]/h2")
    assert heading.text == category

    price_text = card_field(card, "Estimasi Harga")
    assert price_text.startswith("Rp") and "/kg" in price_text
    assert int(re.sub(r"\D", "", price_text)) == price
    assert card_field(card, "Tren Permintaan Bulanan").casefold() == trend.casefold()
    assert card_field(card, "Estimasi Serapan") == absorption
    return card


def test_tc_us34_001_01_rekomendasi_harga_tren_dan_filter(nelayan_browser):
    driver = nelayan_browser
    assert_zones(driver, SUNDA, JAWA)

    set_filter(driver, "zone", SUNDA)
    assert_filters(driver, 11, 2026, SUNDA)
    assert_cards(driver, "Kakap", "Kembung", "Kerapu")
    assert_card(driver, "Kakap", "Rekomendasi Tinggi", 65000, "naik", "42 hari")
    kembung = assert_card(
        driver, "Kembung", "Dibatasi / Waspada", 35000, "Belum tersedia", "Belum tersedia"
    )
    assert card_field(kembung, "Stok Etalase Terkini") == "50 kg"
    assert card_field(kembung, "Zona") == "Selat Sunda"
    assert "Stok ikan ini masih banyak." in kembung.text
    assert "Saran tangkapan Kakap." in kembung.text
    save_evidence(driver, "TC_US34_001_01-1-november-selat-sunda")

    set_filter(driver, "zone", JAWA)
    assert_filters(driver, 11, 2026, JAWA)
    assert_cards(driver, "Tongkol", "Tuna")
    assert_card(driver, "Tongkol", "Netral", 42000, "stabil", "42 hari")
    save_evidence(driver, "TC_US34_001_01-2-november-laut-jawa")

    set_filter(driver, "month", 10)
    assert_filters(driver, 10, 2026)
    assert_zones(driver, BALI)
    set_filter(driver, "zone", BALI)
    assert_filters(driver, 10, 2026, BALI)
    assert_cards(driver, "Kakap")
    assert_card(driver, "Kakap", "Rekomendasi Tinggi", 65000, "stabil", "14 hari")
    save_evidence(driver, "TC_US34_001_01-3-oktober-selat-bali")

    set_filter(driver, "month", 11)
    assert_filters(driver, 11, 2026)
    set_filter(driver, "year", 2025)
    assert_filters(driver, 11, 2025)
    assert_zones(driver, FLORES)
    set_filter(driver, "zone", FLORES)
    assert_filters(driver, 11, 2025, FLORES)
    assert_cards(driver, "Tongkol")
    assert_card(driver, "Tongkol", "Netral", 40000, "turun", "7 hari")
    save_evidence(driver, "TC_US34_001_01-4-november-2025-laut-flores")


def test_tc_us34_002_01_pembatasan_konservasi_dan_bulan_tidak_valid(nelayan_browser):
    driver = nelayan_browser

    set_filter(driver, "zone", SUNDA)
    assert_filters(driver, 11, 2026, SUNDA)
    kerapu = assert_card(driver, "Kerapu", "Dibatasi / Waspada", 88000, "naik", "42 hari")
    assert "Peringatan SDG 14." in kerapu.text
    assert "Batasi tangkapan agar populasi ikan ini bisa pulih." in kerapu.text
    assert card_field(kerapu, "Keberlanjutan") == "Waspada"
    assert card_field(kerapu, "Stok Etalase Terkini") == "2 kg"
    save_evidence(driver, "TC_US34_002_01-1-kerapu-waspada")

    set_filter(driver, "zone", JAWA)
    assert_filters(driver, 11, 2026, JAWA)
    tuna = assert_card(driver, "Tuna", "Dibatasi / Waspada", 72000, "naik", "42 hari")
    assert "Peringatan SDG 14." in tuna.text
    assert "Batasi tangkapan agar populasi ikan ini bisa pulih." in tuna.text
    assert card_field(tuna, "Keberlanjutan") == "Penangkapan berlebih"
    assert card_field(tuna, "Stok Etalase Terkini") == "3 kg"
    save_evidence(driver, "TC_US34_002_01-2-tuna-overfished")

    # A full GET records the valid page in Laravel's session before the invalid GET.
    driver.get(advisory_url(11, 2026, JAWA))
    wait_for_advisory(driver)
    invalid_url = advisory_url(15, 2026)
    driver.get(invalid_url)
    wait_for_advisory(driver)
    assert_filters(driver, 11, 2026, JAWA)
    assert_cards(driver, "Tongkol", "Tuna")

    # The UI redirects. An authenticated JSON request exposes the validation error.
    result = driver.execute_async_script(
        """
        const [url, done] = arguments;
        fetch(url, {headers: {'Accept': 'application/json'}})
            .then(async response => done({
                status: response.status,
                body: await response.json()
            }))
            .catch(error => done({error: String(error)}));
        """,
        invalid_url,
    )
    assert result.get("status") == 422, result
    assert result["body"]["errors"]["month"], result
    save_evidence(driver, "TC_US34_002_01-3-redirect-bulan-15")
