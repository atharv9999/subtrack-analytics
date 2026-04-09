# SubTrack

A subscription analytics web application built for learning PHP, JavaScript, PostgreSQL, and modern web development practices.

## Overview

SubTrack is a real-time subscription metrics dashboard that demonstrates full-stack development concepts. It allows you to manage mock subscribers, track key metrics like Monthly Recurring Revenue (MRR), churn rate, and plan distribution, with live updates via WebSocket.

## Architecture

The application runs in three Docker containers:

- **app** (Apache + PHP 8.x): Serves web pages, handles forms, provides REST API, connects to PostgreSQL via ODBC
- **realtime** (Node.js 20.x): WebSocket server for broadcasting live metric updates
- **db** (PostgreSQL 16): Stores subscribers, plans, events, and calculated metrics

## Features

- **Subscriber Management**: Add, cancel, and upgrade subscribers through a web form
- **Real-time Dashboard**: Live metrics updates without page refresh via WebSocket
- **Analytics Charts**: Visual representation of MRR trends, plan distribution, and subscriber breakdown
- **REST API**: JSON endpoints for metrics, subscribers, plans, and events
- **Session-based Authentication**: Protected dashboard with login/logout
- **Database Triggers**: Automatic metric recalculation on data changes
- **Comprehensive Logging**: File-based event logging and audit trails

## Technology Stack

### Backend
- **PHP 8.x**: Object-oriented programming, REST API, session management
- **PostgreSQL 16**: Advanced SQL features (triggers, functions, views, indexes)
- **Node.js 20.x**: WebSocket server for real-time updates
- **Apache**: Web server with URL routing

### Frontend
- **Vanilla JavaScript**: AJAX, WebSocket client, Canvas-based charts
- **HTML5/CSS3**: Responsive design, modern layout techniques

### Infrastructure
- **Docker & Docker Compose**: Multi-container orchestration
- **ODBC**: PHP-to-PostgreSQL connectivity
- **Composer**: PHP dependency management
- **PHPUnit**: Unit testing framework

## Project Structure

```
subtrack/
├── docker-compose.yml          # Multi-container setup
├── Dockerfile.php              # PHP + Apache container
├── Dockerfile.node             # Node.js container
├── verify-day1.sh              # Setup verification script
├── SubTrack_Project_Plan.txt   # Detailed project documentation
├── db/
│   └── init.sql                # Database schema and seed data
├── php/
│   ├── composer.json           # PHP dependencies
│   ├── phpunit.xml             # Test configuration
│   ├── public/                 # Web root
│   │   ├── index.php           # Landing page
│   │   ├── admin.php           # Dashboard
│   │   ├── login.php           # Authentication
│   │   ├── add_subscriber.php  # Subscriber form
│   │   ├── cancel_subscriber.php
│   │   ├── api/                # REST API endpoints
│   │   ├── js/                 # Frontend JavaScript
│   │   └── css/                # Stylesheets
│   ├── src/                    # PHP source code
│   │   ├── Api/                # REST controllers
│   │   ├── Database/           # ODBC connection wrapper
│   │   ├── Models/             # Data models
│   │   └── Validation/         # Input validation
│   └── tests/                  # PHPUnit tests
├── node/
│   ├── package.json            # Node.js dependencies
│   └── server.js               # WebSocket server
└── logs/                       # Application logs
```

## Database Schema

### Core Tables
- **plans**: Subscription tiers (Basic $9, Pro $29, Enterprise $99)
- **subscribers**: Customer data with status tracking
- **events**: Audit log of subscription changes
- **metrics_snapshot**: Calculated metrics (MRR, churn rate, etc.)

### Advanced Features
- **SQL Functions**: `calculate_mrr()`, `calculate_churn_rate()`, `get_active_count()`
- **Triggers**: Automatic metric recalculation on data changes
- **Views**: `subscriber_details`, `active_by_plan`
- **Indexes**: Optimized queries on frequently accessed columns

## Quick Start

