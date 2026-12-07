<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Container tracking</title>
	<link rel="icon" href="<?php echo SITEURL; ?>favicon.png" type="image/png">
	<style>
		body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f3f6f1; font-family: "Segoe UI", system-ui, sans-serif; color: #1c2b24; }
		.card { width: 380px; max-width: calc(100% - 32px); background: #fff; border: 1px solid #e3ebe4; border-radius: 16px; padding: 28px; box-shadow: 0 10px 30px rgba(22, 48, 40, .06); }
		.mark { margin: 0 0 8px; font-size: 22px; letter-spacing: .14em; font-weight: 800; color: #1e4d3c; } h1 { margin: 12px 0 4px; font-size: 22px; color: #163028; } p { margin: 0 0 16px; color: #6b7280; }
		label { display: block; margin-bottom: 12px; font-size: 13px; font-weight: 700; }
		input { width: 100%; box-sizing: border-box; margin-top: 6px; height: 42px; border: 1px solid #e3ebe4; border-radius: 8px; padding: 0 12px; font: inherit; }
		button { width: 100%; height: 44px; border: 0; border-radius: 8px; background: #2f6b45; color: #fff; font: inherit; font-weight: 700; cursor: pointer; }
	</style>
</head>
<body>
	<div class="card">
		<div class="mark">KODEX</div>
		<?php echo $this->Flash->render(); ?>
		<?php echo $this->fetch('content'); ?>
	</div>
</body>
</html>
