<?php

namespace SubTrack\Api;

use SubTrack\Database\ODBCConnection;
use SubTrack\Validation\Validator;
use Exception;

class SubscriberController
{
    private ODBCConnection $db;

    public function __construct(ODBCConnection $db)
    {
        $this->db = $db;
    }

    public function index(): array
    {
        $result = $this->db->query(
            'SELECT sd.id, sd.email, sd.status, sd.created_at, sd.cancelled_at, sd.plan_id, sd.plan_name, sd.price AS plan_price, p.interval AS plan_interval FROM subscriber_details sd JOIN plans p ON sd.plan_id = p.id ORDER BY sd.created_at DESC'
        );

        return ['data' => $this->db->fetchAll($result)];
    }

    public function store(array $payload): array
    {
        $email = Validator::sanitizeString($payload['email'] ?? '');
        $planId = $payload['plan_id'] ?? null;

        if ($email === '' || !Validator::validateEmail($email)) {
            throw new Exception('A valid email is required.');
        }

        if ($planId === null || !Validator::validatePlanId($planId)) {
            throw new Exception('A valid plan_id is required.');
        }

        $plan = $this->fetchPlan((int) $planId);
        if ($plan === null) {
            throw new Exception('Plan not found.');
        }

        $subscriberId = $this->db->insert('subscribers', [
            'email' => $email,
            'plan_id' => (int) $planId,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return ['subscriber' => $this->getSubscriber((int) $subscriberId)];
    }

    public function update(int $id, array $payload): array
    {
        $subscriber = $this->getSubscriber($id);
        if ($subscriber === null) {
            throw new Exception('Subscriber not found.');
        }

        $action = Validator::sanitizeString($payload['action'] ?? '');
        if (!Validator::validateAction($action)) {
            throw new Exception('Action must be cancel or upgrade.');
        }

        if ($action === 'cancel') {
            $this->db->update('subscribers', [
                'status' => 'cancelled',
                'cancelled_at' => date('Y-m-d H:i:s'),
            ], ['id' => $id]);
        }

        if ($action === 'upgrade') {
            $planId = $payload['plan_id'] ?? null;
            if ($planId === null || !Validator::validatePlanId($planId)) {
                throw new Exception('A valid plan_id is required for upgrade.');
            }

            $existingPlanId = (int) $subscriber['plan_id'];
            $newPlanId = (int) $planId;
            if ($existingPlanId === $newPlanId) {
                throw new Exception('Subscriber already has the requested plan.');
            }

            if ($this->fetchPlan($newPlanId) === null) {
                throw new Exception('Requested plan does not exist.');
            }

            $this->db->update('subscribers', ['plan_id' => $newPlanId], ['id' => $id]);
        }

        return ['subscriber' => $this->getSubscriber($id)];
    }

    private function fetchPlan(int $planId): ?array
    {
        $result = $this->db->query('SELECT * FROM plans WHERE id = :id', ['id' => $planId]);
        return $this->db->fetchOne($result) ?: null;
    }

    private function getSubscriber(int $id): ?array
    {
        $result = $this->db->query('SELECT * FROM subscriber_details WHERE id = :id', ['id' => $id]);
        return $this->db->fetchOne($result) ?: null;
    }
}
