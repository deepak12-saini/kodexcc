<?php
declare(strict_types=1);

namespace App\Controller\Logistics;

use App\Controller\AppController;
use Cake\Event\EventInterface;
use Cake\Http\Exception\RedirectException;
use Cake\Routing\Router;

class LogisticsController extends AppController
{
    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);
        $this->callConstants();
        $action = (string)$this->request->getParam('action');
        $controller = (string)$this->request->getParam('controller');
        $isLogin = $controller === 'Users' && $action === 'login';
        $this->viewBuilder()->setLayout($isLogin ? 'logistics_login' : 'logistics_layout');
        $this->viewBuilder()->addHelper('Form');
        if (!$isLogin && !$this->allowed()) {
            $this->Flash->error('You need to be logged in to open container tracking.');
            throw new RedirectException(Router::url(['prefix' => 'Logistics', 'controller' => 'Users', 'action' => 'login']));
        }
    }

    protected function allowed(): bool
    {
        return (bool)$this->Session->read('is_admin') || (bool)$this->Session->read('is_logistics_user');
    }

    protected function hashPassword(string $plain): string
    {
        return hash('sha256', $plain);
    }
}