### Prerequisites
- Docker and Docker Compose
- Git

### Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd subtrack
   ```

2. **Create environment file**
   ```bash
   # Create .env file with database credentials
   cat > .env << EOF
   POSTGRES_DB=subtrack
   POSTGRES_USER=subtrack
   POSTGRES_PASSWORD=password
   DB_HOST=db
   DB_PORT=5432
   DB_NAME=subtrack
   DB_USER=subtrack
   DB_PASSWORD=password
   ODBC_DSN=PostgreSQL
   EOF
   ```

3. **Start the application**
   ```bash
   docker-compose up --build
   ```

4. **Verify setup**
   ```bash
   ./verify-day1.sh
   ```

5. **Access the application**
   - Main site: http://localhost:8080
   - Login: http://localhost:8080/login.php (admin/admin)
   - Dashboard: http://localhost:8080/admin.php

## API Endpoints

### Metrics
- `GET /api/metrics` - Current metrics snapshot
- `GET /api/metrics/history` - MRR history for charts

### Subscribers
- `GET /api/subscribers` - List active subscribers
- `POST /api/subscribers` - Add new subscriber
- `PATCH /api/subscribers/{id}` - Update subscriber

### Plans
- `GET /api/plans` - List available plans
- `GET /api/plans/breakdown` - Subscriber count by plan

### Events
- `GET /api/events` - Recent subscription events

## Development

### Running Tests
```bash
# PHP unit tests
docker-compose exec app composer test

# Or run PHPUnit directly
docker-compose exec app ./vendor/bin/phpunit
```

### Database Access
```bash
# Connect to PostgreSQL
docker-compose exec db psql -U subtrack -d subtrack

# View logs
docker-compose logs -f app
```

### Code Quality
- **PHP**: PSR-4 autoloading, object-oriented design
- **JavaScript**: Vanilla ES6+, no frameworks
- **Database**: Normalized schema with proper indexing
- **Testing**: PHPUnit for backend, manual testing for frontend

## Learning Concepts

This project demonstrates:

### PHP Fundamentals
- Variables, strings, arrays, control structures
- Object-oriented programming (classes, inheritance, interfaces)
- File I/O and session management
- REST API design and JSON responses
- Form handling and input validation

### JavaScript Fundamentals
- DOM manipulation and event handling
- AJAX with fetch() API
- WebSocket client connections
- Canvas-based chart rendering
- Form validation with regular expressions

### Database Concepts
- SQL queries, joins, and aggregations
- Database triggers and stored procedures
- Views and indexes for performance
- Transaction management

### DevOps & Infrastructure
- Docker multi-container applications
- Container networking and volumes
- Environment configuration
- Health checks and service dependencies

## Troubleshooting

### Common Issues

**Database connection fails**
- Ensure PostgreSQL container is healthy: `docker-compose ps`
- Check logs: `docker-compose logs db`

**WebSocket not connecting**
- Verify Node.js container is running on port 3000
- Check Apache proxy configuration in Dockerfile.php

**Charts not loading**
- Ensure JavaScript console has no errors
- Verify API endpoints return valid JSON

**Metrics not updating**
- Check database triggers are active
- Verify WebSocket messages are being sent

### Useful Commands

```bash
# View all logs
docker-compose logs -f

# Restart specific service
docker-compose restart app

# Rebuild and restart
docker-compose up --build --force-recreate

# Clean up
docker-compose down -v
```

## Contributing

This is a learning project. To contribute:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests if applicable
5. Submit a pull request

## License

MIT License - see LICENSE file for details.

## Project Status

This project was built as a 7-day learning exercise covering:
- Day 1: Infrastructure setup (Docker, PostgreSQL, PHP-ODBC)
- Day 2: Core PHP language features
- Day 3: Database integration and REST API
- Day 4: Frontend JavaScript and real-time updates
- Day 5: Advanced features and testing
- Day 6: Production deployment preparation
- Day 7: Documentation and final polish

The application is fully functional and demonstrates production-ready code patterns.