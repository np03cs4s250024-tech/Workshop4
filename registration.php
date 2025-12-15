<?php
$file = "users.json";
$name = $email = $password = $confirm_password = "";
$nameErr = $emailErr = $passwordErr = $confirmPasswordErr = "";
$success = "";
$fileError = "";

if (!file_exists($file)) {
    if (file_put_contents($file, json_encode([])) === false) {
        $fileError = "Error creating users file. Please check permissions.";
    }
}

if (!is_readable($file) || !is_writable($file)) {
    if (!chmod($file, 0666)) {
        $fileError = "Error setting file permissions for users.json.";
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($fileError)) {
    if (empty($_POST["name"])) {
        $nameErr = "Name is required";
    } else {
        $name = htmlspecialchars(trim($_POST["name"]));
    }

    if (empty($_POST["email"])) {
        $emailErr = "Email is required";
    } else {
        $email = htmlspecialchars(trim($_POST["email"]));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailErr = "Invalid email format";
        }
    }

    if (empty($_POST["password"])) {
        $passwordErr = "Password is required";
    } else {
        $password = $_POST["password"];
        if (strlen($password) < 8) {
            $passwordErr = "Password must be at least 8 characters long";
        } elseif (!preg_match("/[@$!%*#?&]/", $password)) {
            $passwordErr = "Password must contain at least one special character";
        }
    }

    if (empty($_POST["confirm_password"])) {
        $confirmPasswordErr = "Confirm password is required";
    } else {
        $confirm_password = $_POST["confirm_password"];
        if ($password !== $confirm_password) {
            $confirmPasswordErr = "Passwords do not match";
        }
    }

    if (empty($nameErr) && empty($emailErr) && empty($passwordErr) && empty($confirmPasswordErr)) {
        $jsonData = @file_get_contents($file);
        if ($jsonData === false) {
            $fileError = "Error reading users file. Please try again.";
        } else {
            $users = json_decode($jsonData, true);
            if (!is_array($users)) $users = [];

            $emailExists = false;
            foreach ($users as $user) {
                if ($user['email'] === $email) {
                    $emailExists = true;
                    break;
                }
            }

            if ($emailExists) {
                $emailErr = "Email is already registered";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $newUser = [
                    "name" => $name,
                    "email" => $email,
                    "password" => $hashedPassword
                ];

                $users[] = $newUser;
                if (@file_put_contents($file, json_encode($users, JSON_PRETTY_PRINT)) === false) {
                    $fileError = "Error writing to users file. Please try again.";
                } else {
                    $success = "Registration successful!";
                    $name = $email = $password = $confirm_password = "";
                }
            }
        }
    }
}

$testResults = [];
$tests = [
    ["name" => "", "email" => "test1@example.com", "password" => "Password@1", "confirm_password" => "Password@1", "expected_error" => "Name is required"],
    ["name" => "Alice", "email" => "invalidemail", "password" => "Password@1", "confirm_password" => "Password@1", "expected_error" => "Invalid email format"],
    ["name" => "Bob", "email" => "bob@example.com", "password" => "short", "confirm_password" => "short", "expected_error" => "Password must be at least 8 characters long"],
    ["name" => "Charlie", "email" => "charlie@example.com", "password" => "Password1", "confirm_password" => "Password1", "expected_error" => "Password must contain at least one special character"],
    ["name" => "David", "email" => "david@example.com", "password" => "Password@1", "confirm_password" => "Password@2", "expected_error" => "Passwords do not match"],
    ["name" => "Eve", "email" => "eve@example.com", "password" => "Password@1", "confirm_password" => "Password@1", "expected_error" => ""],
];

foreach ($tests as $index => $test) {
    $errors = [];
    if (empty($test["name"])) $errors[] = "Name is required";
    if (empty($test["email"])) $errors[] = "Email is required";
    elseif (!filter_var($test["email"], FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    if (empty($test["password"])) $errors[] = "Password is required";
    elseif (strlen($test["password"]) < 8) $errors[] = "Password must be at least 8 characters long";
    elseif (!preg_match("/[@$!%*#?&]/", $test["password"])) $errors[] = "Password must contain at least one special character";
    if (empty($test["confirm_password"])) $errors[] = "Confirm password is required";
    elseif ($test["password"] !== $test["confirm_password"]) $errors[] = "Passwords do not match";

    $testResults[] = [
        "test_number" => $index + 1,
        "expected" => $test["expected_error"] ?: "Success",
        "actual" => $errors ? implode(", ", $errors) : "Success"
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Registration System</title>
    <style>
        .error { color: red; }
        .success { color: green; font-weight: bold; }
        table { border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #333; padding: 5px 10px; }
    </style>
</head>
<body>

<h2>User Registration Form</h2>

<?php if (!empty($fileError)) : ?>
    <div class="error"><?php echo $fileError; ?></div>
<?php endif; ?>

<?php if (!empty($success)) : ?>
    <div class="success"><?php echo $success; ?></div>
<?php endif; ?>

<form method="post" action="registration.php">
    <label>Name:</label><br>
    <input type="text" name="name" value="<?php echo $name; ?>">
    <span class="error"><?php echo $nameErr; ?></span><br><br>

    <label>Email Address:</label><br>
    <input type="text" name="email" value="<?php echo $email; ?>">
    <span class="error"><?php echo $emailErr; ?></span><br><br>

    <label>Password:</label><br>
    <input type="password" name="password">
    <span class="error"><?php echo $passwordErr; ?></span><br><br>

    <label>Confirm Password:</label><br>
    <input type="password" name="confirm_password">
    <span class="error"><?php echo $confirmPasswordErr; ?></span><br><br>

    <input type="submit" value="Register">
</form>

<h2>Automated Test Results</h2>
<table>
    <tr>
        <th>Test #</th>
        <th>Expected</th>
        <th>Actual</th>
    </tr>
    <?php foreach ($testResults as $result): ?>
    <tr>
        <td><?php echo $result["test_number"]; ?></td>
        <td><?php echo $result["expected"]; ?></td>
        <td><?php echo $result["actual"]; ?></td>
    </tr>
    <?php endforeach; ?>
</table>

</body>
</html>
