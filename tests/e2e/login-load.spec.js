const { test, expect: baseExpect } = require('@playwright/test');

const BOT_COUNT = 50;

function getLocalBaseUrl() {
  const value = process.env.PLAYWRIGHT_BASE_URL || 'http://localhost/Website_TaiNguyen/';
  const url = new URL(value);
  const localHosts = new Set(['localhost', '127.0.0.1', '::1', '[::1]']);

  if (!localHosts.has(url.hostname.toLowerCase())) {
    throw new Error(
      'Playwright login load tests are restricted to localhost. ' +
      'Set PLAYWRIGHT_BASE_URL to the local project URL.'
    );
  }
  if (url.protocol !== 'http:' && url.protocol !== 'https:') {
    throw new Error('PLAYWRIGHT_BASE_URL must use HTTP or HTTPS.');
  }

  url.pathname = `${url.pathname.replace(/\/+$/, '')}/`;
  return url.toString();
}

const projectBaseUrl = new URL(getLocalBaseUrl());
const expect = baseExpect.configure({ timeout: 15000 });

test.use({
  baseURL: projectBaseUrl.toString(),
  headless: true,
  actionTimeout: 15000,
  navigationTimeout: 20000,
  screenshot: 'only-on-failure',
  trace: 'retain-on-failure',
  video: 'retain-on-failure',
});
test.describe.configure({ mode: 'parallel' });

function botScenario(index) {
  const role = index % 2 === 0 ? 'customer' : 'staff';
  const isValid = Math.floor(index / 2) % 2 === 0;

  return {
    id: index + 1,
    role,
    isValid,
    email: isValid
      ? process.env[role === 'customer' ? 'PW_CUSTOMER_EMAIL' : 'PW_STAFF_EMAIL']
      : `load-bot-${role}-${String(index + 1).padStart(2, '0')}@example.invalid`,
    password: isValid
      ? process.env[role === 'customer' ? 'PW_CUSTOMER_PASSWORD' : 'PW_STAFF_PASSWORD']
      : 'invalid-test-password',
  };
}

function loginUrl(role) {
  const url = new URL('Website_Customer/pages/Login.php', projectBaseUrl);
  if (role === 'staff') {
    url.searchParams.set('area', 'staff');
  }
  return url.toString();
}

function collectDiagnostics(page) {
  const targetOrigin = new URL(projectBaseUrl).origin;
  const failures = [];

  page.on('response', (response) => {
    const url = new URL(response.url());
    if (url.origin === targetOrigin && response.status() >= 500) {
      failures.push(`${response.status()} ${url.pathname}`);
    }
  });
  page.on('requestfailed', (request) => {
    const url = new URL(request.url());
    if (url.origin === targetOrigin) {
      failures.push(`${request.method()} ${url.pathname}: ${request.failure()?.errorText || 'request failed'}`);
    }
  });

  return failures;
}

for (let index = 0; index < BOT_COUNT; index += 1) {
  const bot = botScenario(index);
  const expectation = bot.isValid ? 'success' : 'rejected';

  test(`Bot #${String(bot.id).padStart(2, '0')} - ${bot.role} login - ${expectation}`, async ({ page }) => {
    test.setTimeout(45000);

    test.skip(
      bot.isValid && (!bot.email || !bot.password),
      `Set PW_${bot.role.toUpperCase()}_EMAIL and PW_${bot.role.toUpperCase()}_PASSWORD for the local test account.`
    );

    const serverFailures = collectDiagnostics(page);

    await test.step('1. Open the correct login page', async () => {
      const response = await page.goto(loginUrl(bot.role));
      expect(response, 'The login page should return an HTTP response').toBeTruthy();
      expect(response.status(), 'The login page should not return an HTTP error').toBeLessThan(400);
      await expect(page.locator('#loginEmail')).toBeVisible();
      await expect(page.locator('#loginPassword')).toBeVisible();
    });

    await test.step('2. Fill in email and password', async () => {
      await page.locator('#loginEmail').fill(bot.email);
      await page.locator('#loginPassword').fill(bot.password);
    });

    await test.step('3. Submit the login form', async () => {
      await page.locator('#loginPanel button[type="submit"]').click();
    });

    await test.step('4. Check the redirect or rejection point', async () => {
      expect(
        serverFailures,
        'The local PHP site returned a server or network error during this bot flow.'
      ).toEqual([]);

      if (bot.isValid && bot.role === 'customer') {
        await expect(page).toHaveURL(/\/Website_Customer\/pages\/Index\.php(?:[?#].*)?$/i);
      } else if (bot.isValid) {
        await expect(page).toHaveURL(/\/Website_Manage\/admin\/(?!login\.php(?:[?#]|$)).+/i);
      } else {
        await expect(page.locator('.login-alert-error[role="alert"]')).toBeVisible();
      }
    });
  });
}
