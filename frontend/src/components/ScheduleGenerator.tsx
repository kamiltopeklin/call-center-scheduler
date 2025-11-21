import React, { useState, useEffect, useMemo } from 'react';
import { scheduleService, ScheduleGenerationResponse } from '../services/api';
import './ScheduleGenerator.css';

interface ScheduleEntry {
  agentName: string;
  queueName: string;
  dayOfWeek: number;
  startHour: number;
  endHour: number;
  duration: number;
  status: 'optimal' | 'critical' | 'overstaffed';
}

interface GroupedSchedule {
  dayOfWeek: number;
  dayName: string;
  queues: {
    queueName: string;
    entries: ScheduleEntry[];
  }[];
}

const ScheduleGenerator: React.FC = () => {
  const [weekStart, setWeekStart] = useState<string>('');
  const [loading, setLoading] = useState(false);
  const [result, setResult] = useState<ScheduleGenerationResponse | null>(null);
  const [message, setMessage] = useState<{ type: 'success' | 'error'; text: string } | null>(null);
  const [selectedDay, setSelectedDay] = useState<number | null>(null);

  useEffect(() => {
    const today = new Date();
    const nextMonday = new Date(today);
    nextMonday.setDate(today.getDate() + ((1 + 7 - today.getDay()) % 7));
    setWeekStart(nextMonday.toISOString().split('T')[0]);
  }, []);

  const generateSchedule = async () => {
    if (!weekStart) {
      setMessage({ type: 'error', text: 'Please select a week start date' });
      return;
    }

    setLoading(true);
    setMessage(null);
    setResult(null);
    setSelectedDay(null);

    try {
      const response = await scheduleService.generate(weekStart);
      const data = response.data;
      setResult(data);
      
      const summary = data?.summary;
      const optimalPercentage = summary?.optimal_percentage ?? 0;
      
      setMessage({
        type: 'success',
        text: `Schedule generated successfully! ${optimalPercentage}% optimal coverage.`,
      });
    } catch (error: any) {
      setMessage({
        type: 'error',
        text: error.response?.data?.error || 'Error generating schedule',
      });
    } finally {
      setLoading(false);
    }
  };

  // Transform coverage data into grouped schedule entries
  const groupedSchedule = useMemo(() => {
    if (!result?.coverage || !Array.isArray(result.coverage)) {
      return [];
    }

    const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    
    // Group by day and queue, then by agent
    const dayMap = new Map<number, Map<string, Map<string, number[]>>>();
    
    result.coverage.forEach((item) => {
      if (!item.assigned_agents || item.assigned_agents.length === 0) return;

      const day = item.day_of_week;
      const queueName = item.queue_name;
      
      if (!dayMap.has(day)) {
        dayMap.set(day, new Map());
      }
      const queueMap = dayMap.get(day)!;
      
      if (!queueMap.has(queueName)) {
        queueMap.set(queueName, new Map());
      }
      const agentMap = queueMap.get(queueName)!;

      item.assigned_agents.forEach((agent) => {
        const agentName = agent.agent_name;
        if (!agentMap.has(agentName)) {
          agentMap.set(agentName, []);
        }
        agentMap.get(agentName)!.push(item.hour);
      });
    });

    // Convert to grouped schedule structure and merge consecutive hours
    // Process days in order: Monday (1) through Saturday (6), then Sunday (0)
    const grouped: GroupedSchedule[] = [];
    const dayOrder = [1, 2, 3, 4, 5, 6, 0]; // Monday to Saturday, then Sunday
    
    for (const day of dayOrder) {
      const queueMap = dayMap.get(day);
      if (!queueMap || queueMap.size === 0) continue;

      const queues: { queueName: string; entries: ScheduleEntry[] }[] = [];
      
      queueMap.forEach((agentMap, queueName) => {
        const entries: ScheduleEntry[] = [];
        
        agentMap.forEach((hours, agentName) => {
          // Sort hours and merge consecutive ones
          const sortedHours = [...hours].sort((a, b) => a - b);
          let startHour = sortedHours[0];
          let endHour = sortedHours[0];

          for (let i = 1; i < sortedHours.length; i++) {
            if (sortedHours[i] === endHour + 1) {
              endHour = sortedHours[i];
            } else {
              // Save current range and start new one
              const duration = endHour - startHour + 1;
              entries.push({
                agentName,
                queueName,
                dayOfWeek: day,
                startHour,
                endHour,
                duration,
                status: 'optimal', // Default, could be calculated from coverage
              });
              startHour = sortedHours[i];
              endHour = sortedHours[i];
            }
          }
          
          // Save last range
          const duration = endHour - startHour + 1;
          entries.push({
            agentName,
            queueName,
            dayOfWeek: day,
            startHour,
            endHour,
            duration,
            status: 'optimal',
          });
        });

        if (entries.length > 0) {
          queues.push({ queueName, entries });
        }
      });

      if (queues.length > 0) {
        grouped.push({
          dayOfWeek: day,
          dayName: dayNames[day],
          queues,
        });
      }
    }

    return grouped;
  }, [result]);

  const formatTime = (hour: number): string => {
    return `${hour.toString().padStart(2, '0')}:00:00`;
  };

  const formatDuration = (hours: number): string => {
    return `${hours.toString().padStart(2, '0')}:00:00`;
  };

  const getQueueColor = (queueName: string): string => {
    const colors: { [key: string]: string } = {
      'Sales': '#4CAF50',
      'Technical Support': '#2196F3',
      'Complaints': '#FF9800',
      'Billing': '#F44336',
      'General': '#9C27B0',
      'SPRZEDAZ - NOWI': '#2196F3',
      'DOKUPIENIE PAKIE': '#F44336',
    };
    
    // Generate color from queue name if not in map
    if (!colors[queueName]) {
      let hash = 0;
      for (let i = 0; i < queueName.length; i++) {
        hash = queueName.charCodeAt(i) + ((hash << 5) - hash);
      }
      const hue = hash % 360;
      return `hsl(${hue}, 70%, 50%)`;
    }
    
    return colors[queueName];
  };

  const getSelectedDaySchedule = () => {
    if (selectedDay === null) {
      return groupedSchedule;
    }
    return groupedSchedule.filter(s => s.dayOfWeek === selectedDay);
  };

  return (
    <div className="schedule-generator">
      <div className="card">
        <h2>Generate Schedule</h2>

        {message && (
          <div className={message.type === 'success' ? 'success' : 'error'}>
            {message.text}
          </div>
        )}

        <div className="form-group">
          <label>Week Starting (Monday)</label>
          <input
            type="date"
            value={weekStart}
            onChange={(e) => setWeekStart(e.target.value)}
          />
        </div>

        <button
          className="button button-success"
          onClick={generateSchedule}
          disabled={loading || !weekStart}
        >
          {loading ? 'Generating...' : 'Generate Optimal Schedule'}
        </button>

        {result && result.summary && (
          <div className="summary-section">
            <h3>Generation Summary</h3>
            <div className="summary-grid">
              <div className="summary-item">
                <div className="summary-label">Total Time Slots</div>
                <div className="summary-value">{result.summary.total_slots ?? 0}</div>
              </div>
              <div className="summary-item">
                <div className="summary-label">Optimal Coverage</div>
                <div className="summary-value success-text">
                  {result.summary.optimal ?? 0} ({result.summary.optimal_percentage ?? 0}%)
                </div>
              </div>
              <div className="summary-item">
                <div className="summary-label">Critical (Understaffed)</div>
                <div className="summary-value danger-text">{result.summary.critical ?? 0}</div>
              </div>
              <div className="summary-item">
                <div className="summary-label">Overstaffed</div>
                <div className="summary-value warning-text">{result.summary.overstaffed ?? 0}</div>
              </div>
            </div>
          </div>
        )}

        {groupedSchedule.length > 0 && (
          <div className="schedule-table-section">
            <div className="day-filter">
              <button
                className={`day-filter-btn ${selectedDay === null ? 'active' : ''}`}
                onClick={() => setSelectedDay(null)}
              >
                All Days
              </button>
              {['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map((day, index) => {
                // Map display order to actual dayOfWeek: Mon=1, Tue=2, ..., Sat=6, Sun=0
                const dayOfWeek = index < 6 ? index + 1 : 0;
                return (
                  <button
                    key={dayOfWeek}
                    className={`day-filter-btn ${selectedDay === dayOfWeek ? 'active' : ''}`}
                    onClick={() => setSelectedDay(dayOfWeek)}
                  >
                    {day}
                  </button>
                );
              })}
            </div>

            <div className="schedule-table-container">
              {getSelectedDaySchedule().map((daySchedule) => {
                // Calculate the actual date for this day
                // weekStart is Monday, dayOfWeek: 1=Monday, 2=Tuesday, ..., 7=Sunday (but we use 0 for Sunday)
                const weekStartDate = new Date(weekStart);
                let dayOffset: number;
                if (daySchedule.dayOfWeek === 0) {
                  // Sunday = 6 days after Monday
                  dayOffset = 6;
                } else {
                  // Monday=1 -> offset 0, Tuesday=2 -> offset 1, etc.
                  dayOffset = daySchedule.dayOfWeek - 1;
                }
                const dayDate = new Date(weekStartDate);
                dayDate.setDate(weekStartDate.getDate() + dayOffset);
                
                return (
                  <div key={daySchedule.dayOfWeek} className="day-schedule">
                    <h3 className="day-header">
                      {dayDate.toLocaleDateString('en-US', { 
                        weekday: 'long', 
                        year: 'numeric', 
                        month: 'long', 
                        day: 'numeric' 
                      })}
                    </h3>
                  
                  {daySchedule.queues.map((queue, queueIndex) => (
                    <div key={queueIndex} className="queue-section">
                      <div 
                        className="queue-header"
                        style={{ backgroundColor: getQueueColor(queue.queueName) }}
                      >
                        {queue.queueName}
                      </div>
                      
                      <table className="schedule-table">
                        <thead>
                          <tr>
                            <th>Agent</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Duration</th>
                          </tr>
                        </thead>
                        <tbody>
                          {queue.entries.map((entry, entryIndex) => (
                            <tr 
                              key={entryIndex}
                              className={`schedule-row ${entryIndex % 2 === 0 ? 'even' : 'odd'}`}
                            >
                              <td className="agent-name">{entry.agentName}</td>
                              <td className="time-cell">{formatTime(entry.startHour)}</td>
                              <td className="time-cell">
                                {entry.endHour === 23 
                                  ? '23:59:59' 
                                  : formatTime(entry.endHour + 1)}
                              </td>
                              <td className="duration-cell">{formatDuration(entry.duration)}</td>
                            </tr>
                          ))}
                          <tr className="empty-row">
                            <td colSpan={4}></td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  ))}
                  </div>
                );
              })}
            </div>
          </div>
        )}

        {result && (!result.coverage || result.coverage.length === 0) && (
          <div className="info-message">
            No schedule data available. Please generate a schedule first.
          </div>
        )}
      </div>
    </div>
  );
};

export default ScheduleGenerator;


