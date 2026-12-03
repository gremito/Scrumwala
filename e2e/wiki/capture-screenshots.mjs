// Captures the screenshots used by docs/wiki/. Not a test: it drives the real UI to create demo data, then
// screenshots every screen. Run against an EMPTY database (it registers a demo user and creates projects):
//
//   docker compose run -d --rm --name scrumwala-wiki -p 127.0.0.1:8081:8000 \
//     -e DB_DATABASE=scrumwala_test app php artisan serve --host=0.0.0.0 --port=8000
//   (cd e2e && WIKI_BASE_URL=http://127.0.0.1:8081 node wiki/capture-screenshots.mjs)
//   docker stop scrumwala-wiki
//
// scrumwala_test is the throwaway PHPUnit database, so the dev database (scrumwala) stays untouched.
import { chromium, devices } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const BASE = process.env.WIKI_BASE_URL ?? 'http://127.0.0.1:8081';
const OUT = join(dirname(fileURLToPath(import.meta.url)), '../../docs/wiki/images');
mkdirSync(OUT, { recursive: true });

const USER = { name: 'Demo User', email: 'demo@example.test', password: 'demo-password-123' };

const day = (offset) => {
	const d = new Date();
	d.setDate(d.getDate() + offset);
	return d.toISOString().slice(0, 10);
};

const browser = await chromium.launch();
const context = await browser.newContext({ baseURL: BASE, viewport: { width: 1280, height: 800 }, locale: 'en-US' });
const page = await context.newPage();
const errors = [];
page.on('pageerror', (e) => errors.push(e.message));

const shot = async (name, opts = {}) => {
	await page.waitForTimeout(300); // let fadeIn/slide animations settle
	await page.screenshot({ path: join(OUT, `${name}.png`), fullPage: opts.fullPage ?? false, ...(opts.clip ? { clip: opts.clip } : {}) });
	console.log(`captured ${name}`);
};

// Posts to the same AJAX endpoints the plan/work views use (CSRF token taken from the page).
const post = (url, data) => page.evaluate(async ([url, data]) => {
	// pages without a form (work board) carry no _token input: fall back to Laravel's XSRF-TOKEN cookie
	const token = document.querySelector('input[name=_token]')?.value;
	const xsrf = decodeURIComponent((document.cookie.match(/XSRF-TOKEN=([^;]+)/) ?? [])[1] ?? '');
	const body = new URLSearchParams(token ? { ...data, _token: token } : data);
	const res = await fetch(url, { method: 'POST', body, headers: token ? {} : { 'X-XSRF-TOKEN': xsrf } });
	if (!res.ok) throw new Error(`${url} -> ${res.status}`);
	return res.text();
}, [url, data]);

const issueId = (title) => page.locator('li[data-id]', { hasText: title }).first().getAttribute('data-id');

// ---------- Guest screens ----------
await page.goto('/auth/login');
await shot('01-login');
await page.locator('#email').fill('nobody@example.test');
await page.locator('#password').fill('wrong-password');
await page.getByRole('button', { name: 'Login' }).click();
await shot('02-login-error');
await page.goto('/password/email');
await shot('03-password-reset-request');
await page.goto('/auth/register');
await page.getByLabel('Name').fill(USER.name);
await page.getByLabel('E-Mail Address').fill(USER.email);
await page.getByLabel('Password', { exact: true }).fill(USER.password);
await page.getByLabel('Confirm Password').fill(USER.password);
await shot('04-register');
await page.getByRole('button', { name: 'Register' }).click();
await page.waitForURL(/\/projects$/);
await shot('05-projects-empty');

// ---------- Projects ----------
await page.goto('/projects/create');
await page.locator('input[name=name]').fill('ab');
await page.locator('input[name=slug]').fill('a b');
await page.locator('input[name=issue_prefix]').fill('W1');
await page.getByRole('button', { name: 'Create Project' }).click();
await shot('07-project-create-validation');

