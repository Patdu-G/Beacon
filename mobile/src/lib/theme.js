// BEACON design tokens (same values as the Figma variables and assets/css/beacon.css)
export const colors = {
  red: '#c8102e',
  redDeep: '#7a0a18',
  redSoft: '#fdecee',
  gold: '#f5b800',
  goldSoft: '#fff4cc',
  white: '#ffffff',
  offWhite: '#fff8f0',
  border: '#ece3dc',
  text: '#1f1f1f',
  textSecondary: '#6b6b6b',
  receivedSoft: '#eef1f5',
  receivedText: '#475569',
  receivedDot: '#64748b',
  respondingText: '#7a5a00',
  resolvedSoft: '#e7f6ec',
  resolvedText: '#15803d',
  resolvedDot: '#16a34a',
  fire: '#c8102e',
  medical: '#2563eb',
  crime: '#1f2937',
  disaster: '#f5b800',
  backdrop: 'rgba(31, 15, 15, 0.45)',
};

export const gradient = ['#c8102e', '#7a0a18'];

export const fonts = {
  display: 'Montserrat_700Bold',
  displayHeavy: 'Montserrat_800ExtraBold',
  displaySemi: 'Montserrat_600SemiBold',
  body: 'Inter_400Regular',
  medium: 'Inter_500Medium',
  semi: 'Inter_600SemiBold',
};

export const type = {
  h1: { fontFamily: fonts.display, fontSize: 24, lineHeight: 30, color: colors.text },
  h2: { fontFamily: fonts.display, fontSize: 22, lineHeight: 28, color: colors.text },
  h3: { fontFamily: fonts.displaySemi, fontSize: 18, lineHeight: 24, color: colors.text },
  body: { fontFamily: fonts.body, fontSize: 14, lineHeight: 20, color: colors.text },
  bodyL: { fontFamily: fonts.body, fontSize: 16, lineHeight: 24, color: colors.text },
  strong: { fontFamily: fonts.semi, fontSize: 14, lineHeight: 20, color: colors.text },
  caption: { fontFamily: fonts.medium, fontSize: 12, lineHeight: 16, color: colors.textSecondary },
  button: { fontFamily: fonts.display, fontSize: 16, lineHeight: 20 },
};

export const incidentTypes = {
  fire: { label: 'Fire', local: 'Sunog', color: colors.fire, soft: colors.redSoft, title: 'Report a fire?', placeholder: 'e.g. Smoke from a house near the court' },
  medical: { label: 'Medical', local: 'Medikal', color: colors.medical, soft: colors.receivedSoft, title: 'Report a medical emergency?', placeholder: 'e.g. Elderly man collapsed' },
  crime: { label: 'Crime', local: 'Krimen', color: colors.crime, soft: colors.receivedSoft, title: 'Report a crime?', placeholder: 'e.g. Men breaking into a parked car' },
  disaster: { label: 'Disaster', local: 'Sakuna', color: colors.disaster, soft: colors.goldSoft, title: 'Report a disaster?', placeholder: 'e.g. Knee-deep flood on the main road' },
};

export const statusInfo = {
  received: { label: 'RECEIVED', bg: colors.receivedSoft, fg: colors.receivedText, dot: colors.receivedDot },
  responding: { label: 'RESPONDING', bg: colors.goldSoft, fg: colors.respondingText, dot: colors.gold },
  resolved: { label: 'RESOLVED', bg: colors.resolvedSoft, fg: colors.resolvedText, dot: colors.resolvedDot },
};

export const outcomes = {
  resolved_on_site: { label: 'Resolved on site', hint: 'Handled by barangay responders' },
  turned_over: { label: 'Turned over to BFP / PNP', hint: 'Another agency took over' },
  false_alarm: { label: 'False alarm', hint: 'No emergency was found' },
};
