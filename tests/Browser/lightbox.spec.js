const { test, expect } = require('@playwright/test');
const { AxeBuilder } = require('@axe-core/playwright');
const { setParams, watchErrors } = require('./site');

const open = async (page, params = {}) => {
  setParams(params);
  await page.goto(process.env.GALLERY_PAGE);
};
const links = (page) => page.locator('.qg-gallery').first().locator('a');
const dialog = (page) => page.locator('dialog.qg-lightbox');
const photo = (page, name) => expect(dialog(page).locator('img')).toHaveAttribute('src', new RegExp(`/images/browser/${name}\\.jpg$`));

let errors;
test.beforeEach(({ page }) => {
  errors = watchErrors(page);
});
test.afterEach(() => expect(errors).toEqual([]));

test('opens a photo and moves with the keys, round the end', async ({ page }) => {
  await open(page);
  await links(page).nth(1).click();
  await expect(dialog(page)).toBeVisible();
  await photo(page, 'b_second');
  await expect(page.locator('.qg-caption')).toHaveText('2 / 3');
  await page.keyboard.press('ArrowRight');
  await photo(page, 'c_third');
  await page.keyboard.press('ArrowRight');
  await photo(page, 'a_first');
  await page.keyboard.press('ArrowLeft');
  await photo(page, 'c_third');
});

test('works with the keyboard alone and gives the focus back', async ({ page }) => {
  await open(page);
  await links(page).first().focus();
  await page.keyboard.press('Enter');
  await expect(dialog(page)).toBeVisible();
  await expect(dialog(page).locator(':focus')).toHaveCount(1);
  await page.keyboard.press('Escape');
  await expect(dialog(page)).toBeHidden();
  await expect(links(page).first()).toBeFocused();
});

test('the buttons, the photo and the background', async ({ page }) => {
  await open(page);
  await links(page).first().click();
  await page.getByRole('button', { name: 'Next photo' }).click();
  await photo(page, 'b_second');
  await page.getByRole('button', { name: 'Previous photo' }).click();
  await photo(page, 'a_first');
  await dialog(page).locator('img').click();
  await photo(page, 'b_second');
  await page.getByRole('button', { name: 'Close' }).click();
  await expect(dialog(page)).toBeHidden();
  await links(page).first().click();
  await page.mouse.click(200, 5);
  await expect(dialog(page)).toBeHidden();
});

test('the page behind does not scroll while a photo is open', async ({ page }) => {
  await open(page);
  const overflow = () => page.evaluate(() => document.documentElement.style.overflow);
  await links(page).first().click();
  expect(await overflow()).toBe('hidden');
  await page.keyboard.press('Escape');
  await expect.poll(overflow).toBe('');
});

test('a swipe moves, two fingers do not', async ({ page }) => {
  await open(page);
  await links(page).first().click();
  const swipe = (from, to, fingers = 1) => page.evaluate(([start, end, count]) => {
    const target = document.querySelector('dialog.qg-lightbox img');
    const touch = (x, identifier) => new Touch({ identifier, target, clientX: x, clientY: 300 });
    const touches = Array.from({ length: count }, (_, i) => touch(start + i * 50, i));
    target.dispatchEvent(new TouchEvent('touchstart', { touches, changedTouches: touches, bubbles: true }));
    target.dispatchEvent(new TouchEvent('touchend', { touches: [], changedTouches: [touch(end, 0)], bubbles: true }));
  }, [from, to, fingers]);
  await swipe(400, 200);
  await photo(page, 'b_second');
  await swipe(200, 400);
  await photo(page, 'a_first');
  await swipe(200, 220);
  await photo(page, 'a_first');
  await swipe(400, 200, 2);
  await photo(page, 'a_first');
});

test('each gallery is a series of its own', async ({ page }) => {
  await open(page);
  await page.locator('.qg-gallery').nth(1).locator('a').click();
  await photo(page, 'one/alone');
  await expect(page.locator('.qg-caption')).toHaveText('');
  await expect(page.getByRole('button', { name: 'Next photo' })).toBeHidden();
});

test('a click with Ctrl opens a new tab as usual', async ({ page, context }) => {
  await open(page);
  const tab = context.waitForEvent('page');
  await links(page).first().click({ modifiers: ['ControlOrMeta'] });
  await (await tab).close();
  await expect(dialog(page)).toHaveCount(0);
});

test('the settings: title, no counter, darkness', async ({ page }) => {
  await open(page, { lightbox_title: '1', counter: '0', darkness: '40' });
  await links(page).first().click();
  await expect(page.locator('.qg-caption')).toHaveText('A First');
  await expect(dialog(page)).toHaveCSS('background-color', 'rgba(0, 0, 0, 0.4)');
});

test('without the lightbox a click opens the file', async ({ page }) => {
  await open(page, { lightbox: '0' });
  await links(page).first().click();
  await expect(page).toHaveURL(/\/images\/browser\/a_first\.jpg$/);
});

test('without JavaScript a click opens the file', async ({ browser, baseURL }) => {
  setParams();
  const context = await browser.newContext({ javaScriptEnabled: false, baseURL });
  const page = await context.newPage();
  await page.goto(process.env.GALLERY_PAGE);
  await links(page).first().click();
  await expect(page).toHaveURL(/\/images\/browser\/a_first\.jpg$/);
  await context.close();
});

test('a single photo opens full size', async ({ page }) => {
  await open(page, { zoom: '1' });
  await page.locator('a.qg-zoom').click();
  await photo(page, 'a_first');
});

test('photos in the text: one series, a caption as wide as the photo', async ({ page }) => {
  setParams();
  await page.goto(process.env.TEXT_PAGE);
  const photo = await page.locator('.qg-photo img').first().boundingBox();
  const caption = await page.locator('.qg-photo-caption').boundingBox();
  expect(photo.width).toBe(204);
  expect(caption.width).toBeLessThanOrEqual(photo.width);
  await page.locator('.qg-photo a').first().click();
  await expect(page.locator('.qg-caption')).toHaveText('1 / 2');
  await page.keyboard.press('ArrowRight');
  await expect(page.locator('.qg-lightbox img')).toHaveAttribute('src', /b_second\.jpg$/);
});

test('a gallery fits a phone', async ({ page }) => {
  await page.setViewportSize({ width: 320, height: 640 });
  await open(page, { size: '900', border: '10', padding: '10' });
  const image = await links(page).first().locator('img').boundingBox();
  expect(image.x).toBeGreaterThanOrEqual(0);
  expect(image.x + image.width).toBeLessThanOrEqual(320);
});

test('no accessibility problems', async ({ page }) => {
  await open(page, { zoom: '1' });
  const check = async (part) => {
    const { violations } = await new AxeBuilder({ page }).include(part).analyze();
    expect(violations.map((violation) => `${violation.id}: ${violation.nodes[0].html}`)).toEqual([]);
  };
  await check('.qg-gallery');
  await links(page).first().click();
  await check('dialog.qg-lightbox');
});
