import React, { useEffect, useState } from 'react';
import { agentService, queueService, Agent, Queue } from '../services/api';
import './Dashboard.css';

const Dashboard: React.FC = () => {
  const [agents, setAgents] = useState<Agent[]>([]);
  const [queues, setQueues] = useState<Queue[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const fetchData = async () => {
      try {
        setError(null);
        const [agentsRes, queuesRes] = await Promise.all([
          agentService.getAll(),
          queueService.getAll(),
        ]);
        
        // Debug logging
        console.log('Agents response:', agentsRes);
        console.log('Queues response:', queuesRes);
        
        // Ensure data is always an array
        const agentsData = Array.isArray(agentsRes.data) ? agentsRes.data : [];
        const queuesData = Array.isArray(queuesRes.data) ? queuesRes.data : [];
        
        console.log('Agents data:', agentsData);
        console.log('Queues data:', queuesData);
        
        setAgents(agentsData);
        setQueues(queuesData);
      } catch (error: any) {
        console.error('Error fetching data:', error);
        
        let errorMessage = 'Failed to load dashboard data';
        
        if (error.request && !error.response) {
          // Network error - backend not reachable
          errorMessage = 'Cannot connect to the backend server. Please ensure the backend is running on http://localhost:8000. Check the browser console (F12) for more details.';
        } else if (error.code === 'ECONNREFUSED' || error.code === 'ERR_CONNECTION_REFUSED') {
          errorMessage = 'Connection refused. The backend server is not running or not accessible on http://localhost:8000';
        } else if (error.response) {
          // Server responded with error
          const status = error.response.status;
          if (status === 404) {
            errorMessage = 'API endpoint not found. Please check backend configuration.';
          } else if (status >= 500) {
            errorMessage = `Server error (${status}). Please check backend logs.`;
          } else {
            errorMessage = error.response.data?.error || `Request failed with status ${status}`;
          }
        } else if (error.message) {
          errorMessage = error.message;
        }
        
        setError(errorMessage);
      } finally {
        setLoading(false);
      }
    };
    fetchData();
  }, []);

  if (loading) {
    return <div className="loading">Loading...</div>;
  }

  if (error) {
    return (
      <div className="dashboard">
        <div className="card">
          <div className="error">
            <strong>Error:</strong> {error}
            <div style={{ marginTop: '1rem', fontSize: '0.9rem', color: '#666' }}>
              <p>To resolve this issue:</p>
              <ul style={{ textAlign: 'left', display: 'inline-block' }}>
                <li>Ensure the backend server is running on <code>http://localhost:8000</code></li>
                <li>Check that the database is configured and migrations have been run</li>
                <li>Verify CORS settings in the backend configuration</li>
                <li>Check the browser console for detailed error information</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    );
  }

  return (
    <div className="dashboard">
      <div className="card">
        <h2>Overview</h2>
        <div className="stats-grid">
          <div className="stat-card">
            <div className="stat-value">{Array.isArray(agents) ? agents.length : 0}</div>
            <div className="stat-label">Active Agents</div>
          </div>
          <div className="stat-card">
            <div className="stat-value">{Array.isArray(queues) ? queues.length : 0}</div>
            <div className="stat-label">Queues</div>
          </div>
        </div>
      </div>

      <div className="card">
        <h2>Queues</h2>
        <table className="table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Code</th>
              <th>Description</th>
            </tr>
          </thead>
          <tbody>
            {Array.isArray(queues) && queues.length > 0 ? (
              queues.map((queue) => (
                <tr key={queue.id}>
                  <td>{queue.name}</td>
                  <td><code>{queue.code}</code></td>
                  <td>{queue.description || '-'}</td>
                </tr>
              ))
            ) : (
              <tr>
                <td colSpan={3} style={{ textAlign: 'center', color: '#666' }}>
                  No queues found
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>

      <div className="card">
        <h2>Agents</h2>
        <table className="table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Email</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            {Array.isArray(agents) && agents.length > 0 ? (
              agents.map((agent) => (
                <tr key={agent.id}>
                  <td>{agent.name}</td>
                  <td>{agent.email}</td>
                  <td>
                    <span className={`badge ${agent.active ? 'badge-success' : 'badge-danger'}`}>
                      {agent.active ? 'Active' : 'Inactive'}
                    </span>
                  </td>
                </tr>
              ))
            ) : (
              <tr>
                <td colSpan={3} style={{ textAlign: 'center', color: '#666' }}>
                  No agents found
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
};

export default Dashboard;


