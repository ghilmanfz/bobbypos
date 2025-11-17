# 🛡️ **Panduan Filament Shield - Role & Permission Management**

## 📚 **Daftar Isi**
1. [Pengenalan](#pengenalan)
2. [Akses Shield](#akses-shield)
3. [Membuat Role Baru](#membuat-role-baru)
4. [Contoh Use Case](#contoh-use-case)
5. [Assign Role ke User](#assign-role-ke-user)
6. [Troubleshooting](#troubleshooting)

---

## 🎯 **Pengenalan**

Filament Shield adalah package yang terintegrasi dengan **Spatie Laravel Permission** untuk memberikan UI yang mudah dalam mengelola roles dan permissions di Filament admin panel.

### **Konsep Dasar:**

**Role (Peran):**
- Kumpulan permissions yang di-assign ke user
- Contoh: super-admin, admin, kasir, gudang, manager

**Permission (Izin):**
- Aksi spesifik yang bisa dilakukan user
- Format: `{action}_{resource}`
- Contoh: `view_product`, `create_sale`, `delete_user`

**Resource:**
- Model/Entity dalam aplikasi
- Contoh: Product, Sale, Category, User, dll

---

## 🔐 **Akses Shield**

### **Login sebagai Super Admin:**

1. Buka: `http://localhost:8000/admin`
2. Login dengan:
   - Email: `admin@pos.com`
   - Password: `admin123`

### **Menu Shield:**

Setelah login sebagai super-admin, Anda akan melihat menu:
- **Shield** (ikon shield)
  - Roles
  - (bisa juga ada menu Users jika diaktifkan)

---

## ➕ **Membuat Role Baru**

### **Langkah-langkah:**

#### **1. Buka Roles Page**
- Klik menu **Shield** → **Roles**
- Klik tombol **"New Role"** atau **"Create"**

#### **2. Isi Form Role**

**Field yang Perlu Diisi:**

| Field | Deskripsi | Contoh |
|-------|-----------|--------|
| Name | Nama role (huruf kecil, tanpa spasi) | `gudang`, `manager`, `supervisor` |
| Guard Name | Guard yang digunakan | `web` (default) |
| Select All | Checkbox untuk pilih semua permission | ☐ |

#### **3. Pilih Permissions**

Permissions dikelompokkan berdasarkan **Resource**. Setiap resource memiliki permissions berikut:

| Permission | Deskripsi | Contoh Use Case |
|------------|-----------|----------------|
| `view` | Lihat detail satu record | Lihat detail produk |
| `view_any` | Lihat list/daftar | Lihat daftar produk |
| `create` | Buat record baru | Tambah produk baru |
| `update` | Edit record | Edit data produk |
| `delete` | Hapus record | Hapus produk |
| `delete_any` | Bulk delete | Hapus banyak produk sekaligus |
| `restore` | Restore record yang dihapus | Pulihkan produk yang dihapus |
| `restore_any` | Bulk restore | Pulihkan banyak produk |
| `replicate` | Duplikat record | Copy produk |
| `reorder` | Urutkan record | Drag & drop urutan |
| `force_delete` | Hapus permanen | Hapus permanent dari database |
| `force_delete_any` | Bulk force delete | Hapus permanent banyak record |

#### **4. Contoh Pengisian:**

**Membuat Role "Gudang" (Warehouse Staff):**

```
Name: gudang
Guard: web

Category:
  ☑ view_category
  ☑ view_any_category
  ☐ create_category
  ☐ update_category
  ☐ delete_category

Product:
  ☑ view_product
  ☑ view_any_product
  ☑ create_product
  ☑ update_product
  ☐ delete_product

Outlet:
  ☑ view_outlet
  ☑ view_any_outlet
  ☐ create_outlet
  ☐ update_outlet
  ☐ delete_outlet

StockTransfer:
  ☑ view_stock_transfer
  ☑ view_any_stock_transfer
  ☑ create_stock_transfer
  ☑ update_stock_transfer
  ☐ delete_stock_transfer

User:
  ☐ (semua dimatikan - tidak bisa manage user)

Role:
  ☐ (semua dimatikan - tidak bisa manage role)
```

**Membuat Role "Manager":**

```
Name: manager
Guard: web

All Resources:
  ☑ view, view_any, create, update
  ☐ delete, force_delete (tidak boleh hapus permanent)
  
User:
  ☑ view_user
  ☑ view_any_user
  ☑ create_user
  ☑ update_user
  ☐ delete_user (tidak boleh hapus user)

Role:
  ☑ view_role
  ☑ view_any_role
  ☐ create_role (tidak boleh buat role baru)
  ☐ update_role
  ☐ delete_role
```

#### **5. Save Role**
- Klik tombol **"Create"**
- Role berhasil dibuat!

---

## 💼 **Contoh Use Case**

### **Use Case 1: Staff Gudang**

**Requirement:**
- Bisa lihat produk
- Bisa tambah/edit produk
- Bisa lihat dan buat transfer stok
- TIDAK bisa hapus produk
- TIDAK bisa manage user/role

**Permission:**
```php
Category: view, view_any (read-only)
Product: view, view_any, create, update
Outlet: view, view_any (read-only)
StockTransfer: view, view_any, create, update
Unit: view, view_any (read-only)
User: NONE
Role: NONE
Sale: NONE
Customer: NONE
```

### **Use Case 2: Kasir**

**Requirement:**
- Bisa lihat produk (read-only)
- Bisa buat penjualan
- Bisa lihat/tambah customer
- TIDAK bisa edit produk
- TIDAK bisa hapus penjualan
- TIDAK bisa manage user

**Permission:**
```php
Category: view, view_any (read-only)
Product: view, view_any (read-only)
Customer: view, view_any, create, update
Sale: view, view_any, create
Outlet: view, view_any (read-only)
StockTransfer: NONE
Unit: NONE
User: NONE
Role: NONE
```

### **Use Case 3: Manager**

**Requirement:**
- Full access semua resource
- Bisa lihat users
- TIDAK bisa manage roles
- TIDAK bisa hapus permanent

**Permission:**
```php
All Resources: 
  view, view_any, create, update, delete, restore
  EXCEPT: force_delete, force_delete_any

User:
  view, view_any, create, update
  EXCEPT: delete

Role:
  view, view_any
  EXCEPT: create, update, delete
```

---

## 👥 **Assign Role ke User**

### **Cara 1: Dari User Management**

1. Login sebagai super-admin
2. Buka menu **User Management** → **Users**
3. Klik **Create** atau **Edit** user
4. Di field **Role**, pilih role yang diinginkan:
   - super-admin (full access + manage roles)
   - admin (full access tapi tidak bisa manage roles)
   - kasir
   - gudang
   - manager
   - atau custom role yang sudah dibuat
5. Save

### **Cara 2: Dari Command Line**

```bash
php artisan tinker

# Assign role ke user
$user = User::find(1);
$user->assignRole('gudang');

# Assign multiple roles
$user->assignRole(['gudang', 'kasir']);

# Remove role
$user->removeRole('gudang');

# Sync roles (replace all roles)
$user->syncRoles(['manager']);
```

### **Cara 3: Programmatically**

```php
use App\Models\User;

// Saat create user baru
$user = User::create([
    'name' => 'John Doe',
    'email' => 'john@example.com',
    'password' => bcrypt('password'),
]);

$user->assignRole('gudang');

// Saat update user
$user->syncRoles([$request->role]); // ganti semua role
```

---

## 🔍 **Cek Permission User**

### **Di Code:**

```php
// Cek role
if ($user->hasRole('super-admin')) {
    // user adalah super admin
}

// Cek permission
if ($user->can('view_product')) {
    // user bisa lihat produk
}

// Cek any permission
if ($user->hasAnyPermission(['create_product', 'update_product'])) {
    // user bisa create ATAU update produk
}

// Cek all permissions
if ($user->hasAllPermissions(['view_product', 'create_product'])) {
    // user bisa view DAN create produk
}

// Direct check
if ($user->hasPermissionTo('delete_product')) {
    // user bisa delete produk
}
```

### **Di Blade:**

```blade
@role('super-admin')
    <button>Admin Only Button</button>
@endrole

@can('create_product')
    <a href="/products/create">Add Product</a>
@endcan

@canany(['create_product', 'update_product'])
    <button>Manage Products</button>
@endcanany
```

### **Di Filament Resource:**

```php
public static function canViewAny(): bool
{
    return auth()->user()->can('view_any_product');
}

public static function canCreate(): bool
{
    return auth()->user()->can('create_product');
}

public static function canEdit($record): bool
{
    return auth()->user()->can('update_product');
}

public static function canDelete($record): bool
{
    return auth()->user()->can('delete_product');
}
```

---

## 🐛 **Troubleshooting**

### **Problem 1: Role tidak muncul di dropdown**

**Solusi:**
```bash
php artisan optimize:clear
php artisan shield:generate --all
```

### **Problem 2: Permission tidak berfungsi**

**Cek:**
1. User sudah di-assign role?
2. Role sudah punya permission yang benar?
3. Cache sudah di-clear?

**Solusi:**
```bash
php artisan permission:cache-reset
php artisan optimize:clear
```

### **Problem 3: Super Admin tidak bisa akses Shield**

**Cek:**
1. Apakah user benar-benar punya role `super-admin`?
2. Cek di database:
   ```sql
   SELECT u.email, r.name 
   FROM users u
   JOIN model_has_roles mr ON u.id = mr.model_id
   JOIN roles r ON mr.role_id = r.id;
   ```

**Solusi:**
```bash
php artisan shield:super-admin
# Pilih user yang ingin dijadikan super admin
```

### **Problem 4: Setelah create role baru, permission tidak apply**

**Solusi:**
```bash
# Generate ulang permissions
php artisan shield:generate --all

# Clear cache
php artisan optimize:clear

# Logout dan login kembali
```

### **Problem 5: Resource baru tidak ada di Shield**

**Solusi:**
```bash
# Generate permissions untuk resource baru
php artisan shield:generate --all

# Atau spesifik resource
php artisan shield:generate --resource=NamaResource
```

---

## 📊 **Best Practices**

### **1. Naming Convention**

**Role Names:**
- Gunakan huruf kecil
- Tanpa spasi
- Gunakan dash atau underscore untuk separator
- Contoh: `gudang`, `kasir`, `branch-manager`, `warehouse_staff`

**Permission Names:**
- Otomatis di-generate oleh Shield
- Format: `{action}_{resource}`
- Jangan edit manual

### **2. Role Hierarchy**

Buat hierarchy yang jelas:

```
super-admin (top level)
  └─ admin
      ├─ manager
      │   ├─ kasir
      │   └─ gudang
      └─ supervisor
```

### **3. Principle of Least Privilege**

- Berikan permission minimal yang dibutuhkan
- Jangan berikan delete/force_delete kecuali benar-benar perlu
- Review permissions secara berkala

### **4. Documentation**

Dokumentasikan setiap role:
```
Role: gudang
Purpose: Staff warehouse untuk manage stock
Permissions:
  - View products
  - Create/update products
  - Manage stock transfers
  - View outlets
Restrictions:
  - Cannot delete products
  - Cannot manage users
  - Cannot access sales
```

### **5. Testing**

Selalu test setiap role:
1. Create test user
2. Assign role
3. Login sebagai user tersebut
4. Coba akses berbagai menu
5. Verify permissions berfungsi

---

## 🎓 **Training Checklist**

Untuk train user baru:

- [ ] Explain role vs permission
- [ ] Show how to create role
- [ ] Demo assign permissions
- [ ] Show how to assign role to user
- [ ] Demo login dengan different roles
- [ ] Show what each role can/cannot do
- [ ] Explain troubleshooting steps
- [ ] Document custom roles created

---

## 📞 **Additional Resources**

- **Filament Shield Docs:** https://github.com/bezhanSalleh/filament-shield
- **Spatie Permission Docs:** https://spatie.be/docs/laravel-permission
- **Filament Docs:** https://filamentphp.com/docs

---

## ✅ **Quick Reference**

### **Commands:**
```bash
# Install Shield
php artisan shield:install

# Generate permissions
php artisan shield:generate --all

# Create super admin
php artisan shield:super-admin

# Clear permission cache
php artisan permission:cache-reset
```

### **Common Permissions:**
```
view_{resource}           - View detail
view_any_{resource}       - View list
create_{resource}         - Create new
update_{resource}         - Edit existing
delete_{resource}         - Soft delete
restore_{resource}        - Restore deleted
force_delete_{resource}   - Permanent delete
replicate_{resource}      - Duplicate
reorder_{resource}        - Change order
```

---

**Dokumen ini adalah panduan lengkap untuk menggunakan Filament Shield dalam aplikasi POS Anda.**

Jika ada pertanyaan atau butuh bantuan lebih lanjut, silakan hubungi tim development.

**Dibuat:** 18 Oktober 2025  
**Versi:** 1.0  
**Author:** GitHub Copilot
