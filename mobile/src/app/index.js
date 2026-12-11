import { Redirect } from 'expo-router';
import { View } from 'react-native';
import { useAuth } from '../lib/auth';
import { colors } from '../lib/theme';

/** Sends each person to their own part of the app: residents and responders see different tabs. */
export default function Index() {
  const { ready, user } = useAuth();
  if (!ready) return <View style={{ flex: 1, backgroundColor: colors.red }} />;
  if (!user) return <Redirect href="/login" />;
  return <Redirect href={user.role === 'responder' ? '/(responder)' : '/(resident)'} />;
}
