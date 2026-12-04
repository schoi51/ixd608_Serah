<?php
include "lib/php/functions.php";

session_start();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$amount = isset($_GET['amount']) ? intval($_GET['amount']) : 1;

$conn = makeConn();
$result = makeQuery($conn, "SELECT * FROM products WHERE id = $id");
$product = isset($result[0]) ? $result[0] : null;
$conn->close();

if (!$product) {
    header("Location: product_list.php");
    exit;
}

$total_in_cart = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        if (is_array($item) && $item['id'] == $id) {
            $total_in_cart = $item['amount'];
            break;
        } elseif (is_object($item) && $item->id == $id) {
            $total_in_cart = $item->amount;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Added to Cart - <?php echo htmlspecialchars($product->name); ?></title>
    <?php include "parts/meta.php"; ?>
</head>
<body>

    <?php include "parts/navbar.php"; ?>

    <div class="container added-container">
        <div class="added-card">
            <h2 style="font-family: var(--font-serif); font-size: 32px; margin-bottom: 1.2rem;">Added to Cart</h2>
            <p style="color: var(--color-muted); font-size: 16px; margin-bottom: 0.6rem;">
                You added <strong><?php echo htmlspecialchars($product->name); ?></strong> to your cart.
            </p>
            <p style="color: var(--color-muted); font-size: 14px; margin-bottom: 0;">
                There are now <?php echo $total_in_cart; ?> of <?php echo htmlspecialchars($product->name); ?> in your cart.
            </p>
            
            <div class="added-actions">
                <a href="product_list.php" class="btn-outline">Continue Shopping</a>
                <a href="cart.php" class="form-button primary btn-primary-custom">Go To Cart</a>
            </div>
        </div>
    </div>

    <?php include "parts/footer.php"; ?>

</body>
</html>