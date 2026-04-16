<?php
session_start();

/* =========================
   DATABASE CONNECTIONS
========================= */
$host = "localhost";
$db_user = "root";
$db_pass = "Sahil@0507";

// Database 1: user database
$connUser = new mysqli($host, $db_user, $db_pass, "user_db");

// Database 2: expense database
$connExpense = new mysqli($host, $db_user, $db_pass, "expense_db");

if ($connUser->connect_error) {
    die("User DB Connection failed: " . $connUser->connect_error);
}

if ($connExpense->connect_error) {
    die("Expense DB Connection failed: " . $connExpense->connect_error);
}

$message = "";
$editMode = false;
$editExpense = [
    'id' => '',
    'expense_name' => '',
    'amount' => '',
    'category' => '',
    'expense_date' => ''
];

/* =========================
   REGISTER
========================= */
if (isset($_POST['register'])) {
    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if ($name != "" && $username != "" && $password != "") {
        $check = $connUser->prepare("SELECT id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = "Username already exists.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $connUser->prepare("INSERT INTO users (name, username, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $name, $username, $hashedPassword);

            if ($stmt->execute()) {
                $message = "Registration successful. Please login.";
            } else {
                $message = "Registration failed.";
            }
            $stmt->close();
        }
        $check->close();
    } else {
        $message = "Please fill all registration fields.";
    }
}

/* =========================
   LOGIN
========================= */
if (isset($_POST['login'])) {
    $username = trim($_POST['login_username']);
    $password = trim($_POST['login_password']);

    if ($username != "" && $password != "") {
        $stmt = $connUser->prepare("SELECT id, name, username, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['name'] = $row['name'];
                $_SESSION['username'] = $row['username'];
                header("Location: index.php");
                exit();
            } else {
                $message = "Invalid password.";
            }
        } else {
            $message = "User not found.";
        }
        $stmt->close();
    } else {
        $message = "Please enter username and password.";
    }
}

/* =========================
   LOGOUT
========================= */
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

/* =========================
   ADD EXPENSE
========================= */
if (isset($_POST['add_expense']) && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $expense_name = trim($_POST['expense_name']);
    $amount = trim($_POST['amount']);
    $category = trim($_POST['category']);
    $expense_date = trim($_POST['expense_date']);

    if ($expense_name != "" && $amount != "" && $category != "" && $expense_date != "") {
        $stmt = $connExpense->prepare("INSERT INTO expenses (user_id, expense_name, amount, category, expense_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isdss", $user_id, $expense_name, $amount, $category, $expense_date);

        if ($stmt->execute()) {
            $message = "Expense added successfully.";
        } else {
            $message = "Failed to add expense.";
        }
        $stmt->close();
    } else {
        $message = "Please fill all expense fields.";
    }
}

