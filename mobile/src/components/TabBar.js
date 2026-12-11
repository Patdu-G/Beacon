// Bottom navigation styled like the Figma "Bottom nav" (white, red active item)
import { colors, fonts } from '../lib/theme';

export const tabScreenOptions = {
  headerShown: false,
  tabBarActiveTintColor: colors.red,
  tabBarInactiveTintColor: colors.textSecondary,
  tabBarLabelStyle: { fontFamily: fonts.semi, fontSize: 12 },
  tabBarStyle: { backgroundColor: '#fff', borderTopColor: colors.border, height: 84, paddingTop: 10 },
  sceneStyle: { backgroundColor: colors.offWhite },
};
