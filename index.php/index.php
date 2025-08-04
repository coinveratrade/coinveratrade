<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ========================
// DATABASE CONFIGURATION
// ========================
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'coinveratrade_db';

// Establish database connection
try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }
    
    // Ensure balance column exists (one-time check)
    $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS balance DECIMAL(10,2) DEFAULT 5.00");
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// ========================
// USER AUTHENTICATION
// ========================
$error = '';
$success = '';

// Handle User Registration
if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters!";
    } else {
        // Check if user exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $error = "Email already registered!";
        } else {
            // Hash password and insert new user with $5 bonus
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, balance) VALUES (?, ?, ?, 5.00)");
            $stmt->bind_param("sss", $username, $email, $hashed_password);
            
            if ($stmt->execute()) {
                $_SESSION['user'] = [
                    'id' => $stmt->insert_id,
                    'username' => $username,
                    'email' => $email,
                    'balance' => 5.00  // Set initial balance
                ];
                $success = "Registration successful! Welcome, $username! ($5 bonus added)";
                header("Refresh: 2; url=index.php");
            } else {
                $error = "Registration failed: " . $conn->error;
            }
        }
    }
}

// Handle User Login
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Updated to include balance
    $stmt = $conn->prepare("SELECT id, username, email, password, COALESCE(balance, 5.00) AS balance FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'balance' => $user['balance']  // Store balance
            ];
            $success = "Login successful! Welcome back, {$user['username']}!";
            header("Refresh: 2; url=index.php");
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "Email not found!";
    }
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    $success = "You have been logged out successfully.";
    header("Refresh: 2; url=index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CoinveraTrade - Crypto Trading Platform</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6c5ce7;
            --primary-dark: #5649c0;
            --secondary: #00cec9;
            --dark: #2d3436;
            --light: #f5f6fa;
            --danger: #d63031;
            --success: #00b894;
            --warning: #fdcb6e;
            --gray: #636e72;
            --light-gray: #dfe6e9;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light);
            color: var(--dark);
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header Styles */
        .header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 30px 0;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiPjxkZWZzPjxwYXR0ZXJuIGlkPSJwYXR0ZXJuIiB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHBhdHRlcm5Vbml0cz0idXNlclNwYWNlT25Vc2UiIHBhdHRlcm5UcmFuc2Zvcm09InJvdGF0ZSg0NSkiPjxyZWN0IHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgZmlsbD0icmdiYSgyNTUsMjU1LDI1NSwwLjA1KSIvPjwvcGF0dGVybj48L2RlZnM+PHJlY3Qgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIgZmlsbD0idXJsKCNwYXR0ZXJuKSIvPjwvc3ZnPg==');
            opacity: 0.3;
        }
        
        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            position: relative;
        }
        
        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
            position: relative;
        }
        
        /* Form Container */
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            margin: 40px auto;
            max-width: 500px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .form-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.12);
        }
        
        .form-container h2 {
            text-align: center;
            margin-bottom: 25px;
            color: var(--primary);
            font-size: 1.8rem;
        }
        
        /* Form Elements */
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--gray);
            font-size: 0.95rem;
        }
        
        .form-group input {
            width: 100%;
            padding: 14px 15px;
            border: 2px solid var(--light-gray);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }
        
        .form-group input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(108, 92, 231, 0.2);
        }
        
        .form-group .input-icon {
            position: absolute;
            right: 15px;
            top: 40px;
            color: var(--gray);
        }
        
        /* Buttons */
        .btn {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            padding: 14px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
            letter-spacing: 0.5px;
        }
        
        .btn:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(108, 92, 231, 0.3);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }
        
        /* Messages */
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .message i {
            margin-right: 10px;
            font-size: 1.2rem;
        }
        
        .error {
            background-color: rgba(214, 48, 49, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }
        
        .success {
            background-color: rgba(0, 184, 148, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }
        
        /* Dashboard Styles */
        .dashboard {
            background: white;
            padding: 30px;
            border-radius: 12px;
            margin: 40px auto;
            max-width: 1000px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }
        
        .nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .welcome {
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .welcome strong {
            color: var(--primary);
        }
        
        .tabs {
            display: flex;
            margin-bottom: 30px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .tab {
            padding: 12px 25px;
            cursor: pointer;
            font-weight: 500;
            color: var(--gray);
            position: relative;
            transition: all 0.3s ease;
        }
        
        .tab:hover {
            color: var(--primary);
        }
        
        .tab.active {
            color: var(--primary);
            font-weight: 600;
        }
        
        .tab.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--primary);
            border-radius: 3px 3px 0 0;
        }
        
        /* Portfolio Grid */
        .portfolio {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .portfolio-item {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid var(--light-gray);
        }
        
        .portfolio-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
            border-color: var(--primary);
        }
        
        .portfolio-item h3 {
            font-size: 1.1rem;
            margin-bottom: 10px;
            color: var(--primary);
        }
        
        .portfolio-item p {
            font-size: 0.9rem;
            color: var(--gray);
            margin-bottom: 5px;
        }
        
        .portfolio-item .value {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark);
            margin-top: 10px;
        }
        
        /* Form Toggle */
        .form-toggle {
            text-align: center;
            margin-top: 25px;
            font-size: 0.95rem;
            color: var(--gray);
        }
        
        .form-toggle a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            margin-left: 5px;
        }
        
        .form-toggle a:hover {
            text-decoration: underline;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .header h1 {
                font-size: 2rem;
            }
            
            .header p {
                font-size: 1rem;
            }
            
            .form-container {
                padding: 25px 20px;
                margin: 30px auto;
            }
            
            .portfolio {
                grid-template-columns: 1fr;
            }
            
            .nav {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .welcome {
                margin-bottom: 15px;
            }
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease forwards;
        }
        
        /* Additional UI Elements */
        .crypto-chart {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-top: 30px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        
        .chart-placeholder {
            height: 300px;
            background: var(--light);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray);
            font-weight: 500;
        }
        
        .balance-card {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 8px 20px rgba(108, 92, 231, 0.3);
        }
        
        .balance-title {
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 10px;
        }
        
        .balance-amount {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        .balance-details {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        /* WhatsApp Floating Button */
        .whatsapp-float {
            position: fixed;
            width: 60px;
            height: 60px;
            bottom: 40px;
            right: 40px;
            background-color: #25d366;
            color: #FFF;
            border-radius: 50px;
            text-align: center;
            font-size: 30px;
            box-shadow: 2px 2px 3px #999;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }
        
        .whatsapp-float:hover {
            background-color: #128C7E;
            transform: scale(1.1);
            box-shadow: 2px 2px 10px #999;
        }
        
        .whatsapp-float i {
            margin-top: 5px;
        }
        
        @media (max-width: 768px) {
            .whatsapp-float {
                width: 50px;
                height: 50px;
                bottom: 20px;
                right: 20px;
                font-size: 25px;
            }
        }
    </style>
</head>
<body>
    <!-- WhatsApp Floating Button -->
    <a href="https://wa.me/18043505375" class="whatsapp-float" target="_blank">
        <i class="fab fa-whatsapp"></i>
    </a>

    <div class="header">
        <div class="container">
            <h1><i class="fas fa-coins"></i> CoinveraTrade</h1>
            <p>Your Secure Cryptocurrency Trading Platform</p>
        </div>
    </div>

    <div class="container">
        <?php if (isset($_SESSION['user'])): ?>
            <!-- DASHBOARD (Logged In) -->
            <div class="dashboard fade-in">
                <div class="nav">
                    <div class="welcome">
                        <i class="fas fa-user-circle"></i> Welcome back, <strong><?php echo htmlspecialchars($_SESSION['user']['username']); ?></strong>!
                    </div>
                    <a href="?logout=1" class="btn btn-outline" style="width: auto; padding: 10px 20px;">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
                
                <div class="balance-card">
                    <div class="balance-title">Total Portfolio Value</div>
                    <div class="balance-amount">$<?php echo number_format($_SESSION['user']['balance'] ?? 5.00, 2); ?></div>
                    <div class="balance-details">
                        <span>24h Change: <span style="color: var(--success)">+0.00%</span></span>
                        <span>Available: $<?php echo number_format($_SESSION['user']['balance'] ?? 5.00, 2); ?></span>
                    </div>
                </div>
                
                <div class="tabs">
                    <div class="tab active"><i class="fas fa-wallet"></i> Portfolio</div>
                    <div class="tab"><i class="fas fa-exchange-alt"></i> Trade</div>
                    <div class="tab"><i class="fas fa-history"></i> History</div>
                    <div class="tab"><i class="fas fa-cog"></i> Settings</div>
                </div>
                
                <h2><i class="fas fa-chart-line"></i> Market Overview</h2>
                <div class="crypto-chart">
                    <div class="chart-placeholder">
                        <i class="fas fa-chart-pie" style="font-size: 2rem; margin-right: 10px;"></i>
                        Interactive Crypto Chart
                    </div>
                </div>
                
                <h2><i class="fas fa-wallet"></i> Your Portfolio</h2>
                <div class="portfolio">
                    <div class="portfolio-item">
                        <i class="fab fa-bitcoin" style="font-size: 2rem; color: #f7931a; margin-bottom: 10px;"></i>
                        <h3>Bitcoin (BTC)</h3>
                        <p>0.000000 BTC</p>
                        <div class="value">$0.00</div>
                    </div>
                    <div class="portfolio-item">
                        <i class="fab fa-ethereum" style="font-size: 2rem; color: #627eea; margin-bottom: 10px;"></i>
                        <h3>Ethereum (ETH)</h3>
                        <p>0.000000 ETH</p>
                        <div class="value">$0.00</div>
                    </div>
                    <div class="portfolio-item">
                        <i class="fas fa-dollar-sign" style="font-size: 2rem; color: #26a17b; margin-bottom: 10px;"></i>
                        <h3>Tether (USDT)</h3>
                        <p>0.000000 USDT</p>
                        <div class="value">$0.00</div>
                    </div>
                    <div class="portfolio-item">
                        <i class="fas fa-plus-circle" style="font-size: 2rem; color: var(--primary); margin-bottom: 10px;"></i>
                        <h3>Add Asset</h3>
                        <p>Explore more cryptocurrencies</p>
                    </div>
                </div>
                
                <h2><i class="fas fa-history"></i> Recent Activity</h2>
                <div style="text-align: center; padding: 30px; color: var(--gray);">
                    <i class="fas fa-exchange-alt" style="font-size: 2rem; margin-bottom: 15px;"></i>
                    <p>No recent transactions</p>
                    <button class="btn" style="width: auto; margin-top: 15px;">
                        <i class="fas fa-plus"></i> Make Your First Trade
                    </button>
                </div>
            </div>
        <?php else: ?>
            <!-- HOMEPAGE (Not Logged In) -->
            <?php if (!empty($success)): ?>
                <div class="container">
                    <div class="message success fade-in">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['register'])): ?>
                <!-- REGISTRATION FORM -->
                <div class="form-container fade-in">
                    <h2><i class="fas fa-user-plus"></i> Create Account</h2>
                    <?php if (!empty($error)): ?>
                        <div class="message error">
                            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" required>
                            <i class="fas fa-user input-icon"></i>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" required>
                            <i class="fas fa-envelope input-icon"></i>
                        </div>
                        <div class="form-group">
                            <label for="password">Password (min 8 characters)</label>
                            <input type="password" id="password" name="password" required minlength="8">
                            <i class="fas fa-lock input-icon"></i>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
                            <i class="fas fa-lock input-icon"></i>
                        </div>
                        <button type="submit" name="register" class="btn">
                            <i class="fas fa-user-plus"></i> Register
                        </button>
                    </form>
                    
                    <div class="form-toggle">
                        Already have an account? <a href="index.php">Login here</a>
                    </div>
                </div>
            <?php else: ?>
                <!-- LOGIN FORM -->
                <div class="form-container fade-in">
                    <h2><i class="fas fa-sign-in-alt"></i> Login to Your Account</h2>
                    <?php if (!empty($error)): ?>
                        <div class="message error">
                            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" required>
                            <i class="fas fa-envelope input-icon"></i>
                        </div>
                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" required>
                            <i class="fas fa-lock input-icon"></i>
                        </div>
                        <button type="submit" name="login" class="btn">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </button>
                    </form>
                    
                    <div class="form-toggle">
                        Don't have an account? <a href="index.php?register=1">Register here</a>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>