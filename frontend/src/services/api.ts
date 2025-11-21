import axios from 'axios';

// Use relative URL in development to go through proxy, or absolute URL if specified
const API_BASE_URL = process.env.REACT_APP_API_URL || '/api';

const api = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    'Content-Type': 'application/json',
  },
});

// Add request interceptor for logging (optional, can be removed in production)
api.interceptors.request.use(
  (config) => {
    if (process.env.NODE_ENV === 'development') {
      console.log(`API Request: ${config.method?.toUpperCase()} ${config.baseURL}${config.url}`);
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Add response interceptor for error handling and data cleaning
api.interceptors.response.use(
  (response) => {
    // Clean up response data if it contains HTML warnings
    if (typeof response.data === 'string') {
      try {
        // Try to extract JSON from response if it contains HTML
        const jsonMatch = response.data.match(/\[[\s\S]*\]|\{[\s\S]*\}/);
        if (jsonMatch) {
          response.data = JSON.parse(jsonMatch[0]);
        }
      } catch (e) {
        // If parsing fails, log and return original
        console.warn('Failed to clean response data:', e);
      }
    }
    return response;
  },
  (error) => {
    // Log error for debugging
    if (error.response) {
      // Server responded with error status
      console.error('API Error:', error.response.status, error.response.data);
    } else if (error.request) {
      // Request was made but no response received
      console.error('Network Error: No response from server');
    } else {
      // Something else happened
      console.error('Error:', error.message);
    }
    return Promise.reject(error);
  }
);

export interface Agent {
  id: number;
  name: string;
  email: string;
  active: boolean;
}

export interface Queue {
  id: number;
  name: string;
  code: string;
  description?: string;
  active: boolean;
}

export interface Availability {
  id: number;
  agent: Agent;
  weekStart: string;
  dayOfWeek: number;
  hour: number;
  available: boolean;
}

export interface CallForecast {
  id: number;
  queue: Queue;
  weekStart: string;
  dayOfWeek: number;
  hour: number;
  forecastedCalls: number;
  averageHandleTime: number;
}

export interface ScheduleCoverage {
  day_of_week: number;
  hour: number;
  required_capacity: number;
  assigned_capacity: number;
  coverage_percentage: number;
  status: 'optimal' | 'critical' | 'overstaffed';
  assigned_agents_count: number;
}

export interface QueueCoverage {
  queue_id: number;
  queue_name: string;
  hours: ScheduleCoverage[];
}

export interface ScheduleCoverageItem {
  queue_id: number;
  queue_name: string;
  day_of_week: number;
  hour: number;
  required_capacity: number;
  assigned_capacity: number;
  coverage_percentage: number;
  status: 'optimal' | 'critical' | 'overstaffed';
  assigned_agents: Array<{
    agent_id: number;
    agent_name: string;
    efficiency: number;
  }>;
}

export interface ScheduleSummary {
  total_slots: number;
  optimal: number;
  critical: number;
  overstaffed: number;
  optimal_percentage: number;
}

export interface ScheduleGenerationResponse {
  week_start: string;
  coverage: ScheduleCoverageItem[];
  summary: ScheduleSummary;
}

export const agentService = {
  getAll: () => api.get<Agent[]>('/agents'),
  getById: (id: number) => api.get<Agent>(`/agents/${id}`),
  create: (data: Partial<Agent>) => api.post<Agent>('/agents', data),
};

export const queueService = {
  getAll: () => api.get<Queue[]>('/queues'),
};

export const availabilityService = {
  getAll: (params?: { agent_id?: number; week_start?: string }) =>
    api.get<Availability[]>('/availability', { params }),
  create: (data: {
    agent_id: number;
    week_start: string;
    slots?: Array<{ day_of_week: number; hour: number; available: boolean }>;
    day_of_week?: number;
    hour?: number;
    available?: boolean;
  }) => api.post<Availability[]>('/availability', data),
};

export const scheduleService = {
  generate: (weekStart: string) =>
    api.post<ScheduleGenerationResponse>('/schedules/generate', { week_start: weekStart }),
  getCoverage: (weekStart: string) =>
    api.get<QueueCoverage[]>('/schedules/coverage', {
      params: { week_start: weekStart },
    }),
};

export const forecastService = {
  getAll: (params?: { queue_id?: number; week_start?: string }) =>
    api.get<CallForecast[]>('/forecasts', { params }),
};

export default api;


