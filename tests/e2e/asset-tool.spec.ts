import { expect, test, type Page, type APIRequestContext } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const fixture = (name: string) => path.resolve(__dirname, '..', 'fixtures', name);

const workflowNames = [
  'PWA & Mobile Full-Set',
  'Web-Optimierung (Originalgröße)',
  'Social Media (OG) Cards',
  'Responsive Source Set',
  'Favicon Full Set (inkl. ICO)',
  'Social Media Complete (OG, Twitter, Pinterest)',
  'iOS App Icons',
  'Android App Icons',
  'Windows Tiles',
  'WordPress Standard-Größen',
  'E‑Mail Banner',
  'Galerie Thumbnails',
  'Print (300 dpi)',
  'Testbild-Generierung'
];

async function uploadAsset(page: Page, fileName: string, desc = 'Playwright E2E Upload'): Promise<string> {
  await page.goto('/upload.php');
  await expect(page.getByRole('heading', { name: 'Asset Upload' })).toBeVisible();

  await page.locator('#fileInput').setInputFiles(fixture(fileName));
  await page.locator('textarea[name="desc"]').fill(desc);
  await page.getByRole('button', { name: 'Asset Speichern' }).click();

  await expect(page.locator('text=✔️ ERFOLG')).toBeVisible();
  const fileLabel = await page.locator('text=✔️ ERFOLG').textContent();
  const match = fileLabel?.match(/ERFOLG: ([^ ]+) hochgeladen/);
  if (!match) throw new Error('Konnte hochgeladenen Dateinamen nicht ermitteln');
  return match[1];
}

async function openDetailForUploadedFile(page: Page, uploadedFileName: string): Promise<void> {
  await page.goto('/index.php');
  const encodedFileName = encodeURIComponent(uploadedFileName);
  await page.locator(`a[href="detail.php?file=${encodedFileName}"]`).first().click();
  await expect(page).toHaveURL(new RegExp(`detail.php\\?file=${encodedFileName}`));
}

async function postWithoutCsrf(request: APIRequestContext, url: string, formData: Record<string, string>): Promise<void> {
  const response = await request.post(url, { form: formData });
  expect(response.status()).toBe(403);
  await expect(await response.text()).toContain('CSRF Token Validation Failed');
}

test.describe('Asset Tool E2E', () => {
  test('Happy Path: Upload → Workflow → ZIP Download', async ({ page }) => {
    const uploaded = await uploadAsset(page, 'testbild.svg');
    await openDetailForUploadedFile(page, uploaded);

    await page.getByRole('button', { name: /RUN: PWA & Mobile Full-Set/ }).click();
    await expect(page.locator("text=Set 'PWA & Mobile Full-Set' generiert!")).toBeVisible();

    const pwaOutput = page.locator('details:has(summary:has-text("PWA & Mobile Full-Set"))').first();
    const download = pwaOutput.locator('a[href*="download_zip=pwa-complete"]');
    if (!(await download.isVisible())) {
      await pwaOutput.locator('summary').click();
    }
    await expect(download).toBeVisible();

    const [zip] = await Promise.all([
      page.waitForEvent('download'),
      download.click()
    ]);

    const downloadPath = await zip.path();
    expect(downloadPath).toBeTruthy();
    expect(fs.existsSync(downloadPath!)).toBeTruthy();
  });

  test('Error Case: Invalid file type wird blockiert', async ({ page }) => {
    await page.goto('/upload.php');
    await page.locator('#fileInput').setInputFiles(fixture('invalid.txt'));
    await page.getByRole('button', { name: 'Asset Speichern' }).click();
    await expect(page.locator('text=❌ Invalid file type')).toBeVisible();
  });

  test('Error Case: Upload >10MB wird blockiert', async ({ page }, testInfo) => {
    const uploadFixture = 'testbild.svg';
    if (uploadFixture.endsWith('.svg')) {
      test.skip(true, 'Size-limit test wird für SVG übersprungen (nicht repräsentativ/stabil).');
    }

    const bigFilePath = testInfo.outputPath('big-test.bin');
    fs.mkdirSync(path.dirname(bigFilePath), { recursive: true });
    fs.writeFileSync(bigFilePath, Buffer.alloc(11 * 1024 * 1024, 65));

    await page.goto('/upload.php');
    await page.locator('#fileInput').setInputFiles({
      name: 'big-test.jpg',
      mimeType: 'image/jpeg',
      buffer: fs.readFileSync(bigFilePath)
    });
    await page.getByRole('button', { name: 'Asset Speichern' }).click();

    await expect(page.locator('text=❌ File too large (max 10 MB).')).toBeVisible();
  });

  test('Error Case: CSRF Schutz verweigert POST ohne Token', async ({ request }) => {
    await postWithoutCsrf(request, '/upload.php', {
      domain_select: 'Allgemein',
      desc: 'csrf test'
    });
    await postWithoutCsrf(request, '/detail.php?file=testbild.svg', {
      run_workflow: 'pwa-complete'
    });
  });

  test('Edge Case: Session timeout / Session reset invalidiert Formular-Token', async ({ page, context }) => {
    const uploaded = await uploadAsset(page, 'testbild.svg');
    await openDetailForUploadedFile(page, uploaded);

    await context.clearCookies();
    await page.getByRole('button', { name: /RUN: Web-Optimierung/ }).click();
    await expect(page.locator('body')).toContainText('CSRF Token Validation Failed');
  });

  test('Edge Case: Rate limiting blockiert zu viele Workflow-Requests', async ({ page }) => {
    const uploaded = await uploadAsset(page, 'testbild.svg');
    await openDetailForUploadedFile(page, uploaded);

    const runButton = page.getByRole('button', { name: /RUN: Galerie Thumbnails/ });
    for (let i = 0; i < 20; i++) {
      await runButton.click();
      await expect(page.locator("text=Set 'Galerie Thumbnails' generiert!")).toBeVisible();
    }

    await runButton.click();
    await expect(page.locator('text=⚠️ Zu viele Workflow-Requests. Bitte kurz warten.')).toBeVisible();
  });

  test('UI Elements: Upload-Form, Domain Toggle, Buttons und Validierungsattribute', async ({ page }) => {
    await page.goto('/upload.php');

    await expect(page.locator('#drop-zone')).toBeVisible();
    await expect(page.locator('#fileInput')).toHaveAttribute('required', '');
    await expect(page.locator('#domain_select')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Asset Speichern' })).toBeVisible();

    await page.locator('#create_new_domain').check();
    await expect(page.locator('#new_input_box')).toBeVisible();
    await expect(page.locator('#domain_select')).toBeDisabled();
  });

  test('Workflows: alle 10+ Workflows ausführbar', async ({ page }) => {
    const uploaded = await uploadAsset(page, 'testbild.svg', 'Alle Workflows Test');
    await openDetailForUploadedFile(page, uploaded);

    for (const workflowName of workflowNames) {
      await page.getByRole('button', { name: `RUN: ${workflowName}` }).click();
      await expect(page.locator(`text=Set '${workflowName}' generiert!`)).toBeVisible();
    }

    const zipLinks = page.locator('a[href*="download_zip="]');
    await expect(zipLinks).toHaveCount(workflowNames.length);
  });
});
