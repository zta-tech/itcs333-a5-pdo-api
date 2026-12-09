
<?php
declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

function respond($status, $data)
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function getData()
{
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

function validate($data)
{
    $errors = [];

    $name = $data['name'] ?? '';
    $price = $data['price'] ?? null;
    $stock = $data['stock'] ?? 0;

    if (!is_string($name) || trim($name) === '' || strlen($name) > 100) {
        $errors['name'] = 'Invalid name';
    }

    if (
        $price === null ||
        !is_numeric($price) ||
        !is_finite((float) $price) ||
        (float) $price < 0
    ) {
        $errors['price'] = 'Invalid price';
    }

    if (
        filter_var($stock, FILTER_VALIDATE_INT) === false ||
        (int) $stock < 0
    ) {
        $errors['stock'] = 'Invalid stock';
    }

    return $errors;
}

$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

try {

    $connection = db();

    switch ($method) {

        case 'GET':

            if ($id !== null) {

                if (!ctype_digit((string) $id) || (int) $id < 1) {
                    respond(404, ['error' => 'not found']);
                }

                $query = $connection->prepare(
                    'SELECT * FROM products WHERE id = ?'
                );

                $query->execute([(int) $id]);
                $product = $query->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    respond(404, ['error' => 'not found']);
                }

                respond(200, $product);
            }

            $query = $connection->prepare('SELECT * FROM products');
            $query->execute();

            respond(200, $query->fetchAll(PDO::FETCH_ASSOC));

        case 'POST':

            $data = getData();
            $errors = validate($data);

            if (!empty($errors)) {
                respond(422, [
                    'error' => 'validation',
                    'fields' => $errors
                ]);
            }

            $query = $connection->prepare(
                'INSERT INTO products (name, price, stock)
                 VALUES (?, ?, ?)'
            );

            $query->execute([
                trim($data['name']),
                $data['price'],
                $data['stock'] ?? 0
            ]);

            $newId = $connection->lastInsertId();

            $query = $connection->prepare(
                'SELECT * FROM products WHERE id = ?'
            );

            $query->execute([$newId]);

            respond(201, $query->fetch(PDO::FETCH_ASSOC));

        case 'PUT':

            if (
                $id === null ||
                !ctype_digit((string) $id) ||
                (int) $id < 1
            ) {
                respond(404, ['error' => 'not found']);
            }

            $data = getData();
            $errors = validate($data);

            if (!empty($errors)) {
                respond(422, [
                    'error' => 'validation',
                    'fields' => $errors
                ]);
            }

            $query = $connection->prepare(
                'SELECT id FROM products WHERE id = ?'
            );

            $query->execute([(int) $id]);

            if (!$query->fetch()) {
                respond(404, ['error' => 'not found']);
            }

            $query = $connection->prepare(
                'UPDATE products
                 SET name = ?, price = ?, stock = ?
                 WHERE id = ?'
            );

            $query->execute([
                trim($data['name']),
                $data['price'],
                $data['stock'] ?? 0,
                (int) $id
            ]);

            $query = $connection->prepare(
                'SELECT * FROM products WHERE id = ?'
            );

            $query->execute([(int) $id]);

            respond(200, $query->fetch(PDO::FETCH_ASSOC));

        case 'DELETE':

            if (
                $id === null ||
                !ctype_digit((string) $id) ||
                (int) $id < 1
            ) {
                respond(404, ['error' => 'not found']);
            }

            $query = $connection->prepare(
                'DELETE FROM products WHERE id = ?'
            );

            $query->execute([(int) $id]);

            if ($query->rowCount() === 0) {
                respond(404, ['error' => 'not found']);
            }

            respond(200, ['deleted' => true]);

        default:

            respond(405, ['error' => 'method not allowed']);
    }

} catch (Throwable $e) {

    respond(500, ['error' => 'server error']);
}
