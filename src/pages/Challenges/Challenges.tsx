import React, { useEffect } from 'react';
import { useAppStore } from '../../store/useAppStore';
import { Button } from '../../components/ui/Button';
import ChallengeCard from '../../components/common/ChallengeCard';
import '../styles/challenges.css';

export const Challenges: React.FC = () => {
  const {
    dashboard,
    challenges,
    challengesLoading,
    challengesError,
    fetchChallenges,
    completeChallenge,
  } = useAppStore();

  useEffect(() => {
    fetchChallenges();
  }, [fetchChallenges]);

  const completedCount = challenges.filter((challenge) => challenge.completed).length;
  const totalCount = challenges.length;
  const progressPercentage = totalCount > 0 ? (completedCount / totalCount) * 100 : 0;
  const resetTime = dashboard?.nextRefreshAt
    ? new Date(dashboard.nextRefreshAt).toLocaleTimeString([], {
        hour: 'numeric',
        minute: '2-digit',
      })
    : 'midnight';

  if (challengesError) {
    return (
      <div className="challenges-page">
        <div className="error-message">
          <p>{challengesError}</p>
          <Button onClick={fetchChallenges}>Retry</Button>
        </div>
      </div>
    );
  }

  if (challengesLoading) {
    return (
      <div className="challenges-page">
        <div className="loading">Preparing today's challenges...</div>
      </div>
    );
  }

  return (
    <div className="challenges-page">
      <section className="challenges-header">
        <p className="eyebrow">Your daily practice</p>
        <h1>Grow through small wins</h1>
        <p>Three attainable actions, balanced for steady progress.</p>
        <span className="challenge-reset-note">Fresh set at {resetTime}</span>
      </section>

      <div className="challenges-progress">
        <div className="progress-info">
          <span className="progress-label">Today's progress</span>
          <span className="progress-count">{completedCount} of {totalCount} complete</span>
        </div>
        <div className="progress-bar">
          <div className="progress-fill" style={{ width: `${progressPercentage}%` }} />
        </div>
        <p className="progress-encouragement">
          {completedCount === totalCount && totalCount > 0
            ? 'Beautiful work. You showed up for yourself today.'
            : 'One completed challenge is enough to protect your streak.'}
        </p>
      </div>

      <section className="challenges-list-container">
        {challenges.length > 0 ? (
          <div className="challenges-list">
            {challenges.map((challenge) => (
              <ChallengeCard
                key={challenge.id}
                challenge={challenge}
                onComplete={completeChallenge}
              />
            ))}
          </div>
        ) : (
          <div className="empty-state">
            <p>No challenges available</p>
          </div>
        )}
      </section>
    </div>
  );
};

export default Challenges;
