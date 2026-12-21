import { createRequire } from 'node:module';
import { readFileSync } from 'node:fs';
import { expect, test } from '@playwright/test';

const require = createRequire(import.meta.url);
const axeSource = readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');

test.describe('authentication boundary', () => {
    test('guest can reach the unified login form', async ({ page }) => {
        await page.goto('/login');
        await page.getByRole('tab', { name: /sign in/i }).click();

        await expect(page.locator('form#auth-form')).toBeVisible();
        await expect(page.getByLabel('Email address or username')).toBeVisible();
        await expect(page.getByRole('textbox', { name: 'Password' })).toBeVisible();
    });

    test('guest is redirected away from the dashboard', async ({ page }) => {
        await page.goto('/dashboard');

        await expect(page).toHaveURL(/\/login/);
    });

    test('login controls expose accessible names', async ({ page }) => {
        await page.goto('/login');

        await expect(page.getByRole('button', { name: /sign in|continue/i }).first()).toBeVisible();
        await expect(page.locator('input[type="password"]')).toHaveAttribute('autocomplete', 'current-password');
    });

    test('login page has no serious or critical WCAG violations', async ({ page }) => {
        await page.goto('/login');
        await page.getByRole('tab', { name: /sign in/i }).click();
        await page.addScriptTag({ content: axeSource });

        const violations = await page.evaluate(async () => {
            const result = await window.axe.run(document, {
                runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa'] },
            });

            return result.violations
                .filter((violation) => ['critical', 'serious'].includes(violation.impact))
                .map((violation) => violation.id);
        });

        expect(violations).toEqual([]);
    });

    test('login controls can receive keyboard focus', async ({ page }) => {
        await page.goto('/login');
        await page.getByRole('tab', { name: /sign in/i }).click();

        await page.getByLabel('Email address or username').focus();
        await expect(page.locator(':focus')).toHaveAttribute('name', 'login');
        await page.keyboard.press('Tab');
        await expect(page.getByRole('textbox', { name: 'Password' })).toBeFocused();
        await page.keyboard.press('Tab');
        await expect(page.getByRole('button', { name: 'Show password' })).toBeFocused();
    });
});
