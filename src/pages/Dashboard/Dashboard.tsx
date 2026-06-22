import React, { useEffect } from 'react';
import { useAppStore } from '../../store/useAppStore';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import ChallengeCard from '../../components/common/ChallengeCard';
import '../styles/dashboard.css';

export const Dashboard: React.FC = () => {
  const {
    dashboard,
    dashboardLoading,
    dashboardError,
    fetchDashboard,
    completeChallenge,
  } = useAppStore();

  useEffect(() => {
    fetchDashboard();
  }, [fetchDashboard]);

  if (dashboardError) {
    return (
      <div className="dashboard">
        <div className="error-message">
          <p>{dashboardError}</p>
          <Button onClick={fetchDashboard}>Retry</Button>
        </div>
      </div>
    );
  }

  if (dashboardLoading || !dashboard) {
    return (
      <div className="dashboard">
        <div className="loading">Preparing your day...</div>
      </div>
    );
  }

  const progressPercentage = dashboard.todayTotal > 0
    ? Math.round((dashboard.todayCompleted / dashboard.todayTotal) * 100)
    : 0;
  const dateLabel = new Date(`${dashboard.currentDate}T12:00:00`).toLocaleDateString(
    'en-US',
    { weekday: 'long', month: 'long', day: 'numeric' }
  );
  const resetTime = new Date(dashboard.nextRefreshAt).toLocaleTimeString([], {
    hour: 'numeric',
    minute: '2-digit',
  });

  return (
    <div className="dashboard">
      <section className="dashboard-hero">
        <div className="hero-copy">
          <p className="eyebrow">Journey day {dashboard.journeyDay}</p>
          <h1 className="greeting-text">{dashboard.greeting}</h1>
          <p className="greeting-subtitle">{dateLabel} · Make today count gently.</p>
        </div>
        <div
          className="daily-progress-ring"
          style={{ '--progress': `${progressPercentage * 3.6}deg` } as React.CSSProperties}
          aria-label={`${progressPercentage}% of today's challenges completed`}
        >
          <div>
            <strong>{progressPercentage}%</strong>
            <span>today</span>
          </div>
        </div>
      </section>

      <section className="dashboard-stats">
        <Card className="stat-card streak-card">
          <div className="stat-icon streak-icon" aria-hidden="true">&#128293;</div>
          <div>
            <p className="stat-label">Current streak</p>
            <p className="stat-number">
              {dashboard.streak} <span>{dashboard.streak === 1 ? 'day' : 'days'}</span>
            </p>
            <p className="stat-note">
              {dashboard.streakCompletedToday
                ? 'Your streak is safe today'
                : 'Complete one challenge to continue'}
            </p>
          </div>
        </Card>

        <Card className="stat-card">
          <div className="stat-icon" aria-hidden="true">&#10003;</div>
          <div>
            <p className="stat-label">Today's progress</p>
            <p className="stat-number">
              {dashboard.todayCompleted}<span> / {dashboard.todayTotal}</span>
            </p>
            <p className="stat-note">New challenges at {resetTime}</p>
          </div>
        </Card>

        <Card className="stat-card">
          <div className="stat-icon" aria-hidden="true">&#8593;</div>
          <div>
            <p className="stat-label">Best streak</p>
            <p className="stat-number">
              {dashboard.longestStreak} <span>days</span>
            </p>
            <p className="stat-note">Your personal record</p>
          </div>
        </Card>
      </section>

      <Card className="motivation-card">
        <span className="motivation-mark" aria-hidden="true">“</span>
        <p className="motivation-text">{dashboard.motivationalMessage}</p>
      </Card>

      <section className="traits-section">
        <div className="section-heading">
          <div>
            <p className="eyebrow">Identity growth</p>
            <h2 className="section-title">Who you're becoming</h2>
          </div>
        </div>
        <div className="traits-grid">
          {dashboard.traits.map((trait) => (
            <Card key={trait.id} className="trait-card">
              <p className="trait-name">{trait.name}</p>
              <p className="trait-description">{trait.description}</p>
              <div className="trait-progress-bar">
                <div
                  className="trait-progress-fill"
                  style={{ width: `${trait.progress}%` }}
                />
              </div>
              <div className="trait-meta">
                <p className="trait-level">Level {trait.level}</p>
                <p className="trait-percentage">{trait.progress}%</p>
              </div>
            </Card>
          ))}
        </div>
      </section>

      <section className="challenges-section">
        <div className="section-heading">
          <div>
            <p className="eyebrow">Daily practice</p>
            <h2 className="section-title">Today's challenges</h2>
          </div>
          <span className="reset-chip">Resets at {resetTime}</span>
        </div>
        <div className="challenges-list">
          {dashboard.challenges.length > 0 ? (
            dashboard.challenges.map((challenge) => (
              <ChallengeCard
                key={challenge.id}
                challenge={challenge}
                onComplete={completeChallenge}
              />
            ))
          ) : (
            <p className="no-challenges">No challenges for today. Rest well!</p>
          )}
        </div>
      </section>
    </div>
  );
};

export default Dashboard;