/* =========================
   DELETE EXPENSE
========================= */
if (isset($_GET['delete']) && isset($_SESSION['user_id'])) {
    $delete_id = intval($_GET['delete']);
    $user_id = $_SESSION['user_id'];

    $stmt = $connExpense->prepare("DELETE FROM expenses WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $delete_id, $user_id);
    $stmt->execute();
    $stmt->close();

    header("Location: index.php");
    exit();
}

/* =========================
   EDIT FETCH
========================= */
if (isset($_GET['edit']) && isset($_SESSION['user_id'])) {
    $edit_id = intval($_GET['edit']);
    $user_id = $_SESSION['user_id'];

    $stmt = $connExpense->prepare("SELECT * FROM expenses WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $edit_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $editMode = true;
        $editExpense = $row;
    }
    $stmt->close();
}

/* =========================
   UPDATE EXPENSE
========================= */
if (isset($_POST['update_expense']) && isset($_SESSION['user_id'])) {
    $id = intval($_POST['expense_id']);
    $user_id = $_SESSION['user_id'];
    $expense_name = trim($_POST['expense_name']);
    $amount = trim($_POST['amount']);
    $category = trim($_POST['category']);
    $expense_date = trim($_POST['expense_date']);

    $stmt = $connExpense->prepare("UPDATE expenses SET expense_name = ?, amount = ?, category = ?, expense_date = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("sdssii", $expense_name, $amount, $category, $expense_date, $id, $user_id);

    if ($stmt->execute()) {
        $message = "Expense updated successfully.";
    } else {
        $message = "Failed to update expense.";
    }
    $stmt->close();

    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Tracker - Single File</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            padding: 20px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .top-title {
            text-align: center;
            color: white;
            margin-bottom: 25px;
        }

        .top-title h1 {
            font-size: 34px;
            margin-bottom: 8px;
        }

        .top-title p {
            font-size: 15px;
            opacity: 0.95;
        }

        .message {
            max-width: 700px;
            margin: 0 auto 20px;
            background: #fff3cd;
            color: #856404;
            padding: 14px;
            border-radius: 10px;
            text-align: center;
            font-weight: bold;
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .card {
            background: rgba(255,255,255,0.97);
            border-radius: 18px;
            box-shadow: 0 12px 30px rgba(0,0,0,0.18);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #2563eb, #7c3aed);
            color: white;
            padding: 18px 20px;
        }

        .card-header h2 {
            margin-bottom: 5px;
        }

        .card-body {
            padding: 22px;
        }

        .input-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 7px;
            color: #333;
        }

        input, select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            outline: none;
            font-size: 15px;
        }

        input:focus, select:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
        }

        button {
            width: 100%;
            border: none;
            padding: 13px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            color: white;
            background: linear-gradient(135deg, #2563eb, #7c3aed);
            transition: 0.3s;
        }

        button:hover {
            transform: translateY(-2px);
        }

        .toggle-btns {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }

        .toggle-btns button {
            width: 50%;
        }

        .hidden {
            display: none;
        }

        .dashboard {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 20px;
        }

        .welcome {
            background: rgba(255,255,255,0.97);
            border-radius: 18px;
            padding: 20px;
            box-shadow: 0 12px 30px rgba(0,0,0,0.18);
            margin-bottom: 20px;
        }

        .welcome h2 {
            color: #1f2937;
            margin-bottom: 8px;
        }

        .welcome p {
            margin-bottom: 10px;
            color: #4b5563;
        }

        .logout-btn {
            display: inline-block;
            text-decoration: none;
            background: #ef4444;
            color: white;
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: bold;
        }

        .table-card {
            background: rgba(255,255,255,0.97);
            border-radius: 18px;
            box-shadow: 0 12px 30px rgba(0,0,0,0.18);
            padding: 20px;
        }

        .table-card h2 {
            margin-bottom: 16px;
            color: #1f2937;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th, table td {
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
        }

        table th {
            background: #f3f4f6;
        }

        .action-btn {
            text-decoration: none;
            padding: 7px 12px;
            border-radius: 7px;
            color: white;
            font-size: 13px;
            margin-right: 6px;
            display: inline-block;
        }

        .edit-btn {
            background: #2563eb;
        }

        .delete-btn {
            background: #ef4444;
        }

        .no-data {
            text-align: center;
            color: #6b7280;
            padding: 20px;
        }

        @media (max-width: 900px) {
            .grid, .dashboard {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="top-title">
        <h1>Expense Tracker System</h1>
        <p>Single file PHP project with Login, Registration and CRUD</p>
    </div>

    <?php if ($message != ""): ?>
        <div class="message"><?php echo $message; ?></div>
    <?php endif; ?>

    <?php if (!isset($_SESSION['user_id'])): ?>
        <div class="card" style="max-width:700px; margin:auto;">
            <div class="card-header">
                <h2>User Authentication</h2>
                <p>Register and login to manage expenses</p>
            </div>
            <div class="card-body">
                <div class="toggle-btns">
                    <button type="button" onclick="showForm('loginForm')">Login</button>
                    <button type="button" onclick="showForm('registerForm')">Register</button>
                </div>

                <!-- LOGIN FORM -->
                <form method="POST" id="loginForm">
                    <div class="input-group">
                        <label>Username</label>
                        <input type="text" name="login_username" required>
                    </div>

                    <div class="input-group">
                        <label>Password</label>
                        <input type="password" name="login_password" required>
                    </div>

                    <button type="submit" name="login">Login</button>
                </form>

                <!-- REGISTER FORM -->
                <form method="POST" id="registerForm" class="hidden">
                    <div class="input-group">
                        <label>Name</label>
                        <input type="text" name="name" required>
                    </div>

                    <div class="input-group">
                        <label>Username</label>
                        <input type="text" name="username" required>
                    </div>

                    <div class="input-group">
                        <label>Password</label>
                        <input type="password" name="password" required>
                    </div>

                    <button type="submit" name="register">Register</button>
                </form>
            </div>
        </div>

    <?php else: ?>
        <div class="welcome">
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?> 👋</h2>
            <p>Username: <?php echo htmlspecialchars($_SESSION['username']); ?></p>
            <a class="logout-btn" href="index.php?logout=1">Logout</a>
        </div>

        <div class="dashboard">
            <div class="card">
                <div class="card-header">
                    <h2><?php echo $editMode ? "Edit Expense" : "Add Expense"; ?></h2>
                    <p>Enter expense details below</p>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?php if ($editMode): ?>
                            <input type="hidden" name="expense_id" value="<?php echo $editExpense['id']; ?>">
                        <?php endif; ?>

                        <div class="input-group">
                            <label>Expense Name</label>
                            <input type="text" name="expense_name" required value="<?php echo htmlspecialchars($editExpense['expense_name']); ?>">
                        </div>

                        <div class="input-group">
                            <label>Amount</label>
                            <input type="number" step="0.01" name="amount" required value="<?php echo htmlspecialchars($editExpense['amount']); ?>">
                        </div>

                        <div class="input-group">
                            <label>Category</label>
                            <select name="category" required>
                                <option value="">Select Category</option>
                                <option value="Food" <?php if($editExpense['category']=="Food") echo "selected"; ?>>Food</option>
                                <option value="Travel" <?php if($editExpense['category']=="Travel") echo "selected"; ?>>Travel</option>
                                <option value="Shopping" <?php if($editExpense['category']=="Shopping") echo "selected"; ?>>Shopping</option>
                                <option value="Bills" <?php if($editExpense['category']=="Bills") echo "selected"; ?>>Bills</option>
                                <option value="Education" <?php if($editExpense['category']=="Education") echo "selected"; ?>>Education</option>
                                <option value="Other" <?php if($editExpense['category']=="Other") echo "selected"; ?>>Other</option>
                            </select>
                        </div>

                        <div class="input-group">
                            <label>Expense Date</label>
                            <input type="date" name="expense_date" required value="<?php echo htmlspecialchars($editExpense['expense_date']); ?>">
                        </div>

                        <?php if ($editMode): ?>
                            <button type="submit" name="update_expense">Update Expense</button>
                            <br><br>
                            <a href="index.php" style="display:block; text-align:center; text-decoration:none; font-weight:bold;">Cancel Edit</a>
                        <?php else: ?>
                            <button type="submit" name="add_expense">Add Expense</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="table-card">
                <h2>Your Expenses</h2>
                <div class="table-wrap">
                    <table>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Amount</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>

                        <?php
                        $user_id = $_SESSION['user_id'];
                        $stmt = $connExpense->prepare("SELECT * FROM expenses WHERE user_id = ? ORDER BY id DESC");
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $result = $stmt->get_result();

                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . $row['id'] . "</td>";
                                echo "<td>" . htmlspecialchars($row['expense_name']) . "</td>";
                                echo "<td>₹" . htmlspecialchars($row['amount']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['category']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['expense_date']) . "</td>";
                                echo "<td>
                                        <a class='action-btn edit-btn' href='index.php?edit=".$row['id']."'>Edit</a>
                                        <a class='action-btn delete-btn' href='index.php?delete=".$row['id']."' onclick='return confirm(\"Are you sure you want to delete this expense?\")'>Delete</a>
                                      </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' class='no-data'>No expenses found.</td></tr>";
                        }
                        $stmt->close();
                        ?>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    function showForm(formId) {
        document.getElementById("loginForm").classList.add("hidden");
        document.getElementById("registerForm").classList.add("hidden");
        document.getElementById(formId).classList.remove("hidden");
    }
</script>

</body>
</html>