# CRAD Prerequisites Module - Setup and Troubleshooting Guide

## Issues Fixed

### 1. ✅ Accessibility Issues (RESOLVED)
**Problem**: Label elements had `for` attributes that didn't match any element IDs.

**Solution**: Added proper `id` attributes to form elements:
- `selectProgram` - Main program dropdown
- `prerequisiteSelect` - Modal prerequisite dropdown  
- `currentPrerequisites` - Modal current prerequisites input

### 2. ⚠️ Database Issues (NEEDS SETUP)
**Problem**: Data not inserting into prerequisites table.

**Root Cause**: Database and tables may not exist.

## Database Setup Instructions

### Step 1: Create Database
1. Open phpMyAdmin or MySQL command line
2. Import the database schema: `database/crad_database.sql`
3. Or manually run the SQL commands from that file

### Step 2: Verify Database Connection
1. Navigate to: `http://localhost/CRAD/template/test_db.php`
2. Check if all tables exist and have data
3. Verify connection to port 3307 (as configured in db.php)

### Step 3: Test API Endpoints
1. Test Module 1 API: `http://localhost/CRAD/template/php/module_1_pre_requisite_backend.php`
2. Should return JSON with programs, subjects, and prerequisites data

## Common Issues and Solutions

### Issue: "result.data.map is not a function"
**Status**: ✅ FIXED
- Added Array.isArray() validation in JavaScript
- Provides graceful fallbacks when API returns unexpected data

### Issue: Modal not opening or data not loading
**Possible Causes**:
1. Database connection failed
2. Tables don't exist
3. JavaScript errors in console

**Debug Steps**:
1. Check browser console for errors
2. Verify database setup using test_db.php
3. Test API endpoints directly

### Issue: Data not inserting
**Possible Causes**:
1. Database connection issues
2. Missing foreign key relationships
3. Invalid data being sent

**Debug Steps**:
1. Check network tab in browser dev tools
2. Verify POST requests are being sent
3. Check PHP error logs

## File Structure
```
CRAD/
├── database/
│   └── crad_database.sql          # Database schema
├── template/
│   ├── module_1_pre_requisite.php # Main page (FIXED)
│   ├── test_db.php               # Database test tool
│   ├── php/
│   │   ├── db.php                # Database connection
│   │   └── module_1_pre_requisite_backend.php # API backend
│   └── js/
│       └── module_1_pre_requisites.js # Frontend logic (FIXED)
```

## Testing Checklist

- [ ] Database created and populated
- [ ] test_db.php shows all green checkmarks
- [ ] API endpoints return valid JSON
- [ ] Modal opens when clicking "add prerequisite"
- [ ] Dropdown populates with subjects
- [ ] Current prerequisites load correctly
- [ ] New prerequisites can be added
- [ ] Table updates after adding prerequisites

## Next Steps

1. **IMMEDIATE**: Set up the database using the SQL file
2. **VERIFY**: Run test_db.php to confirm setup
3. **TEST**: Try adding prerequisites through the interface
4. **DEBUG**: Check browser console and network tab if issues persist

## Support

If you continue having issues:
1. Check the browser console for JavaScript errors
2. Verify the database connection and table structure
3. Test the API endpoints directly
4. Check PHP error logs in XAMPP
