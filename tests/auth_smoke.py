"""HTTP smoke tests. Run only inside an isolated GitHub Actions job."""
from http.cookiejar import CookieJar
import os
from pathlib import Path
import secrets
import subprocess
import time
from html.parser import HTMLParser
from urllib import request, parse, error

BASE = "http://127.0.0.1:8080"
DEMO = os.environ.get("CAPTURE_SCREENSHOTS") == "1"
EMAIL = "admin@veterinaria.local" if DEMO else "admin@example.invalid"
INACTIVE = "inactive@example.invalid"
PASSWORD = "123456" if DEMO else secrets.token_urlsafe(32)
CONFIG = Path("config/config.php")
TEMPLATE = Path("config/config.example.php")
POST_PATH = "/login.php"
CSRF_FIELD = "csrf"

class NoRedirect(request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None

class Csrf(HTMLParser):
    token = None
    def handle_starttag(self, tag, attrs):
        fields = dict(attrs)
        if tag == "input" and fields.get("name") == CSRF_FIELD:
            self.token = fields.get("value")

def client():
    jar = CookieJar()
    return request.build_opener(NoRedirect(), request.HTTPCookieProcessor(jar)), jar

def http(browser, path, data=None):
    payload = parse.urlencode(data).encode() if data is not None else None
    try:
        res = browser.open(BASE + path, data=payload, timeout=10)
    except error.HTTPError as exc:
        res = exc
    with res:
        return res.status, res.headers.get("Location", ""), res.read().decode("utf-8", errors="replace")

def expect_redirect(result, target):
    assert result[0] in (302, 303) and parse.urljoin(BASE + "/", result[1]) == BASE + target, (result[0], result[1])

def token(browser):
    status, _, html = http(browser, "/login.php")
    assert status == 200, status
    parser = Csrf()
    parser.feed(html)
    assert parser.token, "Missing CSRF token"
    return parser.token

def login(browser, csrf, email, password):
    return http(browser, POST_PATH, {CSRF_FIELD: csrf, "email": email, "senha": password})

def seed():
    password_hash = subprocess.check_output(
        ["php", "-r", "echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);"],
        input=PASSWORD.encode(), text=False).decode()
    assert "'" not in password_hash
    sql = f"""INSERT INTO empresas (nome) VALUES ('Empresa ficticia');
SET @empresa = LAST_INSERT_ID();
INSERT INTO usuarios (empresa_id, nome, email, senha_hash, role, ativo)
VALUES (@empresa, 'Admin CI', '{EMAIL}', '{password_hash}', 'admin', 1),
       (@empresa, 'Inativo CI', '{INACTIVE}', '{password_hash}', 'admin', 0);"""
    if DEMO:
        sql += "\n" + Path("tests/demo_fixture.sql").read_text()
    subprocess.run(["docker", "exec", "-i", os.environ["DB_CONTAINER"], "mariadb",
                    "-uci_schema", "-pci_only_not_a_secret", "ci_schema"],
                   input=sql, text=True, check=True)

def capture_screenshots(jar):
    """Capture the actual UI with a fresh fictitious session in CI."""
    from playwright.sync_api import sync_playwright
    out = Path("ci-screenshots")
    out.mkdir(exist_ok=True)
    with sync_playwright() as p:
        browser = p.chromium.launch()
        context = browser.new_context(viewport={"width": 1280, "height": 800},
                                      device_scale_factor=1, locale="pt-BR")
        # Only local app and public, read-only stylesheet/font CDN requests.
        def route(r):
            u = parse.urlparse(r.request.url)
            if u.netloc == "127.0.0.1:8080" or (r.request.method == "GET" and u.hostname in {
                    "cdn.jsdelivr.net", "fonts.googleapis.com", "fonts.gstatic.com"}):
                r.continue_()
            else:
                r.abort()
        context.route("**/*", route)
        page = context.new_page()
        assert page.goto(BASE + "/login.php", wait_until="networkidle").status == 200
        assert page.locator('input[name="email"]').input_value() == EMAIL
        assert page.locator('input[name="senha"]').input_value() == PASSWORD
        page.screenshot(path=str(out / "login.jpg"), type="jpeg", quality=76)
        context.add_cookies([{"name": c.name, "value": c.value, "url": BASE} for c in jar])
        assert page.goto(BASE + "/dashboard.php", wait_until="networkidle").status == 200
        assert page.url.endswith("/dashboard.php") and "Dashboard" in page.content()
        page.screenshot(path=str(out / "dashboard.jpg"), type="jpeg", quality=76)
        for module, marker in [["tutores","Tutor Demo A"],["pets","Luna Demo"]]:
            assert page.goto(BASE + "/" + module + ".php", wait_until="networkidle").status == 200
            assert page.url.endswith("/" + module + ".php") and marker in page.content(), module
            page.screenshot(path=str(out / (module + ".jpg")), type="jpeg", quality=76)
        for module, marker in [["agenda","Luna Demo"],["atendimentos","Luna Demo"]]:
            assert page.goto(BASE + "/" + module + ".php", wait_until="networkidle").status == 200
            assert page.url.endswith("/" + module + ".php") and marker in page.content(), module
            page.screenshot(path=str(out / (module + ".jpg")), type="jpeg", quality=76, full_page=True)
        browser.close()
    # Export only the new fictitious captures for documentation.
    import base64
    if os.environ.get("PUBLISH_PREVIEW") == "1":
        for filename in ["agenda.jpg","atendimentos.jpg"]:
            file = out / filename
            encoded = base64.b64encode(file.read_bytes()).decode()
            for i in range(0, len(encoded), 3000):
                print(f"SCREENSHOT {file.name} {i // 3000}: {encoded[i:i+3000]}")
            print(f"SCREENSHOT_END {file.name} {len(encoded)}")


def main():
    assert os.environ.get("GITHUB_ACTIONS") == "true", "CI only"
    assert not CONFIG.exists(), "Refusing to overwrite configuration"
    port = int(os.environ["DB_PORT"])
    config = TEMPLATE.read_text()
    for original, replacement in {
        "'localhost'": f"'127.0.0.1;port={port}'",
        "'SEU_BANCO'": "'ci_schema'",
        "'SEU_USUARIO'": "'ci_schema'",
        "'SUA_SENHA'": "'ci_only_not_a_secret'",
    }.items():
        assert original in config, original
        config = config.replace(original, replacement)
    server = None
    try:
        CONFIG.write_text(config)
        seed()
        with open("php-smoke.log", "w+") as log:
            server = subprocess.Popen(["php", "-S", "127.0.0.1:8080", "-t", "public"], stdout=log, stderr=log, env={**os.environ, "BACURI_DEMO": "1" if DEMO else "0"})
            try:
                browser, jar = client()
                for _ in range(30):
                    try:
                        token(browser)
                        break
                    except error.URLError:
                        time.sleep(0.3)
                else:
                    raise RuntimeError("PHP server did not start")
                expect_redirect(http(browser, "/dashboard.php"), "/login.php")
                fresh, _ = client()
                assert http(fresh, POST_PATH, {"email": EMAIL, "senha": PASSWORD})[0] == 419
                assert http(browser, POST_PATH, {"email": EMAIL, "senha": PASSWORD})[0] == 419
                csrf = token(browser)
                wrong = login(browser, csrf, EMAIL, "incorrect-ci-password")
                assert wrong[0] == 200 and "E-mail ou senha inválidos" in wrong[2]
                inactive = login(browser, token(browser), INACTIVE, PASSWORD)
                assert inactive[0] == 200 and "E-mail ou senha inválidos" in inactive[2]
                expect_redirect(http(browser, "/dashboard.php"), "/login.php")
                csrf = token(browser)
                before = next(c.value for c in jar)
                expect_redirect(login(browser, csrf, EMAIL, PASSWORD), "/dashboard.php")
                after = next(c.value for c in jar)
                assert before != after, "Session ID not rotated"
                dashboard = http(browser, "/dashboard.php")
                assert dashboard[0] == 200 and len(dashboard[2]) > 500 and "Dashboard" in dashboard[2], dashboard[0]
                if os.environ.get("CAPTURE_SCREENSHOTS") == "1":
                    capture_screenshots(jar)
                expect_redirect(http(browser, "/logout.php"), "/login.php")
                expect_redirect(http(browser, "/dashboard.php"), "/login.php")
                print("PASS: unauthenticated access, CSRF, invalid login, inactive user, valid login, session rotation, dashboard and logout")
            except Exception:
                log.seek(0)
                print(log.read()[-6000:])
                raise
    finally:
        if server:
            server.terminate()
            server.wait(timeout=10)
        CONFIG.unlink(missing_ok=True)

if __name__ == "__main__":
    main()
