import { CATEGORY_ICONS, CATEGORY_COLORS } from '../constants/config';

export const getCategoryIcon = (category: string): string => {
  return CATEGORY_ICONS[category as keyof typeof CATEGORY_ICONS] || '✨';
};

export const getCategoryColor = (category: string): string => {
  return CATEGORY_COLORS[category as keyof typeof CATEGORY_COLORS] || '#F5E6D3';
};

export const getCategoryLabel = (category: string): string => {
  const labels: Record<string, string> = {
    wellness: 'Wellness',
    growth: 'Growth',
    mindfulness: 'Mindfulness',
    knowledge: 'Knowledge',
    experience: 'Experience',
  };
  return labels[category] || category.charAt(0).toUpperCase() + category.slice(1);
};
