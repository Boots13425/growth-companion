import React, { useState } from 'react';
import { Challenge } from '../../types/challenge';
import { Card } from '../ui/Card';
import { Button } from '../ui/Button';
import { getCategoryIcon, getCategoryColor, getCategoryLabel } from '../../utils/category';
import '../../styles/challenge-card.css';

interface ChallengeCardProps {
  challenge: Challenge;
  onComplete?: (challengeId: number) => void;
  loading?: boolean;
}

export const ChallengeCard: React.FC<ChallengeCardProps> = ({
  challenge,
  onComplete,
  loading = false,
}) => {
  const [isCompleting, setIsCompleting] = useState(false);

  const handleComplete = async () => {
    if (onComplete && !challenge.completed) {
      setIsCompleting(true);
      await onComplete(challenge.id);
      setIsCompleting(false);
    }
  };

  return (
    <Card className={`challenge-card ${challenge.completed ? 'completed' : ''}`}>
      <div className="challenge-card-header">
        <div
          className="challenge-category-icon"
          style={{ backgroundColor: getCategoryColor(challenge.category) }}
        >
          {getCategoryIcon(challenge.category)}
        </div>
        <div className="challenge-info">
          <h3 className="challenge-title">{challenge.title}</h3>
          <div className="challenge-meta">
            <span className="challenge-category">{getCategoryLabel(challenge.category)}</span>
            <span className="challenge-target">
              {challenge.targetValue} {challenge.targetUnit}
            </span>
          </div>
        </div>
      </div>

      <p className="challenge-description">{challenge.description}</p>

      <div className="challenge-footer">
        <span className={`challenge-difficulty difficulty-${challenge.difficulty}`}>
          {challenge.difficulty.charAt(0).toUpperCase() + challenge.difficulty.slice(1)}
        </span>

        {!challenge.completed && (
          <Button
            onClick={handleComplete}
            variant="primary"
            size="sm"
            disabled={isCompleting || loading}
          >
            {isCompleting ? 'Saving...' : 'Mark complete'}
          </Button>
        )}

        {challenge.completed && (
          <div className="challenge-completed-badge">
            <span>&#10003; Completed</span>
          </div>
        )}
      </div>
    </Card>
  );
};

export default ChallengeCard;
