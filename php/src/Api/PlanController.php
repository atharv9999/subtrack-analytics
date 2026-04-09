<?php

namespace SubTrack\Api;

use SubTrack\Database\ODBCConnection;

class PlanController
{
    private ODBCConnection $db;

    public function __construct(ODBCConnection $db)
    {
        $this->db = $db;
    }

    public function index(): array
    {
        $result = $this->db->query('SELECT id, name, price, interval, description FROM plans ORDER BY price ASC');
        return ['data' => $this->db->fetchAll($result)];
    }

    public function breakdown(): array
    {
        $result = $this->db->query('SELECT name, subscriber_count, plan_revenue FROM active_by_plan ORDER BY plan_revenue DESC');
        return ['data' => $this->db->fetchAll($result)];
    }
}
