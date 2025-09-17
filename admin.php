<?php
session_start();
include "config.php";

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

// Handle user management actions with error handling
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    try {
        $action = $_POST['action'];
        $conn->begin_transaction();

        if ($action == 'add_user') {
            $new_username = trim(filter_var($_POST['new_username'], FILTER_SANITIZE_STRING));
            $new_password = password_hash(trim($_POST['new_password']), PASSWORD_DEFAULT);
            $new_role = filter_var($_POST['new_role'], FILTER_SANITIZE_STRING);

            if (empty($new_username) || empty($_POST['new_password']) || empty($new_role)) {
                throw new Exception("All fields (username, password, role) are required.");
            }

            $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $check_stmt->bind_param("s", $new_username);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                throw new Exception("Username already exists.");
            }
            $check_stmt->close();

            $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $new_username, $new_password, $new_role);
            if (!$stmt->execute()) {
                throw new Exception("Failed to add user: " . $conn->error);
            }
            $stmt->close();
            $success = "User added successfully!";
        } elseif ($action == 'update_role') {
            $user_id = (int)$_POST['user_id'];
            $new_role = filter_var($_POST['new_role'], FILTER_SANITIZE_STRING);

            if (empty($new_role)) {
                throw new Exception("Role is required.");
            }

            $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->bind_param("si", $new_role, $user_id);
            if (!$stmt->execute()) {
                throw new Exception("Failed to update role: " . $conn->error);
            }
            $stmt->close();
            $success = "User role updated successfully!";
        } elseif ($action == 'delete_user') {
            $user_id = (int)$_POST['user_id'];

            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            if (!$stmt->execute()) {
                throw new Exception("Failed to delete user: " . $conn->error);
            }
            $stmt->close();
            $success = "User deleted successfully!";
        }

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        $error = $e->getMessage();
    }
}

// Handle product management actions with error handling
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['product_action'])) {
    try {
        $conn->begin_transaction();
        $product_action = $_POST['product_action'];

        if ($product_action == 'add_product') {
            $name = trim(filter_var($_POST['name'], FILTER_SANITIZE_STRING));
            $price = trim(filter_var($_POST['price'], FILTER_SANITIZE_STRING));
            $brand = trim(filter_var($_POST['brand'], FILTER_SANITIZE_STRING));
            $type = filter_var($_POST['type'], FILTER_SANITIZE_STRING);
            $specs_text = trim(filter_var($_POST['specs'], FILTER_SANITIZE_STRING));
            $specs = json_encode(array_filter(array_map('trim', explode("\n", $specs_text))));

            if (empty($name) || empty($price) || empty($brand) || empty($type) || empty($specs_text)) {
                throw new Exception("All product fields (name, price, brand, type, specs) are required.");
            }

            $image = "";
            if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
                $target_dir = "photos/";
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }
                $image_name = time() . "_" . basename($_FILES["image"]["name"]);
                $target_file = $target_dir . $image_name;
                $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

                $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                if (!in_array($imageFileType, $allowed_types) || $_FILES['image']['size'] > 5000000) {
                    throw new Exception("Invalid image format or size (max 5MB, allowed: jpg, png, gif).");
                }

                if (!move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                    throw new Exception("Failed to upload image.");
                }
                $image = $target_file;
            } else {
                throw new Exception("Image upload failed: " . ($_FILES['image']['error'] ?? 'No file uploaded'));
            }

            $stmt = $conn->prepare("INSERT INTO products (name, price, image, specs, brand, type) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssiss", $name, $price, $image, $specs, $brand, $type);
            if (!$stmt->execute()) {
                if (file_exists($image)) unlink($image); // Clean up on failure
                throw new Exception("Failed to add product: " . $conn->error);
            }
            $stmt->close();
            $success = "Product added successfully!";
        } elseif ($product_action == 'edit_product') {
            $product_id = (int)$_POST['product_id'];
            $name = trim(filter_var($_POST['edit_name'], FILTER_SANITIZE_STRING));
            $price = trim(filter_var($_POST['edit_price'], FILTER_SANITIZE_STRING));
            $brand = trim(filter_var($_POST['edit_brand'], FILTER_SANITIZE_STRING));
            $type = filter_var($_POST['edit_type'], FILTER_SANITIZE_STRING);
            $specs_text = trim(filter_var($_POST['edit_specs'], FILTER_SANITIZE_STRING));
            $specs = json_encode(array_filter(array_map('trim', explode("\n", $specs_text))));

            if (empty($name) || empty($price) || empty($brand) || empty($type) || empty($specs_text)) {
                throw new Exception("All product fields are required.");
            }

            $image = filter_var($_POST['edit_image'], FILTER_SANITIZE_STRING);
            if (isset($_FILES['edit_image']) && $_FILES['edit_image']['error'] == UPLOAD_ERR_OK) {
                // Delete old image
                $old_stmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
                $old_stmt->bind_param("i", $product_id);
                $old_stmt->execute();
                $old_result = $old_stmt->get_result();
                if ($old_row = $old_result->fetch_assoc()) {
                    if (file_exists($old_row['image'])) {
                        unlink($old_row['image']);
                    }
                }
                $old_stmt->close();

                // Upload new image
                $target_dir = "photos/";
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }
                $image_name = time() . "_" . basename($_FILES["edit_image"]["name"]);
                $target_file = $target_dir . $image_name;
                $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

                if (!in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif']) || $_FILES['edit_image']['size'] > 5000000) {
                    throw new Exception("Invalid new image format or size.");
                }

                if (!move_uploaded_file($_FILES["edit_image"]["tmp_name"], $target_file)) {
                    throw new Exception("Failed to upload new image.");
                }
                $image = $target_file;
            }

            $stmt = $conn->prepare("UPDATE products SET name = ?, price = ?, image = ?, specs = ?, brand = ?, type = ? WHERE id = ?");
            $stmt->bind_param("sssissi", $name, $price, $image, $specs, $brand, $type, $product_id);
            if (!$stmt->execute()) {
                throw new Exception("Failed to update product: " . $conn->error);
            }
            $stmt->close();
            $success = "Product updated successfully!";
        } elseif ($product_action == 'delete_product') {
            $product_id = (int)$_POST['product_id'];

            $stmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                if (file_exists($row['image'])) {
                    unlink($row['image']);
                }
            }
            $stmt->close();

            $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
            $stmt->bind_param("i", $product_id);
            if (!$stmt->execute()) {
                throw new Exception("Failed to delete product: " . $conn->error);
            }
            $stmt->close();
            $success = "Product deleted successfully!";
        }

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        $error = $e->getMessage();
    }
}

