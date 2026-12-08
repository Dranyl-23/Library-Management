import { expect, test, type Page } from '@playwright/test';

async function signIn(page: Page, email: string, password = 'password') {
    await page.goto('/login');
    await page.getByLabel('Email Address').fill(email);
    await page.getByLabel('Password', { exact: true }).fill(password);
    await page.getByRole('button', { name: /sign in/i }).click();
}

test.describe('Folio Critical Role-Based E2E Workflows', () => {
    test('enforces authentication guards, forgot-password flow, and 404 route', async ({ page }) => {
        const consoleErrors: string[] = [];
        page.on('pageerror', (err) => consoleErrors.push(err.message));

        // Unauthenticated protected route redirects to /login
        await page.goto('/admin/dashboard');
        await expect(page).toHaveURL(/\/login\?redirect=(?:%2F|\/)admin(?:%2F|\/)dashboard/);

        // Forgot Password self-service page
        await page.getByRole('link', { name: /forgot password/i }).click();
        await expect(page).toHaveURL(/\/forgot-password/);
        await page.getByLabel('Email Address').fill('member@library.local');
        await page.getByRole('button', { name: /send password reset link/i }).click();
        await expect(
            page.getByRole('status').filter({ hasText: /password reset link has been sent/i })
        ).toBeVisible();

        // 404 page
        await page.goto('/nonexistent-route-check');
        await expect(page.getByRole('heading', { name: /page not found/i })).toBeVisible();
        expect(consoleErrors).toEqual([]);
    });

    test('admin creates catalog title, registers physical copy, and audits reports', async ({ page }) => {
        const uniqueSuffix = Date.now().toString().slice(-5);
        const bookTitle = `E2E Distributed Systems ${uniqueSuffix}`;
        const accession = `ACC-E2E-${uniqueSuffix}`;

        await signIn(page, 'admin@library.local');
        await expect(page).toHaveURL(/\/admin\/dashboard/);
        await expect(page.getByText(/System Operational Overview/i)).toBeVisible();

        // Accessibility landmark & skip link present
        await expect(page.locator('a[href="#main-content"]')).toBeAttached();
        await expect(page.getByRole('button', { name: /notifications/i })).toBeVisible();

        // Create book title (wait for initial catalog + reference data load before opening modal)
        await page.goto('/admin/books');
        await expect(page.getByRole('button', { name: /^edit$/i }).first()).toBeVisible();
        await page.getByRole('button', { name: /\+ new book title/i }).click();
        await page.locator('[role="dialog"] form input[type="text"]').first().fill(bookTitle);
        await page.getByRole('button', { name: /save title/i }).click();
        await expect(page.getByRole('dialog')).toBeHidden();
        await expect(page.getByText(bookTitle)).toBeVisible();

        // Register physical copy (wait for initial inventory + catalog titles load before opening modal)
        await page.goto('/admin/inventory');
        await expect(page.getByRole('button', { name: /print label/i }).first()).toBeVisible();
        await page.getByRole('button', { name: /\+ register physical copy/i }).click();
        const modalInputs = page.locator('[role="dialog"] input[type="text"]');
        await modalInputs.first().fill(accession);
        await page.getByRole('button', { name: /save copy/i }).click();
        await expect(page.getByRole('dialog')).toBeHidden();
        await expect(page.getByText(accession)).toBeVisible();

        // Verify reports & audit logs load cleanly
        await page.goto('/admin/reports');
        await expect(page.getByRole('heading', { name: /operational reports/i })).toBeVisible();

        await page.goto('/admin/audit-logs');
        await expect(page.getByRole('heading', { name: /system audit trail/i })).toBeVisible();
    });

    test('librarian checks out & returns copy, assesses fine, records payment, and admin voids payment', async ({ page }) => {
        await signIn(page, 'librarian@library.local');
        await expect(page).toHaveURL(/\/librarian\/dashboard/);

        // Librarian blocked from admin routes
        await page.goto('/admin/users');
        await expect(page).toHaveURL(/\/librarian\/dashboard/);

        // Checkout available physical copy using SearchableSelect autocomplete
        await page.goto('/librarian/circulation');
        await page.getByRole('button', { name: /\+ checkout physical copy/i }).click();
        await page.locator('#checkout-member-search').click();
        await page.locator('[role="option"]').first().click();
        await page.locator('#checkout-copy-search').click();
        await page.locator('[role="option"]').first().click();
        await page.getByRole('button', { name: /confirm checkout/i }).click();
        await expect(page.getByText(/checked out successfully/i)).toBeVisible();

        // Return copy with damaged condition + fine
        const returnBtn = page.getByRole('button', { name: /return copy/i }).first();
        await returnBtn.click();
        await page.locator('[role="dialog"]').getByRole('combobox', { name: /condition on return/i }).click();
        await page.getByRole('option', { name: /damaged/i }).click();
        await page.locator('[role="dialog"] input[type="number"]').fill('75.00');
        await page.getByRole('button', { name: /complete return/i }).click();
        await expect(page.getByText(/return processed/i)).toBeVisible();

        // Record full payment on fine
        await page.goto('/librarian/fines');
        await page.getByRole('button', { name: /record payment/i }).first().click();
        await page.getByRole('button', { name: /confirm payment/i }).click();
        await expect(page.getByText(/payment recorded/i)).toBeVisible();

        // Sign out via confirmation modal and verify Admin can void the recorded payment
        await page.getByRole('button', { name: /sign out/i }).first().click();
        await expect(page.getByRole('alertdialog')).toBeVisible();
        await page.getByRole('button', { name: /yes, sign out/i }).click();
        await expect(page).toHaveURL(/\/login/);

        await signIn(page, 'admin@library.local');
        await expect(page).toHaveURL(/\/admin\/dashboard/);
        await page.goto('/admin/fines');
        await expect(page.getByText(/loading fines/i)).toBeHidden();
        const voidBtn = page.getByRole('button', { name: /^void$/i }).first();
        await expect(voidBtn).toBeVisible();
        await voidBtn.click();
        await page.locator('[role="dialog"] textarea').fill('E2E payment reversal verification');
        await page.getByRole('button', { name: /confirm void payment/i }).click();
        await expect(page.getByText(/payment voided/i)).toBeVisible();

        // Waive the reopened fine so member balance returns to zero for subsequent projects
        const waiveBtn = page.getByRole('button', { name: /^waive$/i }).first();
        await expect(waiveBtn).toBeVisible();
        await waiveBtn.click();
        await page.locator('[role="dialog"] textarea').fill('E2E cleanup waiver after payment reversal');
        await page.getByRole('button', { name: /confirm waiver/i }).click();
        await expect(page.getByText(/fine waived/i)).toBeVisible();
    });

    test('member browses catalog, places & cancels reservation, checks notifications, and is blocked from staff routes', async ({ page }) => {
        await signIn(page, 'member@library.local');
        await expect(page).toHaveURL(/\/member\/dashboard/);

        // Unauthorized staff route redirects back to member dashboard
        await page.goto('/librarian/members');
        await expect(page).toHaveURL(/\/member\/dashboard/);

        // Browse catalog & view individual physical copies
        await page.goto('/member/books');
        await page.getByRole('button', { name: /view copies/i }).first().click();
        await expect(page.getByText(/individual physical copies/i)).toBeVisible();
        await page.getByRole('button', { name: /place reservation/i }).click();
        await expect(page.getByText(/reservation placed/i)).toBeVisible();

        // Open notifications bell dropdown
        await page.getByRole('button', { name: /notifications/i }).click();
        await expect(page.getByRole('region', { name: /notifications list/i })).toBeVisible();
        await page.keyboard.press('Escape');

        // Cancel own reservation via ConfirmDialog
        await page.goto('/member/reservations');
        await expect(page.getByText(/loading your reservations/i)).toBeHidden();
        const cancelBtn = page.getByRole('button', { name: /^cancel$/i }).first();
        await expect(cancelBtn).toBeVisible();
        await cancelBtn.click();
        await expect(page.getByRole('alertdialog')).toBeVisible();
        await page.getByRole('button', { name: /cancel reservation/i }).click();
        await expect(page.getByText(/reservation cancelled/i)).toBeVisible();
    });

    test('guests can browse public OPAC catalog, view policies, and submit member self-registration', async ({ page }) => {
        const uniqueSuffix = Date.now().toString().slice(-6);

        // Public home page loads without authentication
        await page.goto('/');
        await expect(page.getByText(/Online Public Access Catalog/i)).toBeVisible();

        // Navigate to public catalog & inspect book detail
        await page.goto('/catalog');
        await expect(page.getByRole('heading', { name: /public book catalog/i })).toBeVisible();
        await page.locator('a[href^="/catalog/"]').first().click();
        await expect(page.getByRole('button', { name: /sign in to reserve/i })).toBeVisible();

        // Public policies page displays live rules
        await page.goto('/policies');
        await expect(page.getByRole('heading', { name: /library policies/i })).toBeVisible();

        // Public member self-registration form
        await page.goto('/register');
        await page.locator('#reg-first-name').fill('Guest');
        await page.locator('#reg-last-name').fill(`Applicant${uniqueSuffix}`);
        await page.locator('#reg-email').fill(`guest.${uniqueSuffix}@example.com`);
        await page.locator('#reg-contact').fill('+63 917 000 0000');
        await page.locator('#reg-password').fill('SecurePass123!');
        await page.locator('#reg-password-confirm').fill('SecurePass123!');
        await page.locator('#reg-address').fill('Manila, Philippines');
        await page.getByRole('button', { name: /submit membership application/i }).click();
        await expect(
            page.getByRole('status').filter({ hasText: /application submitted successfully/i })
        ).toBeVisible();
    });
});
