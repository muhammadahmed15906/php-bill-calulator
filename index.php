<?php
session_start();

// Enable error reporting for development (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize items array in session if not exists
if (!isset($_SESSION['items'])) {
    $_SESSION['items'] = array();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_item':
                $name = trim($_POST['item_name'] ?? '');
                $quantity = floatval($_POST['item_quantity'] ?? 0);
                $price = floatval($_POST['item_price'] ?? 0);
                
                if (!empty($name) && $quantity > 0 && $price >= 0) {
                    $item = array(
                        'id' => uniqid(),
                        'name' => htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
                        'quantity' => $quantity,
                        'price' => $price,
                        'total' => $quantity * $price
                    );
                    $_SESSION['items'][] = $item;
                    $_SESSION['message'] = "Item added successfully!";
                    $_SESSION['message_type'] = "success";
                } else {
                    $_SESSION['message'] = "Please provide valid item details.";
                    $_SESSION['message_type'] = "error";
                }
                break;
                
            case 'remove_item':
                $item_id = $_POST['item_id'] ?? '';
                if (!empty($item_id)) {
                    $initial_count = count($_SESSION['items']);
                    $_SESSION['items'] = array_filter($_SESSION['items'], function($item) use ($item_id) {
                        return $item['id'] !== $item_id;
                    });
                    
                    if (count($_SESSION['items']) < $initial_count) {
                        $_SESSION['message'] = "Item removed successfully!";
                        $_SESSION['message_type'] = "success";
                    }
                }
                $_SESSION['items'] = array_values($_SESSION['items']); // Re-index array
                break;
                
            case 'clear_all':
                if (!empty($_SESSION['items'])) {
                    $_SESSION['items'] = array();
                    $_SESSION['message'] = "All items cleared successfully!";
                    $_SESSION['message_type'] = "success";
                }
                break;
                
            case 'update_quantity':
                $item_id = $_POST['item_id'] ?? '';
                $new_quantity = floatval($_POST['quantity'] ?? 0);
                
                if (!empty($item_id) && $new_quantity > 0) {
                    foreach ($_SESSION['items'] as &$item) {
                        if ($item['id'] === $item_id) {
                            $item['quantity'] = $new_quantity;
                            $item['total'] = $new_quantity * $item['price'];
                            $_SESSION['message'] = "Quantity updated successfully!";
                            $_SESSION['message_type'] = "success";
                            break;
                        }
                    }
                }
                break;
        }
        
        // Redirect to prevent form resubmission
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Get current settings from GET parameters or use defaults
$tax_rate = isset($_GET['tax_rate']) ? floatval($_GET['tax_rate']) : 0;
$discount_amount = isset($_GET['discount_amount']) ? floatval($_GET['discount_amount']) : 0;
$tip_rate = isset($_GET['tip_rate']) ? floatval($_GET['tip_rate']) : 0;

// Validate and constrain values
$tax_rate = max(0, min(100, $tax_rate));
$discount_amount = max(0, $discount_amount);
$tip_rate = max(0, min(100, $tip_rate));

// Calculate totals
$subtotal = 0;
foreach ($_SESSION['items'] as $item) {
    $subtotal += $item['total'];
}

$discounted_subtotal = max(0, $subtotal - $discount_amount);
$tax_amount = $discounted_subtotal * ($tax_rate / 100);
$after_tax = $discounted_subtotal + $tax_amount;
$tip_amount = $after_tax * ($tip_rate / 100);
$final_total = $after_tax + $tip_amount;

