import { Redirect, Tabs } from 'expo-router';
import { Bell, ClipboardList, House, User } from '../../components/icons';
import { tabScreenOptions } from '../../components/TabBar';
import { useAuth } from '../../lib/auth';

export default function ResidentTabs() {
  const { ready, user } = useAuth();
  if (!ready) return null;
  if (!user) return <Redirect href="/login" />;
  if (user.role !== 'resident') return <Redirect href="/" />;

  return (
    <Tabs screenOptions={tabScreenOptions}>
      <Tabs.Screen name="index" options={{ title: 'Home', tabBarIcon: ({ color }) => <House size={24} color={color} /> }} />
      <Tabs.Screen name="reports" options={{ title: 'My Reports', tabBarIcon: ({ color }) => <ClipboardList size={24} color={color} /> }} />
      <Tabs.Screen name="alerts" options={{ title: 'Alerts', tabBarIcon: ({ color }) => <Bell size={24} color={color} /> }} />
      <Tabs.Screen name="profile" options={{ title: 'Profile', tabBarIcon: ({ color }) => <User size={24} color={color} /> }} />
    </Tabs>
  );
}
