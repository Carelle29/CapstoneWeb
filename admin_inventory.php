<?php
session_start();

// Check if user is logged in and is admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin"){
    header("location: login.php");
    exit;
}

require_once "connection.php";

$success_message = $error_message = "";

// Handle inventory actions
if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST["delete_item"])){
        $item_id = (int)$_POST["item_id"];
        
        try {
            // Check if item is used in any orders
            $sql = "SELECT COUNT(*) FROM order_items WHERE inventory_id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $item_id]);
            $used_in_orders = $stmt->fetchColumn() > 0;
            
            if($used_in_orders) {
                $error_message = "Cannot delete item as it is used in orders. Consider marking it as inactive instead.";
            } else {
                // Delete stock adjustments first
                $sql = "DELETE FROM stock_adjustments WHERE inventory_id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':id' => $item_id]);
                
                // Then delete the inventory item
                $sql = "DELETE FROM inventory WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                if($stmt->execute([':id' => $item_id])){
                    $success_message = "Item deleted successfully!";
                }
            }
        } catch(Exception $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
    
    if(isset($_POST["add_item"])){
        $item_name = trim($_POST["item_name"]);
        $description = trim($_POST["description"]);
        $quantity = (int)$_POST["quantity"];
        $size = trim($_POST["size"]);
        $price = (float)$_POST["price"];
        $category = trim($_POST["category"]);
        
        try {
            $sql = "INSERT INTO inventory (item_name, description, quantity, size, price, category) 
                    VALUES (:item_name, :description, :quantity, :size, :price, :category)";
            $stmt = $pdo->prepare($sql);
            if($stmt->execute([
                ':item_name' => $item_name,
                ':description' => $description,
                ':quantity' => $quantity,
                ':size' => $size,
                ':price' => $price,
                ':category' => $category
            ])){
                $success_message = "Item added successfully!";
            }
        } catch(Exception $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
    
    if(isset($_POST["update_item"])){
        $item_id = (int)$_POST["item_id"];
        $item_name = trim($_POST["item_name"]);
        $description = trim($_POST["description"]);
        $size = trim($_POST["size"]);
        $price = (float)$_POST["price"];
        $category = trim($_POST["category"]);
        
        try {
            $sql = "UPDATE inventory 
                    SET item_name = :item_name,
                        description = :description,
                        size = :size,
                        price = :price,
                        category = :category
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            if($stmt->execute([
                ':item_name' => $item_name,
                ':description' => $description,
                ':size' => $size,
                ':price' => $price,
                ':category' => $category,
                ':id' => $item_id
            ])){
                $success_message = "Item updated successfully!";
            }
        } catch(Exception $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
    
    if(isset($_POST["adjust_stock"])){
        $inventory_id = (int)$_POST["inventory_id"];
        $adjustment_type = $_POST["adjustment_type"];
        $quantity = (int)$_POST["quantity"];
        $reason = trim($_POST["reason"]);
        
        try {
            $pdo->beginTransaction();
            
            // Update inventory quantity
            $sql = "UPDATE inventory 
                    SET quantity = quantity " . ($adjustment_type == 'addition' ? '+' : '-') . " :quantity
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':quantity' => $quantity,
                ':id' => $inventory_id
            ]);
            
            // Record adjustment
            $sql = "INSERT INTO stock_adjustments (inventory_id, adjustment_type, quantity, reason, adjusted_by)
                    VALUES (:inventory_id, :adjustment_type, :quantity, :reason, :adjusted_by)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':inventory_id' => $inventory_id,
                ':adjustment_type' => $adjustment_type,
                ':quantity' => $quantity,
                ':reason' => $reason,
                ':adjusted_by' => $_SESSION["id"]
            ]);
            
            $pdo->commit();
            $success_message = "Stock adjusted successfully!";
        } catch(Exception $e) {
            $pdo->rollBack();
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Pagination settings
$items_per_page = isset($_GET['per_page']) && in_array($_GET['per_page'], [5, 10, 25, 50]) ? intval($_GET['per_page']) : 10;
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';

// Build WHERE clause for search and filter
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(item_name LIKE :search OR description LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if (!empty($category_filter)) {
    $where_conditions[] = "category = :category";
    $params[':category'] = $category_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count for pagination
$count_sql = "SELECT COUNT(*) FROM inventory $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_items = $count_stmt->fetchColumn();
$total_pages = ceil($total_items / $items_per_page);

// Get inventory items with pagination
$sql = "SELECT * FROM inventory $where_clause ORDER BY item_name LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);

// Bind search/filter parameters
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

// Bind pagination parameters
$stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$inventory_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique categories for filter dropdown
$categories_sql = "SELECT DISTINCT category FROM inventory WHERE category IS NOT NULL ORDER BY category";
$categories_stmt = $pdo->prepare($categories_sql);
$categories_stmt->execute();
$categories = $categories_stmt->fetchAll(PDO::FETCH_COLUMN);

// Get recent stock adjustments
$sql = "SELECT sa.*, i.item_name, u.full_name as adjusted_by_name
        FROM stock_adjustments sa
        JOIN inventory i ON sa.inventory_id = i.id
        JOIN users u ON sa.adjusted_by = u.id
        ORDER BY sa.created_at DESC
        LIMIT 10";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$recent_adjustments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - ClearTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'components/admin_navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-3">
                <?php include 'components/admin_sidebar.php'; ?>
            </div>
            
            <div class="col-md-9">
                <?php if(!empty($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if(!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card mb-4">
                    <div class="card-header">
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <h5 class="mb-0">Inventory Management</h5>
                                <small class="text-muted">
                                    Showing <?php echo min($offset + 1, $total_items); ?>-<?php echo min($offset + $items_per_page, $total_items); ?> 
                                    of <?php echo $total_items; ?> items
                                    <?php if(!empty($search) || !empty($category_filter)): ?>
                                        <span class="badge bg-light text-dark ms-1">
                                            <i class="bi bi-funnel"></i> Filtered
                                        </span>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <div class="col-md-5">
                                <!-- Search and Filter Form -->
                                <form method="GET" class="d-flex gap-2">
                                    <input type="hidden" name="page" value="1">
                                    <div class="input-group input-group-sm">
                                        <input type="text" class="form-control" name="search" 
                                               placeholder="Search items..." value="<?php echo htmlspecialchars($search); ?>">
                                        <select class="form-select" name="category" style="max-width: 150px;">
                                            <option value="">All Categories</option>
                                            <?php foreach($categories as $cat): ?>
                                                <option value="<?php echo htmlspecialchars($cat); ?>" 
                                                        <?php echo $category_filter === $cat ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($cat); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-outline-secondary">
                                            <i class="bi bi-search"></i>
                                        </button>
                                        <?php if(!empty($search) || !empty($category_filter)): ?>
                                            <a href="admin_inventory.php" class="btn btn-outline-secondary">
                                                <i class="bi bi-x"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                            <div class="col-md-3 text-end">
                                <div class="d-flex align-items-center gap-2 justify-content-end">
                                    <small class="text-muted">Show:</small>
                                    <select class="form-select form-select-sm" style="width: auto;" onchange="changeItemsPerPage(this.value)">
                                        <option value="5" <?php echo $items_per_page == 5 ? 'selected' : ''; ?>>5</option>
                                        <option value="10" <?php echo $items_per_page == 10 ? 'selected' : ''; ?>>10</option>
                                        <option value="25" <?php echo $items_per_page == 25 ? 'selected' : ''; ?>>25</option>
                                        <option value="50" <?php echo $items_per_page == 50 ? 'selected' : ''; ?>>50</option>
                                    </select>
                                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addItemModal">
                                        <i class="bi bi-plus"></i> Add New Item
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Item Name</th>
                                        <th>Description</th>
                                        <th>Quantity</th>
                                        <th>Size</th>
                                        <th>Price</th>
                                        <th>Category</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($inventory_items)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-4">
                                                <div class="text-muted">
                                                    <?php if(!empty($search) || !empty($category_filter)): ?>
                                                        <i class="bi bi-search" style="font-size: 3rem;"></i>
                                                        <h5 class="mt-3">No items found</h5>
                                                        <p>No inventory items match your search criteria.</p>
                                                        <a href="admin_inventory.php" class="btn btn-outline-primary">
                                                            <i class="bi bi-arrow-left"></i> View All Items
                                                        </a>
                                                    <?php else: ?>
                                                        <i class="bi bi-box" style="font-size: 3rem;"></i>
                                                        <h5 class="mt-3">No inventory items</h5>
                                                        <p>Start by adding your first inventory item.</p>
                                                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                                                            <i class="bi bi-plus"></i> Add First Item
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach($inventory_items as $item): ?>
                                            <tr class="<?php echo $item['quantity'] <= 10 ? 'table-warning' : ''; ?>">
                                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                                <td><?php echo htmlspecialchars($item['description']); ?></td>
                                                <td>
                                                    <?php echo $item['quantity']; ?>
                                                    <?php if($item['quantity'] <= 10): ?>
                                                        <span class="badge bg-warning">Low Stock</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($item['size']); ?></td>
                                                <td>₱<?php echo number_format($item['price'], 2); ?></td>
                                                <td><?php echo htmlspecialchars($item['category']); ?></td>
                                                <td>
                                                    <div class="d-flex gap-2">
                                                        <button type="button" class="btn btn-sm btn-primary d-inline-flex align-items-center justify-content-center" 
                                                                style="width: 32px; height: 32px;"
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#editItemModal"
                                                                data-item-id="<?php echo $item['id']; ?>"
                                                                data-item-name="<?php echo htmlspecialchars($item['item_name']); ?>"
                                                                data-description="<?php echo htmlspecialchars($item['description']); ?>"
                                                                data-size="<?php echo htmlspecialchars($item['size']); ?>"
                                                                data-price="<?php echo $item['price']; ?>"
                                                                data-category="<?php echo htmlspecialchars($item['category']); ?>"
                                                                title="Edit/Adjust Item">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger d-inline-flex align-items-center justify-content-center"
                                                                style="width: 32px; height: 32px;"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#deleteItemModal"
                                                                data-item-id="<?php echo $item['id']; ?>"
                                                                data-item-name="<?php echo htmlspecialchars($item['item_name']); ?>"
                                                                title="Delete Item">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if($total_pages > 1): ?>
                            <div class="card-footer">
                                <nav aria-label="Inventory pagination">
                                    <ul class="pagination pagination-sm justify-content-between align-items-center mb-0">
                                        <li class="page-item">
                                            <span class="text-muted small">
                                                Showing <?php echo min($offset + 1, $total_items); ?>-<?php echo min($offset + $items_per_page, $total_items); ?> 
                                                of <?php echo $total_items; ?> items
                                            </span>
                                        </li>
                                        <li>
                                            <ul class="pagination pagination-sm mb-0">
                                                <!-- Previous Page -->
                                                <li class="page-item <?php echo $current_page <= 1 ? 'disabled' : ''; ?>">
                                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => max(1, $current_page - 1)])); ?>">
                                                        <i class="bi bi-chevron-left"></i>
                                                    </a>
                                                </li>
                                                
                                                <!-- Page Numbers -->
                                                <?php
                                                // Calculate page range to show
                                                $start_page = max(1, $current_page - 2);
                                                $end_page = min($total_pages, $current_page + 2);
                                                
                                                // Show first page if not in range
                                                if($start_page > 1) {
                                                    echo '<li class="page-item"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ['page' => 1])) . '">1</a></li>';
                                                    if($start_page > 2) {
                                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                                    }
                                                }
                                                
                                                // Show page numbers in range
                                                for($i = $start_page; $i <= $end_page; $i++):
                                                ?>
                                                    <li class="page-item <?php echo $i == $current_page ? 'active' : ''; ?>">
                                                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                                            <?php echo $i; ?>
                                                        </a>
                                                    </li>
                                                <?php endfor; ?>
                                                
                                                <?php
                                                // Show last page if not in range
                                                if($end_page < $total_pages) {
                                                    if($end_page < $total_pages - 1) {
                                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                                    }
                                                    echo '<li class="page-item"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ['page' => $total_pages])) . '">' . $total_pages . '</a></li>';
                                                }
                                                ?>
                                                
                                                <!-- Next Page -->
                                                <li class="page-item <?php echo $current_page >= $total_pages ? 'disabled' : ''; ?>">
                                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => min($total_pages, $current_page + 1)])); ?>">
                                                        <i class="bi bi-chevron-right"></i>
                                                    </a>
                                                </li>
                                            </ul>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Adjustments -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Stock Adjustments</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Item</th>
                                        <th>Type</th>
                                        <th>Quantity</th>
                                        <th>Reason</th>
                                        <th>Adjusted By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($recent_adjustments as $adjustment): ?>
                                        <tr>
                                            <td><?php echo date('M j, Y g:i A', strtotime($adjustment['created_at'])); ?></td>
                                            <td><?php echo htmlspecialchars($adjustment['item_name']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $adjustment['adjustment_type'] == 'addition' ? 'success' : 'danger'; ?>">
                                                    <?php echo ucfirst($adjustment['adjustment_type']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo $adjustment['quantity']; ?></td>
                                            <td><?php echo htmlspecialchars($adjustment['reason']); ?></td>
                                            <td><?php echo htmlspecialchars($adjustment['adjusted_by_name']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Item Modal -->
    <div class="modal fade" id="addItemModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="add_item" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label">Item Name</label>
                            <input type="text" name="item_name" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Initial Quantity</label>
                            <input type="number" name="quantity" class="form-control" value="0" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Size</label>
                            <input type="text" name="size" class="form-control" value="Standard" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Price</label>
                            <input type="number" name="price" class="form-control" step="0.01" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <select name="category" class="form-control" required>
                                <option value="">Select Category</option>
                                <option value="Windows">Windows</option>
                                <option value="Doors">Doors</option>
                                <option value="Aluminum Partitions">Aluminum Partitions</option>
                                <option value="Glass Railings">Glass Railings</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Item Modal -->
    <div class="modal fade" id="editItemModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <ul class="nav nav-tabs mb-3" id="editTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="details-tab" data-bs-toggle="tab" 
                                    data-bs-target="#details" type="button" role="tab">
                                Item Details
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="stock-tab" data-bs-toggle="tab" 
                                    data-bs-target="#stock" type="button" role="tab">
                                Adjust Stock
                            </button>
                        </li>
                    </ul>
                    
                    <div class="tab-content" id="editTabsContent">
                        <!-- Item Details Tab -->
                        <div class="tab-pane fade show active" id="details" role="tabpanel">
                            <form method="post" id="editItemForm">
                                <input type="hidden" name="update_item" value="1">
                                <input type="hidden" name="item_id" id="edit_item_id">
                                
                                <div class="mb-3">
                                    <label class="form-label">Item Name</label>
                                    <input type="text" name="item_name" id="edit_item_name" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Size</label>
                                    <input type="text" name="size" id="edit_size" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Price</label>
                                    <input type="number" name="price" id="edit_price" class="form-control" step="0.01" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Category</label>
                                    <select name="category" id="edit_category" class="form-control" required>
                                        <option value="">Select Category</option>
                                        <option value="Windows">Windows</option>
                                        <option value="Doors">Doors</option>
                                        <option value="Aluminum Partitions">Aluminum Partitions</option>
                                        <option value="Glass Railings">Glass Railings</option>
                                    </select>
                                </div>

                                <div class="text-end">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Update Item</button>
                                </div>
                            </form>
                        </div>

                        <!-- Stock Adjustment Tab -->
                        <div class="tab-pane fade" id="stock" role="tabpanel">
                            <form method="post" id="adjustStockForm">
                                <input type="hidden" name="adjust_stock" value="1">
                                <input type="hidden" name="inventory_id" id="adjust_inventory_id">
                                
                                <div class="mb-3">
                                    <label class="form-label">Item Name</label>
                                    <input type="text" id="adjust_item_name" class="form-control" readonly>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Adjustment Type</label>
                                    <select name="adjustment_type" class="form-select" required>
                                        <option value="addition">Addition</option>
                                        <option value="deduction">Deduction</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Quantity</label>
                                    <input type="number" name="quantity" class="form-control" min="1" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Reason</label>
                                    <textarea name="reason" class="form-control" rows="3" required></textarea>
                                </div>

                                <div class="text-end">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-success">Adjust Stock</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Item Modal -->
    <div class="modal fade" id="deleteItemModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete <strong id="delete_item_name"></strong>?</p>
                    <p class="text-danger">This action cannot be undone.</p>
                </div>
                <form method="post">
                    <input type="hidden" name="delete_item" value="1">
                    <input type="hidden" name="item_id" id="delete_item_id">
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Edit Item Modal
        document.getElementById('editItemModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const itemId = button.getAttribute('data-item-id');
            const itemName = button.getAttribute('data-item-name');
            const description = button.getAttribute('data-description');
            const size = button.getAttribute('data-size');
            const price = button.getAttribute('data-price');
            const category = button.getAttribute('data-category');
            
            // Set values for both forms
            document.getElementById('edit_item_id').value = itemId;
            document.getElementById('edit_item_name').value = itemName;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_size').value = size;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_category').value = category;

            document.getElementById('adjust_inventory_id').value = itemId;
            document.getElementById('adjust_item_name').value = itemName;
        });

        // Delete Item Modal
        document.getElementById('deleteItemModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const itemId = button.getAttribute('data-item-id');
            const itemName = button.getAttribute('data-item-name');
            
            document.getElementById('delete_item_id').value = itemId;
            document.getElementById('delete_item_name').textContent = itemName;
        });

        // Change items per page
        function changeItemsPerPage(perPage) {
            const url = new URL(window.location);
            url.searchParams.set('per_page', perPage);
            url.searchParams.set('page', '1'); // Reset to first page
            window.location.href = url.toString();
        }
    </script>
</body>
</html> 