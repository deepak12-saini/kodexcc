<td class="lx-actions">
	<a class="lx-act" href="<?php echo SITEURL; ?>logistics/shipments/form/<?php echo (int)$item->id; ?>">Edit</a>
	<?php echo $this->Form->postLink('Delete', ['prefix' => 'Logistics', 'controller' => 'Shipments', 'action' => 'delete', $item->id], [
        'confirm' => 'Delete ' . $item->container_no . '? Its documents are removed too.',
        'class' => 'lx-act danger',
        'block' => false,
    ]); ?>
</td>
