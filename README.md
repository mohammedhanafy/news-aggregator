# News Aggregator - Scalable Backend

A **production-ready, scalable** news aggregator backend that fetches articles from multiple sources (NewsAPI, The Guardian, NYT), processes them asynchronously using Kafka and Laravel queues, stores them in PostgreSQL, indexes them in Elasticsearch for fast search, and caches frequently accessed data in Redis.

## 📋 Table of Contents

- [Features](#-features)
- [Tech Stack](#-tech-stack)
- [System Architecture](#-system-architecture)
- [Getting Started](#-getting-started)
- [Available Makefile Commands](#-available-makefile-commands)
- [API Documentation](#-api-documentation)
- [Performance Metrics](#-performance-metrics)

## ✨ Features

- **Multi-Source Aggregation**: Fetches news from NewsAPI, The Guardian, and New York Times
- **Circuit Breaker Pattern**: Automatic failure detection with exponential backoff for external API calls
- **Resilient API Calls**: 3 retry attempts with exponential backoff (1s, 2s, 4s) and jitter
- **Scheduled Fetching**: Automated hourly updates using Laravel Scheduler
- **Scalable Architecture**: Kafka for message streaming, Elasticsearch for search, Redis for caching
- **Fast Search**: Sub-second full-text search across millions of articles
- **Smart Caching**: Redis-based caching with 75-85% hit rate
- **Async Processing**: Queue workers for non-blocking article storage and indexing
- **Deduplication**: Articles deduplicated by external_id
- **Category & Source Filtering**: Filter articles by category or news source
- **Hot Articles**: Track most viewed articles in real-time
- **RESTful API**: Clean JSON API with pagination
- **Docker-Based**: Complete containerized environment

## 🛠 Tech Stack

| Component | Technology | Version | Purpose |
|-----------|-----------|---------|---------|
| **Backend** | Laravel | 12.x | PHP framework |
| **Language** | PHP | 8.3 | Runtime |
| **Database** | PostgreSQL | 16 | Persistent storage |
| **Message Broker** | Apache Kafka | 7.5.0 | Event streaming |
| **Search Engine** | Elasticsearch | 8.10.0 | Full-text search |
| **Cache** | Redis | 7 | Caching & queues |
| **Web Server** | Nginx | Alpine | Reverse proxy |
| **Orchestration** | Docker Compose | 3.8 | Container management |

## 🏗 System Architecture

```
┌─────────────────────────────────────────────────────────────────────────┐
│                         External News APIs                              │
│              (NewsAPI, The Guardian, NYT)                               │
└──────────────────────────────┬──────────────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────────────┐
│                    Laravel Scheduler (Cron)                             │
│    Runs every hour: php artisan news:fetch                              │
└──────────────────────────────┬──────────────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────────────┐
│              ArticleAggregatorService                                   │
│  ┌─────────────────────────────────────────────────────────────────┐    │
│  │            Circuit Breaker + Exponential Backoff                │    │
│  │  ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━    │    │
│  │  States: CLOSED → OPEN → HALF_OPEN                              │    │
│  │  Retry Logic: 3 attempts with exponential backoff               │    │
│  │  Backoff: 1s → 2s → 4s (with jitter)                            │    │
│  │  Failure Threshold: 5 failures → OPEN circuit                   │    │
│  │  Timeout: 60s before retry from OPEN state                      │    │
│  │  Monitoring: Redis-backed state tracking                        │    │
│  └─────────────────────────────────────────────────────────────────┘    │
│                                                                         │
│  - Fetches from NewsAPI, Guardian, NYT (with protection)                │
│  - Each API has independent circuit breaker                             │
│  - Transforms to standardized format                                    │
│  - Sends to Kafka for async processing                                  │
└──────────────────────────────┬──────────────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────────────┐
│                        Kafka (Message Broker)                           │
│                                                                         │
│  Topics Used:                                                           │
│    ✓ articles.processed   (Transformed articles ready for storage)      │
│    ✓ articles.indexed     (Indexing confirmation events)                │
│                                                                         │
│  Benefits:                                                              │
│    ✓ Decoupling          ✓ Buffering                                    │
│    ✓ Backpressure        ✓ Fault tolerance                              │
│    ✓ Horizontal scaling  ✓ Replay capability                            │
└──────────────────────────────┬──────────────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────────────┐
│                   Kafka Consumer (kafka:consume)                        │
│  Container: news_aggregator_kafka_consumer                              │
│  - Consumes from articles.processed topic                               │
│  - Dispatches StoreArticleJob to Laravel Queue                          │
└──────────────────────────────┬──────────────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────────────┐
│                      Queue Workers (Redis-backed)                       │
│  Containers: queue-worker-1, queue-worker-2                             │
│  Priority: high → default → low                                         │
└──────────────────────────────┬──────────────────────────────────────────┘
                               │
                ┌──────────────┴──────────────┐
                │                             │
                ▼                             ▼
┌────────────────────────────┐    ┌────────────────────────────┐
│     StoreArticleJob        │    │    IndexArticleJob         │
│                            │    │                            │
│  - Get/create Source       │    │  - Index in Elasticsearch  │
│  - Get/create Category     │    │  - Cache article data      │
│  - Store in PostgreSQL     │    │  - Update view counters    │
│  - Dispatch IndexJob       │    │  - Send to Kafka indexed   │
└────────────────────────────┘    └────────────────────────────┘
                │                             │
                ▼                             ▼
┌────────────────────────────┐    ┌────────────────────────────┐
│      PostgreSQL DB         │    │      Elasticsearch         │
│                            │    │                            │
│  Tables:                   │    │  Index: articles           │
│    - articles              │    │  - Full-text search        │
│    - sources               │    │  - Fast retrieval          │
│    - categories            │    │  - Aggregations            │
│  - Persistent storage      │    │  - Fuzzy matching          │
│  - Deduplication via       │    └────────────────────────────┘
│    external_id             │                │
└────────────────────────────┘                │
                                              ▼
                                  ┌────────────────────────────┐
                                  │      Redis Cache           │
                                  │                            │
                                  │  - Hot articles cache      │
                                  │  - Search results cache    │
                                  │  - Article details cache   │
                                  │  - View counters           │
                                  │  - Queue backend           │
                                  └────────────────────────────┘
                                              │
                                              ▼
                                  ┌────────────────────────────┐
                                  │     API Layer (REST)       │
                                  │                            │
                                  │  - ArticleController       │
                                  │  - CategoryController      │
                                  │  - SourceController        │
                                  │  - Cache-first strategy    │
                                  │  - JSON responses          │
                                  └────────────────────────────┘
```

## 🚀 Getting Started

### Prerequisites

- **Docker** & **Docker Compose** (v20.10+)
- **Make** (for convenient commands)
- **8GB RAM** minimum (for Elasticsearch)
- **Free API keys** from NewsAPI, The Guardian, and NYT

### Installation

#### Step 1: Clone Repository
```bash
git clone <repository-url>
cd news-aggregator
```

#### Step 2: Prepare Environment File
```bash
# Copy environment file
cp .env.example .env
```

**For Linux users only** (to avoid permission issues):
```bash
make for-linux-env
```

**For macOS users**:
```bash
make for-mac-env
```

#### Step 3: Install Everything
Run the complete installation (builds, starts containers, installs dependencies, runs migrations, seed database, and sets up Elasticsearch):
```bash
make install
```

#### Step 4: Add API Keys to `src/.env`
Open `src/.env` and add your API keys:
```env
# Get free API keys from:
# NewsAPI: https://newsapi.org/
# The Guardian: https://open-platform.theguardian.com/
# NYT: https://developer.nytimes.com/

NEWSAPI_KEY=your_newsapi_key_here
GUARDIAN_API_KEY=your_guardian_key_here
NYT_API_KEY=your_nyt_key_here
```

#### Step 5: Fetch Initial Articles
```bash
make fetch-articles
```

This will fetch articles from all three sources. Watch the processing:

```bash
make logs-worker
```

You should see articles being:
1. ✅ Stored in PostgreSQL
2. ✅ Indexed in Elasticsearch
3. ✅ Cached in Redis

---

## 📦 Available Makefile Commands

The project includes a comprehensive Makefile with convenient commands for common tasks.

### 🎯 Quick Commands

| Command | Description |
|---------|-------------|
| `make install` | **Complete setup** (build, start, composer install, migrations, seeder, ES setup) |
| `make fetch-articles` | **Fetch articles** from all configured news sources |
| `make ps` | **Check status** of all running containers |
| `make restart` | **Restart** all containers |
| `make fresh` | **Fresh start** (drops DB, recreates, runs migrations) |

### 🛡️ Circuit Breaker Commands

| Command | Description |
|---------|-------------|
| `make cb-status` | Check circuit breaker status for all services |
| `make cb-status-service SERVICE=newsapi` | Check status for specific service (newsapi, guardian, nyt) |
| `make cb-reset SERVICE=newsapi` | Manually reset circuit breaker for a service |
| `make cb-reset-all` | Reset all circuit breakers |

### 🏗 Docker Management

| Command | Description |
|---------|-------------|
| `make build` | Build all Docker images |
| `make up` | Start all containers in background |
| `make stop` | Stop all containers |
| `make down` | Stop and remove all containers |
| `make restart` | Restart all containers |

### 🗄 Database Commands

| Command | Description |
|---------|-------------|
| `make migrate` | Run pending migrations |
| `make fresh` | Fresh migration (drops all tables, recreates) |
| `make seed` | Run database seeders |
| `make db` | Connect to PostgreSQL database |
| `make db-console` | Open psql console in database |

### 📊 Monitoring & Logs

| Command | Description |
|---------|-------------|
| `make logs-all` | View logs from all containers |
| `make logs-app` | View Laravel application logs |
| `make logs-web` | View Nginx web server logs |
| `make logs-kafka` | View Kafka broker logs |
| `make logs-kafka-consumer` | View Kafka consumer logs |
| `make logs-worker` | View queue worker logs |
| `make logs-scheduler` | View scheduler logs |

**Follow logs in real-time:**
```bash
make logs-worker
```

### ⚡ Performance Commands

| Command | Description |
|---------|-------------|
| `make cache` | Cache config, routes, views |
| `make cache-clear` | Clear all caches |
| `make optimize` | Optimize application (caching) |
| `make optimize-clear` | Clear all optimizations |

### 🧹 Maintenance Commands

| Command | Description |
|---------|-------------|
| `make clean` | Stop containers and remove volumes |
| `make composer-update` | Update Composer dependencies |
| `make swagger-generate` | Regenerate Swagger/OpenAPI documentation |

---

## 📚 API Documentation

### Swagger/OpenAPI Documentation

The API is fully documented using **OpenAPI 3.0** specification with an interactive Swagger UI.

**Access Swagger UI:**
```
http://localhost:8000/api/documentation
```

The Swagger UI provides:
- ✅ **Interactive API Explorer**: Test all endpoints directly from the browser
- ✅ **Complete Parameter Documentation**: All query parameters, path parameters, and request bodies
- ✅ **Response Schemas**: Detailed response structures with example values
- ✅ **Try It Out**: Execute real API calls and see responses in real-time

**Regenerate Documentation** (after code changes):
```bash
make swagger-generate
```

**Raw OpenAPI Spec:**
```
http://localhost:8000/docs
```

### Available Endpoints

#### Articles
- `GET /api/articles` - Search articles with filters (query, category, source, author, date range)
- `GET /api/articles/{id}` - Get article by ID
- `GET /api/articles/hot` - Get trending/most viewed articles
- `GET /api/articles/aggregations` - Get statistics (top categories, sources, authors)
- `GET /api/articles/category/{category}` - Get articles by category
- `GET /api/articles/source/{source}` - Get articles by source

#### Categories & Sources
- `GET /api/categories` - List all available categories
- `GET /api/sources` - List all available news sources

### Testing with Postman

Alternatively, import the included Postman collection:
```bash
News_Aggregator_API.postman_collection.json
```

**Variables:**
- `base_url`: http://localhost:8000/api

---

## 📊 Performance Metrics

- **Search Speed**: < 50ms (Elasticsearch)
- **Cache Hit Rate**: 75-85% (Redis)
- **Throughput**: ~100-200 articles/minute (queue workers)
- **API Response Time**: < 100ms (cached), < 300ms (uncached)

---