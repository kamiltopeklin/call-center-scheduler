import React, { useState, useEffect, useCallback } from 'react';
import { scheduleService, QueueCoverage } from '../services/api';
import { LineChart, Line, XAxis, YAxis, CartesianGrid, Tooltip, Legend, ResponsiveContainer } from 'recharts';
import './CoverageAnalysis.css';

const CoverageAnalysis: React.FC = () => {
  const [weekStart, setWeekStart] = useState<string>('');
  const [loading, setLoading] = useState(false);
  const [coverageData, setCoverageData] = useState<QueueCoverage[]>([]);
  const [selectedQueue, setSelectedQueue] = useState<number | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const today = new Date();
    const nextMonday = new Date(today);
    nextMonday.setDate(today.getDate() + ((1 + 7 - today.getDay()) % 7));
    setWeekStart(nextMonday.toISOString().split('T')[0]);
  }, []);

  const loadCoverage = useCallback(async () => {
    if (!weekStart) return;

    setLoading(true);
    setError(null);
    try {
      const response = await scheduleService.getCoverage(weekStart);
      // API returns array of queue analysis objects
      const data = Array.isArray(response.data) ? response.data : [];
      setCoverageData(data);
      if (data.length > 0 && !selectedQueue) {
        setSelectedQueue(data[0].queue_id);
      }
    } catch (error: any) {
      console.error('Error loading coverage:', error);
      setError(error.response?.data?.error || 'Failed to load coverage data');
    } finally {
      setLoading(false);
    }
  }, [weekStart, selectedQueue]);

  useEffect(() => {
    if (weekStart) {
      loadCoverage();
    }
  }, [weekStart, loadCoverage]);

  const getQueueData = () => {
    if (!selectedQueue || !coverageData.length) return [];
    
    const queue = coverageData.find((q) => q.queue_id === selectedQueue);
    if (!queue) return [];

    // Group by day and hour for chart
    interface ChartDataPoint {
      time: string;
      required: number;
      assigned: number;
      coverage: number;
      status: string;
    }
    
    const chartData: ChartDataPoint[] = [];
    const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    
    for (let day = 0; day < 7; day++) {
      for (let hour = 0; hour < 24; hour++) {
        const hourData = queue.hours.find(
          (h) => h.day_of_week === day && h.hour === hour
        );
        if (hourData) {
          chartData.push({
            time: `${days[day]} ${hour.toString().padStart(2, '0')}:00`,
            required: hourData.required_capacity,
            assigned: hourData.assigned_capacity,
            coverage: hourData.coverage_percentage,
            status: hourData.status,
          });
        }
      }
    }

    return chartData;
  };

  const getStatistics = () => {
    if (!selectedQueue || !coverageData.length) return null;
    
    const queue = coverageData.find((q) => q.queue_id === selectedQueue);
    if (!queue) return null;

    const hours = queue.hours;
    const total = hours.length;
    if (total === 0) return null;
    
    const optimal = hours.filter((h) => h.status === 'optimal').length;
    const critical = hours.filter((h) => h.status === 'critical').length;
    const overstaffed = hours.filter((h) => h.status === 'overstaffed').length;
    const avgCoverage = hours.reduce((sum, h) => sum + h.coverage_percentage, 0) / total;

    return { total, optimal, critical, overstaffed, avgCoverage };
  };

  if (loading) {
    return <div className="loading">Loading coverage analysis...</div>;
  }

  if (error) {
    return (
      <div className="coverage-analysis">
        <div className="card">
          <div className="error">{error}</div>
        </div>
      </div>
    );
  }

  const stats = getStatistics();
  const chartData = getQueueData();

  return (
    <div className="coverage-analysis">
      <div className="card">
        <h2>Coverage Analysis</h2>

        <div className="form-group">
          <label>Week Starting (Monday)</label>
          <input
            type="date"
            value={weekStart}
            onChange={(e) => setWeekStart(e.target.value)}
          />
        </div>

        {coverageData.length > 0 && (
          <>
            <div className="form-group">
              <label>Select Queue</label>
              <select
                value={selectedQueue || ''}
                onChange={(e) => setSelectedQueue(Number(e.target.value))}
              >
                {coverageData.map((queue) => (
                  <option key={queue.queue_id} value={queue.queue_id}>
                    {queue.queue_name}
                  </option>
                ))}
              </select>
            </div>

            {stats && (
              <div className="stats-grid">
                <div className="stat-card">
                  <div className="stat-label">Average Coverage</div>
                  <div className="stat-value">{stats.avgCoverage.toFixed(1)}%</div>
                </div>
                <div className="stat-card">
                  <div className="stat-label">Optimal Slots</div>
                  <div className="stat-value success-text">{stats.optimal}</div>
                </div>
                <div className="stat-card">
                  <div className="stat-label">Critical Slots</div>
                  <div className="stat-value danger-text">{stats.critical}</div>
                </div>
                <div className="stat-card">
                  <div className="stat-label">Overstaffed Slots</div>
                  <div className="stat-value warning-text">{stats.overstaffed}</div>
                </div>
              </div>
            )}

            {chartData.length > 0 && (
              <div className="chart-container">
                <h3>Coverage Over Time</h3>
                <ResponsiveContainer width="100%" height={400}>
                  <LineChart data={chartData}>
                    <CartesianGrid strokeDasharray="3 3" />
                    <XAxis 
                      dataKey="time" 
                      angle={-45}
                      textAnchor="end"
                      height={100}
                      interval={23}
                    />
                    <YAxis />
                    <Tooltip />
                    <Legend />
                    <Line 
                      type="monotone" 
                      dataKey="required" 
                      stroke="#e74c3c" 
                      name="Required Capacity"
                    />
                    <Line 
                      type="monotone" 
                      dataKey="assigned" 
                      stroke="#27ae60" 
                      name="Assigned Capacity"
                    />
                    <Line 
                      type="monotone" 
                      dataKey="coverage" 
                      stroke="#3498db" 
                      name="Coverage %"
                    />
                  </LineChart>
                </ResponsiveContainer>
              </div>
            )}
          </>
        )}

        {coverageData.length === 0 && !loading && (
          <div className="info-message">
            No coverage data available. Please generate a schedule first.
          </div>
        )}
      </div>
    </div>
  );
};

export default CoverageAnalysis;

