/**
 * ==============================================================================
 * MULTI-TENANT SAAS APPLICATION - COMPLETE IMPLEMENTATION GUIDE
 * ==============================================================================
 *
 * PROJECT: Business Management System
 * ARCHITECTURE: Separate Database Per Tenant (Isolation Model)
 * 
 * This guide explains the complete multi-tenant architecture and how every
 * piece of the system works together for complete tenant isolation.
 *
 * ==============================================================================
 * CORE CONCEPT: DATABASE PER TENANT
 * ==============================================================================
 *
 * Traditional SaaS often uses a single shared database with tenant IDs filtering.
 * This system uses SEPARATE PHYSICAL DATABASES for each tenant.
 *
 * BENEFITS:
 * ✓ Complete data isolation (critical for compliance)
 * ✓ Better performance (no shared database contention)
 * ✓ Easier backups (one DB per tenant)
 * ✓ Clear security boundary
 *
 * STRUCTURE:
 * - CENTRAL DATABASE: Stores tenant metadata (business names, domains, database names)
 * - TENANT DATABASES: Each tenant gets their own database with their own tables
 *
 * ==============================================================================
 * SYSTEM FLOW IN 5 STEPS
 * ==============================================================================
 *
 * STEP 1: TENANT REGISTRATION
 * ─────────────────────────────
 * User visits /register-business → Fills form → TenantController.store()
 * 
 * What happens:
 * 1. TenantController validates: business_name, domain, database_name
 * 2. Calls TenantService::createTenant()
 * 3. Service creates record in central database tenants table
 * 4. Service creates NEW physical database (e.g., company1_db)
 * 5. Service runs tenant-specific migrations in the new database
 * 6. New tenant is instantly ready for use
 *
 * Files involved:
 * - routes/web.php (route definition)
 * - app/Http/Controllers/TenantController.php (handles form)
 * - app/Services/TenantService.php (creates database and runs migrations)
 * - database/migrations/xxxxx_create_tenants_table.php (central DB schema)
 * - database/tenant_migrations/*.php (tenant-specific schemas)
 *
 *
 * STEP 2: REQUEST ARRIVES (any page)
 * ───────────────────────────────────
 * User accesses: company1.app.test/dashboard
 * 
 * What happens:
 * 1. Browser sends HTTP request to domain: company1.app.test
 * 2. Laravel routing system matches the route
 * 3. The 'tenant' middleware activates (from routes/web.php)
 * 4. IdentifyTenant middleware runs BEFORE the controller
 *
 * Files involved:
 * - bootstrap/app.php (middleware registered here)
 * - routes/web.php (middleware applied to routes)
 * - app/Http/Middleware/IdentifyTenant.php (runs first)
 *
 *
 * STEP 3: TENANT IDENTIFICATION
 * ──────────────────────────────
 * IdentifyTenant middleware figures out which tenant is requesting
 * 
 * What happens:
 * 1. Gets the hostname: $request->getHost() → "company1.app.test"
 * 2. Queries the central database: WHERE domain = "company1.app.test"
 * 3. If found, we get the tenant record including database_name
 * 4. If not found, request is blocked with 404 (security feature)
 *
 * Security checkpoint:
 * This middleware ENFORCES tenant isolation. An attacker cannot
 * bypass tenant boundaries because we always identify and validate
 * the tenant before any database operations.
 *
 * Files involved:
 * - app/Http/Middleware/IdentifyTenant.php (tenant lookup and validation)
 * - config/database.php (has the central and tenant connection configs)
 *
 *
 * STEP 4: DATABASE SWITCHING
 * ───────────────────────────
 * Now that we know which tenant it is, we tell Laravel to use THAT tenant's DB
 * 
 * What happens:
 * 1. TenantService::configureTenantConnection() is called
 * 2. It updates Laravel's config at runtime to point to the tenant database
 * 3. Config::set('database.default', 'tenant')
 * 4. DB::purge('tenant') and DB::reconnect('tenant')
 * 5. ALL subsequent database queries now use the tenant database
 *
 * Important: This happens PER REQUEST. Each request is isolated.
 * 
 * Files involved:
 * - app/Services/TenantService.php (configureTenantConnection method)
 * - app/Http/Middleware/IdentifyTenant.php (calls the service)
 *
 *
 * STEP 5: CONTROLLER EXECUTES 
 * ────────────────────────────
 * The controller now runs with the tenant database active
 * 
 * What happens:
 * 1. ProductController::index() runs
 * 2. $products = Product::all() queries the TENANT database
 * 3. Product model has protected $connection = 'tenant'
 * 4. Only this tenant's products are returned
 * 5. View is rendered with that data
 *
 * Tenant Data Isolation:
 * Every Model in the tenant system has:
 *   protected $connection = 'tenant';
 * This ensures they ALWAYS use the tenant database, never the shared one.
 *
 * Files involved:
 * - app/Models/Product.php, Sale.php, User.php (all have $connection = 'tenant')
 * - app/Http/Controllers/ProductController.php (uses models)
 * - resources/views/products/index.blade.php (displays data)
 *
 * ==============================================================================
 * FILE STRUCTURE & PURPOSE
 * ==============================================================================
 *
 * CENTRAL DATABASE LAYER (Shared across all tenants):
 * ────────────────────────────────────────────────────
 * 
 * database/migrations/0001_01_01_000003_create_tenants_table.php
 *   - Table: tenants
 *   - Columns: id, business_name, domain, database_name, timestamps
 *   - Purpose: Registry of all tenants in the system
 *   - Connection: 'mysql' (central shared database)
 * 
 * app/Models/Tenant.php
 *   - Represents a tenant record
 *   - Uses central database connection
 *   - Used only for: registration, tenant lookup
 * 
 * app/Http/Controllers/TenantController.php
 *   - Handles: Business registration
 *   - Methods: create() (show form), store() (process registration)
 *   - Calls: TenantService to provision database
 * 
 * routes/web.php (PUBLIC section)
 *   - GET /register-business (show registration form)
 *   - POST /register-business (process registration)
 *   - NO middleware (public access)
 *
 *
 * TENANT DETECTION & ROUTING:
 * ───────────────────────────
 * 
 * bootstrap/app.php
 *   - Registers middleware aliases
 *   - Aliases 'tenant' to IdentifyTenant class
 *   - Aliases 'tenant.auth' to TenantAuth class
 * 
 * app/Http/Middleware/IdentifyTenant.php
 *   - Detects which tenant is making the request
 *   - Queries central DB to find tenant by domain
 *   - Calls TenantService to configure the database connection
 *   - Blocks (404) if tenant not found
 *   - Stores tenant object in request for use in controllers
 * 
 * app/Http/Middleware/TenantAuth.php
 *   - Checks if the user is logged into the tenant
 *   - Uses sessions to verify tenant_user_id
 *   - Redirects to login if not authenticated
 * 
 * routes/web.php (TENANT section)
 *   - All routes protected by 'tenant' middleware
 *   - Some routes also protected by 'tenant.auth' middleware
 *   - Groups ensure IdentifyTenant runs first for ALL tenant routes
 * 
 * config/database.php
 *   - Defines two connections:
 *     'mysql' - Points to central shared database
 *     'tenant' - Points to the current tenant database (configured at runtime)
 *
 *
 * TENANT DATABASE LAYER (Isolated per tenant):
 * ─────────────────────────────────────────────
 * 
 * database/tenant_migrations/
 *   - 2026_04_14_000001_create_tenant_users_table.php → users table
 *   - 2026_04_14_000002_create_tenant_products_table.php → products table
 *   - 2026_04_14_000003_create_tenant_sales_table.php → sales table
 * 
 * These migrations ONLY run in the tenant database.
 * They are NEVER run against the central database.
 *
 * app/Models/Product.php
 *   - protected $connection = 'tenant'
 *   - Ensures all queries use the tenant database
 * 
 * app/Models/Sale.php
 *   - protected $connection = 'tenant'
 *   - Has relationship: belongsTo(Product::class)
 * 
 * app/Models/User.php
 *   - protected $connection = 'tenant'
 *   - Represents tenant staff members
 *
 *
 * BUSINESS LOGIC LAYER:
 * ────────────────────
 * 
 * app/Services/TenantService.php
 *   - createTenant(): Orchestrates entire onboarding process
 *   - createTenantDatabase(): Executes CREATE DATABASE
 *   - configureTenantConnection(): Updates Laravel config to use tenant DB
 *   - runTenantMigrations(): Runs tenant migrations in the created database
 * 
 * app/Http/Controllers/AuthController.php
 *   - showLoginForm(): Display login page for tenant staff
 *   - login(): Authenticate tenant user, store in session
 *   - logout(): Clear session
 * 
 * app/Http/Controllers/DashboardController.php
 *   - index(): Display business summary (products, sales, revenue)
 *   - Queries use tenant database automatically
 * 
 * app/Http/Controllers/ProductController.php
 *   - index(): List all products for the tenant
 *   - create(): Show product form
 *   - store(): Save new product
 *   - edit(): Show edit form
 *   - update(): Update product
 *   - destroy(): Delete product
 * 
 * app/Http/Controllers/SaleController.php
 *   - index(): List all sales for the tenant
 *   - create(): Show sale form (with product dropdown)
 *   - store(): Record a sale
 *
 *
 * PRESENTATION LAYER (Blade Templates):
 * ─────────────────────────────────────
 * 
 * resources/views/layouts/app.blade.php
 *   - Master layout
 *   - Navigation bar (shows different links if logged in)
 *   - Alert containers for success/error/validation messages
 * 
 * resources/views/register-business.blade.php
 *   - Business registration form
 *   - Public access (no login required)
 * 
 * resources/views/auth/login.blade.php
 *   - Tenant staff login form
 *   - Protected by 'tenant' middleware (tenant must exist)
 * 
 * resources/views/dashboard.blade.php
 *   - Shows business summary with cards
 *   - Protected by 'tenant' and 'tenant.auth' middlewares
 * 
 * resources/views/products/
 *   - index.blade.php: List all products with edit/delete buttons
 *   - create.blade.php: Form to add new product
 *   - edit.blade.php: Form to update existing product
 * 
 * resources/views/sales/
 *   - index.blade.php: List all sales with dates and amounts
 *   - create.blade.php: Form to record a sale
 *
 * ==============================================================================
 * HOW TO USE THIS SYSTEM
 * ==============================================================================
 *
 * SETUP:
 * 1. Database Setup
 *    - Make sure MySQL is running
 *    - Create the central database (default: 'laravel' or 'central_saas')
 *    - Update .env: DB_DATABASE, DB_USERNAME, DB_PASSWORD
 *
 * 2. Run Central Migrations
 *    php artisan migrate --force
 *    This creates the tenants table in the central database
 *
 * 3. Start the Server
 *    php artisan serve
 *    This starts the dev server on http://localhost:8000
 *
 * REGISTER A BUSINESS:
 * 1. Visit http://localhost:8000/register-business
 * 2. Fill form:
 *    - Business Name: "Acme Corp"
 *    - Domain: "acme.app.test"
 *    - Database Name: "acme_db"
 * 3. Submit
 * 4. System creates:
 *    - Entry in central tenants table
 *    - New database called 'acme_db'
 *    - All tables in acme_db (users, products, sales)
 *
 * ACCESS THE TENANT:
 * 1. For production: Configure DNS so acme.app.test → your server IP
 * 2. For local dev: Use localhost and the system will use first tenant
 *
 * CREATE STAFF USER:
 * 1. Directly with SQL (for first user):
 *    INSERT INTO acme_db.users (name, email, password, ...)
 *    Values ('John Doe', 'john@acme.com', Hash('password'), ...)
 * 2. Or create an admin registration endpoint
 *
 * LOGIN:
 * 1. Visit acme.app.test/login
 * 2. Enter email and password
 * 3. Session is created with tenant_user_id
 * 4. Can now access dashboard, products, sales
 *
 * ==============================================================================
 * SECURITY FEATURES
 * ==============================================================================
 *
 * 1. MIDDLEWARE ENFORCEMENT
 *    Every tenant route runs through IdentifyTenant middleware first.
 *    This ensures the tenant is:
 *    - Identified by domain
 *    - Found in central database
 *    - Has a valid database
 *    If any check fails, request is blocked with 404.
 *
 * 2. DATABASE ISOLATION
 *    Each model has: protected $connection = 'tenant'
 *    This means queries NEVER leak between tenants.
 *    Even if a developer makes a mistake, the database connection
 *    enforces isolation.
 *
 * 3. SESSION-BASED AUTH
 *    Each request stores the tenant's user ID in the session.
 *    TenantAuth middleware verifies this exists before allowing
 *    access to protected routes.
 *
 * 4. DOMAIN VALIDATION
 *    The domain field in tenants table is unique.
 *    Two businesses cannot use the same domain.
 *    Prevents domain hijacking or collisions.
 *
 * 5. INPUT VALIDATION
 *    - Domain: regex /^[a-zA-Z0-9.-]+$/ (valid domain characters only)
 *    - Database name: regex /^[a-zA-Z0-9_]+$/ (valid DB name characters)
 *    - Prevents SQL injection in CREATE DATABASE statements
 *
 * ==============================================================================
 * SCALING CONSIDERATIONS
 * ==============================================================================
 *
 * As your SaaS grows with many tenants:
 *
 * 1. Database Server Strategy
 *    - Currently: All servers use the same MySQL instance
 *    - Scale: Run tenant databases on separate servers (by customer tier)
 *    - Update configureTenantConnection() to point to different servers
 *
 * 2. Caching
 *    - Cache the tenant lookup (Domain → database_name) with Redis
 *    - Avoid querying central DB on every request
 *    - Example: Cache key = "tenant:domain:acme.app.test"
 *
 * 3. Async Processing
 *    - Onboarding takes time (create DB, run migrations)
 *    - Use queues to make it async
 *    - Dispatch CreateTenantDatabase job to queue
 *    - Show "pending" status while being provisioned
 *
 * 4. Backup Strategy
 *    - One database per tenant = easy backups
 *    - Backup acme_db independently
 *    - Cloud storage keeps backups isolated
 *
 * 5. Monitoring
 *    - Track database sizes per tenant
 *    - Monitor slow queries in tenant databases
 *    - Alert on unusual activity (security)
 *
 * ==============================================================================
 * DEVELOPER CHECKLIST
 * ==============================================================================
 *
 * When adding new features, remember:
 *
 * ☐ Create Models have: protected $connection = 'tenant'
 * ☐ Create tenant migrations in database/tenant_migrations/ (NOT database/migrations/)
 * ☐ Apply 'tenant' middleware to all routes requiring tenant identification
 * ☐ Apply 'tenant.auth' middleware to routes requiring login
 * ☐ Test with multiple tenants to ensure no data leakage
 * ☐ Validate all user inputs (security)
 * ☐ Use dependency injection for services
 * ☐ Keep business logic in controllers or services (not views)
 * ☐ Document complex tenant interaction logic
 *
 * ==============================================================================
 */