// Fetch users and products with error handling
$users_result = $conn->query("SELECT id, username, role FROM users ORDER BY id");
if (!$users_result) {
    $error = "Failed to fetch users: " . $conn->error;
}

$products_result = $conn->query("SELECT * FROM products ORDER BY type, id");
if (!$products_result) {
    $error = "Failed to fetch products: " . $conn->error;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        h1, h2 {
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #333;
            color: white;
        }
        button {
            padding: 8px 12px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin: 2px;
        }
        button:hover {
            background: #0056b3;
        }
        .delete-btn {
            background: crimson;
        }
        .delete-btn:hover {
            background: darkred;
        }
        .edit-btn {
            background: #28a745;
        }
        .edit-btn:hover {
            background: #1e7e34;
        }
        form {
            margin-bottom: 20px;
        }
        input, select, textarea {
            width: 100%;
            padding: 8px;
            margin: 5px 0;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .tab {
            display: none;
        }
        .tab.active {
            display: block;
        }
        .tab-button {
            background: #6c757d;
            color: white;
            padding: 10px 15px;
            border: none;
            cursor: pointer;
            margin-right: 5px;
            border-radius: 4px;
        }
        .tab-button.active {
            background: #007bff;
        }
        .error {
            color: red;
            margin-bottom: 10px;
        }
        .success {
            color: green;
            margin-bottom: 10px;
        }
        .edit-form {
            display: none;
            background: #f8f9fa;
            padding: 15px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Admin Panel</h1>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?> | <a href="logout.php">Logout</a></p>
        
        <?php if (!empty($error)): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <p class="success"><?php echo htmlspecialchars($success); ?></p>
        <?php endif; ?>
        
        <div class="tabs">
            <button class="tab-button active" onclick="openTab('users')">User Management</button>
            <button class="tab-button" onclick="openTab('products')">Product Management</button>
        </div>
        
        <!-- User Management Tab -->
        <div id="users" class="tab active">
            <h2>User Management</h2>
            
            <!-- Add User Form -->
            <h3>Add New User</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add_user">
                <input type="text" name="new_username" placeholder="Username" required>
                <input type="password" name="new_password" placeholder="Password" required>
                <select name="new_role" required>
                    <option value="">Select Role</option>
                    <option value="user">User</option>
                    <option value="moderator">Moderator</option>
                    <option value="admin">Admin</option>
                </select>
                <button type="submit">Add User</button>
            </form>
            
            <!-- Users Table -->
            <h3>Users List</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($users_result) {
                        $users_result->data_seek(0); // Reset pointer
                        while ($user = $users_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['id']); ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="update_role">
                                    <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user['id']); ?>">
                                    <select name="new_role" onchange="this.form.submit()">
                                        <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>User</option>
                                        <option value="moderator" <?php echo $user['role'] == 'moderator' ? 'selected' : ''; ?>>Moderator</option>
                                        <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                </form>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete user?')">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user['id']); ?>">
                                    <button type="submit" class="delete-btn">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile;
                    } else {
                        echo "<tr><td colspan='4'>No users found or error occurred.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
        
        <!-- Product Management Tab -->
        <div id="products" class="tab">
            <h2>Product Management</h2>
            
            <!-- Add Product Form -->
            <h3>Add New Product</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="product_action" value="add_product">
                <input type="text" name="name" placeholder="Product Name" required>
                <input type="text" name="price" placeholder="Price (e.g., 295000 LKR)" required>
                <input type="file" name="image" accept="image/*" required>
                <input type="text" name="brand" placeholder="Brand" required>
                <select name="type" required>
                    <option value="">Select Type</option>
                    <option value="desktops">Desktops</option>
                    <option value="laptops">Laptops</option>
                    <option value="monitors">Monitors</option>
                    <option value="accessories">Accessories</option>
                    <option value="software">Software</option>
                </select>
                <textarea name="specs" placeholder="Specs (one per line, e.g., Intel Core i7&#10;16GB RAM)" rows="5" required></textarea>
                <button type="submit">Add Product</button>
            </form>
            
            <!-- Edit Product Form (Hidden by default) -->
            <div id="edit-product-form" class="edit-form">
                <h3>Edit Product</h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="product_action" value="edit_product">
                    <input type="hidden" name="product_id" id="edit-product-id">
                    <input type="hidden" name="edit_image" id="edit-current-image" value="">
                    <input type="text" name="edit_name" id="edit-name" placeholder="Product Name" required>
                    <input type="text" name="edit_price" id="edit-price" placeholder="Price" required>
                    <input type="file" name="edit_image" accept="image/*">
                    <input type="text" name="edit_brand" id="edit-brand" placeholder="Brand" required>
                    <select name="edit_type" id="edit-type" required>
                        <option value="">Select Type</option>
                        <option value="desktops">Desktops</option>
                        <option value="laptops">Laptops</option>
                        <option value="monitors">Monitors</option>
                        <option value="accessories">Accessories</option>
                        <option value="software">Software</option>
                    </select>
                    <textarea name="edit_specs" id="edit-specs" rows="5" required></textarea>
                    <button type="submit">Update Product</button>
                    <button type="button" onclick="cancelEdit()">Cancel</button>
                </form>
            </div>
            
            <!-- Products Table -->
            <h3>Products List</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Image</th>
                        <th>Brand</th>
                        <th>Type</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($products_result) {
                        $products_result->data_seek(0); // Reset pointer
                        while ($product = $products_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($product['id']); ?></td>
                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                            <td><?php echo htmlspecialchars($product['price']); ?></td>
                            <td><img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 60px; height: 60px; object-fit: contain;"></td>
                            <td><?php echo htmlspecialchars($product['brand']); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($product['type'])); ?></td>
                            <td>
                                <button class="edit-btn" onclick="editProduct(<?php echo htmlspecialchars(json_encode($product)); ?>)">Edit</button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete product?')">
                                    <input type="hidden" name="product_action" value="delete_product">
                                    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['id']); ?>">
                                    <button type="submit" class="delete-btn">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile;
                    } else {
                        echo "<tr><td colspan='7'>No products found or error occurred.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function openTab(tabName) {
            var tabs = document.getElementsByClassName("tab");
            for (var i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
            }
            document.getElementById(tabName).classList.add("active");
            
            var buttons = document.getElementsByClassName("tab-button");
            for (var i = 0; i < buttons.length; i++) {
                buttons[i].classList.remove("active");
            }
            event.target.classList.add("active");
        }

        function editProduct(product) {
            document.getElementById('edit-product-id').value = product.id;
            document.getElementById('edit-name').value = product.name;
            document.getElementById('edit-price').value = product.price;
            document.getElementById('edit-current-image').value = product.image;
            document.getElementById('edit-brand').value = product.brand;
            document.getElementById('edit-type').value = product.type;
            document.getElementById('edit-specs').value = product.specs.join('\n');
            document.getElementById('edit-product-form').style.display = 'block';
            openTab('products');
        }

        function cancelEdit() {
            document.getElementById('edit-product-form').style.display = 'none';
            document.getElementById('edit-name').value = '';
            document.getElementById('edit-price').value = '';
            document.getElementById('edit-brand').value = '';
            document.getElementById('edit-type').value = '';
            document.getElementById('edit-specs').value = '';
        }
    </script>
</body>
</html>