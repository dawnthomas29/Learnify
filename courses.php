<?php
$streams = [
    "Bio Science" => "🧬",
    "Computer Science" => "💻",
    "Humanities" => "📚",
    "Commerce" => "💼",
    "All Streams" => "🌐"
];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Select Stream</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f6f9; text-align: center; padding: 40px; }
        h2 { margin-bottom: 30px; color: #333; }
        .container { display: flex; justify-content: center; flex-wrap: wrap; gap: 30px; }
        .card {
            width: 200px;
            height: 200px;
            background-color: white;
            border-radius: 16px;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s;
            text-decoration: none;
            color: inherit;
        }
        .card:hover {
            transform: translateY(-5px);
            background-color: #f0f8ff;
        }
        .icon { font-size: 50px; margin-bottom: 15px; }
        .title { font-size: 18px; font-weight: 600; color: #333; }
    </style>
</head>
<body>

<h2>Select a Stream to Explore Courses</h2>
<div class="container">
    <?php foreach ($streams as $stream => $icon): ?>
        <a href="courses-lists.php?stream=<?= urlencode($stream) ?>" class="card">
            <div class="icon"><?= $icon ?></div>
            <div class="title"><?= $stream ?></div>
        </a>
    <?php endforeach; ?>
</div>

</body>
</html>
