/**
 * SubTrack Dashboard JavaScript
 *
 * Real-time metrics dashboard with AJAX polling and WebSocket updates
 * Learning Concepts:
 * - AJAX with fetch() and XMLHttpRequest
 * - WebSocket client connections
 * - DOM manipulation
 * - Form validation with RegEx
 * - Browser cookies
 * - Timing with setInterval
 * - Array methods (map, filter, reduce)
 * - Math object for calculations
 * - Date object for formatting
 * - Browser Developer Tools integration
 */

// Configuration
const API_BASE = '/api';
const WS_URL = 'ws://' + window.location.host + '/ws';
const POLL_INTERVAL = 30000; // 30 seconds fallback polling

// Global state
let websocket = null;
let pollTimer = null;
let currentMetrics = null;
let userPreferences = {
    lastPlanFilter: getCookie('subtrack_plan_filter') || 'all'
};

// DOM elements cache
const elements = {};

/**
 * Initialize dashboard when DOM is ready
 * Learning: DOM ready event, element selection
 */
document.addEventListener('DOMContentLoaded', function() {
    console.log('SubTrack Dashboard initializing...');

    // Cache DOM elements
    cacheElements();

    // Load initial data
    loadInitialData();

    // Setup WebSocket connection
    connectWebSocket();

    // Setup fallback polling
    startPolling();

    // Setup form validation
    setupFormValidation();

    // Setup user preferences
    loadUserPreferences();

    console.log('Dashboard initialized successfully');
});

/**
 * Cache frequently used DOM elements
 * Learning: document.getElementById, performance optimization
 */
function cacheElements() {
    elements.metricsContainer = document.getElementById('metrics-container');
    elements.subscribersList = document.getElementById('subscribers-list');
    elements.eventsList = document.getElementById('events-list');
    elements.chartsContainer = document.getElementById('charts-container');
    elements.emailInput = document.getElementById('email');
    elements.planSelect = document.getElementById('plan_id');
    elements.addForm = document.getElementById('add-subscriber-form');
    elements.statusIndicator = document.getElementById('connection-status');

    console.log('DOM elements cached');
}

/**
 * Load initial data from API
 * Learning: async/await, error handling
 */
async function loadInitialData() {
    try {
        console.log('Loading initial data...');

        // Load metrics
        await loadMetrics();

        // Load subscribers
        await loadSubscribers();

        // Load events
        await loadEvents();

        // Load plans for charts
        await loadPlans();

        console.log('Initial data loaded');
    } catch (error) {
        console.error('Failed to load initial data:', error);
        showError('Failed to load dashboard data');
    }
}

/**
 * Load metrics from API
 * Learning: fetch() API, JSON parsing
 */
async function loadMetrics() {
    try {
        console.log('Fetching metrics...');

        const response = await fetch(`${API_BASE}/metrics`);
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const data = await response.json();
        console.log('Metrics API response:', data);
        
        if (!data.data) {
            console.warn('No data property in metrics response');
            return;
        }
        
        currentMetrics = data.data;
        updateMetricsDisplay(currentMetrics);

        console.log('Metrics loaded and displayed:', currentMetrics);
    } catch (error) {
        console.error('Failed to load metrics:', error);
        // Fallback to XMLHttpRequest for comparison
        loadMetricsXHR();
    }
}

/**
 * Load metrics using XMLHttpRequest (fallback/demo)
 * Learning: XMLHttpRequest vs fetch comparison
 */
function loadMetricsXHR() {
    console.log('Using XMLHttpRequest fallback...');

    const xhr = new XMLHttpRequest();
    xhr.open('GET', `${API_BASE}/metrics`, true);

    xhr.onload = function() {
        if (xhr.status === 200) {
            try {
                const data = JSON.parse(xhr.responseText);
                currentMetrics = data.data;
                updateMetricsDisplay(currentMetrics);
                console.log('Metrics loaded via XHR:', currentMetrics);
            } catch (error) {
                console.error('Failed to parse XHR response:', error);
            }
        } else {
            console.error('XHR request failed:', xhr.status);
        }
    };

    xhr.onerror = function() {
        console.error('XHR network error');
    };

    xhr.send();
}

/**
 * Update metrics display in DOM
 * Learning: innerHTML, classList, Math.round
 */
function updateMetricsDisplay(metrics) {
    console.log('Updating metrics display with:', metrics);
    
    if (!elements.metricsContainer) {
        console.error('Metrics container not found in DOM');
        return;
    }

    const mrr = parseFloat(metrics.mrr) || 0;
    const activeCount = parseInt(metrics.active_count) || 0;
    const churnRate = parseFloat(metrics.churn_rate) || 0;

    console.log('Parsed metrics:', { mrr, activeCount, churnRate });

    elements.metricsContainer.innerHTML = `
        <div class="metric-card">
            <h3>Monthly Recurring Revenue</h3>
            <div class="metric-value">$${mrr.toFixed(2)}</div>
        </div>
        <div class="metric-card">
            <h3>Active Subscribers</h3>
            <div class="metric-value">${activeCount}</div>
        </div>
        <div class="metric-card">
            <h3>Churn Rate</h3>
            <div class="metric-value">${Math.round(churnRate)}%</div>
        </div>
    `;

    // Update page title with current MRR
    document.title = `SubTrack - $${mrr.toFixed(2)} MRR`;
    console.log('Metrics display updated successfully');
}

