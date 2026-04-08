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
}
