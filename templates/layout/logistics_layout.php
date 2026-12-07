<?php
$action = (string)$this->request->getParam('action');
$controller = (string)$this->request->getParam('controller');
$onDashboard = $controller === 'Shipments' && $action === 'index';
$onDelivered = $controller === 'Shipments' && $action === 'delivered';
$onAdd = $controller === 'Shipments' && $action === 'form' && !$this->request->getParam('pass');
$name = (string)($this->request->getSession()->read('logistics_name') ?: '');
if ($name === '' && $this->request->getSession()->read('is_admin')) {
    $name = 'Admin';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo h($pageTitle ?? 'Container tracking'); ?></title>
	<link rel="icon" href="<?php echo SITEURL; ?>favicon.png" type="image/png">
	<link rel="stylesheet" href="<?php echo SITEURL; ?>css/admin-forms.css?v=4">
	<link rel="stylesheet" href="<?php echo SITEURL; ?>css/logistics.css?v=4">
</head>
<body>
	<input class="lx-nav-check" type="checkbox" id="lx-nav">
	<aside class="lx-side">
		<a class="lx-brand" href="<?php echo SITEURL; ?>logistics">
			<strong>KODEX</strong>
			<span>Container tracking</span>
		</a>
		<nav>
			<a class="<?php echo $onDashboard ? 'is-on' : ''; ?>" href="<?php echo SITEURL; ?>logistics"><i></i>Dashboard</a>
			<a class="<?php echo $onDelivered ? 'is-on' : ''; ?>" href="<?php echo SITEURL; ?>logistics/shipments/delivered"><i></i>Delivered</a>
			<a class="<?php echo $onAdd ? 'is-on' : ''; ?>" href="<?php echo SITEURL; ?>logistics/shipments/form"><i></i>Add shipment</a>
			<?php if ($this->request->getSession()->read('is_admin')): ?>
				<a href="<?php echo SITEURL; ?>admin"><i></i>Admin</a>
			<?php endif; ?>
		</nav>
		<div class="lx-side-foot">
			<?php if ($name !== ''): ?><div class="lx-who"><?php echo h($name); ?></div><?php endif; ?>
			<?php if ($this->request->getSession()->read('is_logistics_user')): ?>
				<a href="<?php echo SITEURL; ?>logistics/users/logout">Log out</a>
			<?php endif; ?>
		</div>
	</aside>
	<div class="lx-main">
		<label class="lx-nav-btn" for="lx-nav">Menu</label>
		<main class="lx-wrap">
			<?php echo $this->Flash->render(); ?>
			<?php echo $this->fetch('content'); ?>
		</main>
	</div>
</body>
</html>
