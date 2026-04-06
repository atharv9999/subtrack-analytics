/**
 * SubTrack WebSocket Server
 *
 * Real-time metrics broadcasting server
 * Learning Concepts:
 * - Node.js WebSocket server using 'ws' library
 * - HTTP requests to PHP API
 * - Event-driven architecture
 * - Real-time push notifications
 * - Connection management
 */

const WebSocket = require('ws');
const http = require('http');

// Configuration from environment variables
const WS_PORT = process.env.WS_PORT || 3000;
const API_URL = process.env.API_URL || 'http://app/api/metrics';
const POLL_INTERVAL = parseInt(process.env.POLL_INTERVAL) || 5000;

// Store connected clients
let clients = new Set();

// Store last known metrics to detect changes
let lastMetrics = null;

/**
 * Fetch metrics from PHP API
 * Learning: HTTP GET requests in Node.js
 */
function fetchMetrics() {
    return new Promise((resolve, reject) => {
        const url = new URL(API_URL);

        const options = {
            hostname: url.hostname,
            port: url.port,
            path: url.pathname,
            method: 'GET',
            headers: {
                'User-Agent': 'SubTrack-WebSocket/1.0'
            }
        };

        const req = http.request(options, (res) => {
            let data = '';

            res.on('data', (chunk) => {
                data += chunk;
            });

            res.on('end', () => {
                try {
                    const metrics = JSON.parse(data);
                    resolve(metrics);
                } catch (error) {
                    reject(new Error(`Failed to parse API response: ${error.message}`));
                }
            });
        });

        req.on('error', (error) => {
            reject(new Error(`API request failed: ${error.message}`));
        });

        req.setTimeout(5000, () => {
            req.destroy();
            reject(new Error('API request timeout'));
        });

        req.end();
    });
}

/**
 * Broadcast metrics to all connected clients
 * Learning: WebSocket broadcasting, JSON serialization
 */
function broadcastMetrics(metrics) {
    const message = JSON.stringify({
        type: 'metrics_update',
        data: metrics,
        timestamp: new Date().toISOString()
    });

    let disconnectedClients = [];

    clients.forEach((client) => {
        if (client.readyState === WebSocket.OPEN) {
            try {
                client.send(message);
            } catch (error) {
                console.error('Failed to send message to client:', error.message);
                disconnectedClients.push(client);
            }
        } else {
            disconnectedClients.push(client);
        }
    });

    // Clean up disconnected clients
    disconnectedClients.forEach(client => clients.delete(client));

    console.log(`Broadcasted metrics to ${clients.size} clients`);
}

/**
 * Check for metrics changes and broadcast if changed
 * Learning: Polling pattern, data comparison
 */
async function pollAndBroadcast() {
    try {
        const currentMetrics = await fetchMetrics();

        // Check if metrics have changed
        const hasChanged = !lastMetrics ||
            JSON.stringify(currentMetrics) !== JSON.stringify(lastMetrics);

        if (hasChanged) {
            console.log('Metrics changed, broadcasting update');
            broadcastMetrics(currentMetrics);
            lastMetrics = currentMetrics;
        }

    } catch (error) {
        console.error('Error polling metrics:', error.message);
    }
}

/**
 * Create WebSocket server
 * Learning: WebSocket server setup, connection handling
 */
const wss = new WebSocket.Server({
    port: WS_PORT,
    perMessageDeflate: false
});

console.log(`WebSocket server started on port ${WS_PORT}`);
console.log(`Polling API at ${API_URL} every ${POLL_INTERVAL}ms`);

// Handle new connections
wss.on('connection', (ws, req) => {
    console.log(`New client connected from ${req.socket.remoteAddress}`);

    // Add client to our set
    clients.add(ws);

    // Send welcome message
    ws.send(JSON.stringify({
        type: 'welcome',
        message: 'Connected to SubTrack real-time metrics',
        timestamp: new Date().toISOString()
    }));

    // Handle client messages (for future features)
    ws.on('message', (message) => {
        try {
            const data = JSON.parse(message.toString());
            console.log('Received message from client:', data);

            // Echo back for testing
            ws.send(JSON.stringify({
                type: 'echo',
                data: data,
                timestamp: new Date().toISOString()
            }));

        } catch (error) {
            console.error('Error processing client message:', error.message);
        }
    });

    // Handle client disconnection
    ws.on('close', () => {
        console.log('Client disconnected');
        clients.delete(ws);
    });

    // Handle connection errors
    ws.on('error', (error) => {
        console.error('WebSocket error:', error.message);
        clients.delete(ws);
    });
});

// Handle server errors
wss.on('error', (error) => {
    console.error('WebSocket server error:', error.message);
});

// Start polling for metrics updates
console.log('Starting metrics polling...');
setInterval(pollAndBroadcast, POLL_INTERVAL);

// Initial poll
pollAndBroadcast();

// Graceful shutdown handling
process.on('SIGINT', () => {
    console.log('Shutting down WebSocket server...');

    // Close all client connections
    clients.forEach(client => {
        if (client.readyState === WebSocket.OPEN) {
            client.close(1000, 'Server shutting down');
        }
    });

    // Close server
    wss.close(() => {
        console.log('WebSocket server closed');
        process.exit(0);
    });
});

process.on('SIGTERM', () => {
    console.log('Received SIGTERM, shutting down gracefully...');
    process.exit(0);
});

console.log('SubTrack WebSocket server is running and ready to broadcast metrics!');