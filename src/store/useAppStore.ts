import { create } from 'zustand';
import { Challenge, Achievement, IdentityTrait, DashboardData } from '../types/challenge';
import {
  fetchDashboard,
  fetchChallenges,
  fetchAchievements,
  fetchIdentity,
  completeChallenge as apiCompleteChallenge,
} from '../services/api';

interface AppStore {
  dashboard: DashboardData | null;
  dashboardLoading: boolean;
  dashboardError: string | null;
  fetchDashboard: () => Promise<void>;

  challenges: Challenge[];
  challengesLoading: boolean;
  challengesError: string | null;
  fetchChallenges: () => Promise<void>;
  completeChallenge: (challengeId: number) => Promise<void>;

  achievements: Achievement[];
  achievementsLoading: boolean;
  achievementsError: string | null;
  fetchAchievements: () => Promise<void>;

  identity: IdentityTrait[];
  identityLoading: boolean;
  identityError: string | null;
  fetchIdentity: () => Promise<void>;

  toastMessage: string | null;
  showToast: (message: string) => void;
  hideToast: () => void;
}

export const useAppStore = create<AppStore>((set) => ({
  dashboard: null,
  dashboardLoading: false,
  dashboardError: null,
  fetchDashboard: async () => {
    set({ dashboardLoading: true, dashboardError: null });
    try {
      const data = await fetchDashboard();
      set({ dashboard: data, dashboardLoading: false });
    } catch (error) {
      set({
        dashboardError: error instanceof Error ? error.message : 'Failed to fetch dashboard',
        dashboardLoading: false,
      });
    }
  },

  challenges: [],
  challengesLoading: false,
  challengesError: null,
  fetchChallenges: async () => {
    set({ challengesLoading: true, challengesError: null });
    try {
      const data = await fetchChallenges();
      set({ challenges: data, challengesLoading: false });
    } catch (error) {
      set({
        challengesError: error instanceof Error ? error.message : 'Failed to fetch challenges',
        challengesLoading: false,
      });
    }
  },
  completeChallenge: async (challengeId: number) => {
    try {
      const result = await apiCompleteChallenge(challengeId);
      if (result.success) {
        const [dashboard, challenges] = await Promise.all([
          fetchDashboard(),
          fetchChallenges(),
        ]);
        set({ dashboard, challenges, toastMessage: result.message });
        setTimeout(() => set({ toastMessage: null }), 4000);
      }
    } catch (error) {
      set({
        toastMessage: error instanceof Error ? error.message : 'Failed to complete challenge',
      });
      setTimeout(() => set({ toastMessage: null }), 4000);
    }
  },

  achievements: [],
  achievementsLoading: false,
  achievementsError: null,
  fetchAchievements: async () => {
    set({ achievementsLoading: true, achievementsError: null });
    try {
      const data = await fetchAchievements();
      set({ achievements: data, achievementsLoading: false });
    } catch (error) {
      set({
        achievementsError: error instanceof Error ? error.message : 'Failed to fetch achievements',
        achievementsLoading: false,
      });
    }
  },

  identity: [],
  identityLoading: false,
  identityError: null,
  fetchIdentity: async () => {
    set({ identityLoading: true, identityError: null });
    try {
      const data = await fetchIdentity();
      set({ identity: data, identityLoading: false });
    } catch (error) {
      set({
        identityError: error instanceof Error ? error.message : 'Failed to fetch identity',
        identityLoading: false,
      });
    }
  },

  toastMessage: null,
  showToast: (message: string) => set({ toastMessage: message }),
  hideToast: () => set({ toastMessage: null }),
}));
