// RS-12 Alerts
import { View } from 'react-native';
import AlertFeed from '../../components/AlertFeed';
import { RedHeader } from '../../components/ui';
import { useAuth } from '../../lib/auth';

export default function ResponderAlerts() {
  const { user } = useAuth();
  return (
    <View style={{ flex: 1, backgroundColor: '#fff' }}>
      <RedHeader title="Alerts" subtitle={`Responder · ${user.name}`} />
      <View style={{ flex: 1, marginTop: -28, backgroundColor: '#fff', borderTopLeftRadius: 28, borderTopRightRadius: 28 }}>
        <AlertFeed role="responder" />
      </View>
    </View>
  );
}
