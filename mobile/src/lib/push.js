// Push notifications. They need a development build: Expo Go on Android has no remote push
// since SDK 53, so there the app falls back to checking for new incidents every few seconds.
import Constants from 'expo-constants';
import * as Device from 'expo-device';
import * as Notifications from 'expo-notifications';
import { Platform } from 'react-native';
import { api } from './api';

let lastToken = null;

if (Platform.OS !== 'web') {
  Notifications.setNotificationHandler({
    handleNotification: async () => ({
      shouldPlaySound: true,
      shouldSetBadge: false,
      shouldShowBanner: true,
      shouldShowList: true,
    }),
  });
}

export const canUsePush = () =>
  Platform.OS !== 'web' && Device.isDevice && Constants.executionEnvironment !== 'storeClient';

export async function registerForPush() {
  try {
    if (Platform.OS === 'android') {
      // Channels must exist before asking for permission on Android 13+
      await Notifications.setNotificationChannelAsync('emergency', {
        name: 'Emergency alerts',
        importance: Notifications.AndroidImportance.MAX,
        vibrationPattern: [0, 800, 400, 800],
        lightColor: '#C8102E',
      });
      await Notifications.setNotificationChannelAsync('default', {
        name: 'Updates',
        importance: Notifications.AndroidImportance.HIGH,
      });
    }
    if (!canUsePush()) return null;
    const projectId = Constants.easConfig?.projectId ?? Constants.expoConfig?.extra?.eas?.projectId;
    if (!projectId) return null; // run `npx eas-cli init` once to get a project id

    let { status } = await Notifications.getPermissionsAsync();
    if (status !== 'granted') ({ status } = await Notifications.requestPermissionsAsync());
    if (status !== 'granted') return null;

    const { data } = await Notifications.getExpoPushTokenAsync({ projectId });
    lastToken = data;
    await api('push-token.php', { method: 'POST', json: { token: data, platform: Platform.OS } });
    return data;
  } catch {
    return null;
  }
}

export async function unregisterPush() {
  return lastToken;
}
