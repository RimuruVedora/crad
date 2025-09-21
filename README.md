# CRAD Student Management System

A comprehensive Student Management System with Prerequisites and Grade Weighting modules.

## Features

### Module 1: Prerequisites Management
- Configure subject prerequisites for different programs
- Dynamic program and subject selection
- Add, view, and manage prerequisite relationships
- Real-time data updates

### Module 2: Grade Weighting Setup
- Create grade weighting configurations for courses
- Draft and publish grade weightings
- Customizable grade components (Attendance, Quizzes, Projects, Exams, etc.)
- Automatic percentage validation (must total 100%)

## Database Structure

The system uses a MySQL database with the following main tables:
- `programs` - Academic programs (OJT, PRACTICUM101, etc.)
- `subjects` - Course subjects with program associations
- `prerequisites` - Subject prerequisite relationships
- `grade_components` - Grade component definitions
- `grade_weightings` - Grade weighting configurations

## Setup Instructions

### 1. Database Setup

1. **Import the database schema:**
   ```sql
   -- Run the SQL file located at: database/crad_database.sql
   -- This will create the 'crad_sms' database with all required tables and sample data
   ```

2. **Update database configuration:**
   - The system uses `template/php/db.php` for database connection
   - Current settings: localhost:3307, database: crad_sms
   - Update credentials if needed

### 2. File Structure

```
CRAD/
├── template/
│   ├── module_1_pre_requisite.php      # Prerequisites frontend
│   ├── module_2_grade_weightening.php  # Grade weighting frontend
│   ├── php/
│   │   ├── db.php                      # Database configuration
│   │   ├── module_1_pre_requisite_backend.php  # Prerequisites API
│   │   └── module_2_grade_weightening_backend.php  # Grade weighting API
│   └── js/
│       ├── dashboard.js                # Prerequisites JavaScript
│       └── module_2_grade_weightening.js  # Grade weighting JavaScript
└── database/
    └── crad_database.sql              # Database schema
```

### 3. Web Server Setup

1. **XAMPP Configuration:**
   - Ensure Apache and MySQL are running
   - MySQL should be running on port 3307 (as configured)
   - Place files in `htdocs/CRAD/` directory

2. **Access URLs:**
   - Prerequisites: `http://localhost/CRAD/template/module_1_pre_requisite.php`
   - Grade Weighting: `http://localhost/CRAD/template/module_2_grade_weightening.php`

## API Endpoints

### Module 1: Prerequisites API (`php/module_1_pre_requisite_backend.php`)

**GET Requests:**
- `?action=programs` - Get all active programs
- `?action=subjects&program_id={id}` - Get subjects by program
- `?action=prerequisites&program_id={id}` - Get prerequisites by program
- `?action=subject_prerequisites&subject_id={id}` - Get prerequisites for specific subject
- No action - Get all data for initial load

**POST Requests:**
- `?action=add_prerequisite` - Add new prerequisite
- `?action=save_all_prerequisites` - Save all prerequisites for a subject

**PUT Requests:**
- `?action=update_prerequisite` - Update existing prerequisite

**DELETE Requests:**
- `?action=remove_prerequisite&id={id}` - Remove prerequisite

### Module 2: Grade Weighting API (`php/module_2_grade_weightening_backend.php`)

**GET Requests:**
- `?action=programs` - Get all active programs
- `?action=subjects&program_id={id}` - Get subjects by program
- `?action=grade_components` - Get all grade components
- `?action=grade_weightings&program_id={id}&subject_id={id}&status={status}` - Get weightings
- `?action=weighting_draft&program_id={id}&subject_id={id}` - Get draft weighting
- No action - Get all data for initial load

**POST Requests:**
- `?action=create_draft` - Create new weighting draft
- `?action=save_weighting` - Save weighting draft
- `?action=publish_weighting` - Publish weighting (make active)
- `?action=add_component` - Add new grade component

**PUT Requests:**
- `?action=update_weighting` - Update weighting percentage
- `?action=update_component` - Update grade component

**DELETE Requests:**
- `?action=delete_weighting&id={id}` - Delete weighting
- `?action=delete_component&id={id}` - Delete grade component

## Usage Guide

### Prerequisites Management

1. **Select Program:** Choose a program from the dropdown to filter subjects
2. **View Prerequisites:** Current prerequisites are displayed in the table
3. **Add Prerequisites:** Click "add prerequisite" button for any subject
4. **Configure:** In the modal, select prerequisite subjects and add them
5. **Save:** Click "save all changes" to persist modifications

### Grade Weighting Setup

1. **Select Program and Course:** Choose both program and specific course
2. **Create Draft:** Click "Create a Draft" to start configuration
3. **Configure Weights:** Adjust percentages for each component
4. **Add Components:** Use "Add Item" to include custom grade components
5. **Validate:** Ensure total equals 100% (visual indicator provided)
6. **Publish:** Click "Save & Publish" to make the configuration active

## Technical Details

### Frontend Technologies
- HTML5 with Tailwind CSS for styling
- Vanilla JavaScript for interactivity
- Font Awesome icons
- Responsive design

### Backend Technologies
- PHP 7.4+ with MySQLi
- RESTful API design
- JSON responses
- Prepared statements for security

### Database Features
- Foreign key constraints
- Transaction support
- Indexes for performance
- Status tracking (draft/published/archived)

## Troubleshooting

### Common Issues

1. **Database Connection Failed:**
   - Check MySQL service is running on port 3307
   - Verify database credentials in `php/db.php`
   - Ensure `crad_sms` database exists

2. **JavaScript Errors:**
   - Check browser console for specific errors
   - Ensure all required DOM elements exist
   - Verify API endpoints are accessible

3. **API Errors:**
   - Check PHP error logs
   - Verify request format and required parameters
   - Ensure proper HTTP methods are used

### Development Tips

1. **Testing APIs:** Use browser developer tools or Postman to test endpoints
2. **Debugging:** Enable PHP error reporting for development
3. **Database:** Use phpMyAdmin or similar tool to inspect data
4. **Frontend:** Use browser developer tools to debug JavaScript

## Future Enhancements

- User authentication and authorization
- Audit logging for changes
- Bulk operations for prerequisites
- Grade weighting templates
- Export/import functionality
- Advanced reporting features

## Support

For technical support or feature requests, please refer to the development team or create appropriate documentation for your specific deployment environment.
