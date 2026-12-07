<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class IsoContainerFilesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('iso_container_files');
        $this->setPrimaryKey('id');
        $this->setDisplayField('original_name');
    }
}
