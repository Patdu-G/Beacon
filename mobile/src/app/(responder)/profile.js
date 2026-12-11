// RS-13 Profile
import { useState } from 'react';
import { ScrollView, StyleSheet, Text, View } from 'react-native';
import AccountSection from '../../components/AccountSection';
import DutySheet from '../../components/DutySheet';
import { MapIcon, Phone } from '../../components/icons';
import { Card, RedHeader, Sheet, Toggle } from '../../components/ui';
import { useAuth } from '../../lib/auth';
import { mobile, timeOfDay } from '../../lib/format';
import { colors, fonts, type } from '../../lib/theme';
import { useApi } from '../../lib/useApi';

export default function ResponderProfile() {
  const { user } = useAuth();
  const me = useApi('me.php');
  const stats = me.data?.stats;
  const [duty, setDuty] = useState(false);

  return (
    <View style={{ flex: 1, backgroundColor: '#fff' }}>
      <ScrollView contentContainerStyle={{ flexGrow: 1 }}>
        <RedHeader title="Profile" subtitle="Barangay Wawa responder" />
        <Sheet style={{ gap: 14, paddingBottom: 32 }}>
          <Card soft style={{ alignItems: 'center', paddingVertical: 22 }}>
            <View style={styles.avatar}><Text style={styles.avatarText}>{user.initials}</Text></View>
            <Text style={type.h3}>{user.name}</Text>
            <Text style={[type.body, { color: colors.textSecondary }]}>{user.position} · Barangay Wawa</Text>
            <View style={[styles.chip, !user.onDuty && { backgroundColor: colors.receivedSoft }]}>
              <View style={[styles.dot, { backgroundColor: user.onDuty ? colors.resolvedDot : colors.textSecondary }]} />
              <Text style={[type.caption, { color: user.onDuty ? colors.resolvedText : colors.receivedText }]}>
                {user.onDuty ? `On duty since ${timeOfDay(user.dutySince)}` : 'Off duty'}
              </Text>
            </View>
          </Card>

          <View style={{ flexDirection: 'row', gap: 10 }}>
            {[[stats?.respondedThisMonth ?? '—', 'Responded this month'], [stats?.avgResponseMin != null ? `${stats.avgResponseMin} min` : '—', 'Avg. response'], [stats?.active ?? '—', 'Active now']].map(([v, l]) => (
              <Card soft key={l} style={{ flex: 1, padding: 12, gap: 4 }}>
                <Text style={styles.stat}>{v}</Text>
                <Text style={type.caption}>{l}</Text>
              </Card>
            ))}
          </View>

          <Card soft style={{ flexDirection: 'row', alignItems: 'center' }}>
            <View style={{ flex: 1 }}><Text style={type.strong}>On duty</Text><Text style={type.caption}>Get new incident alerts</Text></View>
            <Toggle value={user.onDuty} onValueChange={() => setDuty(true)} />
          </Card>

          <Card soft>
            {[[Phone, 'Mobile', mobile(user.contact)], [MapIcon, 'Assigned area', 'All puroks, Brgy. Wawa']].map(([Icon, k, v]) => (
              <View key={k} style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
                <Icon size={20} color={colors.textSecondary} />
                <View><Text style={type.caption}>{k}</Text><Text style={type.strong}>{v}</Text></View>
              </View>
            ))}
          </Card>

          <AccountSection />
        </Sheet>
      </ScrollView>
      {duty ? <DutySheet visible onClose={() => setDuty(false)} /> : null}
    </View>
  );
}

const styles = StyleSheet.create({
  avatar: { width: 76, height: 76, borderRadius: 38, backgroundColor: colors.redSoft, alignItems: 'center', justifyContent: 'center', marginBottom: 4 },
  avatarText: { fontFamily: fonts.display, fontSize: 26, color: colors.redDeep },
  chip: { flexDirection: 'row', alignItems: 'center', gap: 6, paddingHorizontal: 12, paddingVertical: 6, borderRadius: 999, backgroundColor: colors.resolvedSoft },
  dot: { width: 8, height: 8, borderRadius: 4 },
  stat: { fontFamily: fonts.display, fontSize: 22, color: colors.red },
});
