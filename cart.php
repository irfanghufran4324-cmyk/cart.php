
<?php
require_once "includes/db.php";
require_once "includes/functions.php";

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ADD TO CART
if (isset($_POST['add_to_cart'])) {
    $id = (int)($_POST['product_id'] ?? 0);

    $stmt = $conn->prepare(
        "SELECT product_id, stock FROM products WHERE product_id = ?"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();

    if ($product && $product['stock'] > 0) {
        $currentQuantity = $_SESSION['cart'][$id] ?? 0;

        if ($currentQuantity < $product['stock']) {
            $_SESSION['cart'][$id] = $currentQuantity + 1;
        }
    }

    redirect("cart.php");
}

// REMOVE PRODUCT
if (isset($_POST['remove'])) {
    $token = $_POST['csrf_token'] ?? '';

    if (hash_equals($_SESSION['csrf_token'], $token)) {
        $id = (int)$_POST['remove'];
        unset($_SESSION['cart'][$id]);
    }

    redirect("cart.php");
}

// UPDATE CART
if (isset($_POST['update_cart'])) {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        redirect("cart.php");
    }

    foreach ($_POST['quantity'] ?? [] as $id => $quantity) {
        $id = (int)$id;
        $quantity = (int)$quantity;

        if ($id < 1 || $quantity < 0) {
            continue;
        }

        if ($quantity === 0) {
            unset($_SESSION['cart'][$id]);
            continue;
        }

        $stmt = $conn->prepare(
            "SELECT stock FROM products WHERE product_id = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();

        if (!$product || $product['stock'] < 1) {
            unset($_SESSION['cart'][$id]);
            continue;
        }

        $_SESSION['cart'][$id] = min(
            $quantity,
            (int)$product['stock']
        );
    }

    redirect("cart.php");
}

include "includes/header.php";

$total = 0;
?>

<section class="cart-page cart-section">

    <div class="cart-page-heading">
        <p>ATHLÉRA / YOUR SELECTION</p>
        <h1>YOUR SHOPPING CART</h1>
    </div>

    <?php if (empty($_SESSION['cart'])): ?>

        <div class="empty-cart">
            <h2>Your cart is currently empty.</h2>
            <p>Discover your next game-day essential.</p>
            <a href="index.php">CONTINUE SHOPPING</a>
        </div>

    <?php else: ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo clean($_SESSION['csrf_token']); ?>"
            >

            <?php foreach ($_SESSION['cart'] as $id => $quantity):

                $id = (int)$id;
                $quantity = (int)$quantity;

                $stmt = $conn->prepare(
                    "SELECT * FROM products WHERE product_id = ?"
                );

                $stmt->bind_param("i", $id);
                $stmt->execute();

                $product = $stmt->get_result()->fetch_assoc();

                if (!$product) {
                    unset($_SESSION['cart'][$id]);
                    continue;
                }

                $subtotal = $product['price'] * $quantity;
                $total += $subtotal;

            ?>

                <div class="cart-item">

                    <div class="cart-product-image">
                        <img
                            src="<?php echo htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"
                        >
                    </div>

                    <div class="cart-product-details">

                        <h3>
                            <?php echo clean($product['name']); ?>
                        </h3>

                        <p class="cart-unit-price">
                            Price: PKR
                            <?php echo number_format($product['price']); ?>
                        </p>

                        <label>
                            Quantity:
                            <input
                                type="number"
                                name="quantity[<?php echo $id; ?>]"
                                value="<?php echo $quantity; ?>"
                                min="0"
                                max="<?php echo (int)$product['stock']; ?>"
                            >
                        </label>

                    </div>

                    <div class="cart-item-actions">

                        <p class="cart-item-total">
                            PKR <?php echo number_format($subtotal); ?>
                        </p>

                        <button
                            type="submit"
                            name="remove"
                            value="<?php echo $id; ?>"
                            onclick="return confirm('Remove this product from your cart?');"
                            class="remove-cart-btn"
                        >
                            REMOVE
                        </button>

                    </div>

                </div>

            <?php endforeach; ?>

            <button type="submit" name="update_cart">
                UPDATE CART
            </button>

        </form>

        <div class="cart-summary">

            <h2>ORDER SUMMARY</h2>

            <h3>
                Total: PKR <?php echo number_format($total); ?>
            </h3>

            <a href="checkout.php" class="checkout-button">
                PROCEED TO CHECKOUT
            </a>

        </div>

    <?php endif; ?>

</section>

<?php include "includes/footer.php"; ?>
