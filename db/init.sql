-- SubTrack Database Initialization Script
-- Learning Concepts: SQL Tables, Functions, Triggers, Indexes, Views, Types
-- Executed automatically by Docker on first startup

-- ============================================================================
-- 1. TABLES
-- ============================================================================

-- Plans table: Available subscription tiers
-- Learning: Basic table definition, PRIMARY KEY, UNIQUE constraints
CREATE TABLE plans (
    id SERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    price DECIMAL(10, 2) NOT NULL,
    interval VARCHAR(20) DEFAULT 'month', -- 'month' or 'year'
    description TEXT,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Subscribers table: One row per subscriber
-- Learning: FOREIGN KEY relationships, CHECK constraints, DEFAULT values
CREATE TABLE subscribers (
    id SERIAL PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    plan_id INTEGER NOT NULL REFERENCES plans(id) ON DELETE RESTRICT,
    status VARCHAR(20) DEFAULT 'active', -- 'active', 'cancelled', 'paused'
    created_at TIMESTAMP DEFAULT NOW(),
    cancelled_at TIMESTAMP,
    CHECK (status IN ('active', 'cancelled', 'paused'))
);

-- Events table: Audit log of subscription changes
-- Learning: Event sourcing pattern, timestamps for audit trails
CREATE TABLE events (
    id SERIAL PRIMARY KEY,
    subscriber_id INTEGER NOT NULL REFERENCES subscribers(id) ON DELETE CASCADE,
    event_type VARCHAR(50) NOT NULL, -- 'subscribed', 'upgraded', 'downgraded', 'cancelled'
    old_plan_id INTEGER REFERENCES plans(id),
    new_plan_id INTEGER REFERENCES plans(id),
    details JSONB, -- Additional event metadata
    created_at TIMESTAMP DEFAULT NOW()
);

-- Metrics snapshot: Latest calculated metrics
-- Learning: Denormalization for performance, storing computed values
CREATE TABLE metrics_snapshot (
    id SERIAL PRIMARY KEY,
    mrr DECIMAL(15, 2), -- Monthly Recurring Revenue
    active_count INTEGER,
    churn_rate DECIMAL(5, 2), -- Percentage
    plan_breakdown JSONB, -- { "Basic": 10, "Pro": 25, "Enterprise": 5 }
    calculated_at TIMESTAMP DEFAULT NOW()
);

-- ============================================================================
-- 2. INDEXES
-- ============================================================================
-- Learning: Query optimization, index usage for WHERE clauses and JOINs

-- Frequently queried by status
CREATE INDEX idx_subscribers_status ON subscribers(status);

-- Frequently joined
CREATE INDEX idx_subscribers_plan_id ON subscribers(plan_id);

-- Frequently filtered
CREATE INDEX idx_events_subscriber_id ON events(subscriber_id);
CREATE INDEX idx_events_created_at ON events(created_at DESC);

-- ============================================================================
-- 3. VIEWS
-- ============================================================================
-- Learning: Virtual tables for simplified querying, JOINs in views

-- Subscriber details with plan information
-- Learning: JOIN, aggregation patterns
CREATE VIEW subscriber_details AS
SELECT 
    s.id,
    s.email,
    s.status,
    s.created_at,
    s.cancelled_at,
    p.id as plan_id,
    p.name as plan_name,
    p.price,
    p.interval
FROM subscribers s
JOIN plans p ON s.plan_id = p.id;

-- Active subscribers count by plan
-- Learning: GROUP BY, COUNT aggregation
CREATE VIEW active_by_plan AS
SELECT 
    p.name,
    p.price,
    COUNT(s.id) as subscriber_count,
    SUM(p.price) as plan_revenue
FROM subscribers s
JOIN plans p ON s.plan_id = p.id
WHERE s.status = 'active'
GROUP BY p.id, p.name, p.price
ORDER BY plan_revenue DESC;

-- ============================================================================
-- 4. SQL FUNCTIONS
-- ============================================================================
-- Learning: Procedural SQL, business logic in the database

-- Calculate current Monthly Recurring Revenue (MRR)
-- Learning: SUM aggregation, conditional logic with CASE
CREATE OR REPLACE FUNCTION calculate_mrr()
RETURNS DECIMAL(15, 2) AS $$
DECLARE
    total_mrr DECIMAL(15, 2);
BEGIN
    SELECT COALESCE(SUM(p.price), 0)
    INTO total_mrr
    FROM subscribers s
    JOIN plans p ON s.plan_id = p.id
    WHERE s.status = 'active' AND p.interval = 'month';
    
    RETURN total_mrr;
END;
$$ LANGUAGE plpgsql IMMUTABLE;

-- Calculate churn rate for current month
-- Learning: Date arithmetic, complex aggregation logic
CREATE OR REPLACE FUNCTION calculate_churn_rate()
RETURNS DECIMAL(5, 2) AS $$
DECLARE
    churn_percentage DECIMAL(5, 2);
    month_start TIMESTAMP;
    start_of_month_count INTEGER;
    cancelled_this_month INTEGER;
BEGIN
    month_start := DATE_TRUNC('month', NOW());
    
    -- Count of subscribers at start of month (active on first day)
    SELECT COUNT(*)
    INTO start_of_month_count
    FROM subscribers
    WHERE created_at < month_start 
    AND (cancelled_at IS NULL OR cancelled_at >= month_start);
    
    -- Count cancelled this month
    SELECT COUNT(*)
    INTO cancelled_this_month
    FROM subscribers
    WHERE cancelled_at >= month_start 
    AND cancelled_at < month_start + INTERVAL '1 month';
    
    -- Avoid division by zero
    IF start_of_month_count = 0 THEN
        RETURN 0;
    END IF;
    
    churn_percentage := (CAST(cancelled_this_month AS DECIMAL) / CAST(start_of_month_count AS DECIMAL)) * 100;
    RETURN ROUND(churn_percentage, 2);
END;
$$ LANGUAGE plpgsql;

-- Get active subscriber count
-- Learning: COUNT with conditions
CREATE OR REPLACE FUNCTION get_active_count()
RETURNS INTEGER AS $$
BEGIN
    RETURN (SELECT COUNT(*) FROM subscribers WHERE status = 'active');
END;
$$ LANGUAGE plpgsql IMMUTABLE;

-- Get plan breakdown for dashboard (subscribers per plan)
-- Learning: JSON aggregation, GROUP BY
CREATE OR REPLACE FUNCTION get_plan_breakdown()
RETURNS JSONB AS $$
DECLARE
    breakdown JSONB;
BEGIN
    -- We use a subquery to get the counts first, then aggregate them
    SELECT JSONB_OBJECT_AGG(counts.name, counts.subscriber_count)
    INTO breakdown
    FROM (
        SELECT p.name, COUNT(s.id) AS subscriber_count
        FROM subscribers s
        JOIN plans p ON s.plan_id = p.id
        WHERE s.status = 'active'
        GROUP BY p.name
    ) AS counts;
    
    RETURN COALESCE(breakdown, '{}'::jsonb);
END;
$$ LANGUAGE plpgsql STABLE; -- Changed to STABLE because it queries tables

-- ============================================================================
-- 5. TRIGGERS & TRIGGER FUNCTIONS
-- ============================================================================
-- Learning: Event-driven database updates, automatic metric calculations

-- Trigger function: On subscriber change, recalculate and store metrics
-- Learning: NEW/OLD record references, trigger timing
CREATE OR REPLACE FUNCTION trigger_recalculate_metrics()
RETURNS TRIGGER AS $$
BEGIN
    -- Insert updated metrics into metrics_snapshot after any subscriber change
    INSERT INTO metrics_snapshot (mrr, active_count, churn_rate, plan_breakdown, calculated_at)
    VALUES (
        calculate_mrr(),
        get_active_count(),
        calculate_churn_rate(),
        get_plan_breakdown(),
        NOW()
    );
    
    RETURN NULL; -- Not used for AFTER triggers
END;
$$ LANGUAGE plpgsql;

-- Trigger: After INSERT, UPDATE, or DELETE on subscribers
CREATE TRIGGER after_subscriber_change
AFTER INSERT OR UPDATE OR DELETE ON subscribers
FOR EACH ROW
EXECUTE FUNCTION trigger_recalculate_metrics();

-- Trigger function: Log events when subscriber status changes
-- Learning: NEW vs OLD, conditional triggers
CREATE OR REPLACE FUNCTION trigger_log_subscriber_event()
RETURNS TRIGGER AS $$
DECLARE
    event_type VARCHAR(50);
BEGIN
    -- Determine event type based on change
    IF TG_OP = 'INSERT' THEN
        event_type := 'subscribed';
    ELSIF TG_OP = 'DELETE' THEN
        event_type := 'cancelled';
    ELSIF NEW.plan_id != OLD.plan_id THEN
        -- Plan changed - determine if upgrade or downgrade
        IF (SELECT price FROM plans WHERE id = NEW.plan_id) > 
           (SELECT price FROM plans WHERE id = OLD.plan_id) THEN
            event_type := 'upgraded';
        ELSE
            event_type := 'downgraded';
        END IF;
    ELSIF NEW.status != OLD.status AND NEW.status = 'cancelled' THEN
        event_type := 'cancelled';
    ELSE
        RETURN NEW; -- No relevant change
    END IF;
    
    -- Log the event
    INSERT INTO events (subscriber_id, event_type, old_plan_id, new_plan_id, details)
    VALUES (
        COALESCE(NEW.id, OLD.id),
        event_type,
        OLD.plan_id,
        NEW.plan_id,
        JSONB_BUILD_OBJECT(
            'old_status', OLD.status,
            'new_status', NEW.status,
            'timestamp', NOW()
        )
    );
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Trigger: Log events on subscriber change
CREATE TRIGGER log_subscriber_event
AFTER INSERT OR UPDATE OR DELETE ON subscribers
FOR EACH ROW
EXECUTE FUNCTION trigger_log_subscriber_event();

-- ============================================================================
-- 6. SEED DATA
-- ============================================================================
-- Learning: Data population, testing with realistic values

INSERT INTO plans (name, price, interval, description) VALUES
('Basic', 9.99, 'month', 'Essential features for individuals'),
('Pro', 29.99, 'month', 'Advanced features for growing teams'),
('Enterprise', 99.99, 'month', 'Full suite for large organizations');

-- Insert some seed subscribers for testing
INSERT INTO subscribers (email, plan_id, status) VALUES
('alice@example.com', 1, 'active'),
('bob@example.com', 2, 'active'),
('charlie@example.com', 3, 'active'),
('diana@example.com', 1, 'active'),
('eve@example.com', 2, 'cancelled');

-- Initialize first metrics snapshot
INSERT INTO metrics_snapshot (mrr, active_count, churn_rate, plan_breakdown, calculated_at)
VALUES (
    calculate_mrr(),
    get_active_count(),
    calculate_churn_rate(),
    get_plan_breakdown(),
    NOW()
);

-- ============================================================================
-- Final verification
-- ============================================================================
-- Learning: Verifying setup with basic queries

-- Show all tables created
-- \dt

-- Show all functions
-- \df

-- Show table contents
-- SELECT * FROM plans;
-- SELECT * FROM subscribers;
-- SELECT * FROM metrics_snapshot;
