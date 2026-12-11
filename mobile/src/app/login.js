// M-00 · Login (all roles). Residents land on resident tabs, responders on responder tabs.
import { LinearGradient } from 'expo-linear-gradient';
import * as Linking from 'expo-linking';
import { Redirect, router } from 'expo-router';
import { useState } from 'react';
import { Alert, KeyboardAvoidingView, Platform, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import BrandMark from '../components/BrandMark';
import { Eye, EyeOff, Lock, Mail, Server } from '../components/icons';
import { Button, ErrorBox, Field } from '../components/ui';
import { getServer, saveServer, siteRoot } from '../lib/api';
import { useAuth } from '../lib/auth';
import { colors, fonts, gradient, type } from '../lib/theme';

export default function Login() {
  const insets = useSafeAreaInsets();
  const { user, login } = useAuth();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [show, setShow] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [editServer, setEditServer] = useState(false);
  const [server, setServer] = useState(getServer());

  if (user) return <Redirect href="/" />;

  const submit = async () => {
    setError('');
    if (!email.trim() || !password) return setError('Enter your email and password.');
    setBusy(true);
    try {
      await login(email.trim(), password);
      router.replace('/');
    } catch (e) {
      setError(e.message);
    } finally {
      setBusy(false);
    }
  };

  return (
    <KeyboardAvoidingView style={{ flex: 1, backgroundColor: '#fff' }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <ScrollView contentContainerStyle={{ flexGrow: 1 }} keyboardShouldPersistTaps="handled">
        <LinearGradient colors={gradient} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={[styles.hero, { paddingTop: insets.top + 32 }]}>
          <BrandMark size={52} sub={false} />
          <Text style={styles.heroSub}>Barangay Emergency Alert and{'\n'}Community Occurrence Notification</Text>
          <Text style={styles.heroPlace}>Barangay Wawa, Tanauan City</Text>
        </LinearGradient>

        <View style={[styles.form, { paddingBottom: insets.bottom + 24 }]}>
          <Text style={type.h1}>Log in to your account</Text>
          <ErrorBox message={error} />

          <Field label="Email" value={email} onChangeText={setEmail} placeholder="e.g. juan.delacruz@gmail.com"
            autoCapitalize="none" autoComplete="email" keyboardType="email-address" textContentType="username"
            right={<Mail size={18} color={colors.textSecondary} style={{ marginRight: 14 }} />} />
          <Field label="Password" value={password} onChangeText={setPassword} placeholder="••••••••" secureTextEntry={!show}
            autoComplete="password" textContentType="password" onSubmitEditing={submit}
            right={
              <Pressable onPress={() => setShow(!show)} accessibilityLabel={show ? 'Hide password' : 'Show password'} style={{ paddingHorizontal: 14 }}>
                {show ? <EyeOff size={18} color={colors.textSecondary} /> : <Eye size={18} color={colors.textSecondary} />}
              </Pressable>
            } />
          <Text style={styles.forgot} onPress={() => Alert.alert('Forgot password?', 'Visit or call the Barangay Wawa hall and an official will reset your password.')}>Forgot password?</Text>

          <Button title="Log in" onPress={submit} loading={busy} icon={Lock} />

          <Text style={[type.body, { textAlign: 'center', color: colors.textSecondary }]}>
            New resident?{' '}
            <Text style={styles.link} onPress={() => Linking.openURL(`${siteRoot()}/login.php?tab=signup`)}>Register an account</Text>
          </Text>

          <View style={{ flex: 1 }} />

          {/* Which computer runs XAMPP. Usually right automatically; change it if the phone can't connect. */}
          {editServer ? (
            <View style={{ gap: 8 }}>
              <Field label="Server address" value={server} onChangeText={setServer} autoCapitalize="none" keyboardType="url" />
              <Button title="Save server" variant="outline" onPress={async () => { setServer(await saveServer(server)); setEditServer(false); }} />
            </View>
          ) : (
            <Pressable onPress={() => setEditServer(true)} style={styles.server}>
              <Server size={14} color={colors.textSecondary} />
              <Text style={[type.caption, { flex: 1 }]} numberOfLines={1}>Server: {getServer()}</Text>
              <Text style={[type.caption, { color: colors.red }]}>Change</Text>
            </Pressable>
          )}
          <Text style={[type.caption, { textAlign: 'center' }]}>Your data is protected under the Data Privacy Act of 2012 (RA 10173).</Text>
        </View>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  hero: { paddingHorizontal: 24, paddingBottom: 56, gap: 10 },
  heroSub: { fontFamily: fonts.semi, fontSize: 15, lineHeight: 21, color: '#fff', marginTop: 12 },
  heroPlace: { fontFamily: fonts.medium, fontSize: 13, color: colors.goldSoft },
  form: { flex: 1, marginTop: -28, backgroundColor: '#fff', borderTopLeftRadius: 28, borderTopRightRadius: 28, padding: 24, gap: 16 },
  forgot: { alignSelf: 'flex-end', fontFamily: fonts.semi, fontSize: 14, color: colors.red, marginTop: -6 },
  link: { fontFamily: fonts.semi, color: colors.red },
  server: { flexDirection: 'row', alignItems: 'center', gap: 6, paddingVertical: 8 },
});