/**
 * Load subscribers list
 * Learning: Array methods (map, filter)
 */
async function loadSubscribers() {
    try {
        const response = await fetch(`${API_BASE}/subscribers`);
        const data = await response.json();

        const subscribers = data.data || [];

        // Filter active subscribers
        const activeSubscribers = subscribers.filter(sub => sub.status === 'active');

        // Map to display format
        const subscriberItems = activeSubscribers.map(subscriber => `
            <li class="subscriber-item">
                <strong>${escapeHtml(subscriber.email)}</strong>
                <span class="plan-badge">${escapeHtml(subscriber.plan_name)}</span>
                <span class="date">${formatDate(subscriber.created_at)}</span>
            </li>
        `).join('');

        if (elements.subscribersList) {
            elements.subscribersList.innerHTML = subscriberItems || '<li>No active subscribers</li>';
        }

        console.log(`Loaded ${activeSubscribers.length} active subscribers`);
    } catch (error) {
        console.error('Failed to load subscribers:', error);
    }
}

/**
 * Load recent events
 * Learning: Date formatting, reduce for aggregation
 */
async function loadEvents() {
    try {
        const response = await fetch(`${API_BASE}/events`);
        const data = await response.json();

        const events = data.data || [];

        // Group events by type for summary
        const eventSummary = events.reduce((acc, event) => {
            acc[event.event_type] = (acc[event.event_type] || 0) + 1;
            return acc;
        }, {});

        const eventItems = events.slice(0, 10).map(event => `
            <li class="event-item">
                <span class="event-type ${event.event_type}">${escapeHtml(event.event_type)}</span>
                <span class="event-desc">${escapeHtml(event.subscriber_email || 'Unknown')}</span>
                <span class="event-time">${formatDate(event.created_at)}</span>
            </li>
        `).join('');

        if (elements.eventsList) {
            elements.eventsList.innerHTML = eventItems || '<li>No recent events</li>';
        }

        console.log('Event summary:', eventSummary);
    } catch (error) {
        console.error('Failed to load events:', error);
    }
}

/**
 * Load plans data for charts and form
 * Learning: Data preparation for visualization and forms
 */
async function loadPlans() {
    try {
        const response = await fetch(`${API_BASE}/plans`);
        const data = await response.json();

        const plans = data.data || [];
        drawCharts();
        populatePlanSelect(plans);

        console.log('Plans loaded for charts and form:', plans.length);
    } catch (error) {
        console.error('Failed to load plans:', error);
    }
}

/**
 * Populate plan select dropdown
 * Learning: Dynamic form population
 */
function populatePlanSelect(plans) {
    if (!elements.planSelect) return;

    const options = plans.map(plan =>
        `<option value="${plan.id}">${escapeHtml(plan.name)} - $${parseFloat(plan.price).toFixed(2)}/${plan.interval}</option>`
    ).join('');

    elements.planSelect.innerHTML = '<option value="">Select a plan...</option>' + options;

    // Restore user preference
    if (userPreferences.lastPlanFilter) {
        elements.planSelect.value = userPreferences.lastPlanFilter;
    }
}

/**
 * Setup WebSocket connection
 * Learning: WebSocket client, event handling
 */
function connectWebSocket() {
    console.log('Connecting to WebSocket...');

    try {
        websocket = new WebSocket(WS_URL);

        websocket.onopen = function(event) {
            console.log('WebSocket connected');
            updateConnectionStatus('connected');
        };

        websocket.onmessage = function(event) {
            try {
                const message = JSON.parse(event.data);
                handleWebSocketMessage(message);
            } catch (error) {
                console.error('Failed to parse WebSocket message:', error);
            }
        };

        websocket.onclose = function(event) {
            console.log('WebSocket disconnected:', event.code, event.reason);
            updateConnectionStatus('disconnected');

            // Attempt to reconnect after 5 seconds
            setTimeout(connectWebSocket, 5000);
        };

        websocket.onerror = function(error) {
            console.error('WebSocket error:', error);
            updateConnectionStatus('error');
        };

    } catch (error) {
        console.error('Failed to create WebSocket connection:', error);
    }
}

/**
 * Handle incoming WebSocket messages
 * Learning: Message routing, real-time updates
 */
function handleWebSocketMessage(message) {
    console.log('Received WebSocket message:', message.type);

    switch (message.type) {
        case 'metrics_update':
            currentMetrics = message.data;
            updateMetricsDisplay(currentMetrics);
            // Refresh charts with new data
            loadPlans();
            break;

        case 'welcome':
            console.log('WebSocket welcome:', message.message);
            break;

        case 'echo':
            console.log('WebSocket echo:', message.data);
            break;

        default:
            console.log('Unknown message type:', message.type);
    }
}

