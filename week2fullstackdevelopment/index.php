<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Week 2 - Advanced PHP</title>
</head>
<body>
    <h1>Week 2 - Advanced PHP</h1>
    <p>Full Stack Web Development - Week 2 Tutorial</p>
    <?php

        //        $categories = ["Laptops", "Phones", "Accessories", "Audio"];
//         echo implode(",",($categories));
//         foreach ($categories as $value){ echo $value ."<br>";}
//         $product = [
//     "name" => "Wireless Mouse",
//     "price" => 850,
//     "stock" => 12];
// echo $product["name"];
// echo $product["price"];
// echo $product["stock"];

$products = [
    ["id" => 101, "name" => "Wireless Mouse", "category" => "Accessories", "price" => 850,  "stock" => 12],
    ["id" => 102, "name" => "USB-C Cable",         "category" => "Accessories", "price" => 350,  "stock" => 25],
    ["id" => 103, "name" => "Mechanical Keyboard", "category" => "Accessories", "price" => 3200, "stock" => 8],
    ["id" => 104, "name" => "27-inch Monitor",     "category" => "Displays",    "price" => 18500,"stock" => 5],
    ["id" => 105, "name" => "Laptop Stand",        "category" => "Furniture",   "price" => 1500, "stock" => 15]
];
//     $expensive = array_filter($products, fn($p) => $p["price"] > 500);

// foreach ($products as $p) {
//     echo "{$p['id']} | {$p['name']} | {$p['category']} | Rs. {$p['price']} | Stock: {$p['stock']}\n";
// }
//     
 $lowstock = array_filter($products, fn($p) => $p["stock"] < 10);
foreach ($lowstock as $p) {
    echo "{$p['id']} | {$p['name']} | {$p['category']} | Rs. {$p['price']} | Stock: {$p['stock']} <br>";
 }




?>
</body>
</html>


