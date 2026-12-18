<?php

require_once "db_connect.php";

// Only accept form submissions using POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Invalid request. Please submit the order form.");
}

// Function to safely display messages
function clean($value) {
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

// Retrieve submitted form information
$full_name = trim($_POST["full_name"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$email = trim($_POST["email"] ?? "");
$county = trim($_POST["county"] ?? "");
$item = trim($_POST["item"] ?? "");
$quantity = filter_var($_POST["quantity"] ?? null, FILTER_VALIDATE_INT);
$color = trim($_POST["color"] ?? "");
$needed_by = trim($_POST["needed_by"] ?? "");
$notes = trim($_POST["notes"] ?? "");
$extras = $_POST["extras"] ?? [];

// Allowed values
$allowed_colors = [
    "Terracotta",
    "Ocean Blue",
    "Forest Green",
    "Sunflower",
    "Cream"
];

$allowed_extras = [
    "Gift wrap",
    "Personalised tag"
];

$errors = [];

// Server-side validation
if (!preg_match("/^[A-Za-z' .-]{3,100}$/", $full_name)) {
    $errors[] = "Please enter a valid full name.";
}

if (!preg_match("/^(\+254|0)[17]\d{8}$/", $phone)) {
    $errors[] = "Please enter a valid Kenyan phone number.";
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Please enter a valid email address.";
}

if ($county === "") {
    $errors[] = "Please select a delivery county.";
}

if ($item === "") {
    $errors[] = "Please select a handmade item.";
}

if ($quantity === false || $quantity < 1 || $quantity > 20) {
    $errors[] = "Quantity must be between 1 and 20.";
}

if (!in_array($color, $allowed_colors, true)) {
    $errors[] = "Please select a valid colour.";
}

$date = DateTime::createFromFormat("!Y-m-d", $needed_by);
$date_errors = DateTime::getLastErrors();

if (
    !$date ||
    ($date_errors !== false &&
    ($date_errors["warning_count"] > 0 || $date_errors["error_count"] > 0)) ||
    $date->format("Y-m-d") !== $needed_by ||
    $needed_by < date("Y-m-d", strtotime("+7 days"))
) {
    $errors[] = "Please select a date at least 7 days from today.";
}

if (strlen($notes) > 250) {
    $errors[] = "Design notes must not exceed 250 characters.";
}

if (!is_array($extras)) {
    $errors[] = "Invalid extras selection.";
} else {
    foreach ($extras as $extra) {
        if (!in_array($extra, $allowed_extras, true)) {
            $errors[] = "Invalid extras selection.";
            break;
        }
    }
}

// Remove duplicate extra selections
if (is_array($extras)) {
    $extras = array_unique($extras);
}

// Stop if validation fails
if (!empty($errors)) {
    echo "<h2>Order not submitted</h2>";
    foreach ($errors as $error) {
        echo "<p>" . clean($error) . "</p>";
    }
    echo '<a href="../index.html">Return to order form</a>';
    exit;
}

try {
    // Retrieve product information from the database
    $productQuery = $conn->prepare(
        "SELECT product_id, price FROM products WHERE product_name = ?"
    );

    $productQuery->bind_param("s", $item);
    $productQuery->execute();

    $productResult = $productQuery->get_result();
    $product = $productResult->fetch_assoc();
    $productQuery->close();

    if (!$product) {
        throw new Exception("Selected product was not found in the database.");
    }

    $product_id = (int) $product["product_id"];
    $product_price = (float) $product["price"];

    // Calculate the order total using database prices
    $total_price = $product_price * $quantity;

    if (in_array("Gift wrap", $extras, true)) {
        $total_price += 150;
    }

    if (in_array("Personalised tag", $extras, true)) {
        $total_price += 200;
    }

    $extras_text = implode(", ", $extras);

    // Begin database transaction
    $conn->begin_transaction();

    // Insert customer information
    $customerQuery = $conn->prepare(
        "INSERT INTO customers (full_name, phone, email, county)
         VALUES (?, ?, ?, ?)"
    );

    $customerQuery->bind_param(
        "ssss",
        $full_name,
        $phone,
        $email,
        $county
    );

    $customerQuery->execute();

    $customer_id = $conn->insert_id;
    $customerQuery->close();

    // Insert booking information
    $bookingQuery = $conn->prepare(
        "INSERT INTO bookings
        (customer_id, product_id, quantity, color, needed_by,
         extras, notes, total_price)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $bookingQuery->bind_param(
        "iiissssd",
        $customer_id,
        $product_id,
        $quantity,
        $color,
        $needed_by,
        $extras_text,
        $notes,
        $total_price
    );

    $bookingQuery->execute();

    $booking_id = $conn->insert_id;
    $bookingQuery->close();

    // Commit the transaction
    $conn->commit();


// Display success message
echo '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation | Knot & Bloom</title>

    <style>
        body {
            margin: 0;
            padding: 40px 20px;
            font-family: Arial, sans-serif;
            background-color: #f8f3ed;
            color: #49382f;
        }

        .confirmation-container {
            max-width: 550px;
            margin: 40px auto;
            padding: 35px;
            background: #ffffff;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .success-icon {
            width: 65px;
            height: 65px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #e5efe5;
            color: #47734b;
            font-size: 38px;
            line-height: 65px;
        }

        h1 {
            color: #47734b;
            font-size: 27px;
            margin-bottom: 25px;
        }

        .order-details {
            margin: 25px 0;
            padding: 20px;
            background: #faf7f2;
            border-radius: 10px;
            text-align: left;
            line-height: 1.9;
        }

        .return-link {
            display: inline-block;
            margin-top: 15px;
            padding: 13px 25px;
            background: #47734b;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        .return-link:hover {
            background: #355b39;
        }
    </style>
</head>

<body>
    <div class="confirmation-container">

        <div class="success-icon">&#10003;</div>

        <h1>Order submitted successfully!</h1>

        <p>Thank you, ' . clean($full_name) . '.</p>

        <div class="order-details">
            <p>Your booking number is: ' . $booking_id . '</p>
            <p>Product: ' . clean($item) . '</p>
            <p>Quantity: ' . $quantity . '</p>
            <p>Estimated total: KES ' .
            number_format($total_price, 2) . '</p>
        </div>

        <a class="return-link" href="../index.html">
            Return to Knot & Bloom
        </a>

    </div>
</body>
</html>';

} catch (Throwable $e) {

    // Undo incomplete database operations
    $conn->rollback();

    error_log($e->getMessage());

    echo "<h2>Order submission failed</h2>";
    echo "<p>We could not process your order. Please try again.</p>";
    echo '<a href="../index.html">Return to order form</a>';
}

$conn->close();

?>
