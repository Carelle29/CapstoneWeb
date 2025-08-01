# ClearTrack Flutter-Web Integration Guide

This guide explains how to integrate your Flutter mobile app with the ClearTrack web admin system, allowing seamless data management across both platforms.

## 🏗️ Architecture Overview

### **Dual Database System**
- **Flutter Database** (`flutter_auth_db`): Mobile app backend
- **Web Database** (`cleartrackk_db`): Web admin backend
- **Database Manager**: Connects to both databases simultaneously
- **Admin Feature Manager**: Provides unified admin interface

### **Key Components**
1. **Database Manager** (`includes/database_manager.php`)
2. **Flutter Database Adapter** (maps Flutter data to web format)
3. **Admin Feature Manager** (unified admin operations)
4. **Enhanced Admin Dashboard** (`admin_dashboard_enhanced.php`)
5. **Admin API** (`api/admin_api.php`) for Flutter communication

## 📋 Setup Instructions

### Step 1: Database Configuration

Ensure both databases exist and are accessible:

```sql
-- Check if databases exist
SHOW DATABASES LIKE 'flutter_auth_db';
SHOW DATABASES LIKE 'cleartrackk_db';
```

### Step 2: Update Connection

The `connection.php` file now includes the database manager:

```php
// Include database manager for dual database support
require_once dirname(__FILE__) . '/includes/database_manager.php';
```

### Step 3: Test Database Connections

Visit: `http://localhost/ClearTrack/admin_dashboard_enhanced.php`

This will show:
- Database connection status
- Dual mode status
- Unified statistics

## 🔧 Admin Features

### **Enhanced Dashboard**
- **Unified Statistics**: Shows data from both databases
- **Database Status**: Real-time connection monitoring
- **Recent Activity**: Orders and users from both platforms
- **Quick Actions**: Direct links to admin features

### **Unified Data Management**

#### **Users Management**
```php
// Get all users from both databases
$users = $admin_manager->getAllUsers();
```

#### **Orders Management**
```php
// Get all orders from both databases
$orders = $admin_manager->getAllOrders();

// Update order status
$admin_manager->updateOrderStatus($order_id, $status, $source, $description);
```

#### **Communication Features**
```php
// Send notification to Flutter users
$admin_manager->sendNotification($user_id, $title, $message, $type);

// Send message to Flutter users
$admin_manager->sendMessage($user_id, $message);
```

## 📱 Flutter App Integration

### **API Endpoints**

The web admin provides API endpoints for Flutter app communication:

#### **Base URL**: `http://localhost/ClearTrack/api/admin_api.php`

#### **Available Endpoints**:

1. **System Status**
   ```
   GET /api/admin_api.php?action=status
   ```

2. **Dashboard Data**
   ```
   GET /api/admin_api.php?action=dashboard
   Authorization: Bearer admin_secret_token_2024
   ```

3. **Users List**
   ```
   GET /api/admin_api.php?action=users
   Authorization: Bearer admin_secret_token_2024
   ```

4. **Orders List**
   ```
   GET /api/admin_api.php?action=orders
   Authorization: Bearer admin_secret_token_2024
   ```

5. **Order Details**
   ```
   GET /api/admin_api.php?action=order_details&order_id=123
   Authorization: Bearer admin_secret_token_2024
   ```

6. **Update Order Status**
   ```
   POST /api/admin_api.php?action=update_order_status
   Authorization: Bearer admin_secret_token_2024
   Content-Type: application/json
   
   {
     "order_id": 123,
     "status": "processing",
     "source": "flutter",
     "description": "Order is being processed"
   }
   ```

7. **Send Notification**
   ```
   POST /api/admin_api.php?action=send_notification
   Authorization: Bearer admin_secret_token_2024
   Content-Type: application/json
   
   {
     "user_id": 456,
     "title": "Order Update",
     "message": "Your order has been processed",
     "type": "order_update"
   }
   ```

8. **Send Message**
   ```
   POST /api/admin_api.php?action=send_message
   Authorization: Bearer admin_secret_token_2024
   Content-Type: application/json
   
   {
     "user_id": 456,
     "message": "Hello! We have a question about your order."
   }
   ```

### **Flutter App Implementation**

Add these methods to your Flutter app:

```dart
class AdminApiService {
  static const String baseUrl = 'http://localhost/ClearTrack/api/admin_api.php';
  static const String authToken = 'admin_secret_token_2024';

  // Get dashboard data
  static Future<Map<String, dynamic>> getDashboardData() async {
    final response = await http.get(
      Uri.parse('$baseUrl?action=dashboard'),
      headers: {
        'Authorization': 'Bearer $authToken',
        'Content-Type': 'application/json',
      },
    );
    
    if (response.statusCode == 200) {
      return jsonDecode(response.body);
    } else {
      throw Exception('Failed to load dashboard data');
    }
  }

  // Update order status
  static Future<bool> updateOrderStatus(int orderId, String status, String source, String description) async {
    final response = await http.post(
      Uri.parse('$baseUrl?action=update_order_status'),
      headers: {
        'Authorization': 'Bearer $authToken',
        'Content-Type': 'application/json',
      },
      body: jsonEncode({
        'order_id': orderId,
        'status': status,
        'source': source,
        'description': description,
      }),
    );
    
    return response.statusCode == 200;
  }

  // Send notification
  static Future<bool> sendNotification(int userId, String title, String message, String type) async {
    final response = await http.post(
      Uri.parse('$baseUrl?action=send_notification'),
      headers: {
        'Authorization': 'Bearer $authToken',
        'Content-Type': 'application/json',
      },
      body: jsonEncode({
        'user_id': userId,
        'title': title,
        'message': message,
        'type': type,
      }),
    );
    
    return response.statusCode == 200;
  }
}
```

