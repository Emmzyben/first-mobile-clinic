# 🚀 Quick Start Guide - Inventory Management System

## ⚡ 5-Minute Setup

### Step 1: Import Database (2 minutes)
1. Open **phpMyAdmin** in your browser (usually `http://localhost/phpmyadmin`)
2. Click **"New"** to create a database
3. Name it: `firstmobileclinic_inventory`
4. Click **"Import"** tab
5. Choose the `database.sql` file
6. Click **"Go"**
7. ✅ Wait for success message

### Step 2: Configure Database (1 minute)
1. Open `db.php` in a text editor
2. Update these lines if needed:
   ```php
   define('DB_HOST', 'localhost');     // Usually localhost
   define('DB_NAME', 'firstmobileclinic_inventory');
   define('DB_USER', 'root');          // Your MySQL username
   define('DB_PASS', '');              // Your MySQL password
   ```
3. Save the file

### Step 3: Access Admin Panel (1 minute)
1. Open browser
2. Navigate to: `http://localhost/firstmobileclinic/admin/login.php`
   - Change path based on your setup
3. Login with:
   - **Username**: `admin`
   - **Password**: `admin123`
4. ✅ You're in!

### Step 4: Change Password (1 minute)
⚠️ **IMPORTANT SECURITY STEP**
1. Go to **Admin Management**
2. Click the edit icon next to the admin user
3. Change the password to something secure
4. Save

---

## 📋 Daily Operations

### Adding a Product
1. **Dashboard** → **Products** → **Add New Product**
2. Fill in:
   - Name (e.g., "Uncemented Acetabular Shell")
   - Category (e.g., "Arthroplasty")
   - Material (e.g., "Titanium")
   - Description
   - Upload image (optional)
3. Click **Save Product**

### Adding Sizes/Variants
1. **Dashboard** → **Product Variants** → **Add New Variant**
2. Select the product
3. Enter size (e.g., "44mm", "46mm")
4. Set initial stock quantity
5. Set minimum stock level (for alerts)
6. Click **Save Variant**

### Managing Stock
**Quick Method:**
1. Go to **Stock Management**
2. Click **Add** or **Remove** next to any variant
3. Enter quantity
4. Add notes (optional)
5. Submit

**Or Edit Directly:**
1. Go to **Product Variants**
2. Click the **Edit** icon
3. Change stock quantity
4. Save

---

## 🎯 Common Tasks

### Check Low Stock Items
- Go to **Dashboard**
- See "Low Stock Alerts" section
- Items with stock below minimum are listed

### View Product Details
- **Products** → Click **👁 View** icon
- See all variants and stock levels

### Edit Product Info
- **Products** → Click **✏️ Edit** icon
- Update name, category, description
- Replace or remove image
- Save changes

### Add Another Admin
*Super Admin only*
1. **Admin Management** → **Add New Admin**
2. Enter details (name, username, email, password)
3. Choose role:
   - **Super Admin**: Full access
   - **Admin**: Product/stock management
   - **Manager**: View only
4. Submit

### View Reports
- Go to **Reports & Analytics**
- See stock by category
- View stock movements
- Print or export

---

## 🎨 Understanding the Interface

### Color Indicators

**Stock Status:**
- 🟢 **Green**: Healthy stock (above minimum)
- 🟠 **Orange**: Low stock (below minimum level)
- 🔴 **Red**: Out of stock (0 units)

**Product Status:**
- 🟢 **Available**: Active product in catalog
- 🟠 **Coming Soon**: Not yet available
- ⚫ **Discontinued**: No longer available

**Admin Status:**
- 🟢 **Active**: Can login
- ⚫ **Inactive**: Login disabled

---

## 🔍 Search & Filter

### Using DataTables
Every table has built-in features:
- **Search**: Type in the search box (top right)
- **Sort**: Click column headers
- **Per Page**: Change how many items shown
- **Navigate**: Use pagination at bottom

---

## ⚠️ Important Rules

