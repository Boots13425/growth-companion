import React, { useEffect } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { useAppStore } from '../store/useAppStore';
import MotivationToast from '../components/common/MotivationToast';
import '../styles/app-layout.css';

interface AppLayoutProps {
  children: React.ReactNode;
}

export const AppLayout: React.FC<AppLayoutProps> = ({ children }) => {
  const location = useLocation();
  const {
    dashboard,
    toastMessage,
    hideToast,
    fetchDashboard,
    fetchChallenges,
  } = useAppStore();

  const isActive = (path: string) => location.pathname === path;

  useEffect(() => {
    if (!dashboard) {
      void fetchDashboard();
    }
  }, [dashboard, fetchDashboard]);

  useEffect(() => {
    const refreshDailyData = () => {
      void Promise.all([fetchDashboard(), fetchChallenges()]);
    };

    const fallbackMidnight = new Date();
    fallbackMidnight.setHours(24, 0, 0, 0);
    const refreshAt = dashboard?.nextRefreshAt
      ? new Date(dashboard.nextRefreshAt).getTime()
      : fallbackMidnight.getTime();
    const timer = window.setTimeout(
      refreshDailyData,
      Math.max(1000, refreshAt - Date.now() + 500)
    );

    const handleVisibilityChange = () => {
      if (document.visibilityState !== 'visible' || !dashboard?.currentDate) {
        return;
      }

      if (new Date().toLocaleDateString('en-CA') !== dashboard.currentDate) {
        refreshDailyData();
      }
    };

    document.addEventListener('visibilitychange', handleVisibilityChange);

    return () => {
      window.clearTimeout(timer);
      document.removeEventListener('visibilitychange', handleVisibilityChange);
    };
  }, [
    dashboard?.currentDate,
    dashboard?.nextRefreshAt,
    fetchChallenges,
    fetchDashboard,
  ]);

  return (
    <div className="app-layout">
      <aside className="app-brand">
        <div className="brand-mark">G</div>
        <div>
          <p className="brand-name">Growth Companion</p>
          <p className="brand-tagline">Small steps. Real change.</p>
        </div>
      </aside>

      <main className="app-main">{children}</main>

      <nav className="bottom-navigation" aria-label="Primary navigation">
        <Link to="/" className={`nav-item ${isActive('/') ? 'active' : ''}`}>
          <span className="nav-icon" aria-hidden="true">&#8962;</span>
          <span className="nav-label">Home</span>
        </Link>

        <Link
          to="/challenges"
          className={`nav-item ${isActive('/challenges') ? 'active' : ''}`}
        >
          <span className="nav-icon" aria-hidden="true">&#9889;</span>
          <span className="nav-label">Challenges</span>
        </Link>

        <Link
          to="/achievements"
          className={`nav-item ${isActive('/achievements') ? 'active' : ''}`}
        >
          <span className="nav-icon" aria-hidden="true">&#9733;</span>
          <span className="nav-label">Achievements</span>
        </Link>

        <Link
          to="/profile"
          className={`nav-item ${isActive('/profile') ? 'active' : ''}`}
        >
          <span className="nav-icon" aria-hidden="true">&#9679;</span>
          <span className="nav-label">Profile</span>
        </Link>
      </nav>

      {toastMessage && (
        <MotivationToast
          message={toastMessage}
          onClose={hideToast}
          type="success"
        />
      )}
    </div>
  );
};

export default AppLayout;
