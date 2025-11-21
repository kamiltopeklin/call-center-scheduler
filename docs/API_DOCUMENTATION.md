# API Documentation

## Base URL

```
http://localhost:8000/api
```

## Authentication

Currently, the API does not require authentication (prototype). In production, implement:
- JWT tokens
- OAuth2
- API keys
- Session-based authentication

## Endpoints

### Agents

#### List All Agents
```
GET /api/agents
```

**Response:**
```json
[
  {
    "id": 1,
    "name": "John Smith",
    "email": "john.smith@callcenter.com",
    "active": true
  }
]
```

#### Get Agent by ID
```
GET /api/agents/{id}
```

**Response:**
```json
{
  "id": 1,
  "name": "John Smith",
  "email": "john.smith@callcenter.com",
  "active": true,
  "agentQueues": [
    {
      "queue": {
        "id": 1,
        "name": "Sales",
        "code": "SALES"
      },
      "efficiency": 85.5
    }
  ]
}
```

#### Create Agent
```
POST /api/agents
```

**Request Body:**
```json
{
  "name": "Jane Doe",
  "email": "jane.doe@callcenter.com",
  "active": true
}
```

### Queues

#### List All Queues
```
GET /api/queues
```

**Response:**
```json
[
  {
    "id": 1,
    "name": "Sales",
    "code": "SALES",
    "description": "Sales inquiries and orders",
    "active": true
  }
]
```

### Availability

#### Get Availability
```
GET /api/availability?agent_id={id}&week_start={date}
```

**Query Parameters:**
- `agent_id` (optional): Filter by agent ID
- `week_start` (optional): Filter by week start date (YYYY-MM-DD)

**Response:**
```json
[
  {
    "id": 1,
    "agent": {
      "id": 1,
      "name": "John Smith"
    },
    "weekStart": "2025-11-24",
    "dayOfWeek": 1,
    "hour": 9,
    "available": true
  }
]
```

#### Create/Update Availability
```
POST /api/availability
```

**Request Body (Bulk):**
```json
{
  "agent_id": 1,
  "week_start": "2025-11-24",
  "slots": [
    {
      "day_of_week": 1,
      "hour": 9,
      "available": true
    },
    {
      "day_of_week": 1,
      "hour": 10,
      "available": true
    }
  ]
}
```

**Request Body (Single):**
```json
{
  "agent_id": 1,
  "week_start": "2025-11-24",
  "day_of_week": 1,
  "hour": 9,
  "available": true
}
```

### Schedules

#### Generate Schedule
```
POST /api/schedules/generate
```

**Request Body:**
```json
{
  "week_start": "2025-11-24"
}
```

**Response:**
```json
{
  "week_start": "2025-11-24",
  "coverage": [
    {
      "queue_id": 1,
      "queue_name": "Sales",
      "day_of_week": 1,
      "hour": 9,
      "required_capacity": 5.5,
      "assigned_capacity": 6.0,
      "coverage_percentage": 109.09,
      "status": "optimal",
      "assigned_agents": [
        {
          "agent_id": 1,
          "agent_name": "John Smith",
          "efficiency": 85.5
        }
      ]
    }
  ],
  "summary": {
    "total_slots": 840,
    "optimal": 750,
    "critical": 50,
    "overstaffed": 40,
    "optimal_percentage": 89.29
  }
}
```

#### Get Coverage Analysis
```
GET /api/schedules/coverage?week_start={date}
```

**Query Parameters:**
- `week_start` (required): Week start date (YYYY-MM-DD)

**Response:**
```json
[
  {
    "queue_id": 1,
    "queue_name": "Sales",
    "hours": [
      {
        "day_of_week": 0,
        "hour": 0,
        "required_capacity": 0.0,
        "assigned_capacity": 0.0,
        "coverage_percentage": 0.0,
        "status": "optimal",
        "assigned_agents_count": 0
      }
    ]
  }
]
```

### Forecasts

#### Get Forecasts
```
GET /api/forecasts?queue_id={id}&week_start={date}
```

**Query Parameters:**
- `queue_id` (optional): Filter by queue ID
- `week_start` (optional): Filter by week start date (YYYY-MM-DD)

**Response:**
```json
[
  {
    "id": 1,
    "queue": {
      "id": 1,
      "name": "Sales",
      "code": "SALES"
    },
    "weekStart": "2025-11-24",
    "dayOfWeek": 1,
    "hour": 9,
    "forecastedCalls": 30,
    "averageHandleTime": 10.5
  }
]
```

## Error Responses

### 400 Bad Request
```json
{
  "error": "Invalid request data"
}
```

### 404 Not Found
```json
{
  "error": "Resource not found"
}
```

### 500 Internal Server Error
```json
{
  "error": "An error occurred processing your request"
}
```

## Status Codes

- `200 OK` - Successful GET request
- `201 Created` - Successful POST request
- `400 Bad Request` - Invalid request data
- `404 Not Found` - Resource not found
- `500 Internal Server Error` - Server error

## Date Formats

All dates should be in ISO 8601 format: `YYYY-MM-DD`

Example: `2025-11-24`

## Day of Week

- `0` = Sunday
- `1` = Monday
- `2` = Tuesday
- `3` = Wednesday
- `4` = Thursday
- `5` = Friday
- `6` = Saturday

## Hour Format

Hours are in 24-hour format (0-23):
- `0` = 12:00 AM (midnight)
- `9` = 9:00 AM
- `12` = 12:00 PM (noon)
- `17` = 5:00 PM
- `23` = 11:00 PM

## Coverage Status

- `optimal` - Coverage between 90-110%
- `critical` - Coverage below 90% (understaffed)
- `overstaffed` - Coverage above 110% (overstaffed)

