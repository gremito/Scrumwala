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
// (docs/architecture/architecture-rules.md T9) and must be removed from this list when fixed.
const KNOWN_CRITICAL = ['label']; // login inputs have no programmatic label (resources/views/auth/login.blade.php)

test('login page has no critical accessibility violations', async ({ page }, testInfo) => {
  await page.goto('/auth/login');
  const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa']).analyze();
  await testInfo.attach('axe-results.json', { body: JSON.stringify(results.violations, null, 2), contentType: 'application/json' });
  const critical = results.violations.filter((v) => v.impact === 'critical' && !KNOWN_CRITICAL.includes(v.id));
  expect(critical.map((v) => v.id)).toEqual([]);
});
