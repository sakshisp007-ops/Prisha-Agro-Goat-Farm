# Prisha Agro & Goat Farm — Backend Setup Guide

## 📁 File Structure

```
PrishaAgro/              ← Your existing frontend (keep as-is)
  index.html
  style.css
  images/

backend/                 ← NEW: place this alongside your frontend
  config.php             ← Database credentials (edit this first!)
  database.sql           ← Import into MySQL to create tables
  register.php           ← User registration
  login.php              ← User login
  logout.php             ← User logout
  sell_goat.php          ← Sell/list a goat form
  contact.php            ← Contact/inquiry form
  checkout.php           ← Order/cart checkout
  create_admin.php       ← Run once to create admin user, then DELETE
  api/
    goats.php            ← Public API: marketplace listings
  admin/
    index.php            ← Admin dashboard
  uploads/               ← Auto-created; goat photos saved here
```

---

## 🚀 Step-by-Step Setup

### Step 1: Upload Files
Upload both your `PrishaAgro/` folder AND the `backend/` folder to your web host (e.g., via cPanel File Manager or FTP). They should sit at the same level:

```
public_html/
  PrishaAgro/
    index.html
    style.css
    ...
  backend/
    config.php
    ...
```

### Step 2: Create the Database
1. Open **phpMyAdmin** (in cPanel)
2. Click **Import**
3. Select `backend/database.sql`
4. Click **Go**

### Step 3: Edit Database Credentials
Open `backend/config.php` and update:

```php
define('DB_HOST', 'localhost');      // usually localhost
define('DB_NAME', 'prisha_agro');    // database name you created
define('DB_USER', 'your_db_user');   // your MySQL username
define('DB_PASS', 'your_db_pass');   // your MySQL password
```

### Step 4: Create Admin User
1. Open your browser and visit: `yoursite.com/backend/create_admin.php`
2. Note the admin email and password shown
3. **Delete `create_admin.php`** immediately after!

### Step 5: Connect Frontend Forms to Backend
Add these form actions in your `index.html`:

**Register form** (line ~100):
```html
<form id="registerForm" action="/backend/register.php" method="POST">
```

**Sell Goat form** (line ~143):
```html
<form id="sellForm" action="/backend/sell_goat.php" method="POST" enctype="multipart/form-data">
```

**Contact form** (line ~211):
```html
<form id="contactForm" action="/backend/contact.php" method="POST">
```

And update the JavaScript API base URL (line ~290):
```javascript
const API_BASE = '/backend';   // ← change from window.location.origin
```
The `loadGoatsFromAPI()` function should fetch from: `/backend/api/goats.php`

**Login form** — add this to the loginForm submit handler in your JS:
```javascript
document.getElementById('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const res = await fetch('/backend/login.php', { method: 'POST', body: fd });
  const data = await res.json();
  alert(data.message);
  if (data.success) location.reload();
});
```

**Checkout form** — update the checkoutBtn handler in your JS:
```javascript
document.getElementById('checkoutForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('cart', JSON.stringify(state.cart));
  fd.append('total', state.cart.reduce((s, x) => s + x.price, 0));
  const res = await fetch('/backend/checkout.php', { method: 'POST', body: fd });
  const data = await res.json();
  alert(data.message);
  if (data.success) { state.cart = []; localStorage.setItem('cart', '[]'); updateCartUI(); }
});
```

### Step 6: Admin Panel
Visit: `yoursite.com/backend/admin/index.php`
- Login using your locally configured administrator credentials.
- Approve goat listings so they appear in the marketplace
- View all contact messages, orders, and registered users

---

## 🔐 Security Checklist
- [ ] Change admin password after first login
- [ ] Delete `create_admin.php` after use
- [ ] Set `uploads/` folder permissions to `755`
- [ ] Use HTTPS (SSL certificate) on your hosting
- [ ] Change `DB_PASS` to a strong password

---

## 🛠️ Hosting Requirements
- PHP 8.0 or higher
- MySQL 5.7 / MariaDB 10.3 or higher
- Works on: Hostinger, Bluehost, SiteGround, cPanel hosting, or any LAMP stack

---

## 📞 API Endpoints Reference

| Endpoint | Method | Description |
|---|---|---|
| `/backend/register.php` | POST | Register new user |
| `/backend/login.php` | POST | User login |
| `/backend/logout.php` | GET/POST | Logout |
| `/backend/sell_goat.php` | POST | Submit goat listing |
| `/backend/contact.php` | POST | Send contact message |
| `/backend/checkout.php` | POST | Place order |
| `/backend/api/goats.php` | GET | Get approved listings |
| `/backend/api/goats.php?breed=Beetal` | GET | Filter by breed |
| `/backend/api/goats.php?use=Dairy` | GET | Filter by use |
| `/backend/api/goats.php?max_price=30000` | GET | Filter by price |
| `/backend/admin/index.php` | GET | Admin dashboard |
