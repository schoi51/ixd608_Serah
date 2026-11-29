<?php
include "../lib/php/functions.php";

$pdo = makePDOConn();
$message = "";
$error = "";

$action = $_GET['action'] ?? '';
$id_param = $_GET['id'] ?? null;

// CREATE / UPDATE 처리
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

// DELETE 처리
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

// 전체 상품 목록 조회
$stmt_all = $pdo->query("SELECT * FROM products ORDER BY id ASC");
$products = $stmt_all->fetchAll();

// 단일 상품 조회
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
    <style>
        * {
            box-sizing: border-box;
            border-radius: 0;
        }
        body {
            background: #faf9f6;
            color: #111111;
            line-height: 1.6;
        }
        .admin-wrap {
            max-width: 1120px;
            margin: 0 auto;
            padding: 3.5rem 2rem 5rem 2rem;
        }
        .admin-topbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 1.25rem;
            padding-bottom: 1.5rem;
            margin-bottom: 2.5rem;
            border-bottom: 1px solid #dcd6cd;
        }
        .admin-badge {
            font-family: var(--font-mono);
            font-size: 11px;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #666666;
            margin-bottom: 0.4rem;
        }
        .admin-title {
            margin: 0;
            font-size: 28px;
            font-weight: 500;
            letter-spacing: -0.01em;
        }

        /* 버튼 스타일 (HOLT 미니멀 톤) */
        .holt-btn {
            display: inline-block;
            text-decoration: none;
            font-family: var(--font-mono);
            font-size: 11px;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            padding: 0.75rem 1.35rem;
            border: 1px solid #111111;
            background: #ffffff;
            color: #111111;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .holt-btn:hover {
            background: #111111;
            color: #ffffff;
        }
        .holt-btn.primary {
            background: #111111;
            color: #ffffff;
            border-color: #111111;
        }
        .holt-btn.primary:hover {
            background: var(--color-secondary, #ff6b00);
            border-color: var(--color-secondary, #ff6b00);
            color: #ffffff;
        }
        .holt-btn.sm {
            padding: 0.55rem 1rem;
            font-size: 10px;
        }
        .holt-btn.danger:hover {
            background: var(--color-secondary, #ff6b00);
            border-color: var(--color-secondary, #ff6b00);
            color: #ffffff;
        }

        /* 목록 테이블 */
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
            border: 1px solid #dcd6cd;
        }
        .admin-table th,
        .admin-table td {
            padding: 1.15rem 1.25rem;
            text-align: left;
            border-bottom: 1px solid #dcd6cd;
            vertical-align: middle;
            font-size: 14px;
        }
        .admin-table th {
            font-family: var(--font-mono);
            font-size: 11px;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            background: #f3f1ec;
            color: #333333;
        }
        .admin-table tr:last-child td {
            border-bottom: none;
        }
        .admin-thumb {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border: 1px solid #dcd6cd;
            display: block;
            background: #f3f1ec;
        }
        .admin-actions {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            align-items: center;
        }

        /* Edit / New 레이아웃 */
        .editor-grid {
            display: grid;
            grid-template-columns: 340px 1fr;
            gap: 2.5rem;
            align-items: start;
        }
        .preview-card {
            background: #ffffff;
            border: 1px solid #dcd6cd;
            padding: 1.75rem;
        }
        .preview-box {
            width: 100%;
            aspect-ratio: 1 / 1;
            border: 1px solid #dcd6cd;
            background: #f3f1ec;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        .preview-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .preview-meta-row {
            margin-top: 0.5rem;
            font-family: var(--font-mono);
            font-size: 12px;
            color: #666666;
        }

        .editor-form {
            background: #ffffff;
            border: 1px solid #dcd6cd;
            padding: 2.25rem;
        }
        .field-group {
            margin-bottom: 1.75rem;
        }
        .field-label {
            display: block;
            font-family: var(--font-mono);
            font-size: 11px;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #333333;
            margin-bottom: 0.65rem;
        }
        .field-input {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 1px solid #dcd6cd;
            background: #faf9f6;
            color: #111111;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.2s ease, background 0.2s ease;
        }
        .field-input:focus {
            outline: none;
            border-color: #111111;
            background: #ffffff;
        }
        textarea.field-input {
            min-height: 120px;
            resize: vertical;
            line-height: 1.65;
        }
        .form-footer-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
            margin-top: 2.25rem;
            padding-top: 1.75rem;
            border-top: 1px solid #dcd6cd;
        }

        /* 알림 박스 */
        .notice-ok {
            border: 1px solid #111111;
            background: #ffffff;
            padding: 1rem 1.25rem;
            margin-bottom: 2rem;
            font-size: 14px;
        }
        .notice-err {
            border: 1px solid var(--color-secondary, #ff6b00);
            background: #fff5f2;
            color: var(--color-secondary, #ff6b00);
            padding: 1rem 1.25rem;
            margin-bottom: 2rem;
            font-size: 14px;
        }

        @media (max-width: 860px) {
            .admin-wrap {
                padding: 2.5rem 1.25rem 4rem 1.25rem;
            }
            .editor-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            .editor-form,
            .preview-card {
                padding: 1.5rem;
            }
            .admin-table th:nth-child(4),
            .admin-table td:nth-child(4),
            .admin-table th:nth-child(5),
            .admin-table td:nth-child(5) {
                display: none;
            }
        }
    </style>
</head>
<body>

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