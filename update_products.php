<?php
$products = json_decode(file_get_contents('products.json'), true);

$action = $_POST['action'] ?? '';

if($action == 'add'){
    $new = [
        "id" => count($products)+1,
        "name" => $_POST['name'],
        "price" => $_POST['price'],
        "image" => $_POST['image'],
        "category" => $_POST['category']
    ];
    $products[] = $new;
} elseif($action == 'edit'){
    $index = $_POST['index'];
    $products[$index] = [
        "id" => $products[$index]['id'],
        "name" => $_POST['name'],
        "price" => $_POST['price'],
        "image" => $_POST['image'],
        "category" => $_POST['category']
    ];
} elseif($action == 'delete'){
    $index = $_POST['index'];
    array_splice($products, $index, 1);
}

// حفظ التغييرات في JSON
file_put_contents('products.json', json_encode($products, JSON_PRETTY_PRINT));

header("Location: admin.php");
exit;
?>