/**
 * Update connection status indicator
 * Learning: CSS class manipulation
 */
function updateConnectionStatus(status) {
    if (!elements.statusIndicator) return;

    elements.statusIndicator.textContent = `WebSocket: ${status}`;
    elements.statusIndicator.className = `status-${status}`;
}

/**
 * Start fallback polling
 * Learning: setInterval, cleanup
 */
function startPolling() {
    console.log(`Starting fallback polling every ${POLL_INTERVAL}ms`);

    pollTimer = setInterval(async () => {
        if (websocket && websocket.readyState === WebSocket.OPEN) {
            // WebSocket is connected, skip polling
            return;
        }

        console.log('WebSocket not connected, using polling fallback');
        await loadMetrics();
    }, POLL_INTERVAL);
}

/**
 * Stop polling
 */
function stopPolling() {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
}

/**
 * Setup form validation
 * Learning: RegEx in JavaScript, form validation
 */
function setupFormValidation() {
    if (!elements.addForm || !elements.emailInput) return;

    elements.emailInput.addEventListener('blur', function() {
        validateEmail(this.value);
    });

    elements.addForm.addEventListener('submit', function(event) {
        event.preventDefault();
        submitSubscriberForm();
        return false;
    });
}

/**
 * Submit subscriber form via AJAX
 * Learning: Form submission with fetch, form data handling
 */
async function submitSubscriberForm() {
    if (!validateForm()) return;

    const formData = new FormData(elements.addForm);

    try {
        const response = await fetch('add_subscriber.php', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        });

        if (response.ok) {
            // Success - refresh data with small delay to ensure DB trigger completes
            await new Promise(resolve => setTimeout(resolve, 500));
            await loadInitialData();
            elements.addForm.reset();
            showMessage('Subscriber added successfully!', 'success');
        } else {
            const errorText = await response.text();
            showMessage('Failed to add subscriber: ' + errorText, 'error');
        }
    } catch (error) {
        console.error('Form submission error:', error);
        showMessage('Network error occurred', 'error');
    }
}

/**
 * Show temporary message to user
 * Learning: User feedback, DOM manipulation
 */
function showMessage(message, type) {
    // Remove existing message
    const existing = document.querySelector('.message');
    if (existing) existing.remove();

    // Create new message
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${type}`;
    messageDiv.textContent = message;

    // Insert at top of form
    elements.addForm.parentNode.insertBefore(messageDiv, elements.addForm);

    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (messageDiv.parentNode) {
            messageDiv.remove();
        }
    }, 5000);
}

/**
 * Validate email using RegEx
 * Learning: JavaScript RegEx
 */
function validateEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!emailRegex.test(email)) {
        showFieldError(elements.emailInput, 'Please enter a valid email address');
        return false;
    }

    clearFieldError(elements.emailInput);
    return true;
}

/**
 * Validate entire form
 */
function validateForm() {
    let isValid = true;

    if (!validateEmail(elements.emailInput.value)) {
        isValid = false;
    }

    if (!elements.planSelect || !elements.planSelect.value) {
        showFieldError(elements.planSelect, 'Please select a plan');
        isValid = false;
    } else {
        clearFieldError(elements.planSelect);
    }

    return isValid;
}

/**
 * Show field validation error
 * Learning: DOM manipulation for validation feedback
 */
function showFieldError(element, message) {
    if (!element) return;

    element.classList.add('error');
    element.setAttribute('aria-invalid', 'true');

    // Create or update error message
    let errorElement = element.parentNode.querySelector('.field-error');
    if (!errorElement) {
        errorElement = document.createElement('div');
        errorElement.className = 'field-error';
        element.parentNode.appendChild(errorElement);
    }
    errorElement.textContent = message;
}

/**
 * Clear field validation error
 */
function clearFieldError(element) {
    if (!element) return;

    element.classList.remove('error');
    element.removeAttribute('aria-invalid');

    const errorElement = element.parentNode.querySelector('.field-error');
    if (errorElement) {
        errorElement.remove();
    }
}

/**
 * Load user preferences from cookies
 * Learning: Browser cookies in JavaScript
 */
function loadUserPreferences() {
    if (elements.planSelect && userPreferences.lastPlanFilter) {
        elements.planSelect.value = userPreferences.lastPlanFilter;
    }
}

/**
 * Utility functions
 * Learning: String escaping, date formatting
 */

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    if (!dateString) return '';

    const date = new Date(dateString);
    return date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
}

function getCookie(name) {
    const value = `; ${document.cookie}`;
    const parts = value.split(`; ${name}=`);
    if (parts.length === 2) return parts.pop().split(';').shift();
    return null;
}

function setCookie(name, value, days) {
    const expires = new Date();
    expires.setTime(expires.getTime() + (days * 24 * 60 * 60 * 1000));
    document.cookie = `${name}=${value};expires=${expires.toUTCString()};path=/`;
}

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    stopPolling();
    if (websocket) {
        websocket.close();
    }
});
