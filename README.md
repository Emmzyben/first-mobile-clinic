# First Mobile Clinic - Inventory Management System

A comprehensive PHP & MySQL-based inventory management system for orthopedic implants with admin panel, product management, and stock tracking.

## 🚀 Features

### Admin Panel
- **Secure Login System** - Password-protected admin access with role-based permissions
- **Modern Dashboard** - Real-time statistics and low stock alerts
- **Product Management** - Add, edit, and delete orthopedic implant products
- **Variant Management** - Manage multiple sizes/variants for each product
- **Stock Control** - Track inventory levels with add/remove/adjust actions
- **Admin Management** - Super admin can manage admin users and roles
- **Reports & Analytics** - View stock distribution and movement history

### Key Functionalities
✅ Products organized by categories (Arthroplasty, Spine, Trauma, Consumables)
✅ Product variants with individual stock levels
✅ Low stock alerts and out-of-stock indicators
✅ Stock history tracking with admin accountability
✅ Image upload support for products
✅ Responsive design for mobile and desktop
✅ DataTables integration for easy searching and sorting

## 📋 Requirements

- **PHP**: 7.4 or higher
- **MySQL**: 5.7 or higher
- **Web Server**: Apache/Nginx with PHP support
- **Extensions**: PDO, PDO_MySQL, GD (for image handling)

## 🛠️ Installation

### Step 1: Database Setup

1. Open **phpMyAdmin** or your MySQL client
2. Create a new database named `firstmobileclinic_inventory`
3. Import the database schema:
   - Go to the Import tab
   - Select `database.sql` file
   - Click "Go" to execute

**Alternative (Command Line):**
```bash
mysql -u root -p
CREATE DATABASE firstmobileclinic_inventory;
USE firstmobileclinic_inventory;
SOURCE database.sql;
```

### Step 2: Configure Database Connection

1. Open `db.php` file
2. Update the database credentials if needed:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'firstmobileclinic_inventory');
define('DB_USER', 'root');          // Change if different
define('DB_PASS', '');              // Add your password
```

### Step 3: Set Proper Permissions

Ensure the web server has write permissions for the uploads directory:

```bash
chmod 755 img/products
```

### Step 4: Access the System

1. **Admin Panel**: Navigate to `http://yoursite.com/admin/login.php`
2. **Default Login Credentials**:
   - **Username**: `admin`
   - **Password**: `admin123`

**⚠️ IMPORTANT**: Change the default password immediately after first login!

## 📁 Folder Structure

```
firstmobileclinic/
├── admin/                    # Admin panel
│   ├── login.php            # Admin login page
│   ├── dashboard.php        # Main dashboard
│   ├── products.php         # Products listing
│   ├── add-product.php      # Add new product
│   ├── variants.php         # Variants listing
│   ├── add-variant.php      # Add new variant
│   ├── stock.php            # Stock management
│   ├── admins.php           # Admin management
│   ├── reports.php          # Reports & analytics
│   ├── header.php           # Shared header
│   ├── footer.php           # Shared footer
│   └── logout.php           # Logout handler
├── img/
│   └── products/            # Product images (auto-created)
├── db.php                   # Database connection
├── database.sql             # Database schema
├── index.html              # Public website
└── INVENTORY_README.md     # This file
```

## 🔐 Admin Roles

### Super Admin
- Full system access
- Can manage other admins
- Can delete products and data

### Admin
- Product and stock management
- Cannot manage other admins

### Manager
- View-only access
- Cannot modify data

## 📊 Database Schema

### Main Tables

1. **products** - Stores product information
2. **product_variants** - Stores sizes and stock levels
3. **categories** - Product categories
4. **admin_users** - Admin accounts
5. **stock_history** - Tracks all stock changes

### Default Categories
- **Arthroplasty** - Hip replacement systems
- **Spine** - Spinal fixation systems
- **Trauma** - Fracture management implants
- **Consumables** - Surgical consumables

