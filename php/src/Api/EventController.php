<?php

namespace SubTrack\Api;

use SubTrack\Database\ODBCConnection;

class EventController
{
    private ODBCConnection $db;

    public function __construct(ODBCConnection $db)
    {
        $this->db = $db;
    }

    public function index(): array
    {
        $result = $this->db->query(
            'SELECT e.id, e.subscriber_id, s.email AS subscriber_email, e.event_type, e.old_plan_id, e.new_plan_id, e.details, e.created_at
            FROM events e
            JOIN subscribers s ON s.id = e.subscriber_id
            ORDER BY e.created_at DESC
            LIMIT 50'
        );

        $events = $this->db->fetchAll($result);
        foreach ($events as &$event) {
            if (isset($event['details']) && is_string($event['details'])) {
                $event['details'] = json_decode($event['details'], true) ?? $event['details'];
            }
        }

        return ['data' => $events];
    }
}
