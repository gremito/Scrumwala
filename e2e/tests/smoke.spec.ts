import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

test('guest is redirected to the login page', async ({ page }) => {
  await page.goto('/projects');
  await expect(page).toHaveURL(/\/auth\/login$/);
  await expect(page.getByRole('button', { name: 'Login' })).toBeVisible();
});

test('a new user can register and create a project', async ({ page }, testInfo) => {
  const id = `${Date.now()}-${testInfo.project.name}`;
  await page.goto('/auth/register');
  await page.locator('input[name="name"]').fill(`E2E ${id}`);
  await page.locator('input[name="email"]').fill(`e2e-${id}@example.test`);
  await page.locator('input[name="password"]').fill('e2e-password-123');
  await page.locator('input[name="password_confirmation"]').fill('e2e-password-123');
  await page.locator('form button[type="submit"]').click();
  await expect(page).toHaveURL(/\/projects$/);

  await page.goto('/projects/create');
  await page.locator('input[name="name"]').fill(`Project ${id}`);
  await page.locator('input[name="slug"]').fill(`p-${id}`);
  // issue_prefix: letters only, 3-10 chars, unique (ProjectRequest rules)
  // project letter + 8 timestamp digits mapped to letters: unique across parallel projects and runs
  const prefix = id.replace(/\D/g, '').slice(-8).replace(/\d/g, (d) => 'ABCDEFGHIJ'[Number(d)]);
  await page.locator('input[name="issue_prefix"]').fill(`${testInfo.project.name === 'mobile' ? 'M' : 'D'}${prefix}`);
  await page.locator('form input[type="submit"], form button[type="submit"]').first().click();
  await expect(page).toHaveURL(/\/projects$/);
  await expect(page.getByRole('heading', { name: `Project ${id}` })).toBeVisible();
});

// Accessibility gate for the legacy UI: fails on *new* critical violations. Known ones are tracked as tech debt
// (docs/architecture/architecture-rules.md) and must be removed from this list when fixed.
// T9 (login inputs without programmatic label) was fixed by the platform upgrade (ADR 0002).
const KNOWN_CRITICAL: string[] = [];

test('login page has no critical accessibility violations', async ({ page }, testInfo) => {
  await page.goto('/auth/login');
  const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa']).analyze();
  await testInfo.attach('axe-results.json', { body: JSON.stringify(results.violations, null, 2), contentType: 'application/json' });
  const critical = results.violations.filter((v) => v.impact === 'critical' && !KNOWN_CRITICAL.includes(v.id));
  expect(critical.map((v) => v.id)).toEqual([]);
});

test('POST without a CSRF token is rejected', async ({ request }) => {
  const response = await request.post('/auth/login', {
    form: { email: 'nobody@example.test', password: 'x' },
    maxRedirects: 0,
  });
  expect(response.status()).toBe(419);
});

// Front-end libraries (jQuery 4, jQuery UI 1.14, Bootstrap 5 via CDN + SRI): no script errors, and the plan page's
// drag & drop still persists the issue order through /issues/sortorder.
test('plan page: issues can be reordered by drag and drop', async ({ page }, testInfo) => {
  const errors: string[] = [];
  page.on('pageerror', (e) => errors.push(e.message));
  page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });

  const id = `${Date.now()}-${testInfo.project.name}`;
  await page.goto('/auth/register');
  await page.getByLabel('Name').fill(`DnD ${id}`);
  await page.getByLabel('E-Mail Address').fill(`dnd-${id}@example.test`);
  await page.getByLabel('Password', { exact: true }).fill('e2e-password-123');
  await page.getByLabel('Confirm Password').fill('e2e-password-123');
  await page.getByRole('button', { name: 'Register' }).click();
  await expect(page).toHaveURL(/\/projects$/);

  const letters = id.replace(/\D/g, '').slice(-8).replace(/\d/g, (d) => 'ABCDEFGHIJ'[Number(d)]);
  await page.goto('/projects/create');
  await page.locator('input[name="name"]').fill(`DnD ${id}`);
  await page.locator('input[name="slug"]').fill(`dnd-${id}`);
  await page.locator('input[name="issue_prefix"]').fill(`${testInfo.project.name === 'mobile' ? 'N' : 'E'}${letters}`);
  await page.getByRole('button', { name: 'Create Project' }).click();
  await page.getByRole('link', { name: `DnD ${id}` }).first().click();
  const planUrl = page.url().replace(/\/?$/, '/plan');

  // Issues are ordered by creation second (pre-existing limitation): wait between adds.
  for (const title of ['First issue', 'Second issue', 'Third issue']) {
    await page.goto(planUrl);
    await page.getByRole('button', { name: 'Add Issue' }).first().click();
    await page.locator('#action-add-issue-body input[name="title"]').fill(title);
    await page.locator('#action-add-issue-body input[type="submit"]').click();
    await page.waitForTimeout(1100);
  }

  await page.goto(planUrl);
  const backlog = page.locator('ul#backlog');
  await expect(backlog.locator('li')).toHaveCount(3);
  const third = backlog.locator('li', { hasText: 'Third issue' });
  const first = backlog.locator('li', { hasText: 'First issue' });

  const from = await third.locator('.issue-id').boundingBox();
  const to = await first.boundingBox();
  if (!from || !to) throw new Error('issue elements not visible');
  const firstId = await first.getAttribute('data-id');
  const thirdId = await third.getAttribute('data-id');
  const saved = page.waitForResponse((r) => r.url().endsWith('/issues/sortorder'));
  await page.mouse.move(from.x + from.width / 2, from.y + from.height / 2);
  await page.mouse.down();
  await page.mouse.move(to.x + 20, to.y + 5, { steps: 15 });
  await page.mouse.move(to.x + 20, to.y + 2, { steps: 5 });
  await page.mouse.up();
  const response = await saved;

  // The dragged issue is now first: no previous issue, "First issue" next. The server confirms the new links.
  const sent = new URLSearchParams(response.request().postData() ?? '');
  expect(sent.get('issueId')).toBe(thirdId);
  expect(sent.get('newNextIssueId')).toBe(firstId);
  expect(sent.get('newPrevIssueId')).toBeNull();
  expect(response.status()).toBe(200);
  expect(await response.text()).toBe("Issue's sort order has been updated successfully.");
  await expect(backlog.locator('li').first()).toContainText('Third issue');
  // Note: after a reload the plan lists issues in database order, not by the saved links (pre-existing, ADR 0002).
  expect(errors).toEqual([]);
});
