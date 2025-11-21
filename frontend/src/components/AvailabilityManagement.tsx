import React, { useEffect, useState, useCallback } from 'react';
import { agentService, availabilityService, Agent } from '../services/api';
import './AvailabilityManagement.css';

const AvailabilityManagement: React.FC = () => {
  const [agents, setAgents] = useState<Agent[]>([]);
  const [selectedAgent, setSelectedAgent] = useState<number | null>(null);
  const [weekStart, setWeekStart] = useState<string>('');
  const [availability, setAvailability] = useState<Map<string, boolean>>(new Map());
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState<{ type: 'success' | 'error'; text: string } | null>(null);

  const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  const hours = Array.from({ length: 24 }, (_, i) => i);

  useEffect(() => {
    const fetchAgents = async () => {
      try {
        const res = await agentService.getAll();
        console.log('Agents API response:', res);
        console.log('Agents data:', res.data);
        console.log('Is array?', Array.isArray(res.data));
        
        // Ensure data is always an array
        const agentsData = Array.isArray(res.data) ? res.data : [];
        console.log('Agents data after processing:', agentsData);
        console.log('Number of agents:', agentsData.length);
        
        setAgents(agentsData);
        if (agentsData.length > 0 && !selectedAgent) {
          setSelectedAgent(agentsData[0].id);
        }
      } catch (error) {
        console.error('Error fetching agents:', error);
        setAgents([]); // Set empty array on error
      }
    };
    fetchAgents();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []); // Only run once on mount to fetch agents and set initial selection

  useEffect(() => {
    const today = new Date();
    const nextMonday = new Date(today);
    nextMonday.setDate(today.getDate() + ((1 + 7 - today.getDay()) % 7));
    setWeekStart(nextMonday.toISOString().split('T')[0]);
  }, []);

  const loadAvailability = useCallback(async () => {
    if (!selectedAgent || !weekStart) return;
    
    setLoading(true);
    try {
      const res = await availabilityService.getAll({
        agent_id: selectedAgent,
        week_start: weekStart,
      });
      
      const availabilityMap = new Map<string, boolean>();
      if (Array.isArray(res.data)) {
        res.data.forEach((avail) => {
          const key = `${avail.dayOfWeek}-${avail.hour}`;
          availabilityMap.set(key, avail.available);
        });
      }
      setAvailability(availabilityMap);
    } catch (error) {
      console.error('Error loading availability:', error);
    } finally {
      setLoading(false);
    }
  }, [selectedAgent, weekStart]);

  useEffect(() => {
    if (selectedAgent && weekStart) {
      loadAvailability();
    }
  }, [selectedAgent, weekStart, loadAvailability]);

  const toggleAvailability = (dayOfWeek: number, hour: number) => {
    const key = `${dayOfWeek}-${hour}`;
    const newAvailability = new Map(availability);
    newAvailability.set(key, !newAvailability.get(key));
    setAvailability(newAvailability);
  };

  const saveAvailability = async () => {
    if (!selectedAgent || !weekStart) return;

    setLoading(true);
    setMessage(null);

    try {
      const slots = [];
      for (let dayOfWeek = 0; dayOfWeek < 7; dayOfWeek++) {
        for (let hour = 0; hour < 24; hour++) {
          const key = `${dayOfWeek}-${hour}`;
          const isAvailable = availability.get(key) ?? false;
          slots.push({
            day_of_week: dayOfWeek,
            hour: hour,
            available: isAvailable,
          });
        }
      }

      await availabilityService.create({
        agent_id: selectedAgent,
        week_start: weekStart,
        slots: slots,
      });

      setMessage({ type: 'success', text: 'Availability saved successfully!' });
    } catch (error: any) {
      setMessage({
        type: 'error',
        text: error.response?.data?.error || 'Error saving availability',
      });
    } finally {
      setLoading(false);
    }
  };

  const selectAllDay = (dayOfWeek: number, available: boolean) => {
    const newAvailability = new Map(availability);
    for (let hour = 0; hour < 24; hour++) {
      const key = `${dayOfWeek}-${hour}`;
      newAvailability.set(key, available);
    }
    setAvailability(newAvailability);
  };

  return (
    <div className="availability-management">
      <div className="card">
        <h2>Agent Availability Management</h2>

        {message && (
          <div className={message.type === 'success' ? 'success' : 'error'}>
            {message.text}
          </div>
        )}

        <div className="form-group">
          <label>Select Agent</label>
          <select
            value={selectedAgent || ''}
            onChange={(e) => setSelectedAgent(Number(e.target.value))}
          >
            <option value="">Select an agent</option>
            {Array.isArray(agents) && agents.map((agent) => (
              <option key={agent.id} value={agent.id}>
                {agent.name}
              </option>
            ))}
          </select>
        </div>

        <div className="form-group">
          <label>Week Starting</label>
          <input
            type="date"
            value={weekStart}
            onChange={(e) => setWeekStart(e.target.value)}
          />
        </div>

        {selectedAgent && (
          <>
            <div className="availability-grid-container">
              <div className="availability-grid">
                <div className="grid-header">
                  <div className="day-header">Day</div>
                  <div className="hours-header">
                    {hours.map((h) => (
                      <div key={h} className="hour-cell">
                        {h.toString().padStart(2, '0')}:00
                      </div>
                    ))}
                  </div>
                  <div className="actions-header">Actions</div>
                </div>

                {days.map((day, dayIndex) => {
                  const dayOfWeek = dayIndex === 0 ? 0 : dayIndex; // Sunday = 0
                  return (
                    <div key={dayIndex} className="grid-row">
                      <div className="day-cell">{day}</div>
                      <div className="hours-row">
                        {hours.map((hour) => {
                          const key = `${dayOfWeek}-${hour}`;
                          const isAvailable = availability.get(key) ?? false;
                          return (
                            <div
                              key={hour}
                              className={`hour-slot ${isAvailable ? 'available' : 'unavailable'}`}
                              onClick={() => toggleAvailability(dayOfWeek, hour)}
                              title={`${day} ${hour.toString().padStart(2, '0')}:00`}
                            />
                          );
                        })}
                      </div>
                      <div className="actions-cell">
                        <button
                          className="button button-success"
                          onClick={() => selectAllDay(dayOfWeek, true)}
                          style={{ marginRight: '0.5rem', padding: '0.5rem' }}
                        >
                          All
                        </button>
                        <button
                          className="button button-danger"
                          onClick={() => selectAllDay(dayOfWeek, false)}
                          style={{ padding: '0.5rem' }}
                        >
                          None
                        </button>
                      </div>
                    </div>
                  );
                })}
              </div>
            </div>

            <div style={{ marginTop: '1rem', display: 'flex', gap: '1rem', alignItems: 'center' }}>
              <div className="legend">
                <div className="legend-item">
                  <div className="legend-color available"></div>
                  <span>Available</span>
                </div>
                <div className="legend-item">
                  <div className="legend-color unavailable"></div>
                  <span>Unavailable</span>
                </div>
              </div>
              <button
                className="button button-success"
                onClick={saveAvailability}
                disabled={loading}
              >
                {loading ? 'Saving...' : 'Save Availability'}
              </button>
            </div>
          </>
        )}
      </div>
    </div>
  );
};

export default AvailabilityManagement;