const projects = [
	{ name: 'Website Renewal', slug: 'website-renewal', prefix: 'WEB', deadline: day(45) },
	{ name: 'Mobile App', slug: 'mobile-app', prefix: 'MOB', deadline: day(90) },
	{ name: 'Internal Tools', slug: 'internal-tools', prefix: 'TOOL', deadline: '' },
];
for (const [i, p] of projects.entries()) {
	await page.goto('/projects/create');
	await page.locator('input[name=name]').fill(p.name);
	await page.locator('input[name=slug]').fill(p.slug);
	await page.locator('input[name=issue_prefix]').fill(p.prefix);
	if (p.deadline) await page.locator('input[name=deadline]').fill(p.deadline);
	if (i === 0) await shot('06-project-create');
	await page.getByRole('button', { name: 'Create Project' }).click();
	await page.waitForURL(/\/projects$/);
	await page.waitForTimeout(1100); // projects/issues are ordered by creation second
}
const projectIdOf = async (name) => {
	await page.goto('/projects');
	const href = await page.getByRole('link', { name, exact: true }).first().getAttribute('href');
	return href.split('/').pop();
};
const web = await projectIdOf('Website Renewal');
const mob = await projectIdOf('Mobile App');
const tools = await projectIdOf('Internal Tools');

// ---------- Issues (full form) ----------
const webIssues = [
	['トップページのデザイン刷新', 'Story', 'ヒーロー画像とキャッチコピーを新ブランドに合わせて更新する。', day(1)],
	['お問い合わせフォームの送信エラー修正', 'Bug', 'Safari で送信ボタンが反応しない。', day(3)],
	['ニュース一覧のページネーション追加', 'Task', '', day(7)],
	['画像の遅延読み込み対応', 'Improvement', 'LCP 改善のため loading="lazy" を付与する。', ''],
	['サイトマップ XML の自動生成', 'Task', '', day(10)],
	['フッターのリンク切れ修正', 'Bug', '', ''],
	['採用ページの新規作成', 'Story', '募集職種ごとの詳細ページを用意する。', day(20)],
	['アクセス解析タグの整理', 'Improvement', '', ''],
	['旧ブログ記事のリダイレクト設定', 'Task', '', ''],
];
for (const [i, [title, type, desc, deadline]] of webIssues.entries()) {
	await page.goto('/issues/create');
	await page.locator('input[name=title]').fill(title);
	await page.locator('textarea[name=description]').fill(desc);
	await page.locator('select[name=project_id]').selectOption({ label: 'Website Renewal' });
	if (deadline) await page.locator('input[name=deadline]').fill(deadline);
	await page.locator('select[name=type_id]').selectOption({ label: type });
	if (i === 0) await shot('20-issue-create');
	await page.getByRole('button', { name: 'Create Issue' }).click();
	await page.waitForURL(/\/projects\/\d+$/);
	await page.waitForTimeout(1100);
}

// ---------- Plan: add issue / sprint inline forms ----------
await page.goto(`/projects/${web}/plan`);
await page.getByRole('button', { name: 'Add Issue' }).first().click();
await page.locator('#action-add-issue-body input[name=title]').fill('ファビコンの差し替え');
await page.locator('#action-add-issue-body select[name=type_id]').selectOption({ label: 'Task' });
await shot('10-plan-add-issue');
await page.locator('#action-add-issue-body input[type=submit]').click();
await page.waitForTimeout(1100);

for (const sprint of ['Sprint 1', 'Sprint 2']) {
	await page.goto(`/projects/${web}/plan`);
	await page.getByRole('button', { name: 'Add Sprint' }).click();
	await page.locator('#action-add-sprint-body input[name=name]').fill(sprint);
	if (sprint === 'Sprint 1') await shot('11-plan-add-sprint');
	await page.locator('#action-add-sprint-body input[type=submit]').click();
	await page.waitForLoadState();
	if (sprint === 'Sprint 1') await shot('12-plan-sprint-added');
}

// Move the first six backlog issues into Sprint 1, keeping their order (same request the drag & drop sends)
await page.goto(`/projects/${web}/plan`);
let prev = '';
for (const title of webIssues.slice(0, 6).map((x) => x[0])) {
	const id = await issueId(title);
	const data = { issueId: id, machineNameOfNewSprint: 'sprint1', projectId: web };
	if (prev) data.prevIssueId = prev;
	await post('/issues/sprintchange', data);
	prev = id;
}

// Activate Sprint 1
await page.goto(`/projects/${web}/plan`);
await page.locator('button.sprint-activate[data-id="sprint1"]').click();
const activateForm = page.locator('form.sprint-activate-form', { has: page.locator('input[name=machine_name][value="sprint1"]') });
await activateForm.locator('input[name=from_date]').fill(day(-3));
await activateForm.locator('input[name=to_date]').fill(day(11));
await shot('13-plan-activate-sprint');
await activateForm.getByRole('button', { name: 'Activate Sprint' }).click();
await page.waitForLoadState();
await shot('09-plan-overview', { fullPage: true });

