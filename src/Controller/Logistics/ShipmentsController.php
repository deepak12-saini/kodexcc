<?php
declare(strict_types=1);

namespace App\Controller\Logistics;

use App\Utility\ContainerSummary;
use App\Utility\ContainerTransit;

class ShipmentsController extends LogisticsController
{
    public function index(): void
    {
        $items = $this->fetchTable('IsoContainers')->find()
            ->orderBy(['IsoContainers.dispatched_on' => 'ASC', 'IsoContainers.id' => 'ASC'])
            ->all()
            ->toList();
        $this->set('items', $items);
        $this->set('counts', ContainerSummary::counts($items));
        $this->set('pageTitle', 'Container tracking');
    }

    public function form($id = null): ?\Cake\Http\Response
    {
        $table = $this->fetchTable('IsoContainers');
        $entity = $id ? $table->get($id) : $table->newEmptyEntity();
        $files = $id
            ? $this->fetchTable('IsoContainerFiles')->find()->where(['container_id' => (int)$id])->orderBy(['id' => 'DESC'])->all()
            : [];
        if ($this->request->is(['post', 'put'])) {
            $data = $this->request->getData();
            $containerNo = trim((string)($data['container_no'] ?? ''));
            $destination = trim((string)($data['destination'] ?? ''));
            $dispatched = trim((string)($data['dispatched_on'] ?? ''));
            if ($containerNo === '' || $destination === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dispatched)) {
                $this->Flash->error('Container number, destination, and the factory leave date are required.');
            } else {
                $fare = trim((string)($data['fare'] ?? ''));
                $patch = [
                    'container_no' => $containerNo,
                    'customer' => $this->blank($data['customer'] ?? ''),
                    'destination' => $destination,
                    'dispatched_on' => $dispatched,
                    'port_eta' => $this->dateOrNull($data['port_eta'] ?? ''),
                    'delivery_eta' => $this->dateOrNull($data['delivery_eta'] ?? ''),
                    'shipping_line' => $this->blank($data['shipping_line'] ?? ''),
                    'reference_no' => $this->blank($data['reference_no'] ?? ''),
                    'fare' => $fare === '' ? null : $fare,
                    'notes' => $this->blank($data['notes'] ?? ''),
                    'modified' => date('Y-m-d H:i:s'),
                ];
                if ($entity->isNew()) {
                    $patch['status'] = 'in_transit';
                    $patch['created'] = date('Y-m-d H:i:s');
                } elseif ((string)$entity->status === 'delivered' && $entity->delivered_on) {
                    $patch['days_taken'] = ContainerTransit::days($dispatched, $entity->delivered_on);
                }
                $entity = $table->patchEntity($entity, $patch);
                if ($table->save($entity)) {
                    if ($this->storeFiles((int)$entity->id) === false) {
                        return $this->redirect(['action' => 'form', $entity->id]);
                    }
                    $this->Flash->success('Shipment saved.');

                    return $this->redirect(['action' => 'index']);
                }
                $this->Flash->error('Could not save this shipment.');
            }
        }
        $this->set(compact('entity', 'files'));
        $this->set('pageTitle', $id ? 'Edit shipment' : 'Add shipment');

        return null;
    }

    public function deliver($id = null): ?\Cake\Http\Response
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('IsoContainers');
        $entity = $table->get((int)$id);
        $delivered = trim((string)$this->request->getData('delivered_on'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $delivered)) {
            $delivered = date('Y-m-d');
        }
        $left = ContainerTransit::date($entity->dispatched_on);
        if ($delivered < $left) {
            $this->Flash->error('The delivered date cannot be before the factory leave date.');

            return $this->redirect(['action' => 'index']);
        }
        $entity = $table->patchEntity($entity, [
            'status' => 'delivered',
            'delivered_on' => $delivered,
            'days_taken' => ContainerTransit::days($left, $delivered),
            'modified' => date('Y-m-d H:i:s'),
        ]);
        if ($table->save($entity)) {
            $this->Flash->success('Shipment marked delivered. The timer is stopped.');
        } else {
            $this->Flash->error('Could not mark this shipment delivered.');
        }

        return $this->redirect(['action' => 'index']);
    }

    public function delivered(): void
    {
        $items = $this->fetchTable('IsoContainers')->find()
            ->where(['IsoContainers.status' => 'delivered'])
            ->orderBy(['IsoContainers.delivered_on' => 'DESC', 'IsoContainers.id' => 'DESC'])
            ->all()
            ->toList();
        $this->set('items', $items);
        $this->set('pageTitle', 'Delivered shipments');
    }

    public function delete($id = null): ?\Cake\Http\Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $table = $this->fetchTable('IsoContainers');
        $entity = $table->get((int)$id);
        $files = $this->fetchTable('IsoContainerFiles')->find()->where(['container_id' => (int)$entity->id])->all();
        $paths = [];
        foreach ($files as $file) {
            $relative = str_replace('\\', '/', (string)$file->file_path);
            if (!str_starts_with($relative, 'files/logistics/') || str_contains($relative, '..')) {
                continue;
            }
            $paths[] = WWW_ROOT . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            $this->fetchTable('IsoContainerFiles')->delete($file);
        }
        $back = (string)$entity->status === 'delivered' ? 'delivered' : 'index';
        if ($table->delete($entity)) {
            foreach ($paths as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            $this->Flash->success('Shipment deleted.');
        } else {
            $this->Flash->error('Could not delete this shipment.');
        }

        return $this->redirect(['action' => $back]);
    }

    private function blank(mixed $value): ?string
    {
        $text = trim((string)$value);

        return $text === '' ? null : $text;
    }

    private function dateOrNull(mixed $value): ?string
    {
        $text = trim((string)$value);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $text) ? $text : null;
    }

    private function storeFiles(int $containerId): bool
    {
        $files = $this->request->getData('files');
        if ($files === null || $files === '') {
            $files = $this->request->getUploadedFiles()['files'] ?? null;
        }
        if ($files === null || $files === '') {
            return true;
        }
        if (!is_array($files)) {
            $files = [$files];
        }
        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'txt', 'csv'];
        $ready = [];
        foreach ($files as $file) {
            if (!is_object($file) || !method_exists($file, 'getError')) {
                continue;
            }
            $error = $file->getError();
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($error !== UPLOAD_ERR_OK) {
                $this->Flash->error('One file did not upload. Each file must be 25 MB or smaller.');

                return false;
            }
            $ext = strtolower(pathinfo((string)$file->getClientFilename(), PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                $this->Flash->error('Shipment files can be PDF, Word, Excel, a photo, or a text file.');

                return false;
            }
            if ((int)$file->getSize() > 25 * 1024 * 1024) {
                $this->Flash->error('Each file must be 25 MB or smaller.');

                return false;
            }
            $ready[] = [$file, $ext];
        }
        if ($ready === []) {
            return true;
        }
        $dir = WWW_ROOT . 'files' . DIRECTORY_SEPARATOR . 'logistics';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $table = $this->fetchTable('IsoContainerFiles');
        foreach ($ready as [$file, $ext]) {
            $original = (string)$file->getClientFilename();
            $safe = preg_replace('/[^A-Za-z0-9._-]/', '', $original) ?: ('file.' . $ext);
            $name = date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '_' . $safe;
            $file->moveTo($dir . DIRECTORY_SEPARATOR . $name);
            $table->save($table->newEntity([
                'container_id' => $containerId,
                'file_path' => 'files/logistics/' . $name,
                'original_name' => $original !== '' ? $original : $safe,
                'created' => date('Y-m-d H:i:s'),
            ]));
        }

        return true;
    }
}
