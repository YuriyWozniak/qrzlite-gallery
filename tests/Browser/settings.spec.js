const { test, expect } = require('@playwright/test');
const { setParams, watchErrors } = require('./site');

const field = (page, name) => page.locator(`#jform_params_${name}`);
const tab = (page, name) => page.getByRole('tab', { name, exact: true }).click();
const save = (page) => page.locator('.button-apply').first().click();
const message = (page, text) => expect(page.locator('#system-message-container')).toContainText(text);

let errors;

test.beforeEach(async ({ page }) => {
  errors = watchErrors(page);
  const id = setParams();
  await page.goto('administrator/index.php');
  await page.fill('#mod-login-username', 'admin');
  await page.fill('#mod-login-password', 'AdminPass1234');
  await page.click('#btn-login-submit');
  await expect(page).toHaveTitle(/Home Dashboard/);
  // The requests of its widgets would write their older session over the permission to edit
  await page.waitForLoadState('networkidle');
  await page.goto(`administrator/index.php?option=com_plugins&task=plugin.edit&extension_id=${id}`);
  await expect(page.getByRole('tab', { name: 'Look' })).toBeVisible();
});
test.afterEach(() => expect(errors).toEqual([]));

test('every text is translated and the tags are explained', async ({ page }) => {
  expect(await page.locator('#style-form').innerHTML()).not.toMatch(/PLG_CONTENT_QRZLITEGALLERY|COM_PLUGINS_\w+_FIELDSET/);
  await expect(page.getByText('{yoogallery src=[/images/folder]}')).toBeVisible();
});

test('the preview follows the fields', async ({ page }) => {
  await tab(page, 'Look');
  const image = page.locator('.qg-preview img').first();
  await expect(image).toHaveCSS('border-top-width', '1px');
  await field(page, 'border').fill('6');
  await field(page, 'radius').fill('12');
  await field(page, 'padding').fill('4');
  await field(page, 'border_color').fill('#cc0000');
  await field(page, 'shadow').selectOption('none');
  await field(page, 'gap_columns').fill('30');
  await expect(image).toHaveCSS('border-top-width', '6px');
  await expect(image).toHaveCSS('border-top-left-radius', '12px');
  await expect(image).toHaveCSS('padding-top', '4px');
  await expect(image).toHaveCSS('border-top-color', 'rgb(204, 0, 0)');
  await expect(image).toHaveCSS('box-shadow', 'none');
  await expect(page.locator('.qg-preview ul')).toHaveCSS('column-gap', '30px');

  // An unfinished or wrong value does not break it
  await field(page, 'border').fill('');
  await field(page, 'radius').fill('5000');
  await expect(image).toHaveCSS('border-top-width', '6px');
  await expect(image).toHaveCSS('border-top-left-radius', '12px');
});

test('a colour from the picker shows at once', async ({ page }) => {
  await tab(page, 'Look');
  await field(page, 'border_color').click();
  await page.locator('.minicolors-focus .minicolors-grid, .minicolors-panel:visible .minicolors-grid').first().click({ position: { x: 140, y: 20 } });
  await expect(page.locator('.qg-preview img').first()).not.toHaveCSS('border-top-color', 'rgb(200, 200, 200)');
});

test('saved settings are on the site', async ({ page }) => {
  await tab(page, 'Look');
  await field(page, 'gap_rows').fill('25');
  await field(page, 'hover_color').fill('#123456');
  await field(page, 'css_class').fill('my-photos');
  await save(page);
  await message(page, 'Plugin saved.');
  await expect(field(page, 'gap_rows')).toHaveValue('25');
  await expect(page.locator('.qg-preview')).toHaveAttribute('style', /--qg-hover: ?#123456/);
  await page.goto(process.env.GALLERY_PAGE);
  await expect(page.locator('.qg-gallery').first()).toHaveCSS('row-gap', '25px');
  await expect(page.locator('.qg-gallery').first()).toHaveClass('qg-gallery my-photos');
});

test('a base folder that does not exist is refused', async ({ page }) => {
  await field(page, 'base_folder').fill('images/none');
  await save(page);
  await message(page, 'The base folder must be an existing folder');
  await field(page, 'base_folder').fill('images/browser');
  await save(page);
  await message(page, 'Plugin saved.');
});

test('a number out of its range is not saved', async ({ page }) => {
  await tab(page, 'Thumbnails');
  await field(page, 'size').fill('5');
  await save(page);
  await message(page, 'Invalid field: Size');
  await expect(page.locator('#system-message-container')).not.toContainText('Plugin saved.');
  await expect(page.locator('.qg-unit', { has: field(page, 'size') })).toContainText('20–2000');
});

test('settings without effect are hidden', async ({ page }) => {
  await tab(page, 'Single Photos');
  await expect(field(page, 'zoom_class')).toBeHidden();
  await tab(page, 'Lightbox');
  await expect(field(page, 'darkness')).toBeVisible();
  await page.locator('label[for=jform_params_lightbox0]').click({ force: true });
  await expect(field(page, 'darkness')).toBeHidden();
});

for (const width of [1400, 390]) {
  test(`the look tab fits ${width} px`, async ({ page }) => {
    await page.setViewportSize({ width, height: 900 });
    await page.locator('#attrib-look').evaluate((element) => element.closest('joomla-tab').activateTab(element));
    const preview = page.locator('.qg-preview');
    await expect(preview).toBeVisible();
    const box = await preview.boundingBox();
    expect(box.x + box.width).toBeLessThanOrEqual(width);
    const first = await field(page, 'gap_columns').boundingBox();
    // Beside the fields on a wide screen, above them on a phone
    expect(width > 1000 ? box.x > first.x + first.width : box.y + box.height <= first.y).toBe(true);
  });
}