// Drag & drop reorder inside the backlog (screenshot taken mid-drag)
{
	const backlog = page.locator('ul#backlog');
	// mouse coordinates are viewport-relative and Bootstrap scrolls smoothly: let Playwright scroll and settle first
	await backlog.locator('li').last().scrollIntoViewIfNeeded();
	await page.waitForTimeout(500);
	const from = await backlog.locator('li').last().locator('.issue-id').boundingBox();
	const to = await backlog.locator('li').first().boundingBox();
	await page.mouse.move(from.x + from.width / 2, from.y + from.height / 2);
	await page.mouse.down();
	await page.mouse.move(to.x + 20, to.y + 5, { steps: 15 });
	await page.mouse.move(to.x + 20, to.y + 2, { steps: 5 });
	await shot('14-plan-drag-and-drop');
	const saved = page.waitForResponse((r) => r.url().endsWith('/issues/sortorder'));
	await page.mouse.up();
	await saved;
}

// ---------- Work (sprint board) ----------
await page.goto(`/projects/${web}`);
const [t1, t2, t3, t4] = await Promise.all(webIssues.slice(0, 4).map((x) => issueId(x[0])));
await post('/issues/statuschange', { issueId: t1, machineNameOfNewIssueStatus: 'complete' });
await post('/issues/statuschange', { issueId: t2, machineNameOfNewIssueStatus: 'inprogress' });
await page.reload();
await shot('15-work-board');
{
	const from = await page.locator(`li[data-id="${t3}"] .issue-id`).boundingBox();
	const to = await page.locator(`#inprogress li[data-id="${t2}"]`).boundingBox();
	await page.mouse.move(from.x + from.width / 2, from.y + from.height / 2);
	await page.mouse.down();
	await page.mouse.move(to.x + 30, to.y + to.height + 10, { steps: 20 });
	await page.mouse.move(to.x + 30, to.y + to.height + 12, { steps: 5 });
	await shot('17-work-drag-status');
	const saved = page.waitForResponse((r) => r.url().endsWith('/issues/statuschange'));
	await page.mouse.up();
	await saved;
}
// Sprint completion is refused while issues are still open
await page.goto(`/projects/${web}/plan`);
await page.locator('button.sprint-complete').click();
await page.locator('.ui-dialog').waitFor();
await shot('18-plan-complete-sprint-refused');

// Archive an issue (confirm dialog accepted)
await page.goto(`/projects/${web}/plan`);
page.once('dialog', (d) => d.accept());
const archivedId = await issueId('旧ブログ記事のリダイレクト設定');
await page.locator(`li[data-id="${archivedId}"] .archive-issue`).click();
await page.waitForResponse((r) => r.url().endsWith('/issues/statuschange'));
await page.waitForTimeout(1500);

// ---------- Issue details / edit ----------
await page.goto(`/issues/${t1}`);
await shot('21-issue-show');
await page.goto(`/issues/${t4}/edit`);
await page.locator('select[name=status_id]').selectOption({ label: 'In Progress' });
await shot('22-issue-edit', { fullPage: true });
await page.locator('form input[type=submit]').click();
await page.waitForURL(/\/projects\/\d+$/);
await shot('23-issue-updated-flash');

