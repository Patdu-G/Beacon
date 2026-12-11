// Notification switches, Change password and Log out — shared by both profiles (R-08, RS-13)
import { router } from 'expo-router';
import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { ChevronRight, Lock, LogOut } from './icons';
import { BottomSheet, Button, Card, ErrorBox, Field, IconDisc, SuccessBox, Toggle } from './ui';
import { api } from '../lib/api';
import { useAuth } from '../lib/auth';
import { colors, type } from '../lib/theme';

const PREFS = [
  ['sms', 'SMS alerts', 'Text me about emergencies near my purok'],
  ['push', 'Push notifications', 'Show alerts on this phone'],
  ['advisories', 'Barangay advisories', 'Typhoon, flood and other announcements'],
];

export default function AccountSection() {
  const { user, setUser, logout } = useAuth();
  const [pwOpen, setPwOpen] = useState(false);
  const [pw, setPw] = useState({ current: '', password: '', confirm: '' });
  const [pwErr, setPwErr] = useState({});
  const [pwBusy, setPwBusy] = useState(false);
  const [msg, setMsg] = useState('');

  const setPref = async (key, value) => {
    const prefs = { ...user.prefs, [key]: value };
    setUser({ ...user, prefs });
    try { setUser((await api('me.php', { method: 'POST', json: { prefs } })).user); } catch {}
  };

  const changePassword = async () => {
    setPwBusy(true); setPwErr({});
    try {
      await api('password.php', { method: 'POST', json: pw });
      setPwOpen(false); setPw({ current: '', password: '', confirm: '' });
      setMsg('Password changed. Other phones were signed out.');
    } catch (e) {
      setPwErr({ form: e.fields && Object.keys(e.fields).length ? '' : e.message, ...e.fields });
    } finally {
      setPwBusy(false);
    }
  };

  return (
    <>
      <Card>
        <Text style={type.h3}>Notifications</Text>
        {PREFS.map(([key, label, hint]) => (
          <View key={key} style={styles.pref}>
            <View style={{ flex: 1 }}><Text style={type.strong}>{label}</Text><Text style={type.caption}>{hint}</Text></View>
            <Toggle value={!!user.prefs?.[key]} onValueChange={(v) => setPref(key, v)} />
          </View>
        ))}
      </Card>

      <SuccessBox message={msg} />
      <Card style={{ paddingVertical: 4, gap: 0 }}>
        <Pressable style={styles.row} onPress={() => { setMsg(''); setPwOpen(true); }}>
          <Lock size={20} color={colors.text} /><Text style={[type.strong, { flex: 1 }]}>Change password</Text><ChevronRight size={18} color={colors.textSecondary} />
        </Pressable>
        <Pressable style={styles.row} onPress={async () => { await logout(); router.replace('/login'); }}>
          <LogOut size={20} color={colors.red} /><Text style={[type.strong, { flex: 1, color: colors.red }]}>Log out</Text>
        </Pressable>
      </Card>

      <BottomSheet visible={pwOpen} onClose={() => !pwBusy && setPwOpen(false)}>
        <IconDisc icon={Lock} bg={colors.redSoft} color={colors.red} />
        <View style={{ gap: 6 }}>
          <Text style={type.h2}>Change password</Text>
          <Text style={[type.body, { color: colors.textSecondary }]}>Use 8–12 characters with letters, numbers and a symbol.</Text>
        </View>
        <ErrorBox message={pwErr.form} />
        <Field label="Current password" secureTextEntry value={pw.current} onChangeText={(v) => setPw({ ...pw, current: v })} error={pwErr.current} />
        <Field label="New password" secureTextEntry maxLength={12} value={pw.password} onChangeText={(v) => setPw({ ...pw, password: v })} error={pwErr.password} />
        <Field label="Confirm new password" secureTextEntry maxLength={12} value={pw.confirm} onChangeText={(v) => setPw({ ...pw, confirm: v })} error={pwErr.confirm} />
        <Button title="Change password" onPress={changePassword} loading={pwBusy} />
        <Button title="Cancel" variant="ghost" onPress={() => setPwOpen(false)} />
      </BottomSheet>
    </>
  );
}

const styles = StyleSheet.create({
  pref: { flexDirection: 'row', alignItems: 'center', gap: 12, paddingVertical: 6 },
  row: { flexDirection: 'row', alignItems: 'center', gap: 12, paddingVertical: 14 },
});