## 🔄 Data Flow

### **Web Admin → Flutter App**
1. Admin updates order status in web dashboard
2. Web admin sends notification to Flutter user
3. Flutter app receives real-time updates
4. User sees updated order status in mobile app

### **Flutter App → Web Admin**
1. User places order in Flutter app
2. Order appears in web admin dashboard
3. Admin can manage order from web interface
4. Updates sync back to Flutter app

## 🛠️ Admin Features by Platform

### **Web Admin Features**
- ✅ **Dual Database Management**: View data from both platforms
- ✅ **Unified Dashboard**: Combined statistics and activity
- ✅ **Order Management**: Update status, track progress
- ✅ **User Management**: View all users from both platforms
- ✅ **Communication**: Send messages and notifications
- ✅ **Inventory Management**: Web-specific inventory features
- ✅ **Project Management**: Web-specific project features
- ✅ **Reports**: Comprehensive reporting system

### **Flutter App Features**
- ✅ **User Registration/Login**: Mobile user accounts
- ✅ **Order Placement**: Product catalog and shopping cart
- ✅ **Order Tracking**: Real-time status updates
- ✅ **Appointment Scheduling**: Installation/maintenance booking
- ✅ **Messaging**: Chat with admin
- ✅ **Notifications**: Push notifications for updates
- ✅ **Feedback**: Rate and review services

## 🔐 Security Features

### **Authentication**
- **Web Admin**: Session-based authentication
- **Flutter API**: Token-based authentication
- **Database**: Secure connections with error handling

### **Data Protection**
- **Input Validation**: All inputs are sanitized
- **SQL Injection Prevention**: Prepared statements
- **CORS Protection**: Proper headers for cross-origin requests
- **Error Handling**: Graceful error responses

## 📊 Monitoring & Debugging

### **Database Status Monitoring**
```php
$status = $db_manager->getDatabaseStatus();
// Returns: ['flutter_db' => 'connected', 'web_db' => 'connected', 'dual_mode' => true]
```

### **API Health Check**
```
GET /api/admin_api.php?action=health
```

### **Error Logging**
- All errors are logged to PHP error log
- Database connection errors are handled gracefully
- API errors return proper HTTP status codes

## 🚀 Deployment Checklist

### **Pre-Deployment**
- [ ] Both databases are created and accessible
- [ ] Database manager is included in connection.php
- [ ] Admin API endpoints are accessible
- [ ] Authentication tokens are configured
- [ ] CORS headers are properly set

### **Testing**
- [ ] Web admin dashboard loads correctly
- [ ] Flutter app can connect to admin API
- [ ] Order status updates work in both directions
- [ ] Notifications are sent successfully
- [ ] Error handling works properly

### **Production**
- [ ] Update API base URLs to production domain
- [ ] Configure proper authentication tokens
- [ ] Set up SSL certificates for secure communication
- [ ] Configure proper database credentials
- [ ] Set up monitoring and logging

## 🔧 Troubleshooting

### **Common Issues**

1. **Database Connection Errors**
   - Check if XAMPP is running
   - Verify database names and credentials
   - Check MySQL service status

2. **API Connection Errors**
   - Verify API endpoint URLs
   - Check authentication tokens
   - Ensure CORS headers are set

3. **Data Not Syncing**
   - Check database manager status
   - Verify adapter mappings
   - Check for SQL errors in logs

4. **Authentication Issues**
   - Verify admin user exists
   - Check session management
   - Validate API tokens

### **Debug Mode**
Enable debug mode by adding to PHP files:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## 📈 Benefits of This Integration

1. **Unified Management**: Admin can manage both web and mobile users
2. **Real-time Updates**: Changes sync across platforms
3. **Comprehensive View**: Complete business overview
4. **Flexible Architecture**: Works with existing systems
5. **Scalable**: Easy to add new features
6. **Secure**: Proper authentication and data protection

## 🔮 Future Enhancements

1. **Real-time Notifications**: WebSocket integration
2. **Advanced Analytics**: Detailed reporting and insights
3. **Multi-language Support**: Internationalization
4. **Mobile Admin App**: Native admin mobile application
5. **API Rate Limiting**: Enhanced security
6. **Data Backup**: Automated backup systems

This integration provides a robust foundation for managing your glass and aluminum business across both web and mobile platforms, with seamless data synchronization and comprehensive admin features. 