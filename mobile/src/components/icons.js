// Line icons (Lucide — the same style as the Figma icons)
export {
  Bell, Camera, Check, ChevronLeft, ChevronRight, ClipboardList, Clock, CloudLightning, Cross, Eye, EyeOff,
  Flame, House, Image as ImageIcon, Lock, LogOut, Mail, Map as MapIcon, MapPin, Megaphone, Navigation, Phone,
  Server, ShieldAlert, User, Users, VolumeX, X,
} from 'lucide-react-native';

import { CloudLightning, Cross, Flame, Megaphone, ShieldAlert } from 'lucide-react-native';

/** Icon for an incident type (fire, medical, crime, disaster) or 'advisory' */
export const TypeGlyph = { fire: Flame, medical: Cross, crime: ShieldAlert, disaster: CloudLightning, advisory: Megaphone };