## 🎯 How to Use

### Adding a New Product

1. Go to **Admin Panel** → **Products**
2. Click **"Add New Product"**
3. Fill in:
   - Product name
   - Category
   - Material (e.g., Titanium, COCR)
   - Description
   - Upload image (optional)
   - Set status
4. Click **"Save Product"**

### Adding Product Variants (Sizes)

1. Go to **Admin Panel** → **Product Variants**
2. Click **"Add New Variant"**
3. Select the product
4. Enter size label (e.g., 44mm, 46mm)
5. Set initial stock quantity
6. Set minimum stock level (for alerts)
7. Click **"Save Variant"**

### Managing Stock

1. Go to **Admin Panel** → **Stock Management**
2. Use quick action buttons:
   - **Add** - Increase stock (new shipment)
   - **Remove** - Decrease stock (sold/used)
3. Add notes for tracking
4. View history in the sidebar

### Managing Admins (Super Admin Only)

1. Go to **Admin Panel** → **Admin Management**
2. Click **"Add New Admin"**
3. Fill in user details
4. Assign role
5. The new admin can now login

## 🔒 Security Features

✅ **Password Hashing** - Using PHP `password_hash()` with bcrypt
✅ **SQL Injection Prevention** - Prepared statements with PDO
✅ **XSS Protection** - Input sanitization and output escaping
✅ **Session Management** - Secure session handling
✅ **Role-Based Access** - Different permission levels
✅ **Input Validation** - Server-side validation for all forms

## 🎨 UI/UX Features

- **Modern Design** - Gradient backgrounds and smooth animations
- **Responsive Layout** - Works on all devices
- **DataTables** - Sortable, searchable tables
- **SweetAlert2** - Beautiful confirmation dialogs
- **Real-time Indicators** - Color-coded stock status
- **Quick Actions** - Fast stock updates
- **Timeline View** - Visual stock history

## 📈 Stock Management Rules

1. **Stock Never Goes Negative** - System enforces minimum of 0
2. **History Tracking** - Every change is logged with admin name
3. **Low Stock Alerts** - Automatic warnings when stock < minimum level
4. **Out of Stock Visible** - Zero stock items remain visible
5. **Minimum Stock Level** - Configurable per variant

## 🐛 Troubleshooting

### Database Connection Error
- Check `db.php` credentials
- Ensure MySQL service is running
- Verify database exists

### Cannot Login
- Verify username is `admin` and password is `admin123`
- Check if `admin_users` table has data
- Clear browser cache and cookies

### Image Upload Not Working
- Check `img/products/` folder exists
- Verify folder has write permissions (755)
- Check file size and format (max 5MB, JPG/PNG/WEBP)

### Blank Admin Pages
- Check PHP error log
- Enable error display: `ini_set('display_errors', 1);`
- Verify all files uploaded correctly

## 🔄 Updating

To update the system:
1. Backup your database
2. Backup `img/products/` folder
3. Replace files (except `db.php`)
4. Test thoroughly

## 📞 Support

For issues or questions:
- Check the database structure in `database.sql`
- Review PHP error logs
- Ensure all prerequisites are met

## 🎓 Development Notes

### Adding New Features

**Add New Admin Page:**
1. Create new PHP file in `/admin/`
2. Include `header.php` at top
3. Set `$page_title` variable
4. Add content
5. Include `footer.php` at bottom
6. Add menu link in `header.php`

**Add New Database Table:**
1. Add CREATE TABLE to `database.sql`
2. Update database
3. Create corresponding PHP files

### Best Practices
- Always use prepared statements
- Sanitize user input
- Escape output
- Log important actions
- Validate on both client and server
- Use transactions for complex operations

## 📝 License

This system is created for First Mobile Clinic International.
Modify and use as needed for your organization.

---

**Built with ❤️ using PHP, MySQL, Bootstrap, and modern web technologies**
