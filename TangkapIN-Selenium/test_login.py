import os
import re
from datetime import date, timedelta

import pytest

from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait, Select
from selenium.webdriver.support import expected_conditions as EC


# ============================================================
# KONFIGURASI APLIKASI TANGKAPIN
# ============================================================

BASE_URL = "http://127.0.0.1:8000"

ADMIN_LOGIN_URL = f"{BASE_URL}/admin/login"
NELAYAN_LOGIN_URL = f"{BASE_URL}/login"
DATA_PANEN_URL = f"{BASE_URL}/admin/data-panen"

WAIT_SECONDS = 15

NELAYAN_OPTION = "Pak Joko (Nelayan) (nelayan@tangkapin.id)"

SPECIES_TC01 = "Ikan Tuna Sirip Kuning"
SPECIES_TC03 = "Ikan Tongkol"


# ============================================================
# FIXTURE SELENIUM
# ============================================================

@pytest.fixture
def driver():
    options = webdriver.ChromeOptions()
    options.add_argument("--start-maximized")

    browser = webdriver.Chrome(options=options)

    yield browser

    browser.quit()


# ============================================================
# FUNGSI BANTU KREDENSIAL
# ============================================================

def get_credential(variable_name):
    value = os.getenv(variable_name)

    if not value:
        pytest.fail(
            f"Environment variable {variable_name} belum diatur."
        )

    return value


# ============================================================
# FUNGSI LOGIN
# ============================================================

def login(driver, login_url, email, password):
    driver.get(login_url)

    wait = WebDriverWait(driver, WAIT_SECONDS)

    email_input = wait.until(
        EC.visibility_of_element_located(
            (By.ID, "email")
        )
    )

    email_input.send_keys(email)

    password_input = driver.find_element(
        By.ID, "password"
    )

    password_input.send_keys(password)

    submit_button = driver.find_element(
        By.CSS_SELECTOR,
        "form button[type='submit']"
    )

    submit_button.click()

    # Tunggu sampai browser meninggalkan halaman login.
    login_urls = {
        f"{BASE_URL}/login",
        f"{BASE_URL}/admin/login",
    }

    wait.until(
        lambda browser:
        browser.current_url.rstrip("/") not in login_urls
    )


# ============================================================
# FIXTURE LOGIN ADMIN
# ============================================================

@pytest.fixture
def admin_driver(driver):
    email = get_credential(
        "TANGKAPIN_ADMIN_EMAIL"
    )

    password = get_credential(
        "TANGKAPIN_ADMIN_PASSWORD"
    )

    login(
        driver,
        ADMIN_LOGIN_URL,
        email,
        password
    )

    driver.get(DATA_PANEN_URL)

    wait = WebDriverWait(driver, WAIT_SECONDS)

    wait.until(
        EC.element_to_be_clickable(
            (By.ID, "btn-catat-panen")
        )
    )

    return driver


# ============================================================
# FUNGSI BANTU SELECTOR FORM
# ============================================================

def get_nelayan_select(driver):
    return driver.find_element(
        By.XPATH,
        "//label[contains(normalize-space(.), 'Nelayan Penyetor')]/following-sibling::select"
    )


def get_species_select(driver):
    return driver.find_element(
        By.XPATH,
        "//label[contains(normalize-space(.), 'Jenis Spesies Ikan')]/following-sibling::select"
    )


def get_weight_input(driver):
    return driver.find_element(
        By.XPATH,
        "//label[contains(normalize-space(.), 'Berat Tangkapan (Kg)')]/following-sibling::div//input"
    )


def get_date_input(driver):
    return driver.find_element(
        By.XPATH,
        "//label[contains(normalize-space(.), 'Tanggal Tangkap')]/following-sibling::input"
    )


# ============================================================
# MEMBUKA MODAL DATA PANEN
# ============================================================

