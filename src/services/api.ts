import axios from 'axios';
import { API_BASE_URL } from '../constants/config';
import { Challenge, Achievement, IdentityTrait, DashboardData, ApiResponse } from '../types/challenge';

const api = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    'Content-Type': 'application/json',
  },
});

const getData = <T>(response: ApiResponse<T>): T => {
  if (!response.success || response.data === undefined) {
    throw new Error(response.message || 'The server returned an invalid response.');
  }

  return response.data;
};

export const fetchDashboard = async (): Promise<DashboardData> => {
  try {
    const response = await api.get<ApiResponse<DashboardData>>('/dashboard.php');
    return getData(response.data);
  } catch (error) {
    console.error('Error fetching dashboard:', error);
    throw error;
  }
};

export const fetchChallenges = async (): Promise<Challenge[]> => {
  try {
    const response = await api.get<ApiResponse<Challenge[]>>('/challenges.php');
    return getData(response.data);
  } catch (error) {
    console.error('Error fetching challenges:', error);
    throw error;
  }
};

export const completeChallenge = async (
  challengeId: number
): Promise<{ success: boolean; message: string }> => {
  try {
    const response = await api.post<ApiResponse<{ challengeId: number }>>('/complete-challenge.php', {
      challengeId,
    });
    return {
      success: response.data.success,
      message: response.data.message || 'Challenge completed!',
    };
  } catch (error) {
    console.error('Error completing challenge:', error);
    throw error;
  }
};

export const fetchAchievements = async (): Promise<Achievement[]> => {
  try {
    const response = await api.get<ApiResponse<Achievement[]>>('/achievements.php');
    return getData(response.data);
  } catch (error) {
    console.error('Error fetching achievements:', error);
    throw error;
  }
};

export const fetchIdentity = async (): Promise<IdentityTrait[]> => {
  try {
    const response = await api.get<ApiResponse<IdentityTrait[]>>('/identity.php');
    return getData(response.data);
  } catch (error) {
    console.error('Error fetching identity:', error);
    throw error;
  }
};

export default api;
