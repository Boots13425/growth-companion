export interface Challenge {
  id: number;
  title: string;
  description: string;
  category: 'wellness' | 'growth' | 'mindfulness' | 'knowledge' | 'experience';
  difficulty: 'easy' | 'medium' | 'hard';
  targetValue: number;
  targetUnit: string;
  completed: boolean;
  completedAt?: string;
}

export interface Achievement {
  id: number;
  title: string;
  description: string;
  badge: string;
  unlockedAt: string;
}

export interface IdentityTrait {
  id: number;
  name: string;
  description: string;
  progress: number;
  level: number;
}

export interface DashboardData {
  greeting: string;
  streak: number;
  longestStreak: number;
  streakCompletedToday: boolean;
  todayCompleted: number;
  todayTotal: number;
  journeyDay: number;
  currentDate: string;
  nextRefreshAt: string;
  challenges: Challenge[];
  motivationalMessage: string;
  traits: IdentityTrait[];
}

export interface ApiResponse<T> {
  success: boolean;
  data: T;
  message?: string;
}