def open_create_modal(driver):
    wait = WebDriverWait(driver, WAIT_SECONDS)

    button = wait.until(
        EC.element_to_be_clickable(
            (By.ID, "btn-catat-panen")
        )
    )

    button.click()

    wait.until(
        EC.visibility_of_element_located((
            By.XPATH,
            "//label[contains(normalize-space(.), 'Nelayan Penyetor')]/following-sibling::select"
        ))
    )


# ============================================================
# MENGATUR INPUT TANGGAL
# ============================================================

def set_date_value(driver, date_input, capture_date):
    """
    Mengisi HTML input type=date menggunakan DOM property setter.

    Cara ini menghindari kesalahan interpretasi format tanggal
    pada Selenium send_keys() di Chrome Windows.

    Event input dan change dikirim agar Vue v-model diperbarui.
    """

    driver.execute_script("""
        const input = arguments[0];
        const value = arguments[1];

        const setter = Object.getOwnPropertyDescriptor(
            HTMLInputElement.prototype,
            'value'
        ).set;

        setter.call(input, value);

        input.dispatchEvent(
            new Event('input', { bubbles: true })
        );

        input.dispatchEvent(
            new Event('change', { bubbles: true })
        );
    """, date_input, capture_date)

    wait = WebDriverWait(driver, WAIT_SECONDS)

    # Pastikan browser benar-benar menyimpan tanggal yang diminta.
    actual_value = wait.until(
        lambda browser:
        date_input.get_property("value")
        if date_input.get_property("value") == capture_date
        else False
    )

    assert actual_value == capture_date, (
        f"Tanggal input salah. "
        f"Expected: {capture_date}, "
        f"Actual: {actual_value}"
    )


# ============================================================
# FUNGSI BANTU MENGISI FORM DATA PANEN
# ============================================================

def fill_catch_form(
    driver,
    weight,
    species_name,
    capture_date,
    remove_weight_min=False,
    remove_date_max=False
):
    wait = WebDriverWait(driver, WAIT_SECONDS)

    open_create_modal(driver)

    # --------------------------------------------------------
    # Pilih Nelayan
    # --------------------------------------------------------

    nelayan_select = wait.until(
        EC.element_to_be_clickable((
            By.XPATH,
            "//label[contains(normalize-space(.), 'Nelayan Penyetor')]/following-sibling::select"
        ))
    )

    Select(nelayan_select).select_by_visible_text(
        NELAYAN_OPTION
    )

    # --------------------------------------------------------
    # Pilih Spesies Ikan
    # --------------------------------------------------------

    species_select = get_species_select(driver)

    Select(species_select).select_by_visible_text(
        species_name
    )

    # --------------------------------------------------------
    # Isi Berat Panen
    # --------------------------------------------------------

    weight_input = get_weight_input(driver)

    # TC-02:
    # Hapus batas HTML min agar nilai 0 mencapai
    # validasi backend Laravel: gt:0.
    if remove_weight_min:
        driver.execute_script(
            "arguments[0].removeAttribute('min');",
            weight_input
        )

    weight_input.clear()
    weight_input.send_keys(str(weight))

    # --------------------------------------------------------
    # Isi Tanggal Tangkapan
    # --------------------------------------------------------

    date_input = get_date_input(driver)

    set_date_value(
        driver,
        date_input,
        capture_date
    )

    # TC-04:
    # Hapus batas HTML max setelah tanggal berhasil diisi.
    # Dengan demikian tanggal besok mencapai validasi
    # backend Laravel: before_or_equal:today.
    if remove_date_max:
        driver.execute_script(
            "arguments[0].removeAttribute('max');",
            date_input
        )

    # --------------------------------------------------------
    # Kirim Form
    # --------------------------------------------------------

    submit_button = wait.until(
        EC.element_to_be_clickable(
            (By.ID, "btn-submit-panen")
        )
    )

    submit_button.click()


# ============================================================
# FORMAT TANGGAL PADA TABEL TANGKAPIN
# ============================================================

