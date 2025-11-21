import React from 'react';
import { BrowserRouter as Router, Routes, Route, Link } from 'react-router-dom';
import './App.css';
import Dashboard from './components/Dashboard';
import AvailabilityManagement from './components/AvailabilityManagement';
import ScheduleGenerator from './components/ScheduleGenerator';
import CoverageAnalysis from './components/CoverageAnalysis';

function App() {
  return (
    <Router>
      <div className="App">
        <nav className="navbar">
          <div className="nav-container">
            <h1 className="nav-title">Call Center Scheduling</h1>
            <div className="nav-links">
              <Link to="/">Dashboard</Link>
              <Link to="/availability">Availability</Link>
              <Link to="/schedule">Generate Schedule</Link>
              <Link to="/coverage">Coverage Analysis</Link>
            </div>
          </div>
        </nav>
        <main className="main-content">
          <Routes>
            <Route path="/" element={<Dashboard />} />
            <Route path="/availability" element={<AvailabilityManagement />} />
            <Route path="/schedule" element={<ScheduleGenerator />} />
            <Route path="/coverage" element={<CoverageAnalysis />} />
          </Routes>
        </main>
      </div>
    </Router>
  );
}

export default App;


