/**
 * SubTrack Charts JavaScript
 *
 * Canvas-based chart rendering for dashboard
 * Learning Concepts:
 * - HTML5 Canvas API
 * - 2D drawing context
 * - Data visualization
 * - Color schemes
 * - Responsive design
 * - Animation basics
 */

// Chart configuration
const CHART_CONFIG = {
    width: 400,
    height: 300,
    margin: { top: 20, right: 20, bottom: 40, left: 60 },
    colors: ['#007acc', '#28a745', '#dc3545', '#ffc107', '#6f42c1'],
    font: '12px Arial'
};

/**
 * Draw bar chart of subscribers per plan
 * Learning: Canvas drawing, bars, labels, scaling
 */
function drawBarChart(canvasId, breakdown) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) {
        console.error(`Canvas element ${canvasId} not found`);
        return;
    }

    const ctx = canvas.getContext('2d');
    const width = canvas.width = CHART_CONFIG.width;
    const height = canvas.height = CHART_CONFIG.height;
    const margin = CHART_CONFIG.margin;

    // Clear canvas
    ctx.clearRect(0, 0, width, height);

    if (!breakdown || breakdown.length === 0) {
        ctx.fillStyle = '#666';
        ctx.font = '16px Arial';
        ctx.textAlign = 'center';
        ctx.fillText('No data available', width / 2, height / 2);
        return;
    }

    // Use real data from breakdown
    const data = breakdown.map((item, index) => ({
        label: item.name,
        value: parseFloat(item.subscriber_count || 0), // Force to number
        color: CHART_CONFIG.colors[index % CHART_CONFIG.colors.length]
    }));

    const maxValue = Math.max(...data.map(d => d.value));
    const barWidth = (width - margin.left - margin.right) / data.length;
    const scaleY = (height - margin.top - margin.bottom) / maxValue;

    // Draw axes
    ctx.strokeStyle = '#333';
    ctx.lineWidth = 1;

    // Y-axis
    ctx.beginPath();
    ctx.moveTo(margin.left, margin.top);
    ctx.lineTo(margin.left, height - margin.bottom);
    ctx.stroke();

    // X-axis
    ctx.beginPath();
    ctx.moveTo(margin.left, height - margin.bottom);
    ctx.lineTo(width - margin.right, height - margin.bottom);
    ctx.stroke();

    // Draw bars
    data.forEach((item, index) => {
        const x = margin.left + index * barWidth;
        const barHeight = item.value * scaleY;
        const y = height - margin.bottom - barHeight;

        // Draw bar
        ctx.fillStyle = item.color;
        ctx.fillRect(x + 2, y, barWidth - 4, barHeight);

        // Draw bar border
        ctx.strokeStyle = '#333';
        ctx.strokeRect(x + 2, y, barWidth - 4, barHeight);

        // Draw value label on bar
        ctx.fillStyle = '#fff';
        ctx.font = 'bold 11px Arial';
        ctx.textAlign = 'center';
        ctx.fillText(
            Math.round(item.value),
            x + barWidth / 2,
            y + barHeight / 2 + 4
        );

        // Draw x-axis label
        ctx.fillStyle = '#333';
        ctx.font = CHART_CONFIG.font;
        ctx.textAlign = 'center';
        ctx.fillText(
            item.label,
            x + barWidth / 2,
            height - margin.bottom + 15
        );
    });

    // Draw Y-axis labels
    ctx.textAlign = 'right';
    ctx.fillStyle = '#666';
    for (let i = 0; i <= 5; i++) {
        const value = Math.round((maxValue / 5) * i);
        const y = height - margin.bottom - (value * scaleY);
        ctx.fillText(value.toString(), margin.left - 5, y + 4);
    }

    // Chart title
    ctx.fillStyle = '#333';
    ctx.font = 'bold 14px Arial';
    ctx.textAlign = 'center';
    ctx.fillText('Subscribers per Plan', width / 2, 15);

    console.log('Bar chart drawn for', data.length, 'plans');
}

/**
 * Draw line chart of MRR over time
 * Learning: Canvas paths, lines, data points, gradients
 */