// ---------- Mobile App project: complete a sprint successfully ----------
const mobIssues = ['ログイン画面の実装', 'プッシュ通知の設定', 'オフライン時のキャッシュ', 'ダークモード対応'];
for (const title of mobIssues) {
	await page.goto(`/projects/${mob}/plan`);
	await page.getByRole('button', { name: 'Add Issue' }).first().click();
	await page.locator('#action-add-issue-body input[name=title]').fill(title);
	await page.locator('#action-add-issue-body input[type=submit]').click();
	await page.waitForTimeout(1100);
}
for (const sprint of ['Sprint 1', 'Sprint 2']) {
	await page.goto(`/projects/${mob}/plan`);
	await page.getByRole('button', { name: 'Add Sprint' }).click();
	await page.locator('#action-add-sprint-body input[name=name]').fill(sprint);
	await page.locator('#action-add-sprint-body input[type=submit]').click();
	await page.waitForLoadState();
}
await page.goto(`/projects/${mob}/plan`);
const mobIds = await Promise.all(mobIssues.map(issueId));
await post('/issues/sprintchange', { issueId: mobIds[0], machineNameOfNewSprint: 'sprint1', projectId: mob });
await post('/issues/sprintchange', { issueId: mobIds[1], machineNameOfNewSprint: 'sprint1', projectId: mob, prevIssueId: mobIds[0] });
await post('/issues/sprintchange', { issueId: mobIds[2], machineNameOfNewSprint: 'sprint2', projectId: mob });
await post('/issues/sprintchange', { issueId: mobIds[3], machineNameOfNewSprint: 'sprint2', projectId: mob, prevIssueId: mobIds[2] });
const activate = async (projectId, machine, from, to) => {
	await page.goto(`/projects/${projectId}/plan`);
	await page.locator(`button.sprint-activate[data-id="${machine}"]`).click();
	const form = page.locator('form.sprint-activate-form', { has: page.locator(`input[name=machine_name][value="${machine}"]`) });
	await form.locator('input[name=from_date]').fill(from);
	await form.locator('input[name=to_date]').fill(to);
	await form.getByRole('button', { name: 'Activate Sprint' }).click();
	await page.waitForLoadState();
};
await activate(mob, 'sprint1', day(-16), day(-2));
for (const id of mobIds.slice(0, 2)) await post('/issues/statuschange', { issueId: id, machineNameOfNewIssueStatus: 'complete' });
await page.goto(`/projects/${mob}/plan`);
await page.locator('button.sprint-complete').click();
await page.locator('.ui-dialog').waitFor();
await shot('19-plan-complete-sprint-done');
await activate(mob, 'sprint2', day(-1), day(13));
await post('/issues/statuschange', { issueId: mobIds[2], machineNameOfNewIssueStatus: 'inprogress' });

// ---------- Lists, search, navigation ----------
await page.goto('/projects');
await shot('08-projects-list', { fullPage: true });
await page.locator('a.dropdown-toggle', { hasText: 'Projects' }).click();
await shot('30-nav-projects-menu');
await page.keyboard.press('Escape');
await page.locator('a.dropdown-toggle', { hasText: 'Issues' }).click();
await shot('31-nav-issues-menu');
await page.keyboard.press('Escape');
await page.locator('a.dropdown-toggle', { hasText: USER.name }).click();
await shot('32-nav-user-menu');
await page.keyboard.press('Escape');

await page.goto(`/projects/${web}/edit`);
await shot('24-project-edit');

await page.goto('/issues');
await shot('25-issues-list', { fullPage: true });

await page.goto('/projects');
await page.locator('input[name=query]').fill('修正'); // shorter than the 3-character minimum
await page.keyboard.press('Enter');
await page.waitForLoadState();
await page.waitForTimeout(800);
await shot('29-search-too-short');
await page.locator('input[name=query]').fill('ページ');
await page.keyboard.press('Enter');
await page.waitForURL(/issues\/search/);
await shot('26-search-results');
await page.goto('/issues/search?query=' + encodeURIComponent('存在しないキーワード'));
await shot('27-search-no-results');

await page.goto(`/projects/${tools}`);
await shot('16-work-no-active-sprint');

// issue statuses JSON endpoint
await page.goto('/issuestatuses');
await shot('28-issuestatuses-json');

// ---------- Mobile viewport ----------
const mobileCtx = await browser.newContext({ ...devices['Pixel 7'], baseURL: BASE, storageState: await context.storageState() });
const m = await mobileCtx.newPage();
const mshot = async (name) => { await m.waitForTimeout(300); await m.screenshot({ path: join(OUT, `${name}.png`) }); console.log(`captured ${name}`); };
await m.goto(`/projects/${web}`);
await mshot('40-mobile-work-board');
await m.getByRole('button', { name: 'Toggle Navigation' }).click();
await mshot('41-mobile-nav');
await m.goto(`/projects/${web}/plan`);
await mshot('42-mobile-plan');

// ---------- Logout ----------
await page.goto('/auth/logout');
await shot('33-after-logout');

await browser.close();
if (errors.length) {
	console.error('page errors:', errors);
	process.exitCode = 1;
}
