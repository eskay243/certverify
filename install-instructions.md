# Bricks Certificate Plugin - Installation Instructions

## Quick Fix Steps

### 1. Deactivate and Delete Current Plugin
1. Go to WordPress Admin → Plugins
2. Find "Bricks Certificate Verification" 
3. Click "Deactivate" if active
4. Click "Delete" to remove it completely

### 2. Upload Plugin Files
1. Create a new folder: `/wp-content/plugins/bricks-certificate-verify/`
2. Upload all plugin files to this folder
3. Make sure the main file is named `bricks-certificate-verify.php`

### 3. Activate Plugin
1. Go to WordPress Admin → Plugins
2. Find "Bricks Certificate Verification"
3. Click "Activate"

### 4. Check for Menu
1. Look for "Certificates" in the left sidebar
2. It should appear with a trophy icon
3. If not visible, go to Settings → Permalinks and click "Save Changes"

## Expected Results
- "Certificates" menu appears in WordPress admin sidebar
- Submenus: All Certificates, Add New, Settings, Templates, Bulk Import
- You can create and manage certificates

## Troubleshooting
If the menu still doesn't appear:

1. **Check WordPress Debug Log** (`/wp-content/debug.log`)
2. **Try a different theme** (temporarily)
3. **Deactivate other plugins** (temporarily)
4. **Check user permissions** (must be Administrator)

## File Structure Should Be:
```
/wp-content/plugins/bricks-certificate-verify/
├── bricks-certificate-verify.php (main file)
├── includes/
│   ├── class-certificate-post-type.php
│   ├── class-certificate-verification.php
│   ├── class-qr-generator.php
│   ├── class-admin-settings.php
│   └── lib/
├── admin/
├── public/
└── widgets/
```
