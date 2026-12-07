<?php
use App\Utility\ContainerSummary;
use App\Utility\ContainerTransit;

$counts = $counts ?? ['active' => 0, 'arriving' => 0, 'delayed' => 0, 'missing' => 0];
$active = [];
$attention = [];
$yesterday = [];
foreach ($items as $item) {
    if (ContainerSummary::deliveredYesterday($item)) {
        $yesterday[] = $item;
    }
    if (!ContainerSummary::delivered($item)) {
        $active[] = $item;
        $line = ContainerSummary::attention($item);
        if ($line !== '') {
            $attention[] = [
                'id' => (int)$item->id,
                'text' => $item->container_no . ' — ' . $line,
                'flags' => ContainerSummary::flags($item),
                'search' => strtolower($item->container_no . ' ' . (string)$item->customer . ' ' . (string)$item->destination . ' ' . $line),
            ];
        }
    }
}
?>
<div class="lx-head">
	<div>
		<h1>Containers at a glance</h1>
		<p><?php echo date('d F Y'); ?>. Port arrival, delivery date, and what needs a look.</p>
	</div>
	<a class="lx-add" href="<?php echo SITEURL; ?>logistics/shipments/form">+ Add shipment</a>
</div>
<div class="lx-cards">
	<button type="button" class="lx-card active is-on" data-filter="active"><span>Active</span><b><?php echo (int)$counts['active']; ?></b><small>In transit now</small></button>
	<button type="button" class="lx-card soon" data-filter="soon"><span>Arriving soon</span><b><?php echo (int)$counts['arriving']; ?></b><small>Delivery within 3 days</small></button>
	<button type="button" class="lx-card late" data-filter="delayed"><span>Delayed</span><b><?php echo (int)$counts['delayed']; ?></b><small>A date has passed</small></button>
	<button type="button" class="lx-card miss" data-filter="missing"><span>ETA missing</span><b><?php echo (int)$counts['missing']; ?></b><small>Port or delivery date empty</small></button>
</div>
<section class="lx-board">
	<div class="lx-board-head">
		<h2>In transit</h2>
		<input class="lx-search" type="search" placeholder="Search container or customer" data-search>
	</div>
<table class="lx-table">
	<thead>
		<tr>
			<th>Container / Customer</th>
			<th>To</th>
			<th>Left factory</th>
			<th>Port ETA</th>
			<th>Delivery ETA</th>
			<th>Update</th>
			<th></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ($active as $item): ?>
			<?php $href = SITEURL . 'logistics/shipments/form/' . (int)$item->id; ?>
			<tr data-flags="<?php echo h(ContainerSummary::flags($item)); ?>" data-text="<?php echo h(strtolower($item->container_no . ' ' . (string)$item->customer . ' ' . (string)$item->destination)); ?>" data-href="<?php echo h($href); ?>">
				<td>
					<a class="lx-no" href="<?php echo h($href); ?>"><?php echo h($item->container_no); ?></a>
					<div><?php echo h((string)$item->customer); ?></div>
					<div class="lx-muted">Last update: <?php echo h(ContainerSummary::updatedAt($item)); ?></div>
				</td>
				<td><?php echo h((string)$item->destination); ?></td>
				<td><?php echo h(ContainerSummary::showDate($item->dispatched_on)); ?></td>
				<td><?php echo h(ContainerSummary::showDate($item->port_eta ?? '')); ?></td>
				<td><?php echo h(ContainerSummary::showDate($item->delivery_eta ?? '')); ?></td>
				<td><span class="lx-pill <?php echo h(ContainerSummary::tone($item)); ?>"><?php echo h(ContainerSummary::updateLabel($item)); ?></span></td>
				<?php echo $this->element('logistics_row_actions', ['item' => $item]); ?>
			</tr>
		<?php endforeach; ?>
		<tr data-empty hidden><td colspan="7">No shipments match this view.</td></tr>
	</tbody>
</table>
</section>
<div class="lx-lower">
<div class="lx-panel warn">
	<h2>Needs attention</h2>
	<?php if ($attention === []): ?>
		<div data-attention-empty>Nothing needs attention.</div>
	<?php endif; ?>
	<?php foreach ($attention as $line): ?>
		<div data-flags="<?php echo h($line['flags']); ?>" data-text="<?php echo h($line['search']); ?>"><a class="lx-no" href="<?php echo SITEURL; ?>logistics/shipments/form/<?php echo (int)$line['id']; ?>"><?php echo h($line['text']); ?></a></div>
	<?php endforeach; ?>
</div>
<div class="lx-panel done">
	<h2>Delivered yesterday: <?php echo count($yesterday); ?> container<?php echo count($yesterday) === 1 ? '' : 's'; ?></h2>
	<?php foreach ($yesterday as $item): ?>
		<div><a class="lx-no" href="<?php echo SITEURL; ?>logistics/shipments/form/<?php echo (int)$item->id; ?>"><?php echo h($item->container_no); ?></a> — <?php echo h((string)$item->destination); ?> — <?php echo h(ContainerTransit::label((int)$item->days_taken)); ?></div>
	<?php endforeach; ?>
</div>
</div>
<p class="lx-foot">Port ETA is arrival at the port. Delivery ETA is arrival at the customer.</p>
<script>
(function () {
	var filter = 'active';
	var search = '';
	var cards = document.querySelectorAll('[data-filter]');
	var rows = document.querySelectorAll('tr[data-flags]');
	var notes = document.querySelectorAll('.lx-panel.warn [data-flags]');
	function apply() {
		var shown = 0;
		rows.forEach(function (row) {
			var flags = row.getAttribute('data-flags') || '';
			var text = row.getAttribute('data-text') || '';
			var ok = flags.indexOf(filter) !== -1 && text.indexOf(search) !== -1;
			row.hidden = !ok;
			if (ok) { shown++; }
		});
		var empty = document.querySelector('[data-empty]');
		if (empty) { empty.hidden = shown !== 0; }
		notes.forEach(function (note) {
			var flags = note.getAttribute('data-flags') || '';
			var text = note.getAttribute('data-text') || '';
			var flagOk = filter === 'active' || flags.indexOf(filter) !== -1;
			note.hidden = !flagOk || text.indexOf(search) === -1;
		});
	}
	cards.forEach(function (card) {
		card.addEventListener('click', function () {
			filter = card.getAttribute('data-filter');
			cards.forEach(function (other) { other.classList.toggle('is-on', other === card); });
			apply();
		});
	});
	var box = document.querySelector('[data-search]');
	if (box) {
		box.addEventListener('input', function () {
			search = box.value.trim().toLowerCase();
			apply();
		});
	}
	rows.forEach(function (row) {
		row.addEventListener('click', function (event) {
			if (event.target.closest('a, button, form')) { return; }
			window.location = row.getAttribute('data-href');
		});
	});
})();
</script>