MONTH_ALIASES = {
    1: ("jan", "january"),
    2: ("feb", "february"),
    3: ("mar", "march"),
    4: ("apr", "april"),
    5: ("may", "mei", "may"),
    6: ("jun", "june"),
    7: ("jul", "july"),
    8: ("aug", "agu", "august", "agustus"),
    9: ("sep", "september"),
    10: ("oct", "okt", "october", "oktober"),
    11: ("nov", "november"),
    12: ("dec", "des", "december", "desember"),
}


def is_displayed_date_matching(cell_text, expected_date):
    """
    Memeriksa tanggal pada tabel yang ditampilkan Laravel.

    Controller menggunakan translatedFormat('d M Y'),
    sehingga pemeriksaan menerima singkatan bulan Inggris
    maupun Indonesia.
    """

    tokens = re.findall(
        r"[a-zA-Z]+|\d+",
        cell_text.lower()
    )

    expected_day = f"{expected_date.day:02d}"
    expected_year = str(expected_date.year)

    month_names = MONTH_ALIASES[
        expected_date.month
    ]

    return (
        expected_day in tokens
        and expected_year in tokens
        and any(month in tokens for month in month_names)
    )


# ============================================================
# MEMERIKSA RECORD PADA TABEL
# ============================================================

def find_matching_catch_rows(
    driver,
    species_name,
    formatted_weight,
    expected_date
):
    matching_rows = []

    table_rows = driver.find_elements(
        By.CSS_SELECTOR,
        "tbody tr"
    )

    for row in table_rows:

        cells = row.find_elements(
            By.TAG_NAME,
            "td"
        )

        # Abaikan baris kosong atau struktur yang berbeda.
        if len(cells) < 5:
            continue

        row_text = row.text

        # Pastikan spesies dan berat sesuai.
        if species_name not in row_text:
            continue

        if formatted_weight not in row_text:
            continue

        # Kolom kedua merupakan tanggal tangkapan.
        displayed_date = cells[1].text.strip()

        if is_displayed_date_matching(
            displayed_date,
            expected_date
        ):
            matching_rows.append(row)

    return matching_rows


# ============================================================
# TC-01 DAN TC-03
# DATA PANEN VALID BERHASIL DISIMPAN
# ============================================================

@pytest.mark.parametrize(
    "weight, species_name, formatted_weight",
    [
        pytest.param(
            "50.5",
            SPECIES_TC01,
            "50,5 Kg",
            id="TC-01"
        ),

        pytest.param(
            "0.1",
            SPECIES_TC03,
            "0,1 Kg",
            id="TC-03"
        ),
    ]
)
def test_valid_catch_record_is_saved(
    admin_driver,
    weight,
    species_name,
    formatted_weight
):
    expected_date = date.today()

    expected_date_iso = expected_date.isoformat()

    # Hitung jumlah record dengan kombinasi
    # spesies, berat, dan tanggal yang sama sebelum submit.
    baseline_rows = find_matching_catch_rows(
        admin_driver,
        species_name,
        formatted_weight,
        expected_date
    )

    baseline_count = len(baseline_rows)

    # Isi dan kirim data panen.
    fill_catch_form(
        admin_driver,
        weight,
        species_name,
        expected_date_iso
    )

    wait = WebDriverWait(admin_driver, WAIT_SECONDS)

    # Pastikan notifikasi sukses muncul.
    success_message = wait.until(
        EC.visibility_of_element_located((
            By.XPATH,
            "//span[contains(normalize-space(.), 'Data hasil panen berhasil dicatat.')]"
        ))
    )

    assert (
        "Data hasil panen berhasil dicatat."
        in success_message.text
    )

    # Pastikan jumlah record dengan tanggal yang benar
    # bertambah tepat minimal satu dari jumlah sebelumnya.
    wait.until(
        lambda browser:
        len(
            find_matching_catch_rows(
                browser,
                species_name,
                formatted_weight,
                expected_date
            )
        ) > baseline_count
    )

    matching_rows = find_matching_catch_rows(
        admin_driver,
        species_name,
        formatted_weight,
        expected_date
    )

    assert len(matching_rows) > baseline_count

    # Pemeriksaan tambahan terhadap record terbaru
    # yang sudah muncul di tabel.
    new_row = matching_rows[0]

    assert species_name in new_row.text
    assert formatted_weight in new_row.text
    assert NELAYAN_OPTION.split(" (")[0] in new_row.text

    date_cell = new_row.find_elements(
        By.TAG_NAME,
        "td"
    )[1].text

    assert is_displayed_date_matching(
        date_cell,
        expected_date
    )


