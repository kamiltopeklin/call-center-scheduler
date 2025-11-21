# Call Center Scheduling System

A full-stack solution for optimal call center agent scheduling that considers queue coverage, agent skills, efficiency, and hourly forecasted demand.

## 🏗️ Architecture

- **Backend**: Symfony 6.x (PHP 8.1+)
- **Frontend**: React 18 with TypeScript
- **Database**: MySQL 8.0+
- **API**: RESTful JSON API

## 📋 Process Overview

### Scheduling Process Flow

1. **Agent Availability Declaration**
   - Agents declare their weekly availability
   - Managers can override/update availability
   - Availability can be updated anytime

2. **Demand Forecasting**
   - Historical call data analyzed per queue per hour
   - Forecasted demand calculated for upcoming week

3. **Schedule Generation**
   - Algorithm considers:
     - Queue coverage requirements
     - Agent skills (which queues they can handle)
     - Agent efficiency per queue
     - Hourly forecasted demand
   - Generates optimal schedule minimizing overstaffing

4. **Schedule Review & Adjustment**
   - Visual dashboard shows coverage vs demand
   - Managers can manually adjust if needed
   - Real-time validation of schedule feasibility

## 🚀 Quick Start

### Prerequisites

- PHP 8.1+
- Composer
- Node.js 18+
- MySQL 8.0+
- Symfony CLI (optional)

### Backend Setup

```bash
cd backend
composer install
cp .env.example .env
# Edit .env with your database credentials
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load

# Start the server (choose one):
# Option 1: PHP built-in server (recommended)
php -S localhost:8000 -t public

# Option 2: Use the helper script (Windows PowerShell)
.\start-server.ps1

# Option 3: Symfony CLI (if installed)
symfony server:start
```

### Frontend Setup

```bash
cd frontend
npm install
npm start
```

### Access

- Frontend: http://localhost:3000
- Backend API: http://localhost:8000
- API Documentation: http://localhost:8000/api/doc

## 📊 Key Features

- ✅ Agent availability management
- ✅ Queue and skill management
- ✅ Historical call data tracking
- ✅ Demand forecasting
- ✅ Optimal schedule generation
- ✅ Coverage visualization
- ✅ Real-time schedule validation

## 🗄️ Database Schema

- **agents**: Agent information and skills
- **queues**: Call center queues (sales, support, etc.)
- **agent_queues**: Agent-queue relationships with efficiency scores
- **availability**: Agent weekly availability slots
- **call_forecasts**: Hourly forecasted demand per queue
- **schedules**: Generated schedules linking agents to time slots

## 🔧 API Endpoints

- `GET /api/agents` - List all agents
- `POST /api/agents` - Create agent
- `GET /api/queues` - List all queues
- `GET /api/availability` - Get agent availability
- `POST /api/availability` - Create/update availability
- `POST /api/schedules/generate` - Generate optimal schedule
- `GET /api/schedules/coverage` - Get coverage analysis
- `GET /api/forecasts` - Get demand forecasts

## 📝 Process Diagram

See `docs/process-diagram.md` for detailed process flow diagram.

## 🎯 Key Assumptions

1. **Time Slots**: 1-hour intervals (can be adjusted)
2. **Efficiency**: Based on historical performance (0-100%)
3. **Demand**: Forecasted based on historical patterns
4. **Availability**: Weekly basis, can be updated anytime
5. **Skills**: Agents can handle multiple queues with different efficiency levels

## 🧪 Sample Data

The fixtures include:
- 5 queues (Sales, Technical Support, Complaints, Billing, General)
- 20 agents with varying skills and efficiency
- Historical call data for the past 4 weeks
- Sample availability declarations

## 📹 Video Walkthrough

See the Loom video for:
- Process explanation
- Prototype walkthrough
- Key assumptions discussion


