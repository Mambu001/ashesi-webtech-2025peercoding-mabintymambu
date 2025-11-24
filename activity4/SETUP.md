# Course Portal - Setup Instructions

## Database Setup

### Single Step: Create Database with Data
1. Open phpMyAdmin or MySQL command line
2. Import `database.sql` - this will create the database structure AND load all sample data:
   ```sql
   source c:/xampp/htdocs/activity4/database.sql
   ```

That's it! The database now includes:
- **1 Admin Account**
  - Email: `admin@ashesi.edu.gh`
  - Password: `admin123`

- **5 Faculty Members**
  - Dr. Ayorkor Korsah: `a.korsah@ashesi.edu.gh`
  - Dr. Nathan Amanquah: `n.amanquah@ashesi.edu.gh`
  - Dr. Seyram Avle: `s.avle@ashesi.edu.gh`
  - Prof. Michael Milligan: `m.milligan@ashesi.edu.gh`
  - Dr. Elsie Effah Kaufmann: `e.kaufmann@ashesi.edu.gh`
  - Password for all: `faculty123`

- **10 Ashesi University Courses**
  1. Web Technologies
  2. Database Systems
  3. Data Structures and Algorithms
  4. Computer Organization and Architecture
  5. Software Engineering
  6. Machine Learning
  7. African Studies
  8. Statistics for Data Science
  9. Artificial Intelligence
  10. Mobile Application Development

- **3 Sample Students** (optional)
  - Kwame Mensah, Ama Osei, Kofi Asante
  - Password: `student123`

## Application Access

1. **Home Page**: `http://localhost/activity4/home.html`
2. **Login**: `http://localhost/activity4/login.php`
3. **Register**: `http://localhost/activity4/register.php`

## Role-Based Features

### Student Role
- Browse available courses
- Request to join courses
- View enrollment status (pending/approved/rejected)
- Access: `student_dashboard.php`

### Faculty Role
- Create new courses
- View all their courses
- Manage student requests (approve/reject)
- Access: `faculty_dashboard.php`

### Admin Role
- View all users, courses, and requests
- See system statistics
- Full read-only access to all data
- Access: `admin_dashboard.php`

## Security Notes

- All passwords are hashed using bcrypt
- All dashboards are protected (redirect to login if not authenticated)
- SQL injection protection via prepared statements
- XSS protection via `htmlspecialchars()`

## Testing the Application

1. **Login as Admin**:
   - Email: `admin@ashesi.edu.gh`
   - Password: `admin123`
   - View: Statistics, all users, courses, and requests

2. **Login as Faculty** (example):
   - Email: `n.amanquah@ashesi.edu.gh`
   - Password: `faculty123`
   - Try: Creating courses, viewing requests

3. **Register as Student**:
   - Create a new student account
   - Browse courses and request to join
   - Check status in student dashboard

4. **Test Workflow**:
   - Student requests course
   - Faculty sees request in their dashboard
   - Faculty approves/rejects
   - Student sees updated status
