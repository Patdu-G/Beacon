// R-07 Alerts (also opened by the bell on Home)
import { View } from 'react-native';
import AlertFeed from '../../components/AlertFeed';
import { RedHeader } from '../../components/ui';

export default function ResidentAlerts() {
  return (
    <View style={{ flex: 1, backgroundColor: '#fff' }}>
      <RedHeader title="Alerts" subtitle="From Barangay Wawa and about your reports" />
      <View style={{ flex: 1, marginTop: -28, backgroundColor: '#fff', borderTopLeftRadius: 28, borderTopRightRadius: 28 }}>
        <AlertFeed role="resident" />
      </View>
    </View>
  );
}
