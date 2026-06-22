import React, { useEffect } from 'react';
import '../../styles/motivation-toast.css';

interface MotivationToastProps {
  message: string;
  onClose?: () => void;
  duration?: number;
  type?: 'success' | 'info' | 'warning' | 'error';
}

export const MotivationToast: React.FC<MotivationToastProps> = ({
  message,
  onClose,
  duration = 4000,
  type = 'success',
}) => {
  useEffect(() => {
    const timer = setTimeout(() => {
      if (onClose) {
        onClose();
      }
    }, duration);

    return () => clearTimeout(timer);
  }, [duration, onClose]);

  return (
    <div className={`motivation-toast toast-${type}`}>
      <div className="toast-icon">
        {type === 'success' && <span>✓</span>}
        {type === 'info' && <span>ℹ</span>}
        {type === 'warning' && <span>⚠</span>}
        {type === 'error' && <span>✕</span>}
      </div>
      <p className="toast-message">{message}</p>
    </div>
  );
};

export default MotivationToast;
