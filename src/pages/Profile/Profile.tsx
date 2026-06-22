import React, { useEffect } from 'react';
import { useAppStore } from '../../store/useAppStore';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import '../styles/profile.css';

export const Profile: React.FC = () => {
  const {
    identity,
    identityLoading,
    identityError,
    fetchIdentity,
  } = useAppStore();

  useEffect(() => {
    fetchIdentity();
  }, [fetchIdentity]);

  if (identityError) {
    return (
      <div className="profile-page">
        <div className="error-message">
          <p>{identityError}</p>
          <Button onClick={fetchIdentity}>Retry</Button>
        </div>
      </div>
    );
  }

  if (identityLoading) {
    return (
      <div className="profile-page">
        <div className="loading">Loading your identity traits...</div>
      </div>
    );
  }

  return (
    <div className="profile-page">
      {/* Page Header */}
      <section className="profile-header">
        <h1>Your Identity</h1>
        <p>Who you are becoming through daily growth</p>
      </section>

      {/* Identity Traits */}
      <section className="identity-traits-container">
        {identity && identity.length > 0 ? (
          <div className="identity-traits">
            {identity.map((trait) => (
              <Card key={trait.id} className="identity-trait-card">
                <div className="trait-header">
                  <h2 className="trait-name">{trait.name}</h2>
                  <span className="trait-badge">Lvl {trait.level}</span>
                </div>

                <p className="trait-description">{trait.description}</p>

                <div className="trait-progress">
                  <div className="progress-label-row">
                    <span className="progress-label">Progress</span>
                    <span className="progress-percentage">{trait.progress}%</span>
                  </div>
                  <div className="progress-bar">
                    <div
                      className="progress-fill"
                      style={{ width: `${trait.progress}%` }}
                    />
                  </div>
                </div>

                <div className="trait-milestone">
                  {trait.level === 1 && (
                    <p>Keep going! You're building this trait.</p>
                  )}
                  {trait.level === 2 && (
                    <p>Great progress! You're developing this trait.</p>
                  )}
                  {trait.level === 3 && (
                    <p>Excellent! This trait is becoming part of you.</p>
                  )}
                  {trait.level >= 4 && (
                    <p>Outstanding! You've mastered this trait!</p>
                  )}
                </div>
              </Card>
            ))}
          </div>
        ) : (
          <div className="empty-state">
            <p className="empty-title">No identity traits yet</p>
            <p className="empty-subtitle">Complete challenges to develop your identity traits!</p>
          </div>
        )}
      </section>

      {/* Identity Philosophy */}
      <Card className="philosophy-card">
        <h2>Your Growth Philosophy</h2>
        <p>
          Your identity is not fixed. Through consistent small actions and thoughtful reflection,
          you gradually become the person you want to be. Each challenge you complete reinforces
          the traits you&apos;re cultivating. This is the power of intentional growth.
        </p>
      </Card>
    </div>
  );
};

export default Profile;