// Check for messages to display
$message = $_SESSION['message'] ?? '';
$message_type = $_SESSION['message_type'] ?? '';
unset($_SESSION['message']);
unset($_SESSION['message_type']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP Bill Calculator</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
        }

        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .header p {
            opacity: 0.9;
            font-size: 1.1em;
        }

        .content {
            padding: 30px;
        }

        .section {
            margin-bottom: 30px;
        }

        .section h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 1.5em;
            border-bottom: 2px solid #4facfe;
            padding-bottom: 10px;
            display: flex;
            align-items: center;
        }

        .section h2 i {
            margin-right: 10px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 15px;
            align-items: end;
            margin-bottom: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 12px;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }

        .form-grid:hover {
            border-color: #4facfe;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 172, 254, 0.2);
        }

        .input-group {
            display: flex;
            flex-direction: column;
        }

        .input-group label {
            font-weight: 600;
            color: #555;
            margin-bottom: 8px;
            font-size: 0.9em;
        }

        .input-group input, .input-group select {
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 1em;
            transition: all 0.3s ease;
        }

        .input-group input:focus, .input-group select:focus {
            outline: none;
            border-color: #4facfe;
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 172, 254, 0.4);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ff6b6b 0%, #ff8e8e 100%);
            color: white;
            padding: 8px 12px;
            font-size: 0.9em;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.4);
        }

        .btn-warning {
            background: linear-gradient(135deg, #feca57 0%, #ff9ff3 100%);
            color: white;
            margin-left: 10px;
        }

        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(254, 202, 87, 0.4);
        }

        .btn-info {
            background: linear-gradient(135deg, #00d2ff 0%, #3a7bd5 100%);
            color: white;
            padding: 8px 12px;
            font-size: 0.9em;
        }

        .btn-info:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 210, 255, 0.4);
        }

        .settings-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 12px;
        }

        .settings-form .input-group input {
            background: white;
        }

        .bill-summary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-top: 30px;
        }

        .bill-summary h2 {
            color: white;
            border-bottom: 2px solid rgba(255, 255, 255, 0.3);
            margin-bottom: 20px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .summary-row:last-child {
            border-bottom: none;
            font-size: 1.3em;
            font-weight: bold;
            margin-top: 15px;
            padding-top: 20px;
            border-top: 2px solid rgba(255, 255, 255, 0.3);
        }

        .items-list {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: all 0.3s ease;
        }

        .item-row:hover {
            background: #f8f9fa;
        }

        .item-row:last-child {
            border-bottom: none;
        }

        .item-info {
            flex: 1;
        }

        .item-name {
            font-weight: 600;
            color: #333;
        }

        .item-details {
            color: #666;
            font-size: 0.9em;
            margin-top: 5px;
        }

        .item-total {
            font-weight: bold;
            color: #4facfe;
            font-size: 1.1em;
            margin-right: 15px;
        }

        .item-actions {
            display: flex;
            gap: 10px;
        }

        .quantity-form {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .quantity-input {
            width: 70px;
            padding: 6px;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-align: center;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .empty-state .icon {
            font-size: 3em;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            border-left: 4px solid;
            display: flex;
            align-items: center;
        }

        .alert i {
            margin-right: 10px;
            font-size: 1.2em;
        }

        .alert-success {
            background: #d4edda;
            border-color: #28a745;
            color: #155724;
        }

        .alert-error {
            background: #f8d7da;
            border-color: #dc3545;
            color: #721c24;
        }

        .alert-info {
            background: #cce7ff;
            border-color: #007bff;
            color: #004085;
        }

        .print-btn {
            margin-top: 20px;
            display: inline-block;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .settings-form {
                grid-template-columns: 1fr;
            }
            
            .container {
                margin: 10px;
            }
            
            .content {
                padding: 20px;
            }
            
            .item-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .item-total {
                margin-right: 0;
            }
            
            .item-actions {
                width: 100%;
                justify-content: space-between;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-warning {
                margin-left: 0;
                margin-top: 10px;
            }
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .container {
                box-shadow: none;
                border-radius: 0;
                max-width: 100%;
            }
            
            .header {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            
            .bill-summary {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            
            .btn, .quantity-form, .item-actions form:last-child {
                display: none !important;
            }
            
            .content {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-calculator"></i> PHP Bill Calculator</h1>
            <p>Server-side bill calculation with PHP sessions - add items, set rates, and get instant totals</p>
        </div>

        <div class="content">
            <!-- Display Messages -->
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Add Item Form -->
            <div class="section">
                <h2><i class="fas fa-plus-circle"></i> Add New Item</h2>
                <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                    <input type="hidden" name="action" value="add_item">
                    <div class="form-grid">
                        <div class="input-group">
                            <label for="item_name">Item Name *</label>
                            <input type="text" id="item_name" name="item_name" placeholder="Enter item name" required>
                        </div>
                        <div class="input-group">
                            <label for="item_quantity">Quantity *</label>
                            <input type="number" id="item_quantity" name="item_quantity" placeholder="1" value="1" min="0.01" step="0.01" required>
                        </div>
                        <div class="input-group">
                            <label for="item_price">Price ($) *</label>
                            <input type="number" id="item_price" name="item_price" placeholder="0.00" step="0.01" min="0" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Add Item</button>
                    </div>
                </form>
            </div>

            <!-- Bill Settings -->
            <div class="section">
                <h2><i class="fas fa-cog"></i> Bill Settings</h2>
                <form method="GET" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                    <div class="settings-form">
                        <div class="input-group">
                            <label for="tax_rate">Tax Rate (%)</label>
                            <input type="number" id="tax_rate" name="tax_rate" placeholder="0" step="0.01" min="0" max="100" 
                                   value="<?php echo htmlspecialchars($tax_rate); ?>">
                        </div>
                        <div class="input-group">
                            <label for="discount_amount">Discount ($)</label>
                            <input type="number" id="discount_amount" name="discount_amount" placeholder="0.00" step="0.01" min="0" 
                                   value="<?php echo htmlspecialchars($discount_amount); ?>">
                        </div>
                        <div class="input-group">
                            <label for="tip_rate">Tip Rate (%)</label>
                            <input type="number" id="tip_rate" name="tip_rate" placeholder="0" step="0.01" min="0" max="100" 
                                   value="<?php echo htmlspecialchars($tip_rate); ?>">
                        </div>
                        <div class="input-group">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-primary">Update Settings</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Items List -->
            <div class="section">
                <h2><i class="fas fa-receipt"></i> Items Added (<?php echo count($_SESSION['items']); ?>)</h2>
                
                <?php if (empty($_SESSION['items'])): ?>
                    <div class="items-list">
                        <div class="empty-state">
                            <div class="icon">🛒</div>
                            <p>No items added yet. Start by adding your first item above!</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="action-buttons">
                        <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                            <input type="hidden" name="action" value="clear_all">
                            <button type="submit" class="btn btn-warning" onclick="return confirm('Clear all items?')">
                                <i class="fas fa-trash"></i> Clear All Items
                            </button>
                        </form>
                        <button onclick="window.print()" class="btn btn-primary">
                            <i class="fas fa-print"></i> Print Bill
                        </button>
                    </div>
                    
                    <div class="items-list">
                        <?php foreach ($_SESSION['items'] as $item): ?>
                            <div class="item-row">
                                <div class="item-info">
                                    <div class="item-name"><?php echo $item['name']; ?></div>
                                    <div class="item-details">
                                        <?php echo number_format($item['quantity'], 2); ?> × $<?php echo number_format($item['price'], 2); ?>
                                    </div>
                                </div>
                                <div class="item-total">$<?php echo number_format($item['total'], 2); ?></div>
                                <div class="item-actions">
                                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="quantity-form">
                                        <input type="hidden" name="action" value="update_quantity">
                                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                        <input type="number" name="quantity" class="quantity-input" 
                                               value="<?php echo $item['quantity']; ?>" min="0.01" step="0.01" required>
                                        <button type="submit" class="btn btn-info" title="Update Quantity">
                                            <i class="fas fa-sync-alt"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                        <input type="hidden" name="action" value="remove_item">
                                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" class="btn btn-danger" onclick="return confirm('Remove this item?')" title="Remove Item">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Bill Summary -->
            <?php if (!empty($_SESSION['items'])): ?>
                <div class="bill-summary">
                    <h2><i class="fas fa-file-invoice-dollar"></i> Bill Summary</h2>
                    <div class="summary-row">
                        <span>Subtotal (<?php echo count($_SESSION['items']); ?> items)</span>
                        <span>$<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    
                    <?php if ($discount_amount > 0): ?>
                        <div class="summary-row">
                            <span>Discount</span>
                            <span>-$<?php echo number_format($discount_amount, 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>After Discount</span>
                            <span>$<?php echo number_format($discounted_subtotal, 2); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($tax_rate > 0): ?>
                        <div class="summary-row">
                            <span>Tax (<?php echo number_format($tax_rate, 2); ?>%)</span>
                            <span>$<?php echo number_format($tax_amount, 2); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($tip_rate > 0): ?>
                        <div class="summary-row">
                            <span>Tip (<?php echo number_format($tip_rate, 2); ?>%)</span>
                            <span>$<?php echo number_format($tip_amount, 2); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="summary-row">
                        <span>Total Amount</span>
                        <span>$<?php echo number_format($final_total, 2); ?></span>
                    </div>
                </div>
                
                <div class="print-btn">
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="fas fa-print"></i> Print Bill
                    </button>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Tip:</strong> Add some items above to see your bill summary and total calculations.
                </div>
            <?php endif; ?>

            <!-- PHP Info Section -->
            <div class="section">
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <strong>PHP Features:</strong> 
                    Server-side processing • Session storage • Form validation • Auto-calculations • Secure data handling
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-focus on item name input
        document.getElementById('item_name').focus();
        
        // Clear form after successful submission
        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_item'): ?>
        // Form was submitted successfully, focus back to item name
        setTimeout(function() {
            document.getElementById('item_name').focus();
        }, 100);
        <?php endif; ?>
        
        // Add confirmation for clear all action
        document.querySelector('form[action*="clear_all"]').addEventListener('submit', function(e) {
            if (!confirm('Are you sure you want to clear all items? This cannot be undone.')) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>