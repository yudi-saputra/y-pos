import { test, expect } from '@playwright/test';

test('owner can log in and reach the dashboard', async ({ page }) => {
    await page.goto('/login');

    await page.getByLabel('Email').fill('owner@ypos.com');
    await page.locator('#password').fill('password');
    await page.getByRole('button', { name: 'Masuk' }).click();

    await expect(page).not.toHaveURL(/login/);
});
