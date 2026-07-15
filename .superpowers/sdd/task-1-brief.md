### Task 1: Bootstrap Laravel, Livewire, and test tools

**Files:**
- Create: Laravel application files, `.env.example`, `tests/Feature/HealthPageTest.php`
- Modify: `routes/web.php`, `resources/views/welcome.blade.php`

- [ ] **Step 1: Scaffold and configure the application**

```bash
composer create-project laravel/laravel .bootstrap-laravel
# Copy the generated Laravel application files into this existing Git repository,
# excluding .bootstrap-laravel/.git and preserving the existing .git/ and docs/.
composer require livewire/livewire
composer require --dev pestphp/pest pestphp/pest-plugin-laravel laravel/dusk
php artisan pest:install
php artisan dusk:install
```

Set `DB_CONNECTION=sqlite`, `DB_DATABASE=/absolute/path/to/database/database.sqlite`, `FILESYSTEM_DISK=local`, and `APP_TIMEZONE=UTC` in `.env.example`. Create the database file with `New-Item database/database.sqlite -ItemType File`.

- [ ] **Step 2: Write and run the failing health-page test**

```php
it('shows the application home page', function () {
    $this->get('/')->assertOk()->assertSee('Connection record');
});
```

Run: `php artisan test --filter=HealthPageTest`

Expected: failure until the page contains the heading.

- [ ] **Step 3: Implement and verify the health page**

Render `Connection record` and an empty “No subscriptions yet” state at `/`.

Run: `php artisan test --filter=HealthPageTest; npm install; npm run build`

Expected: test and Vite production build pass.

- [ ] **Step 4: Commit**

```bash
git add .
git commit -m "chore: scaffold Laravel outage claims application"
```

