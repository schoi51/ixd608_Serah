<?php
include "../lib/php/functions.php";

$pdo = makePDOConn();
$message = "";
$error = "";

$action = $_GET['action'] ?? '';
$id_param = $_GET['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $thumbnail = trim($_POST['thumbnail'] ?? '');
    $images = trim($_POST['images'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $target_id = $_POST['id'] ?? 'new';

    if ($name === '' || $category === '') {
        $error = "Product name and category are required.";
    } else {
        try {
            if ($target_id === 'new' || $action === 'create') {
                $stmt = $pdo->prepare(
                    "INSERT INTO products (name, price, category, thumbnail, images, description)
                     VALUES (:name, :price, :category, :thumbnail, :images, :description)"
                );
                $stmt->execute([
                    ':name' => $name,
                    ':price' => $price,
                    ':category' => $category,
                    ':thumbnail' => $thumbnail,
                    ':images' => $images,
                    ':description' => $description,
                ]);
                $new_id = $pdo->lastInsertId();
                header("Location: index.php?id=" . urlencode((string)$new_id) . "&status=created");
                exit;
            } else {
                $pid = (int)$target_id;
                $stmt = $pdo->prepare(
                    "UPDATE products
                     SET name = :name,
                         price = :price,
                         category = :category,
                         thumbnail = :thumbnail,
                         images = :images,
                         description = :description
                     WHERE id = :id"
                );
                $stmt->execute([
                    ':name' => $name,
                    ':price' => $price,
                    ':category' => $category,
                    ':thumbnail' => $thumbnail,
                    ':images' => $images,
                    ':description' => $description,
                    ':id' => $pid,
                ]);
                header("Location: index.php?id=" . urlencode((string)$pid) . "&status=updated");
                exit;
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

if ($action === 'delete' && $id_param !== null && $id_param !== 'new') {
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
        $stmt->execute([':id' => (int)$id_param]);
        header("Location: index.php?status=deleted");
        exit;
    } catch (PDOException $e) {
        $error = "Delete failed: " . $e->getMessage();
    }
}

$status = $_GET['status'] ?? '';
if ($status === 'created') {
    $message = "New product created.";
} elseif ($status === 'updated') {
    $message = "Product updated.";
} elseif ($status === 'deleted') {
    $message = "Product deleted.";
}

$stmt_all = $pdo->query("SELECT * FROM products ORDER BY id ASC");
$products = $stmt_all->fetchAll();

$selected_product = null;
if ($id_param !== null && $id_param !== 'new') {
    $stmt_one = $pdo->prepare("SELECT * FROM products WHERE id = :id");
    $stmt_one->execute([':id' => (int)$id_param]);
    $selected_product = $stmt_one->fetch();
}

$is_new = ($id_param === 'new');
$is_edit = ($selected_product !== false && $selected_product !== null);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Admin — HOLT</title>
    <link rel="stylesheet" href="../lib/css/styleguide.css">
    <link rel="stylesheet" href="../css/storetheme.css">
</head>
<body class="admin-page">

    <header class="navbar">
        <div class="container display-flex flex-align-center">
            <div class="flex-stretch">
                <h1>HOLT Admin</h1>
            </div>
            <nav class="nav flex-none">
                <ul>
                    <li class="display-inline-block"><a href="index.php">Products</a></li>
                    <li class="display-inline-block"><a href="?id=new">+ New Product</a></li>
                    <li class="display-inline-block"><a href="../product_list.php">Catalog</a></li>
                    <li class="display-inline-block"><a href="../index.php">Home</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="admin-wrap">
        <?php if ($message !== ""): ?>
            <div class="notice-ok"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="notice-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($is_new || $is_edit): ?>
            <?php
            $form_id = $is_new ? 'new' : (string)$selected_product->id;
            $val_name = $is_new ? ($_POST['name'] ?? '') : ($selected_product->name ?? '');
            $val_price = $is_new ? ($_POST['price'] ?? '0.00') : ($selected_product->price ?? '0.00');
            $val_category = $is_new ? ($_POST['category'] ?? '') : ($selected_product->category ?? '');
            $val_thumbnail = $is_new ? ($_POST['thumbnail'] ?? '') : ($selected_product->thumbnail ?? '');
            $val_images = $is_new ? ($_POST['images'] ?? '') : ($selected_product->images ?? '');
            $val_description = $is_new ? ($_POST['description'] ?? '') : ($selected_product->description ?? '');
            ?>

            <div class="admin-topbar">
                <div>
                    <div class="admin-badge"><?= $is_new ? 'Create Record' : 'Edit Record #' . htmlspecialchars($form_id) ?></div>
                    <h2 class="admin-title"><?= $is_new ? 'Add New Product' : htmlspecialchars($val_name) ?></h2>
                </div>
                <div class="admin-actions">
                    <a href="index.php" class="holt-btn sm">&larr; Back to List</a>
                    <?php if ($is_edit): ?>
                        <a href="?id=<?= urlencode($form_id) ?>&action=delete"
                           class="holt-btn sm danger"
                           onclick="return confirm('Delete this product permanently?');">Delete</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="editor-grid">
                <div class="preview-card">
                    <div class="preview-box">
                        <?php if (trim($val_thumbnail) !== ''): ?>
                            <img src="../img/<?= htmlspecialchars(trim($val_thumbnail)) ?>" alt="<?= htmlspecialchars($val_name) ?>">
                        <?php endif; ?>
                    </div>
                    <div style="font-weight: 600; font-size: 18px; margin-bottom: 0.35rem;">
                        <?= htmlspecialchars($val_name !== '' ? $val_name : 'Untitled Product') ?>
                    </div>
                    <div style="font-family: var(--font-mono); font-size: 16px; margin-bottom: 0.75rem;">
                        $<?= number_format((float)$val_price, 2) ?>
                    </div>
                    <div class="preview-meta-row">
                        Category: <?= htmlspecialchars($val_category !== '' ? $val_category : '—') ?>
                    </div>
                    <div class="preview-meta-row">
                        Thumbnail: <?= htmlspecialchars(trim($val_thumbnail) !== '' ? trim($val_thumbnail) : '—') ?>
                    </div>
                </div>

                <form method="post" action="index.php?id=<?= urlencode($form_id) ?>&action=<?= $is_new ? 'create' : 'update' ?>" class="editor-form">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($form_id) ?>">

                    <div class="field-group">
                        <label class="field-label" for="p-name">Product Name</label>
                        <input id="p-name" name="name" type="text" class="field-input" value="<?= htmlspecialchars($val_name) ?>" required>
                    </div>

                    <div class="field-group">
                        <label class="field-label" for="p-price">Price (USD)</label>
                        <input id="p-price" name="price" type="number" step="0.01" min="0" class="field-input" value="<?= htmlspecialchars((string)$val_price) ?>" required>
                    </div>

                    <div class="field-group">
                        <label class="field-label" for="p-category">Category</label>
                        <input id="p-category" name="category" type="text" class="field-input" placeholder="e.g. seating, tables, storage" value="<?= htmlspecialchars($val_category) ?>" required>
                    </div>

                    <div class="field-group">
                        <label class="field-label" for="p-thumbnail">Thumbnail Filename (in img/)</label>
                        <input id="p-thumbnail" name="thumbnail" type="text" class="field-input" placeholder="e.g. chair1_thumb.jpg" value="<?= htmlspecialchars($val_thumbnail) ?>">
                    </div>

                    <div class="field-group">
                        <label class="field-label" for="p-images">Gallery Images (comma-separated, in img/)</label>
                        <input id="p-images" name="images" type="text" class="field-input" placeholder="e.g. chair1_1.jpg, chair1_2.jpg" value="<?= htmlspecialchars($val_images) ?>">
                    </div>

                    <div class="field-group" style="margin-bottom: 0;">
                        <label class="field-label" for="p-description">Description</label>
                        <textarea id="p-description" name="description" class="field-input"><?= htmlspecialchars($val_description) ?></textarea>
                    </div>

                    <div class="form-footer-actions">
                        <button type="submit" class="holt-btn primary">
                            <?= $is_new ? 'Create Product' : 'Save Changes' ?>
                        </button>
                        <a href="index.php" class="holt-btn">Cancel</a>
                    </div>
                </form>
            </div>

        <?php else: ?>
            <div class="admin-topbar">
                <div>
                    <div class="admin-badge">Database Back-Office · <?= count($products) ?> Items</div>
                    <h2 class="admin-title">Product Administration</h2>
                </div>
                <a href="?id=new" class="holt-btn primary">+ Add New Product</a>
            </div>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Thumb</th>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <?php
                        $pid_raw = (string)$p->id;
                        $pid_enc = urlencode($pid_raw);
                        $p_thumb = trim($p->thumbnail ?? '');
                        ?>
                        <tr>
                            <td>
                                <?php if ($p_thumb !== ''): ?>
                                    <img src="../img/<?= htmlspecialchars($p_thumb) ?>" alt="<?= htmlspecialchars($p->name ?? '') ?>" class="admin-thumb">
                                <?php endif; ?>
                            </td>
                            <td style="font-family: var(--font-mono);"><?= htmlspecialchars($pid_raw) ?></td>
                            <td><strong><?= htmlspecialchars($p->name ?? '') ?></strong></td>
                            <td style="font-family: var(--font-mono); font-size: 12px;"><?= htmlspecialchars($p->category ?? '') ?></td>
                            <td style="font-family: var(--font-mono);">$<?= number_format((float)($p->price ?? 0), 2) ?></td>
                            <td>
                                <div class="admin-actions">
                                    <a href="?id=<?= $pid_enc ?>" class="holt-btn sm">Edit</a>
                                    <a href="?id=<?= $pid_enc ?>&action=delete"
                                       class="holt-btn sm danger"
                                       onclick="return confirm('Delete &quot;<?= htmlspecialchars(addslashes($p->name ?? '')) ?>&quot;?');">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

</body>
</html>