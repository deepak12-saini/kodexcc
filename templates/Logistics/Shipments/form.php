<?php
use App\Utility\ContainerTransit;

$date = function ($value): string {
    return ContainerTransit::date($value);
};
$inTransit = (string)($entity->status ?? 'in_transit') !== 'delivered';
?>
<div class="kx-sheet">
	<?php echo $this->Form->create(null, ['class' => 'kx-form', 'type' => 'file']); ?>
		<div class="kx-card">
			<h1><?php echo h($pageTitle); ?></h1>
			<p class="kx-lead">Port ETA is arrival at the port. Delivery ETA is arrival at the customer. The timer starts on the day it leaves the factory.</p>
			<div class="kx-grid">
				<label class="kx-field"><span>Container number<span class="kx-req">*</span></span><input name="container_no" required value="<?php echo h($entity->container_no ?? ''); ?>" placeholder="For example MSKU1234567"></label>
				<label class="kx-field"><span>Customer</span><input name="customer" value="<?php echo h($entity->customer ?? ''); ?>"></label>
				<label class="kx-field"><span>Destination<span class="kx-req">*</span></span><input name="destination" required value="<?php echo h($entity->destination ?? ''); ?>" placeholder="City or country"></label>
				<label class="kx-field"><span>Left factory<span class="kx-req">*</span></span><input name="dispatched_on" type="date" required value="<?php echo h($date($entity->dispatched_on ?? '')); ?>"></label>
				<label class="kx-field"><span>Port ETA</span><input name="port_eta" type="date" value="<?php echo h($date($entity->port_eta ?? '')); ?>"></label>
				<label class="kx-field"><span>Delivery ETA</span><input name="delivery_eta" type="date" value="<?php echo h($date($entity->delivery_eta ?? '')); ?>"></label>
				<label class="kx-field"><span>Shipping line</span><input name="shipping_line" value="<?php echo h($entity->shipping_line ?? ''); ?>"></label>
				<label class="kx-field"><span>Booking or BL number</span><input name="reference_no" value="<?php echo h($entity->reference_no ?? ''); ?>"></label>
				<label class="kx-field"><span>Fare</span><input name="fare" inputmode="decimal" value="<?php echo h($entity->fare !== null && $entity->fare !== '' ? (string)$entity->fare : ''); ?>" placeholder="Optional amount"></label>
				<label class="kx-field kx-span"><span>Shipment documents</span>
					<input type="file" name="files[]" multiple>
					<span class="kx-hint">Add one or more files. PDF, Word, Excel, or a photo. Files already saved stay on the shipment.</span>
				</label>
				<?php if (!empty($files) && count($files)): ?>
					<div class="kx-field kx-span">
						<?php foreach ($files as $file): ?>
							<div><a href="<?php echo SITEURL . h((string)$file->file_path); ?>" target="_blank"><?php echo h($file->original_name); ?></a></div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<label class="kx-field kx-span"><span>Notes</span><textarea name="notes" rows="3"><?php echo h($entity->notes ?? ''); ?></textarea></label>
			</div>
			<div class="kx-actions">
				<button class="kx-btn kx-btn-primary" type="submit">Save</button>
				<a class="kx-btn kx-btn-ghost" href="<?php echo SITEURL; ?>logistics">Back</a>
			</div>
		</div>
	<?php echo $this->Form->end(); ?>
	<?php if (!$entity->isNew() && $inTransit): ?>
		<div class="kx-card">
			<h1>Mark delivered</h1>
			<p class="kx-lead">This stops the timer and keeps the number of days taken.</p>
			<?php echo $this->Form->create(null, ['url' => ['action' => 'deliver', $entity->id], 'class' => 'kx-form']); ?>
				<label class="kx-field"><span>Delivered on</span><input type="date" name="delivered_on" value="<?php echo h(date('Y-m-d')); ?>"></label>
				<div class="kx-actions"><button class="kx-btn kx-btn-primary" type="submit">Mark delivered</button></div>
			<?php echo $this->Form->end(); ?>
		</div>
	<?php elseif (!$entity->isNew()): ?>
		<div class="kx-card"><p class="kx-lead">Delivered on <?php echo h($date($entity->delivered_on ?? '')); ?>. Days taken: <?php echo (int)$entity->days_taken; ?>.</p></div>
	<?php endif; ?>
</div>
