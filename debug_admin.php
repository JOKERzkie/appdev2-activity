<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Debug - School Portal</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 800px;
            width: 100%;
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
        }
        .status-box {
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #667eea;
            background: #f8f9ff;
        }
        .status-box.success {
            border-left-color: #10b981;
            background: #ecfdf5;
        }
        .status-box.error {
            border-left-color: #ef4444;
            background: #fef2f2;
        }
        .status-box h3 {
            margin-bottom: 10px;
            color: #333;
        }
        .status-box p {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
        }
        .code-block {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 5px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            overflow-x: auto;
            margin: 10px 0;
            line-height: 1.5;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        button {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #5568d3;
        }
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        .btn-danger:hover {
            background: #dc2626;
        }
        .btn-success {
            background: #10b981;
            color: white;
        }
        .btn-success:hover {
            background: #059669;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
            font-size: 14px;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        th {
            background: #f3f4f6;
            font-weight: 600;
            color: #333;
        }
        tr:hover {
            background: #f9fafb;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Admin Login Debug Tool</h1>

        <?php
        // Include database connection
        include 'db.php';

        $dbConnected = false;
        $adminExists = false;
        $adminPassword = '';
        $testResult = '';

        try {
            // Test database connection
            $test = $pdo->query("SELECT 1");
            $dbConnected = true;
        } catch (Exception $e) {
            echo "<div class='status-box error'>";
            echo "<h3>Database Connection Error</h3>";
            echo "<p>Cannot connect to database: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "</div>";
        }

        if ($dbConnected) {
            echo "<div class='status-box success'>";
            echo "<h3>Database Connection: OK</h3>";
            echo "<p>Successfully connected to the database.</p>";
            echo "</div>";

            // Check if admin table exists and has data
            try {
                $result = $pdo->query("SELECT * FROM admin WHERE username = 'admin'");
                $admin = $result->fetch(PDO::FETCH_ASSOC);

                if ($admin) {
                    $adminExists = true;
                    echo "<div class='status-box success'>";
                    echo "<h3>Admin Record: EXISTS</h3>";
                    echo "<p><strong>ID:</strong> " . htmlspecialchars($admin['id']) . "</p>";
                    echo "<p><strong>Username:</strong> " . htmlspecialchars($admin['username']) . "</p>";
                    echo "<p><strong>Password Hash:</strong> " . htmlspecialchars(substr($admin['password'], 0, 20)) . "...</p>";
                    echo "</div>";

                    // Test password verification
                    $testPassword = 'admin123';
                    $isValid = password_verify($testPassword, $admin['password']);
                    
                    echo "<div class='status-box " . ($isValid ? 'success' : 'error') . "'>";
                    echo "<h3>Password Verification: " . ($isValid ? 'SUCCESS' : 'FAILED') . "</h3>";
                    echo "<p>Testing password 'admin123' against stored hash...</p>";
                    echo "<p><strong>Result:</strong> " . ($isValid ? 'Password matches!' : 'Password does NOT match!') . "</p>";
                    echo "</div>";

                    if (!$isValid) {
                        echo "<div class='status-box error'>";
                        echo "<h3>Solution Required</h3>";
                        echo "<p>The password hash is incorrect. Click 'Reset Admin Password' button below to fix it.</p>";
                        echo "</div>";
                    }
                } else {
                    echo "<div class='status-box error'>";
                    echo "<h3>Admin Record: NOT FOUND</h3>";
                    echo "<p>No admin account found in database. Click 'Create Admin Account' button below.</p>";
                    echo "</div>";
                }

                // List all tables
                echo "<div class='status-box'>";
                echo "<h3>Database Tables</h3>";
                $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_NUM);
                echo "<p>Found " . count($tables) . " table(s):</p>";
                echo "<ul style='margin-left: 20px;'>";
                foreach ($tables as $table) {
                    echo "<li>" . htmlspecialchars($table[0]) . "</li>";
                }
                echo "</ul>";
                echo "</div>";

            } catch (Exception $e) {
                echo "<div class='status-box error'>";
                echo "<h3>Database Query Error</h3>";
                echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
                echo "</div>";
            }
        }
        ?>

        <div class="action-buttons">
            <form method="POST" style="display: inline; width: 100%;">
                <?php if ($dbConnected): ?>
                    <?php if (!$adminExists): ?>
                        <button type="submit" name="action" value="create" class="btn-success" style="width: 100%; margin-bottom: 10px;">
                            Create Admin Account
                        </button>
                    <?php else: ?>
                        <button type="submit" name="action" value="reset" class="btn-danger" style="width: 100%; margin-bottom: 10px;">
                            Reset Admin Password
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
                <button type="submit" name="action" value="refresh" class="btn-primary" style="width: 100%;">
                    Refresh Debug Info
                </button>
            </form>
        </div>

        <?php
        // Handle actions
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
            $action = $_POST['action'];
            
            if ($action === 'create' || $action === 'reset') {
                try {
                    // Create correct bcrypt hash for 'admin123'
                    $password = 'admin123';
                    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
                    
                    // Check if admin exists
                    $check = $pdo->query("SELECT COUNT(*) as count FROM admin WHERE username = 'admin'")->fetch(PDO::FETCH_ASSOC);
                    
                    if ($check['count'] > 0) {
                        // Update existing
                        $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE username = ?");
                        $stmt->execute([$hash, 'admin']);
                        $message = "Admin password reset successfully!";
                    } else {
                        // Insert new
                        $stmt = $pdo->prepare("INSERT INTO admin (username, password) VALUES (?, ?)");
                        $stmt->execute(['admin', $hash]);
                        $message = "Admin account created successfully!";
                    }
                    
                    echo "<div class='status-box success'>";
                    echo "<h3>Success!</h3>";
                    echo "<p>" . htmlspecialchars($message) . "</p>";
                    echo "<p><strong>Username:</strong> admin</p>";
                    echo "<p><strong>Password:</strong> admin123</p>";
                    echo "<p style='margin-top: 10px; color: #10b981; font-weight: 600;'>You can now log in to the admin panel!</p>";
                    echo "</div>";
                    
                } catch (Exception $e) {
                    echo "<div class='status-box error'>";
                    echo "<h3>Error</h3>";
                    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
                    echo "</div>";
                }
            }
        }
        ?>

        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb; font-size: 12px; color: #999; text-align: center;">
            <p>After fixing the admin account, <a href="admin-login.php" style="color: #667eea;">go back to admin login</a> and try again with:</p>
            <p><strong>Username:</strong> admin | <strong>Password:</strong> admin123</p>
            <p style="margin-top: 15px; color: #ef4444;">For security, delete this file (debug_admin.php) after you're done debugging.</p>
        </div>
    </div>
</body>
</html>
