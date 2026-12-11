// R-08 Profile
import { useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import AccountSection from '../../components/AccountSection';
import { Check } from '../../components/icons';
import { Button, Card, ErrorBox, Field, RedHeader, Sheet, SuccessBox } from '../../components/ui';
import { api } from '../../lib/api';
import { useAuth } from '../../lib/auth';
import { colors, fonts, type } from '../../lib/theme';

const PUROKS = ['Purok 1', 'Purok 2', 'Purok 3', 'Purok 4', 'Purok 5', 'Purok 6'];
const local = (n) => String(n || '').replace(/\D/g, '').replace(/^0/, '');

export default function ResidentProfile() {
  const { user, setUser } = useAuth();
  const [form, setForm] = useState({
    name: user.name, contact: local(user.contact), purok: user.purok, address: user.address,
    emergencyName: user.emergencyName, emergencyContact: local(user.emergencyContact),
  });
  const [errors, setErrors] = useState({});
  const [busy, setBusy] = useState(false);
  const [msg, setMsg] = useState('');
  const set = (k) => (v) => setForm({ ...form, [k]: v });

  const save = async () => {
    setBusy(true); setErrors({}); setMsg('');
    try {
      const body = { ...form, contact: '0' + local(form.contact), emergencyContact: form.emergencyContact ? '0' + local(form.emergencyContact) : '' };
      setUser((await api('me.php', { method: 'POST', json: body })).user);
      setMsg('Changes saved.');
    } catch (e) {
      setErrors({ form: e.message, ...e.fields });
    } finally {
      setBusy(false);
    }
  };

  return (
    <KeyboardAvoidingView style={{ flex: 1, backgroundColor: '#fff' }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={{ flexGrow: 1 }}>
        <RedHeader title="Profile" subtitle="Keep your details up to date so responders can find you." />
        <Sheet style={{ gap: 16, paddingBottom: 32 }}>
          <Card soft style={{ alignItems: 'center', paddingVertical: 24 }}>
            <View style={styles.avatar}><Text style={styles.avatarText}>{user.initials}</Text></View>
            <Text style={type.h3}>{user.name}</Text>
            <Text style={[type.body, { color: colors.textSecondary }]}>Resident · {user.purok}, Brgy. Wawa</Text>
            <View style={styles.verified}><Check size={14} color={colors.resolvedText} /><Text style={[type.caption, { color: colors.resolvedText }]}>Verified resident</Text></View>
          </Card>

          <Card>
            <Text style={type.h3}>Personal information</Text>
            <SuccessBox message={msg} />
            {errors.form && !Object.keys(errors).some((k) => k !== 'form') ? <ErrorBox message={errors.form} /> : null}
            <Field label="Full name" value={form.name} onChangeText={set('name')} maxLength={80} error={errors.name} />
            <Field label="Mobile number" prefix="+63" value={form.contact} onChangeText={set('contact')} keyboardType="phone-pad" maxLength={12} error={errors.contact} />
            <View style={{ gap: 6 }}>
              <Text style={type.strong}>Purok</Text>
              <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
                {PUROKS.map((p) => (
                  <Pressable key={p} onPress={() => set('purok')(p)} style={[styles.purok, form.purok === p && styles.purokOn]}>
                    <Text style={[type.strong, { color: form.purok === p ? '#fff' : colors.textSecondary }]}>{p}</Text>
                  </Pressable>
                ))}
              </View>
              {errors.purok ? <Text style={styles.err}>{errors.purok}</Text> : null}
            </View>
            <Field label="Street address" optional value={form.address} onChangeText={set('address')} maxLength={120} placeholder="House no., street" error={errors.address} />
            <Field label="Emergency contact" optional value={form.emergencyName} onChangeText={set('emergencyName')} maxLength={80} placeholder="Name and relationship" error={errors.emergencyName} />
            <Field label="Emergency contact number" optional prefix="+63" value={form.emergencyContact} onChangeText={set('emergencyContact')} keyboardType="phone-pad" maxLength={12} error={errors.emergencyContact} />
            <Button title="Save changes" onPress={save} loading={busy} />
          </Card>

          <AccountSection />
        </Sheet>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  avatar: { width: 80, height: 80, borderRadius: 40, backgroundColor: colors.gold, alignItems: 'center', justifyContent: 'center', marginBottom: 4 },
  avatarText: { fontFamily: fonts.display, fontSize: 28, color: colors.redDeep },
  verified: { flexDirection: 'row', alignItems: 'center', gap: 6, paddingHorizontal: 12, paddingVertical: 6, borderRadius: 999, backgroundColor: colors.resolvedSoft },
  purok: { paddingHorizontal: 14, paddingVertical: 9, borderRadius: 999, borderWidth: 1, borderColor: colors.border, backgroundColor: '#fff' },
  purokOn: { backgroundColor: colors.red, borderColor: colors.red },
  err: { fontFamily: fonts.medium, fontSize: 12, color: colors.red },
});
