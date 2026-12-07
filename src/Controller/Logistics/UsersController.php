<?php
declare(strict_types=1);

namespace App\Controller\Logistics;

class UsersController extends LogisticsController
{
    public function login()
    {
        if ($this->allowed()) {
            return $this->redirect(['controller' => 'Shipments', 'action' => 'index']);
        }
        if ($this->request->is('post')) {
            $username = trim((string)$this->request->getData('username'));
            $password = (string)$this->request->getData('password');
            $user = $this->fetchTable('HrUsers')->find()
                ->where([
                    'username' => $username,
                    'password' => $this->hashPassword($password),
                    'is_active' => 1,
                    'logistics_access' => 1,
                ])
                ->contain(['HrEmployees'])
                ->first();
            if (!$user) {
                $exists = $this->fetchTable('HrUsers')->find()
                    ->where([
                        'username' => $username,
                        'password' => $this->hashPassword($password),
                        'is_active' => 1,
                    ])
                    ->count();
                $this->Flash->error($exists
                    ? 'Your login cannot open container tracking. Ask the admin to turn on Container portal.'
                    : 'Invalid username or password.');
            } else {
                $user->last_login = date('Y-m-d H:i:s');
                $this->fetchTable('HrUsers')->save($user);
                $this->Session->write('is_logistics_user', 1);
                $this->Session->write('logistics_name', $user->hr_employee->full_name ?? $user->username);
                $this->Flash->success('Welcome to container tracking.');

                return $this->redirect(['controller' => 'Shipments', 'action' => 'index']);
            }
        }
        $this->set('pageTitle', 'Container tracking');
    }

    public function logout()
    {
        $this->Session->delete('is_logistics_user');
        $this->Session->delete('logistics_name');
        $this->Flash->success('Logged out.');

        return $this->redirect(['action' => 'login']);
    }
}
