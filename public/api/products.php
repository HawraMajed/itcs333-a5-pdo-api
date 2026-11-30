<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {

    if (isset($_GET['id'])) {

        $stmt = $pdo->prepare(
            "SELECT * FROM products WHERE id = ?"
        );

        $stmt->execute([$_GET['id']]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
        } else {
            http_response_code(200);
            echo json_encode($product);
        }

    } else {

        $stmt = $pdo->prepare("SELECT * FROM products");
        $stmt->execute();

        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        http_response_code(200);
        echo json_encode($products);
    }

    exit;
}
if ($method === 'POST') {

    $data = json_decode(file_get_contents('php://input'), true);

    $name = $data['name'] ?? '';
    $price = $data['price'] ?? null;
    $stock = $data['stock'] ?? 0;

    $errors = [];

    if (!is_string($name) || trim($name) === '' || strlen($name) > 100) {
        $errors['name'] = 'Invalid name';
    }

    if (!is_numeric($price) || $price < 0) {
        $errors['price'] = 'Invalid price';
    }

    if (!is_int($stock) || $stock < 0) {
        $errors['stock'] = 'Invalid stock';
    }

    if (!empty($errors)) {
        http_response_code(422);

        echo json_encode([
            'error' => 'validation',
            'fields' => $errors
        ]);

        exit;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO products (name, price, stock)
         VALUES (?, ?, ?)"
    );

    $stmt->execute([$name, $price, $stock]);

    http_response_code(201);

    echo json_encode([
        'id' => (int) $pdo->lastInsertId(),
        'name' => $name,
        'price' => (float) $price,
        'stock' => $stock
    ]);

    exit;
}
if ($method === 'PUT') {

    $id = $_GET['id'] ?? null;

    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE id = ?"
    );

    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $name = $data['name'] ?? '';
    $price = $data['price'] ?? null;
    $stock = $data['stock'] ?? 0;

    $errors = [];

    if (!is_string($name) || trim($name) === '' || strlen($name) > 100) {
        $errors['name'] = 'Invalid name';
    }

    if (!is_numeric($price) || $price < 0) {
        $errors['price'] = 'Invalid price';
    }

    if (!is_int($stock) || $stock < 0) {
        $errors['stock'] = 'Invalid stock';
    }

    if (!empty($errors)) {
        http_response_code(422);

        echo json_encode([
            'error' => 'validation',
            'fields' => $errors
        ]);

        exit;
    }

    $stmt = $pdo->prepare(
        "UPDATE products
         SET name = ?, price = ?, stock = ?
         WHERE id = ?"
    );

    $stmt->execute([$name, $price, $stock, $id]);

    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE id = ?"
    );

    $stmt->execute([$id]);

    http_response_code(200);
    echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));

    exit;
}
if ($method === 'DELETE') {

    $id = $_GET['id'] ?? null;

    $stmt = $pdo->prepare(
        "DELETE FROM products WHERE id = ?"
    );

    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
    } else {
        http_response_code(200);
        echo json_encode(['deleted' => true]);
    }

    exit;
}

http_response_code(405);
echo json_encode(['error' => 'method not allowed']);