function drawLineChart(canvasId, history) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) {
        console.error(`Canvas element ${canvasId} not found`);
        return;
    }

    const ctx = canvas.getContext('2d');
    const width = canvas.width = CHART_CONFIG.width;
    const height = canvas.height = CHART_CONFIG.height;
    const margin = CHART_CONFIG.margin;

    // Clear canvas
    ctx.clearRect(0, 0, width, height);

    if (!history || history.length === 0) {
        ctx.fillStyle = '#666';
        ctx.font = '16px Arial';
        ctx.textAlign = 'center';
        ctx.fillText('No historical data available', width / 2, height / 2);
        return;
    }

    // Use real historical data
    const data = history.map(item => ({
        month: new Date(item.snapshot_date).toLocaleDateString('en-US', { month: 'short' }),
        value: parseFloat(item.mrr)
    }));

    const maxValue = Math.max(...data.map(d => d.value));
    const minValue = Math.min(...data.map(d => d.value));
    const range = maxValue - minValue || 1;
    const scaleY = (height - margin.top - margin.bottom) / range;
    const stepX = (width - margin.left - margin.right) / (data.length - 1);

    // Draw axes
    ctx.strokeStyle = '#333';
    ctx.lineWidth = 1;

    // Y-axis
    ctx.beginPath();
    ctx.moveTo(margin.left, margin.top);
    ctx.lineTo(margin.left, height - margin.bottom);
    ctx.stroke();

    // X-axis
    ctx.beginPath();
    ctx.moveTo(margin.left, height - margin.bottom);
    ctx.lineTo(width - margin.right, height - margin.bottom);
    ctx.stroke();

    // Draw grid lines
    ctx.strokeStyle = '#f0f0f0';
    ctx.lineWidth = 1;

    // Horizontal grid
    for (let i = 0; i <= 5; i++) {
        const y = margin.top + (i * (height - margin.top - margin.bottom) / 5);
        ctx.beginPath();
        ctx.moveTo(margin.left, y);
        ctx.lineTo(width - margin.right, y);
        ctx.stroke();
    }

    // Vertical grid
    for (let i = 0; i < data.length; i++) {
        const x = margin.left + i * stepX;
        ctx.beginPath();
        ctx.moveTo(x, margin.top);
        ctx.lineTo(x, height - margin.bottom);
        ctx.stroke();
    }

    // Draw line
    ctx.strokeStyle = CHART_CONFIG.colors[0];
    ctx.lineWidth = 3;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';

    ctx.beginPath();
    data.forEach((point, index) => {
        const x = margin.left + index * stepX;
        const y = height - margin.bottom - ((point.value - minValue) * scaleY);

        if (index === 0) {
            ctx.moveTo(x, y);
        } else {
            ctx.lineTo(x, y);
        }
    });
    ctx.stroke();

    // Fill area under line
    ctx.lineTo(width - margin.right, height - margin.bottom);
    ctx.lineTo(margin.left, height - margin.bottom);
    ctx.closePath();

    // Create gradient
    const gradient = ctx.createLinearGradient(0, margin.top, 0, height - margin.bottom);
    gradient.addColorStop(0, CHART_CONFIG.colors[0] + '40'); // 25% opacity
    gradient.addColorStop(1, CHART_CONFIG.colors[0] + '10'); // 6% opacity

    ctx.fillStyle = gradient;
    ctx.fill();

    // Draw data points
    ctx.fillStyle = CHART_CONFIG.colors[0];
    data.forEach((point, index) => {
        const x = margin.left + index * stepX;
        const y = height - margin.bottom - ((point.value - minValue) * scaleY);

        ctx.beginPath();
        ctx.arc(x, y, 4, 0, 2 * Math.PI);
        ctx.fill();

        // White border
        ctx.strokeStyle = '#fff';
        ctx.lineWidth = 2;
        ctx.stroke();
    });

    // Draw labels
    ctx.fillStyle = '#333';
    ctx.font = CHART_CONFIG.font;
    ctx.textAlign = 'center';

    // X-axis labels
    data.forEach((point, index) => {
        if (index % 2 === 0) { // Every other label
            const x = margin.left + index * stepX;
            ctx.fillText(point.month, x, height - margin.bottom + 15);
        }
    });

    // Y-axis labels
    ctx.textAlign = 'right';
    for (let i = 0; i <= 5; i++) {
        const value = minValue + (range / 5) * i;
        const y = height - margin.bottom - (i * (height - margin.top - margin.bottom) / 5);
        ctx.fillText('$' + Math.round(value), margin.left - 5, y + 4);
    }

    // Chart title
    ctx.fillStyle = '#333';
    ctx.font = 'bold 14px Arial';
    ctx.textAlign = 'center';
    ctx.fillText('MRR Over Time', width / 2, 15);

    console.log('Line chart drawn with', data.length, 'data points');
}

/**
 * Draw pie chart of plan distribution
 * Learning: Arcs, angles, percentages
 */
