import React, { useEffect } from 'react';
import { useAppStore } from '../../store/useAppStore';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import '../styles/achievements.css';

export const Achievements: React.FC = () => {
  const {
    achievements,
    achievementsLoading,
    achievementsError,
    fetchAchievements,
  } = useAppStore();

  useEffect(() => {
    fetchAchievements();
  }, [fetchAchievements]);

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
    });
  };

  if (achievementsError) {
    return (
      <div className="achievements-page">
        <div className="error-message">
          <p>{achievementsError}</p>
          <Button onClick={fetchAchievements}>Retry</Button>
        </div>
      </div>
    );
  }

  if (achievementsLoading) {
    return (
      <div className="achievements-page">
        <div className="loading">Loading achievements...</div>
      </div>
    );
  }

  return (
    <div className="achievements-page">
      {/* Page Header */}
      <section className="achievements-header">
        <h1>Your Achievements</h1>
        <p>Celebrate your progress and unlocked badges</p>
      </section>

      {/* Stats */}
      <div className="achievements-stats">
        <Card className="stat-card">
          <p className="stat-label">Total Achievements</p>
          <p className="stat-value">{achievements.length}</p>
        </Card>
      </div>

      {/* Achievements Grid */}
      <section className="achievements-container">
        {achievements && achievements.length > 0 ? (
          <div className="achievements-grid">
            {achievements.map((achievement) => (
              <Card key={achievement.id} className="achievement-card">
                <div className="achievement-badge">
                  {achievement.badge}
                </div>
                <h3 className="achievement-title">{achievement.title}</h3>
                <p className="achievement-description">{achievement.description}</p>
                <p className="achievement-date">
                  Unlocked {formatDate(achievement.unlockedAt)}
                </p>
              </Card>
            ))}
          </div>
        ) : (
          <div className="empty-state">
            <p className="empty-title">No achievements yet</p>
            <p className="empty-subtitle">Complete challenges to unlock achievements!</p>
          </div>
        )}
      </section>
    </div>
  );
};

export default Achievements;
