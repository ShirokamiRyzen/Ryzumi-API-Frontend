# Ryzumi API Gateway & Subscription Frontend

Ryzumi API is a high-performance, developer-centric API Gateway Frontend built on Laravel 13, Livewire 4, and TailwindCSS. It enables administrators to manage global subscription plan templates, override individual user limits, manage whitelisted client IPs, enforce category-level endpoint permissions, and proxy API traffic through a caching middleware layer.

---

## Key Features

- **Dynamic API Proxy Gateway**: A highly optimized proxy controller that handles routing, validates headers, and forwards requests to active backend API nodes.
- **Subscription Plan Manager**: Create global subscription plan templates (with customizable duration types, lifetime access, daily request limits, per-minute rate limits, and maximum whitelisted IPs) or override limits on a per-user basis.
- **Strict IP Whitelist Enforcement**: Standard and secure IP whitelisting where an IP address can only be associated with one account globally at a time.
- **Route & Category Manager**: Control which subscription plans can access specific categories/tags of endpoints. Restricted endpoints automatically display a "Need Upgrade" badge on the user sidebar.
- **High-Performance Caching Layer**: All IP authorizations, plan restrictions, and daily rate limits are cached in memory (24-hour TTL) and automatically flushed upon user IP, template, or override changes.
- **Dynamic Developer Dashboard**: Real-time stats counters, local clock, and dynamic visual indicators of subscription quota usage.

---

## Requirements

- **PHP**: `^8.4`
- **Database**: MariaDB / MySQL
- **Node.js**: `^18.x` or higher (for build assets)
- **Composer**: `^2.x`
- **Caching**: Redis or Memcached recommended for production

---

## Installation Guide

Follow these steps to set up the project locally or in a staging environment:

### 1. Clone the Repository
```bash
git clone https://github.com/ShirokamiRyzen/Ryzumi-API-Frontend.git
cd Ryzumi-API-Frontend
```

### 2. Install PHP & Node.js Dependencies
```bash
composer install --no-dev --optimize-autoloader
npm install
```

### 3. Environment Configuration
Copy the sample environment file and configure your database and caching credentials:
```bash
cp .env.example .env
```
Open `.env` and fill in the database settings:
```env
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ryzumi_api_frontend
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password

# For optimal production performance, use redis or memcached for cache
CACHE_STORE=file
```

### 4. Generate Application Key
```bash
php artisan key:generate
```

### 5. Run Database Migrations
Run the migrations to create the tables, indexes, and seed the default plan configurations:
```bash
php artisan migrate
```

### 6. Build Production Assets
Compile the Javascript and CSS files using Vite:
```bash
npm run build
```

---

## Automated Scheduler & Cron Setup

The platform includes automated check routines (configured in [routes/console.php](routes/console.php)):
1. **Daily Reset**: Resets the global daily requests count to `0` at exactly **00:00 WIB (Asia/Jakarta)**.
2. **Subscription Expiration Check**: Evaluates user subscription statuses minute-by-minute. When a user's subscription expires, they are automatically downgraded back to the default free plan, custom overrides are cleared, and their IP auth cache is invalidated.
3. **Fake Request Incrementer**: Simulates realistic API traffic by randomly incrementing `total_requests` and `daily_requests` every minute. Each run adds **5–14 requests** (5–7 iterations × 1–2 per iteration), replicating the Node.js backend's `scheduleRandomIncrement()` behavior. Runs silently with no log output.

To run these schedules, add the Laravel scheduler to your server's crontab.

### 1. Fallback Day-Rollover Check
To protect environments where the OS Cron is not configured, the proxy middleware includes a built-in day-rollover check. On the first API request of a new day, the proxy will detect the date change (in `Asia/Jakarta` WIB timezone) and automatically reset the daily count in the database.

### 2. Recommended Production Cron (Every Minute)
Open your server's crontab editor:
```bash
crontab -e
```
Add the following line to execute the Laravel scheduler every minute (replace `/path-to-your-project` with your absolute project path):
```cron
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

### 3. Alternative Explicit Daily Reset Cron (00:00 Execution)
If you prefer not to run the scheduler every minute and want to explicitly reset the request statistics at midnight, you can schedule the custom command directly instead:
```cron
0 0 * * * cd /path-to-your-project && php artisan stats:reset-daily >> /dev/null 2>&1
```

> [!NOTE]
> Ensure your server's system timezone is configured to **Asia/Jakarta** (WIB) so that `00:00` aligns correctly. Alternatively, adjust the cron hour field based on your server's timezone (e.g. `0 7 * * *` UTC is equal to `00:00` WIB).

---

## Database & Cache Optimization

Every API hit calls `ProxyController.php`. To handle tens of thousands of requests per day without bottlenecking the database, the proxy utilizes a cached data model:

- **IP Auth Cache** (`ip_auth_{ip_address}`): Stores the user's role, plan, and rate limit limits. Resolved via cache in **0 database queries**.
- **Category Permissions Cache** (`cat_plans_{category}`): Caches restricted plans allowed to hit endpoints of a category.
- **Cache Flushing**: When an admin alters plan templates, user overrides, or when a user modifies their whitelisted IPs, the cache is instantly cleared for those specific resources.

> [!TIP]
> In production, change `CACHE_STORE=file` to `CACHE_STORE=redis` in your `.env` to enable faster cache read/write operations using an in-memory Redis instance.

---

## License

This software is private and proprietary. All rights reserved.
