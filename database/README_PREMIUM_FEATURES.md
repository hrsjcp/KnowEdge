# Premium Features Setup Instructions

## Database Migration

To enable premium/paid test functionality, you need to run the database migration.

### For MySQL/MariaDB (XAMPP)

1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Select your `knowledge` database
3. Click on the "SQL" tab
4. Copy and paste the contents of `migration_add_premium_features.sql`
5. Click "Go" to execute

### Alternative: Command Line

```bash
# Navigate to the database directory
cd database

# Run the migration (replace 'root' and password as needed)
mysql -u root -p knowledge < migration_add_premium_features.sql
```

## What the Migration Does

1. **Adds `is_premium` column to `tests` table**: 
   - `0` = Free test (accessible to all users)
   - `1` = Premium test (only accessible to premium subscribers)

2. **Adds subscription columns to `users` table**:
   - `is_premium`: Whether the user has premium access
   - `subscription_expires_at`: When the premium subscription expires

3. **Creates `subscription_history` table**: 
   - Tracks all subscription purchases and renewals

4. **Marks existing tests as premium**:
   - Tests with ID > 5 are marked as premium
   - You can modify this in the SQL file to choose which tests are premium

## Testing the Feature

1. **Login as a regular user** (non-premium)
   - Free tests: Can access and take
   - Premium tests: "Start Test" button is disabled, shows "Premium Only" badge
   - Direct URL access to premium tests redirects to tests.php with error

2. **Upgrade to premium** via `/upgrade.php`
   - Click "Upgrade Now" button (demo mode - no payment required)
   - User gets 30-day premium access

3. **After upgrade**:
   - All tests become accessible
   - Premium badge shows in navigation
   - Profile shows premium status and expiration date

## Customizing Premium Tests

To change which tests are premium, modify the SQL:

```sql
-- Instead of: UPDATE tests SET is_premium = 1 WHERE id > 5;
-- Use specific test IDs:
UPDATE tests SET is_premium = 1 WHERE id IN (3, 5, 7, 10);

-- Or mark all tests as free:
UPDATE tests SET is_premium = 0;

-- Or mark all tests as premium:
UPDATE tests SET is_premium = 1;
```

## Production Payment Integration

The current `upgrade.php` is a demo. For production:

1. Integrate with Stripe, PayPal, or another payment gateway
2. Use webhooks to handle subscription events
3. Implement proper subscription management (cancellation, renewal)
4. Add proper error handling and security

## Files Modified

- `includes/auth.php` - Added `isPremiumUser()` and `canAccessTest()` functions
- `tests.php` - Shows free/paid badges and access control
- `test-details.php` - Access control and upgrade prompts
- `take-test.php` - Backend validation to prevent direct URL access
- `profile.php` - Shows subscription status
- `includes/header.php` - Shows premium status in navigation
- `index.php` - Shows premium badges on featured tests
- `upgrade.php` - New page for upgrading to premium