### Stock Management
1. ✅ Stock can never go below 0
2. ✅ Every stock change is logged
3. ✅ You'll get alerts when stock is low
4. ✅ Out of stock items stay visible

### Images
- **Formats**: JPG, PNG, WEBP
- **Max Size**: 5MB
- **Location**: Auto-saved to `img/products/`

### User Roles
- Only **Super Admins** can manage other admins
- **Admins** can manage products and stock
- **Managers** are view-only

---

## 🐛 Troubleshooting

### Can't Login?
- Check username is: `admin`
- Check password is: `admin123`
- Clear browser cache
- Try incognito/private window

### Database Connection Error?
1. Open `db.php`
2. Verify database name, username, password
3. Check MySQL service is running
4. Check database was imported correctly

### Images Not Uploading?
1. Check folder `img/products/` exists
2. Check folder permissions (should be writable)
3. Check file size (max 5MB)
4. Check file format (JPG, PNG, WEBP only)

### Page Blank or Error?
1. Check PHP version (7.4 or higher required)
2. Enable error display temporarily:
   ```php
   // Add to top of db.php
   ini_set('display_errors', 1);
   error_reporting(E_ALL);
   ```
3. Check PHP error log
4. Verify all files uploaded correctly

---

## 📱 Mobile Usage

The system is fully responsive!
- Works on phones and tablets
- Touch-friendly buttons
- Optimized layouts for small screens

---

## 🔐 Security Best Practices

### Do This:
✅ Change default admin password immediately
✅ Use strong passwords for all admin accounts
✅ Don't share admin credentials
✅ Regularly review admin users
✅ Disable inactive admin accounts
✅ Keep backups of your database

### Don't Do This:
❌ Use simple passwords like "password123"
❌ Share admin login with multiple people
❌ Leave old admin accounts active
❌ Forget to backup your data

---

## 💾 Backup & Restore

### Backup Database
1. Go to phpMyAdmin
2. Select `firstmobileclinic_inventory`
3. Click **Export**
4. Click **Go**
5. Save the .sql file

### Backup Images
Copy the entire `img/products/` folder

### Restore
1. Import the .sql file in phpMyAdmin
2. Copy back the `img/products/` folder

---

## 📊 Understanding the Dashboard

### Statistics Cards
- **Total Products**: Number of different products
- **Product Variants**: Total sizes/variants
- **Low Stock Alerts**: Items below minimum level
- **Out of Stock**: Items with 0 units

### Low Stock Alerts Table
Shows items that need attention:
- Product name and size
- Current stock vs minimum level
- Status indicator

### Stock by Category
Visual breakdown of inventory:
- How many products per category
- Total stock units per category

---

## ✨ Pro Tips

1. **Set Realistic Minimums**: Common sizes should have higher minimum stock levels
2. **Use Notes**: When adjusting stock, add notes explaining why
3. **Regular Reviews**: Check low stock alerts daily
4. **Organize Sizes**: Use consistent naming (44mm, 46mm, not 44 mm, 46MM)
5. **Good Photos**: Clear product images help identification
6. **Description Details**: Add specs and features in descriptions

---

## 🎓 Training New Users

### For New Admins:
1. Show them the dashboard overview
2. Explain the stock status colors
3. Walk through adding a product
4. Demonstrate stock adjustments
5. Show them how to read reports

### For Managers (View Only):
1. How to check stock levels
2. How to search products
3. How to read reports
4. How to filter and sort data

---

## 📞 Need Help?

Common questions answered:
- See `INVENTORY_README.md` for detailed documentation
- See `IMPLEMENTATION_SUMMARY.md` for technical details
- Database schema is in `database.sql`

---

## ✅ Daily Checklist

**Every Day:**
- [ ] Check low stock alerts
- [ ] Process new shipments (add stock)
- [ ] Update stock for sales (remove stock)

**Weekly:**
- [ ] Review stock levels
- [ ] Check for discrepancies
- [ ] Review reports

**Monthly:**
- [ ] Backup database
- [ ] Review admin users
- [ ] Check for discontinued products

---

**You're all set! Start managing your inventory efficiently! 🚀**
