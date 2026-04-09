<?php

namespace SubTrack\Api;

use SubTrack\Database\ODBCConnection;
use Exception;

class MetricsController
{
    private ODBCConnection $db;

    public function __construct(ODBCConnection $db)
    {
        $this->db = $db;
    }

    public function index(): array
    {
        $result = $this->db->query('SELECT mrr, active_count, churn_rate, plan_breakdown, calculated_at FROM metrics_snapshot ORDER BY calculated_at DESC LIMIT 1');
        $metrics = $this->db->fetchOne($result);

        if ($metrics === false || $metrics === null) {
            throw new Exception('No metrics available.');
        }

        return ['data' => $metrics];
    }

    public function history(): array
{
    // Alias calculated_at AS snapshot_date to match your JavaScript
    $result = $this->db->query('SELECT mrr, calculated_at AS snapshot_date FROM metrics_snapshot ORDER BY calculated_at DESC LIMIT 12');
    $history = $this->db->fetchAll($result);

    return ['data' => $history];
}
}
