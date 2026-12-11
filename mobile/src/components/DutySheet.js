// RS-10 Duty status sheet
import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { Clock } from './icons';
import { BottomSheet, Button, ErrorBox } from './ui';
import { api } from '../lib/api';
import { useAuth } from '../lib/auth';
import { timeOfDay } from '../lib/format';
import { colors, type } from '../lib/theme';

export default function DutySheet({ visible, onClose }) {
  const { user, setUser } = useAuth();
  const [choice, setChoice] = useState(!user.onDuty);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  const save = async () => {
    setBusy(true); setError('');
    try {
      setUser((await api('me.php', { method: 'POST', json: { onDuty: choice } })).user);
      onClose();
    } catch (e) {
      setError(e.message);
    } finally {
      setBusy(false);
    }
  };

  const Option = ({ on, title, hint }) => (
    <Pressable onPress={() => setChoice(on)} style={[styles.opt, choice === on && styles.optOn]}>
      <View style={[styles.dot, { backgroundColor: on ? colors.resolvedDot : colors.textSecondary }]} />
      <View style={{ flex: 1 }}><Text style={type.strong}>{title}</Text><Text style={type.caption}>{hint}</Text></View>
      <View style={[styles.radio, choice === on && { borderColor: colors.red }]}>{choice === on ? <View style={styles.radioIn} /> : null}</View>
    </Pressable>
  );

  return (
    <BottomSheet visible={visible} onClose={onClose}>
      <View style={{ gap: 6 }}>
        <Text style={type.h2}>Duty status</Text>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
          <Clock size={16} color={colors.textSecondary} />
          <Text style={[type.body, { color: colors.textSecondary }]}>{user.onDuty && user.dutySince ? `On duty since ${timeOfDay(user.dutySince)}` : 'You are off duty'}</Text>
        </View>
      </View>
      <Option on title="On duty" hint="Get new incident alerts and hall alarm notices" />
      <Option on={false} title="Off duty" hint="Stop alerts until you go back on duty" />
      {!choice ? <Text style={[type.caption, styles.note]}>Barangay Wawa will see you as off duty. Incidents you’re already responding to stay with you.</Text> : null}
      <ErrorBox message={error} />
      <Button title={choice === user.onDuty ? 'Done' : choice ? 'Go on duty' : 'Go off duty'} onPress={choice === user.onDuty ? onClose : save} loading={busy} />
      <Button title="Cancel" variant="ghost" onPress={onClose} />
    </BottomSheet>
  );
}

const styles = StyleSheet.create({
  opt: { flexDirection: 'row', alignItems: 'center', gap: 12, padding: 14, borderRadius: 16, borderWidth: 1, borderColor: colors.border, backgroundColor: '#fff' },
  optOn: { borderColor: colors.red, borderWidth: 1.5, backgroundColor: colors.redSoft },
  dot: { width: 12, height: 12, borderRadius: 6 },
  radio: { width: 22, height: 22, borderRadius: 11, borderWidth: 2, borderColor: colors.border, alignItems: 'center', justifyContent: 'center', backgroundColor: '#fff' },
  radioIn: { width: 10, height: 10, borderRadius: 5, backgroundColor: colors.red },
  note: { padding: 12, borderRadius: 12, backgroundColor: colors.offWhite },
});
