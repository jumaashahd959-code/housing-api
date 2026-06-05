
<?php


$data = [

"owner_id" => 1,

"address" => "Nablus",

"price" => 1200

];



$options = [

"http" => [

"method" => "POST",

"header" => "Content-Type: application/json",

"content" => json_encode($data)

]

];



$context = stream_context_create($options);



$result = file_get_contents("http://localhost/housing_api/add_apartment.php", false, $context);



echo $result;


?>

