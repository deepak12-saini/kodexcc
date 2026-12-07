<?php
use App\Utility\ContainerTransit;
?>
<div class="lx-head">
	<div>
		<h1>Delivered</h1>
		<p>The timer is stopped. Days taken stays on the shipment.</p>
	</div>
</div>
<table class="lx-table">
	<thead>
		<tr>
			<th>Container / Customer</th>
			<th>To</th>
			<th>Left factory</th>
			<th>Delivered</th>
			<th>Days taken</th>
			<th></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ($items as $item): ?>
			<tr>
				<td>
					<a class="lx-no" href="<?php echo SITEURL; ?>logistics/shipments/form/<?php echo (int)$item->id; ?>"><?php echo h($item->container_no); ?></a>
					<div><?php echo h((string)$item->customer); ?></div>
				</td>
				<td><?php echo h((string)$item->destination); ?></td>
				<td><?php echo h(ContainerTransit::date($item->dispatched_on) !== '' ? date('d M', strtotime(ContainerTransit::date($item->dispatched_on))) : ''); ?></td>
				<td><?php echo h(ContainerTransit::date($item->delivered_on) !== '' ? date('d M Y', strtotime(ContainerTransit::date($item->delivered_on))) : ''); ?></td>
				<td><?php echo h(ContainerTransit::label((int)$item->days_taken)); ?></td>
				<?php echo $this->element('logistics_row_actions', ['item' => $item]); ?>
			</tr>
		<?php endforeach; ?>
		<?php if ($items === []): ?>
			<tr><td colspan="6">No delivered shipments yet.</td></tr>
		<?php endif; ?>
	</tbody>
</table>