# ============================================================
# TC-02
# BVA BATAS BAWAH INVALID: BERAT 0 KG
# ============================================================

def test_zero_weight_is_rejected(admin_driver):
    today = date.today().isoformat()

    fill_catch_form(
        admin_driver,
        weight="0",
        species_name=SPECIES_TC01,
        capture_date=today,
        remove_weight_min=True
    )

    wait = WebDriverWait(admin_driver, WAIT_SECONDS)

    # Pastikan error validasi backend Laravel muncul.
    error_message = wait.until(
        EC.visibility_of_element_located((
            By.XPATH,
            "//p[contains(normalize-space(.), 'Berat hasil panen harus lebih besar dari 0.')]"
        ))
    )

    assert (
        "Berat hasil panen harus lebih besar dari 0."
        in error_message.text
    )

    # Modal tetap terbuka karena penyimpanan ditolak.
    assert get_weight_input(admin_driver).is_displayed()


# ============================================================
# TC-04
# TANGGAL MASA DEPAN DITOLAK
# ============================================================

def test_future_capture_date_is_rejected(admin_driver):
    tomorrow = date.today() + timedelta(days=1)

    tomorrow_iso = tomorrow.isoformat()

    fill_catch_form(
        admin_driver,
        weight="50.5",
        species_name=SPECIES_TC01,
        capture_date=tomorrow_iso,
        remove_date_max=True
    )

    wait = WebDriverWait(admin_driver, WAIT_SECONDS)

    # Pastikan validasi before_or_equal:today ditampilkan.
    error_message = wait.until(
        EC.visibility_of_element_located((
            By.XPATH,
            "//p[contains(normalize-space(.), 'Tanggal penangkapan tidak boleh melampaui hari ini.')]"
        ))
    )

    assert (
        "Tanggal penangkapan tidak boleh melampaui hari ini."
        in error_message.text
    )

    # Pastikan modal tetap terbuka karena data ditolak.
    assert get_date_input(admin_driver).is_displayed()


# ============================================================
# TC-05
# NELAYAN TIDAK BOLEH MENGAKSES HALAMAN ADMIN
# ============================================================

def test_nelayan_cannot_access_admin_catch_records(driver):
    email = get_credential(
        "TANGKAPIN_NELAYAN_EMAIL"
    )

    password = get_credential(
        "TANGKAPIN_NELAYAN_PASSWORD"
    )

    # Login sebagai Nelayan.
    login(
        driver,
        NELAYAN_LOGIN_URL,
        email,
        password
    )

    # Coba akses halaman yang hanya diperuntukkan Admin.
    driver.get(DATA_PANEN_URL)

    wait = WebDriverWait(driver, WAIT_SECONDS)

    body = wait.until(
        EC.visibility_of_element_located(
            (By.TAG_NAME, "body")
        )
    )

    # Middleware Laravel seharusnya mengembalikan 403.
    denied_text = wait.until(
        lambda browser:
        browser.find_element(By.TAG_NAME, "body").text
        if (
            "Akses ditolak. Halaman ini khusus Admin."
            in browser.find_element(By.TAG_NAME, "body").text
        )
        else False
    )

    assert (
        "Akses ditolak. Halaman ini khusus Admin."
        in denied_text
    )
