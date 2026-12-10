<?php
/* =========================================================
   GLOWCARE — CHECKOUT HELPERS (Perfect DB Match)
========================================================= */

require_once __DIR__ . '/helpers.php';

/**
 * Rebuild checkout items from POST data.
 */
function rebuild_checkout_items(mysqli $conn, int $user_id, array $post): array
{
    $items = [];

    $mode         = $post['checkout_mode']         ?? 'cart';
    $buy_now_id   = (int) ($post['buy_now_product_id'] ?? 0);
    $buy_now_var  = (int) ($post['buy_now_variant_id'] ?? 0);
    $buy_now_qty  = (int) ($post['buy_now_quantity']   ?? 1);

    if ($buy_now_qty < 1) $buy_now_qty = 1;

    /* ---------- BUY NOW ---------- */
    if ($mode === 'buy_now' && $buy_now_id > 0) {

        $stmt = $conn->prepare("
            SELECT id, name, image, price, discount, stock, status
            FROM products
            WHERE id = ? LIMIT 1
        ");
        if (!$stmt) return [];
        $stmt->bind_param("i", $buy_now_id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // Note: Your DB uses 'Active' (Capital A)
        if (!$product || $product['status'] !== 'Active') return [];

        if ($buy_now_var > 0) {

            $v = $conn->prepare("
                SELECT id, product_id, sku, size, color, price, discount, stock, status
                FROM product_variants
                WHERE id = ? AND product_id = ? LIMIT 1
            ");
            if (!$v) return [];
            $v->bind_param("ii", $buy_now_var, $buy_now_id);
            $v->execute();
            $variant = $v->get_result()->fetch_assoc();
            $v->close();

            if (!$variant || $variant['status'] !== 'Active') return [];

            $stock = (int) $variant['stock'];
            if ($stock <= 0 || $buy_now_qty > $stock) return [];

            $orig     = (float) $variant['price'];
            $discount = max(0, min(100, (float) $variant['discount']));
            $final    = calculateFinalPrice($orig, $discount);

            $items[] = [
                'product_id'     => (int) $product['id'],
                'variant_id'     => (int) $variant['id'],
                'name'           => $product['name'],
                'image'          => trim((string) ($product['image'] ?? '')),
                'price'          => $final,
                'original_price' => $orig,
                'discount'       => $discount,
                'quantity'       => $buy_now_qty,
                'size'           => $variant['size']  ?? '',
                'color'          => $variant['color'] ?? '',
                'sku'            => $variant['sku']   ?? '',
            ];

        } else {

            $stock = (int) $product['stock'];
            if ($stock <= 0 || $buy_now_qty > $stock) return [];

            $orig     = (float) $product['price'];
            $discount = max(0, min(100, (float) $product['discount']));
            $final    = calculateFinalPrice($orig, $discount);

            $items[] = [
                'product_id'     => (int) $product['id'],
                'variant_id'     => null,
                'name'           => $product['name'],
                'image'          => trim((string) ($product['image'] ?? '')),
                'price'          => $final,
                'original_price' => $orig,
                'discount'       => $discount,
                'quantity'       => $buy_now_qty,
                'size'           => '',
                'color'          => '',
                'sku'            => '',
            ];
        }

        return $items;
    }


    /* ---------- CART ---------- */
    $stmt = $conn->prepare("
        SELECT
            c.product_id, c.variant_id, c.quantity,
            p.name  AS product_name, p.image AS product_image,
            p.price AS product_price, p.discount AS product_discount,
            p.stock AS product_stock, p.status AS product_status,
            pv.id AS actual_variant_id, pv.sku AS variant_sku,
            pv.size AS variant_size, pv.color AS variant_color,
            pv.price AS variant_price, pv.discount AS variant_discount,
            pv.stock AS variant_stock, pv.status AS variant_status
        FROM cart c
        INNER JOIN products p ON c.product_id = p.id
        LEFT JOIN product_variants pv ON c.variant_id = pv.id
        WHERE c.user_id = ?
        ORDER BY c.id DESC
    ");
    if (!$stmt) return [];
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {

        $qty = (int) $row['quantity'];
        if ($qty < 1) continue;
        if ($row['product_status'] !== 'Active') continue;

        $variant_id = null;
        $size = $color = $sku = '';
        $image = trim((string) ($row['product_image'] ?? ''));

        if (!empty($row['variant_id'])) {

            $cart_var    = (int) $row['variant_id'];
            $actual_var  = (int) ($row['actual_variant_id'] ?? 0);

            if ($actual_var <= 0 || $actual_var !== $cart_var) continue;
            if ($row['variant_status'] !== 'Active') continue;

            $stock = (int) $row['variant_stock'];
            if ($stock <= 0 || $qty > $stock) continue;

            $orig     = (float) $row['variant_price'];
            $discount = max(0, min(100, (float) $row['variant_discount']));
            $variant_id = $cart_var;
            $size  = $row['variant_size']  ?? '';
            $color = $row['variant_color'] ?? '';
            $sku   = $row['variant_sku']   ?? '';

        } else {
            $stock = (int) $row['product_stock'];
            if ($stock <= 0 || $qty > $stock) continue;
            $orig     = (float) $row['product_price'];
            $discount = max(0, min(100, (float) $row['product_discount']));
        }

        $items[] = [
            'product_id'     => (int) $row['product_id'],
            'variant_id'     => $variant_id,
            'name'           => $row['product_name'] ?? 'Product',
            'image'          => $image,
            'price'          => calculateFinalPrice($orig, $discount),
            'original_price' => $orig,
            'discount'       => $discount,
            'quantity'       => $qty,
            'size'           => $size,
            'color'          => $color,
            'sku'            => $sku,
        ];
    }

    $stmt->close();
    return $items;
}

/**
 * Get delivery charge from bill_settings.
 */
function get_delivery_charge(mysqli $conn): float
{
    $charge = 200.00;
    $res = mysqli_query($conn, "SELECT delivery_charge FROM bill_settings LIMIT 1");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        if ($row && isset($row['delivery_charge'])) {
            $charge = (float) $row['delivery_charge'];
        }
    }
    return $charge;
}

/**
 * Create an order row in pending state. Matches your exact orders schema.
 */
function create_pending_order(
    mysqli $conn,
    int $user_id,
    array $items,
    array $delivery,
    string $payment_method,
    float $subtotal,
    float $delivery_charge,
    float $total
): int {

    $conn->begin_transaction();

    try {
        // Note: Removed 'subtotal' to match your DB
        $stmt = $conn->prepare("
            INSERT INTO orders
                (user_id, fullname, phone, province, city, address,
                 payment_method, payment_status, delivery_charge,
                 total, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending', ?, ?, 'Order Placed', NOW())
        ");

        if (!$stmt) throw new Exception('prepare orders failed: ' . $conn->error);

        $stmt->bind_param(
            "issssssdd",
            $user_id,
            $delivery['fullname'],
            $delivery['phone'],
            $delivery['province'],
            $delivery['city'],
            $delivery['address'],
            $payment_method,
            $delivery_charge,
            $total
        );

        if (!$stmt->execute()) throw new Exception('insert orders failed: ' . $stmt->error);

        $order_id = (int) $conn->insert_id;
        $stmt->close();

        // Note: Removed 'name', 'sku', 'size', 'color', 'image' to match your DB
        $item_stmt = $conn->prepare("
            INSERT INTO order_items
                (order_id, product_id, variant_id, quantity, price, original_price, discount)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        if (!$item_stmt) throw new Exception('prepare order_items failed: ' . $conn->error);

        foreach ($items as $it) {
            $pid  = (int) $it['product_id'];
            $vid  = $it['variant_id'] !== null ? (int) $it['variant_id'] : null;
            $qty  = (int) $it['quantity'];
            $pr   = (float) $it['price'];
            $orig = (float) $it['original_price'];
            $disc = (float) $it['discount'];

            $item_stmt->bind_param(
                "iiiiddd",
                $order_id, $pid, $vid, $qty, $pr, $orig, $disc
            );

            if (!$item_stmt->execute()) {
                throw new Exception('insert order_items failed: ' . $item_stmt->error);
            }
        }
        $item_stmt->close();

        $conn->commit();
        return $order_id;

    } catch (Throwable $e) {
        $conn->rollback();
        $_SESSION['checkout_error'] = 'Order Error: ' . $e->getMessage();
        return 0;
    }
}

/**
 * Finalize a pending order (decrement stock, clear cart, update status).
 */
function finalize_order(
    mysqli $conn,
    int $order_id,
    int $user_id,
    string $payment_status = 'Pending',
    string $transaction_ref = ''
): bool {

    $stmt = $conn->prepare("SELECT product_id, variant_id, quantity FROM order_items WHERE order_id = ?");
    if (!$stmt) return false;
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    $stmt->close();

    if (empty($rows)) return false;

    $conn->begin_transaction();

    try {
        // Decrement stock
        foreach ($rows as $r) {
            $qty = (int) $r['quantity'];

            if (!empty($r['variant_id'])) {
                $upd = $conn->prepare("UPDATE product_variants SET stock = stock - ? WHERE id = ? AND stock >= ?");
                if (!$upd) throw new Exception('prepare variant stock: ' . $conn->error);
                $vid = (int) $r['variant_id'];
                $upd->bind_param("iii", $qty, $vid, $qty);
                if (!$upd->execute() || $upd->affected_rows === 0) {
                    throw new Exception('insufficient variant stock for id ' . $vid);
                }
                $upd->close();
            } else {
                $upd = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
                if (!$upd) throw new Exception('prepare product stock: ' . $conn->error);
                $pid = (int) $r['product_id'];
                $upd->bind_param("iii", $qty, $pid, $qty);
                if (!$upd->execute() || $upd->affected_rows === 0) {
                    throw new Exception('insufficient product stock for id ' . $pid);
                }
                $upd->close();
            }
        }

        // Update order status and transaction_uuid (matches your DB columns)
        $upd = $conn->prepare("
            UPDATE orders
            SET status = 'Confirmed',
                payment_status = ?,
                transaction_uuid = ?
            WHERE id = ? AND user_id = ?
        ");
        if (!$upd) throw new Exception('prepare order update: ' . $conn->error);
        $upd->bind_param("ssii", $payment_status, $transaction_ref, $order_id, $user_id);
        if (!$upd->execute()) throw new Exception('update order: ' . $upd->error);
        $upd->close();

        // Clear cart
        $clr = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        if ($clr) {
            $clr->bind_param("i", $user_id);
            $clr->execute();
            $clr->close();
        }

        $conn->commit();
        return true;

    } catch (Throwable $e) {
        $conn->rollback();
        $_SESSION['checkout_error'] = 'Finalize Error: ' . $e->getMessage();
        return false;
    }
}