function drawPieChart(canvasId, breakdown) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) {
        console.error(`Canvas element ${canvasId} not found`);
        return;
    }

    const ctx = canvas.getContext('2d');
    const width = canvas.width = CHART_CONFIG.width;
    const height = canvas.height = CHART_CONFIG.height;
    const centerX = width / 2;
    const centerY = height / 2;
    const radius = Math.min(width, height) / 2 - 40;

    // Clear canvas
    ctx.clearRect(0, 0, width, height);

    if (!breakdown || breakdown.length === 0) {
        ctx.fillStyle = '#666';
        ctx.font = '16px Arial';
        ctx.textAlign = 'center';
        ctx.fillText('No data available', width / 2, height / 2);
        return;
    }

    // Use real data from breakdown
    const data = breakdown.map((item, index) => ({
        label: item.name,
        value: parseFloat(item.subscriber_count || 0), // Force to number
        color: CHART_CONFIG.colors[index % CHART_CONFIG.colors.length]
    }));

    const total = data.reduce((sum, item) => sum + item.value, 0);

    // Draw pie slices
    let startAngle = -Math.PI / 2; // Start at top

    data.forEach((item, index) => {
        const sliceAngle = (item.value / total) * 2 * Math.PI;
        const endAngle = startAngle + sliceAngle;

        // Draw slice
        ctx.beginPath();
        ctx.moveTo(centerX, centerY);
        ctx.arc(centerX, centerY, radius, startAngle, endAngle);
        ctx.closePath();

        ctx.fillStyle = item.color;
        ctx.fill();

        ctx.strokeStyle = '#fff';
        ctx.lineWidth = 2;
        ctx.stroke();

        // Calculate label position
        const labelAngle = startAngle + sliceAngle / 2;
        const labelX = centerX + Math.cos(labelAngle) * (radius * 0.7);
        const labelY = centerY + Math.sin(labelAngle) * (radius * 0.7);

        // Draw percentage label
        const percentage = Math.round((item.value / total) * 100);
        ctx.fillStyle = '#fff';
        ctx.font = 'bold 12px Arial';
        ctx.textAlign = 'center';
        ctx.fillText(`${percentage}%`, labelX, labelY + 4);

        startAngle = endAngle;
    });

    // Draw legend
    const legendX = 20;
    let legendY = 30;

    ctx.font = CHART_CONFIG.font;
    data.forEach((item, index) => {
        // Color box
        ctx.fillStyle = item.color;
        ctx.fillRect(legendX, legendY - 8, 12, 12);

        // Label
        ctx.fillStyle = '#333';
        ctx.textAlign = 'left';
        ctx.fillText(item.label, legendX + 18, legendY + 2);

        legendY += 20;
    });

    // Chart title
    ctx.fillStyle = '#333';
    ctx.font = 'bold 14px Arial';
    ctx.textAlign = 'center';
    ctx.fillText('Plan Distribution', centerX, 15);

    console.log('Pie chart drawn for', data.length, 'plans');
}

/**
 * Main chart drawing function
 * Learning: Chart orchestration, responsive updates
 */
function drawCharts() {
    Promise.all([
        fetch('/api/plans/breakdown').then(res => res.json()),
        fetch('/api/metrics/history').then(res => res.json())
    ]).then(([breakdownRes, historyRes]) => {
        // CRITICAL: Extract the 'data' array from the JSON response
        const breakdown = breakdownRes.data || [];
        const history = historyRes.data || [];

        console.log("Charts receiving data:", { breakdown, history });

        // Draw the charts with the actual arrays
        drawBarChart('bar-chart', breakdown);
        drawLineChart('line-chart', history);
        drawPieChart('pie-chart', breakdown);
    }).catch(err => console.error("Chart Fetch Error:", err));
}
/**
 * Animate chart updates
 * Learning: requestAnimationFrame, smooth transitions
 */
function animateChartUpdate(canvasId, newData) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    let animationProgress = 0;

    function animate() {
        animationProgress += 0.02; // Animation speed

        if (animationProgress >= 1) {
            animationProgress = 1;
            // Final draw
            drawBarChart(canvasId, newData);
        } else {
            // Intermediate animation frame
            ctx.globalAlpha = animationProgress;
            drawBarChart(canvasId, newData);
            ctx.globalAlpha = 1;

            requestAnimationFrame(animate);
        }
    }

    animate();
}

// Export functions for global access
window.drawCharts = drawCharts;
window.animateChartUpdate = animateChartUpdate;
